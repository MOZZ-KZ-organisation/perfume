<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;

class UsersAdminController extends VoyagerBaseController
{
    /**
     * Статусы заказов -> человекочитаемые подписи (как на странице "Заказы").
     */
    private const STATUS_LABELS = [
        'pending'         => 'Ожидает оплаты',
        'paid'            => 'Оплачен',
        'failed'          => 'Неудачный',
        'awaiting_pickup' => 'Ждёт забора',
        'cancelled'       => 'Отменён',
        'returned'        => 'Возвращён',
    ];

    /**
     * Список заказов пользователя (для модального окна на странице "Пользователи").
     */
    public function ordersList(Request $request, User $user)
    {
        $this->authorize('browse', app(User::class));

        $orders = $user->orders()
            ->orderByDesc('created_at')
            ->get(['id', 'user_id', 'created_at', 'total', 'bonus_used', 'delivery_price', 'paid_money', 'status']);

        return response()->json([
            'user' => [
                'id'   => $user->id,
                'name' => $user->name,
            ],
            'orders' => $orders->map(function (Order $order) {
                return [
                    'id'         => $order->id,
                    'date'       => optional($order->created_at)->format('d.m.Y H:i'),
                    'total'      => (float) $order->total,
                    'paid_total' => (float) $order->paid_money + (float) $order->delivery_price,
                    'status'     => self::STATUS_LABELS[$order->status] ?? $order->status,
                    'is_paid'    => $order->status === 'paid',
                ];
            }),
        ]);
    }

    /**
     * Состав конкретного заказа (товары, бонусы, доставка, кэшбэк) —
     * та же разметка, что и в модальном окне на странице "Заказы".
     */
    public function orderDetail(Request $request, User $user, Order $order)
    {
        $this->authorize('browse', app(User::class));

        if ((int) $order->user_id !== (int) $user->id) {
            abort(404);
        }

        $order->load('products.product');

        return response(view('voyager::users.partials.order-detail', compact('order'))->render());
    }

    /**
     * Override стандартного Voyager index() для "Пользователей" —
     * добавляет вычисляемые колонки: дата регистрации (уже есть как created_at),
     * кол-во оплаченных заказов, сумма оплаченных заказов, кол-во активных жетонов.
     *
     * Логика ниже — это стандартный код VoyagerBaseController::index(),
     * дополненный подзапросами (см. блок "Наши вычисляемые колонки").
     */
    public function index(Request $request)
    {
        $slug     = $this->getSlug($request);
        $dataType = Voyager::model('DataType')->where('slug', '=', $slug)->first();

        $this->authorize('browse', app($dataType->model_name));

        $getter    = $dataType->server_side ? 'paginate' : 'get';
        $search    = (object) [
            'value'  => $request->get('s'),
            'key'    => $request->get('key'),
            'filter' => $request->get('filter'),
        ];
        $searchNames = [];
        if ($dataType->server_side) {
            $searchNames = $dataType->browseRows->mapWithKeys(function ($row) {
                return [$row['field'] => $row->getTranslatedAttribute('display_name')];
            });
        }

        $orderBy   = $request->get('order_by', $dataType->order_column);
        $sortOrder = $request->get('sort_order', $dataType->order_direction);
        $usesSoftDeletes = false;
        $showSoftDeleted = false;

        $model = app($dataType->model_name);
        $query = $model::select($dataType->name . '.*');

        // ── Наши вычисляемые колонки ─────────────────────────────────────
        $query->addSelect([
            'orders_count' => Order::selectRaw('COUNT(*)')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.status', 'paid'),
            'orders_total_paid' => Order::selectRaw('COALESCE(SUM(paid_money + delivery_price), 0)')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.status', 'paid'),
            'active_tokens_count' => DB::table('user_tokens')
                ->selectRaw('COUNT(*)')
                ->whereColumn('user_tokens.user_id', 'users.id')
                ->where('user_tokens.spent', false)
                ->where('user_tokens.expires_at', '>', now()),
        ]);
        // ── Конец блока вычисляемых колонок ──────────────────────────────

        if ($dataType->scope && $dataType->scope != '' && method_exists($model, 'scope' . ucfirst($dataType->scope))) {
            $query->{$dataType->scope}();
        }

        if ($model && in_array(\Illuminate\Database\Eloquent\SoftDeletes::class, class_uses_recursive($model))
            && Auth::user()->can('delete', app($dataType->model_name))) {
            $usesSoftDeletes = true;
            if ($request->get('showSoftDeleted')) {
                $showSoftDeleted = true;
                $query = $query->withTrashed();
            }
        }

        $this->removeRelationshipField($dataType, 'browse');

        if ($search->value != '' && $search->key && $search->filter) {
            $search_filter = ($search->filter == 'equals') ? '=' : 'LIKE';
            $search_value  = ($search->filter == 'equals') ? $search->value : '%' . $search->value . '%';
            $searchField   = $dataType->name . '.' . $search->key;

            if ($row = $this->findSearchableRelationshipRow($dataType->rows->where('type', 'relationship'), $search->key)) {
                $query->whereIn(
                    $searchField,
                    $row->details->model::where($row->details->label, $search_filter, $search_value)->pluck('id')->toArray()
                );
            } else {
                if ($dataType->browseRows->pluck('field')->contains($search->key)) {
                    $query->where($searchField, $search_filter, $search_value);
                }
            }
        }

        $row = $dataType->rows->where('field', $orderBy)->firstWhere('type', 'relationship');
        if ($orderBy && (in_array($orderBy, $dataType->fields()) || !empty($row))) {
            $querySortOrder = (!empty($sortOrder)) ? $sortOrder : 'desc';
            if (!empty($row)) {
                $query->select([
                    $dataType->name . '.*',
                    'joined.' . $row->details->label . ' as ' . $orderBy,
                ])->leftJoin(
                    $row->details->table . ' as joined',
                    $dataType->name . '.' . $row->details->column,
                    'joined.' . $row->details->key
                );
            }
            $dataTypeContent = call_user_func([$query->orderBy($orderBy, $querySortOrder), $getter]);
        } elseif ($model->timestamps) {
            $dataTypeContent = call_user_func([$query->latest($model::CREATED_AT), $getter]);
        } else {
            $dataTypeContent = call_user_func([$query->orderBy($model->getKeyName(), 'DESC'), $getter]);
        }

        $dataTypeContent = $this->resolveRelations($dataTypeContent, $dataType);

        $isModelTranslatable = is_bread_translatable($model);
        $this->eagerLoadRelations($dataTypeContent, $dataType, 'browse', $isModelTranslatable);

        $isServerSide    = isset($dataType->server_side) && $dataType->server_side;
        $defaultSearchKey = $dataType->default_search_key ?? null;

        $actions = [];
        if (!empty($dataTypeContent->first())) {
            foreach (Voyager::actions() as $action) {
                $action = new $action($dataType, $dataTypeContent->first());
                if ($action->shouldActionDisplayOnDataType()) {
                    $actions[] = $action;
                }
            }
        }

        $showCheckboxColumn = false;
        foreach ($actions as $action) {
            if (method_exists($action, 'massAction')) {
                $showCheckboxColumn = true;
            }
        }

        $orderColumn = [];
        if ($orderBy) {
            $index       = $dataType->browseRows->where('field', $orderBy)->keys()->first() + ($showCheckboxColumn ? 1 : 0);
            $orderColumn = [[$index, $sortOrder ?? 'desc']];
        }

        $sortableColumns = $this->getSortableColumns($dataType->browseRows);

        $view = 'voyager::bread.browse';
        if (view()->exists("voyager::$slug.browse")) {
            $view = "voyager::$slug.browse";
        }

        return Voyager::view($view, compact(
            'actions',
            'dataType',
            'dataTypeContent',
            'isModelTranslatable',
            'search',
            'orderBy',
            'orderColumn',
            'sortableColumns',
            'sortOrder',
            'searchNames',
            'isServerSide',
            'defaultSearchKey',
            'usesSoftDeletes',
            'showSoftDeleted',
            'showCheckboxColumn'
        ));
    }

    /**
     * Экспорт всех пользователей в .xlsx (ZipArchive + raw XML, без composer-пакетов —
     * тот же подход, что и в OrdersAdminController::export()).
     */
    public function export(Request $request)
    {
        $this->authorize('browse', app(User::class));

        $query = User::query();
        $query->addSelect([
            'orders_count' => Order::selectRaw('COUNT(*)')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.status', 'paid'),
            'orders_total_paid' => Order::selectRaw('COALESCE(SUM(paid_money + delivery_price), 0)')
                ->whereColumn('orders.user_id', 'users.id')
                ->where('orders.status', 'paid'),
            'active_tokens_count' => DB::table('user_tokens')
                ->selectRaw('COUNT(*)')
                ->whereColumn('user_tokens.user_id', 'users.id')
                ->where('user_tokens.spent', false)
                ->where('user_tokens.expires_at', '>', now()),
        ]);

        $users = $query->with('role')->orderByDesc('created_at')->get();

        $xlsx     = $this->buildUsersXlsx($users);
        $filename = 'users_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return response($xlsx, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
        ]);
    }

    // -------------------------------------------------------------------------
    // Zero-dependency .xlsx builder (ZipArchive + raw XML, no composer package)
    // -------------------------------------------------------------------------

    private function buildUsersXlsx($users): string
    {
        $genderLabels = [
            'male'   => 'Мужской',
            'female' => 'Женский',
        ];

        $rows   = [];
        $rows[] = [
            'ID', 'Имя', 'Email', 'Телефон', 'Дата рождения', 'Пол',
            'Дата регистрации', 'Кол-во заказов', 'Сумма заказов',
            'Кэш-бонусы', 'Промо-бонусы', 'Активные жетоны',
            'Роль', 'Последний вход',
        ];

        foreach ($users as $user) {
            $rows[] = [
                $user->id,
                $user->name,
                $user->email,
                $user->phone ?? '—',
                optional($user->birth_date)->format('d.m.Y') ?? '—',
                $genderLabels[$user->gender] ?? '—',
                optional($user->created_at)->format('d.m.Y H:i') ?? '',
                (int) $user->orders_count,
                (float) $user->orders_total_paid,
                (float) $user->cash_bonus,
                (float) $user->promo_bonus,
                (int) $user->active_tokens_count,
                optional($user->role)->display_name ?? '—',
                optional($user->last_login_at)->format('d.m.Y H:i') ?? '—',
            ];
        }

        if (count($rows) > 1) {
            $last   = count($rows);
            $rows[] = [
                'ИТОГО', '', '', '', '', '', '',
                "=SUM(H2:H{$last})", "=SUM(I2:I{$last})",
                "=SUM(J2:J{$last})", "=SUM(K2:K{$last})", "=SUM(L2:L{$last})",
                '', '',
            ];
        }

        $sharedStrings = [];
        $sharedIndex   = [];
        $ssi = function (string $val) use (&$sharedStrings, &$sharedIndex): int {
            if (!isset($sharedIndex[$val])) {
                $sharedIndex[$val] = count($sharedStrings);
                $sharedStrings[]   = $val;
            }
            return $sharedIndex[$val];
        };

        $cols       = ['A','B','C','D','E','F','G','H','I','J','K','L','M','N'];
        $numericIdx = [7, 8, 9, 10, 11];
        $formulaIdx = [7, 8, 9, 10, 11];

        $sheetRows = '';
        $totalRows = count($rows);

        foreach ($rows as $ri => $row) {
            $rowNum   = $ri + 1;
            $isHeader = ($ri === 0);
            $isTotals = ($ri === $totalRows - 1 && $totalRows > 2);
            $isZebra  = (!$isHeader && !$isTotals && $ri % 2 === 0);
            $cells    = '';

            foreach ($row as $ci => $val) {
                $ref = $cols[$ci] . $rowNum;
                if ($isHeader) {
                    $cells .= '<c r="' . $ref . '" t="s" s="1"><v>' . $ssi((string)$val) . '</v></c>';
                } elseif ($isTotals && $ci === 0) {
                    $cells .= '<c r="' . $ref . '" t="s" s="3"><v>' . $ssi((string)$val) . '</v></c>';
                } elseif ($isTotals && in_array($ci, $formulaIdx) && is_string($val) && str_starts_with($val, '=')) {
                    $cells .= '<c r="' . $ref . '" s="4"><f>' . htmlspecialchars(substr($val, 1), ENT_XML1, 'UTF-8') . '</f></c>';
                } elseif (in_array($ci, $numericIdx) && is_numeric($val)) {
                    $cells .= '<c r="' . $ref . '" s="' . ($isZebra ? '5' : '2') . '"><v>' . (float)$val . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '" t="s" s="0"><v>' . $ssi((string)$val) . '</v></c>';
                }
            }
            $sheetRows .= '<row r="' . $rowNum . '">' . $cells . '</row>';
        }

        $ssCount = count($sharedStrings);
        $ssItems = '';
        foreach ($sharedStrings as $s) {
            $ssItems .= '<si><t xml:space="preserve">' . htmlspecialchars($s, ENT_XML1, 'UTF-8') . '</t></si>';
        }

        $sharedStringsXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"' .
            ' count="' . $ssCount . '" uniqueCount="' . $ssCount . '">' . $ssItems . '</sst>';

        $stylesXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' .
            '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>' .
            '<fonts count="3">' .
              '<font><sz val="10"/><name val="Arial"/></font>' .
              '<font><sz val="10"/><b/><color rgb="FFFFFFFF"/><name val="Arial"/></font>' .
              '<font><sz val="10"/><b/><name val="Arial"/></font>' .
            '</fonts>' .
            '<fills count="5">' .
              '<fill><patternFill patternType="none"/></fill>' .
              '<fill><patternFill patternType="gray125"/></fill>' .
              '<fill><patternFill patternType="solid"><fgColor rgb="FF2D6A9F"/></patternFill></fill>' .
              '<fill><patternFill patternType="solid"><fgColor rgb="FFD9EAF7"/></patternFill></fill>' .
              '<fill><patternFill patternType="solid"><fgColor rgb="FFF4F8FC"/></patternFill></fill>' .
            '</fills>' .
            '<borders count="2">' .
              '<border><left/><right/><top/><bottom/><diagonal/></border>' .
              '<border>' .
                '<left style="thin"><color rgb="FFCCCCCC"/></left>' .
                '<right style="thin"><color rgb="FFCCCCCC"/></right>' .
                '<top style="thin"><color rgb="FFCCCCCC"/></top>' .
                '<bottom style="thin"><color rgb="FFCCCCCC"/></bottom>' .
                '<diagonal/>' .
              '</border>' .
            '</borders>' .
            '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>' .
            '<cellXfs count="6">' .
              '<xf numFmtId="0"   fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>' .
              '<xf numFmtId="0"   fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>' .
              '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>' .
              '<xf numFmtId="0"   fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>' .
              '<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>' .
              '<xf numFmtId="164" fontId="0" fillId="4" borderId="1" xfId="0" applyNumberFormat="1" applyFill="1" applyBorder="1"/>' .
            '</cellXfs>' .
            '</styleSheet>';

        $sheetXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"' .
            ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
            '<sheetViews><sheetView workbookViewId="0">' .
              '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>' .
            '</sheetView></sheetViews>' .
            '<cols>' .
              '<col min="1"  max="1"  width="8"  customWidth="1"/>' .
              '<col min="2"  max="2"  width="22" customWidth="1"/>' .
              '<col min="3"  max="3"  width="26" customWidth="1"/>' .
              '<col min="4"  max="4"  width="16" customWidth="1"/>' .
              '<col min="5"  max="5"  width="14" customWidth="1"/>' .
              '<col min="6"  max="6"  width="10" customWidth="1"/>' .
              '<col min="7"  max="7"  width="16" customWidth="1"/>' .
              '<col min="8"  max="12" width="14" customWidth="1"/>' .
              '<col min="13" max="13" width="20" customWidth="1"/>' .
              '<col min="14" max="14" width="16" customWidth="1"/>' .
            '</cols>' .
            '<sheetData>' . $sheetRows . '</sheetData>' .
            '<autoFilter ref="A1:N1"/>' .
            '</worksheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'users_xlsx_');
        $zip = new \ZipArchive();
        $zip->open($tmp, \ZipArchive::OVERWRITE);

        $zip->addFromString('[Content_Types].xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">' .
              '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>' .
              '<Default Extension="xml"  ContentType="application/xml"/>' .
              '<Override PartName="/xl/workbook.xml"          ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' .
              '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' .
              '<Override PartName="/xl/sharedStrings.xml"     ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sharedStrings+xml"/>' .
              '<Override PartName="/xl/styles.xml"            ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>' .
            '</Types>');

        $zip->addFromString('_rels/.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
              '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>' .
            '</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' .
              '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet"     Target="worksheets/sheet1.xml"/>' .
              '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/sharedStrings" Target="sharedStrings.xml"/>' .
              '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles"        Target="styles.xml"/>' .
            '</Relationships>');

        $zip->addFromString('xl/workbook.xml',
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"' .
            ' xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">' .
              '<sheets><sheet name="Пользователи" sheetId="1" r:id="rId1"/></sheets>' .
            '</workbook>');

        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->addFromString('xl/sharedStrings.xml',     $sharedStringsXml);
        $zip->addFromString('xl/styles.xml',            $stylesXml);
        $zip->close();

        $content = file_get_contents($tmp);
        unlink($tmp);
        return $content;
    }
}
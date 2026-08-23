<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\UserToken;
use App\Services\PromoBonusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use TCG\Voyager\Facades\Voyager;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;

class OrdersAdminController extends VoyagerBaseController
{
    /**
     * Отмена заказа с доставкой (курьер). Доступна только из админки.
     * Возвращает списанные бонусы, отменяет начисленный кэшбэк,
     * удаляет неиспользованные жетоны, откатывает total_spent.
     */
    public function cancel(Request $request, Order $order)
    {
        $this->authorize('edit', $order);

        if ($order->status !== 'paid') {
            return back()->with([
                'message'    => 'Отменить можно только оплаченный заказ.',
                'alert-type' => 'error',
            ]);
        }

        if ($order->delivery_type !== 'courier') {
            return back()->with([
                'message'    => 'Заказы самовывоза отменяются на странице кассира (/admin/offline).',
                'alert-type' => 'error',
            ]);
        }

        DB::transaction(function () use ($order) {
            $user = $order->user;

            // 1. Возврат списанных бонусов (promo → cash, как при оплате)
            if ($order->bonus_used > 0) {
                $remaining = (float) $order->bonus_used;

                // Промо возвращаем через сервис — он сам не тронет уже истёкшие транзакции
                $promoReturned = app(PromoBonusService::class)->refund($user, $remaining, $order->id);
                $remaining -= $promoReturned;

                // Остаток (то что было списано как кэш, либо промо уже истекло) — в кэш
                if ($remaining > 0) {
                    $user->cash_bonus += $remaining;
                    BonusTransaction::create([
                        'user_id' => $user->id,
                        'type'    => 'cash',
                        'amount'  => $remaining,
                        'reason'  => "Возврат кэш-бонусов: отмена заказа #{$order->id} (админ)",
                    ]);
                }
            }

            // 2. Отмена начисленного кэшбэка
            if ($order->cashback_earned > 0) {
                $toRemove = min((float) $order->cashback_earned, (float) $user->cash_bonus);
                $user->cash_bonus -= $toRemove;
                BonusTransaction::create([
                    'user_id' => $user->id,
                    'type'    => 'cash',
                    'amount'  => -$toRemove,
                    'reason'  => "Отмена кэшбэка: отмена заказа #{$order->id} (админ)",
                ]);
            }

            // 3. Удаление неиспользованных жетонов, начисленных за этот заказ
            $tokensToRemove = UserToken::where('order_id', $order->id)
                ->where('spent', false)
                ->get();

            if ($tokensToRemove->isNotEmpty()) {
                $tokensToRemove->each->delete();
            }

            $alreadySpentCount = UserToken::where('order_id', $order->id)
                ->where('spent', true)
                ->count();
            if ($alreadySpentCount > 0) {
                Log::warning('OrdersAdminController::cancel — жетоны уже потрачены, не удалены', [
                    'order_id' => $order->id,
                    'count'    => $alreadySpentCount,
                ]);
            }

            // 4. Откат total_spent
            $user->total_spent = max(0, $user->total_spent - (float) $order->paid_money);
            $user->save();

            // 5. Статус заказа
            $order->update(['status' => 'cancelled']);

            Log::info('Order cancelled by admin', [
                'order_id' => $order->id,
                'admin_id' => Auth::id(),
                'bonus_used'      => $order->bonus_used,
                'cashback_earned' => $order->cashback_earned,
                'tokens_removed'  => $tokensToRemove->count(),
            ]);
        });

        return back()->with([
            'message'    => "Заказ #{$order->id} отменён. Бонусы возвращены, кэшбэк отменён.",
            'alert-type' => 'success',
        ]);
    }

    /**
     * Override Voyager's index to inject our custom filters into the query
     * before Voyager calls paginate()/get().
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

        // ── Voyager's own search ───────────────────────────────────────────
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

        // ── Our custom filters ─────────────────────────────────────────────
        if ($dateFrom = $request->get('date_from')) {
            $query->whereDate('orders.created_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->get('date_to')) {
            $query->whereDate('orders.created_at', '<=', $dateTo);
        }

        $statuses = [];
        if ($request->boolean('status_paid'))    $statuses[] = 'paid';
        if ($request->boolean('status_pending')) $statuses[] = 'pending';
        if (!empty($statuses)) {
            $query->whereIn('orders.status', $statuses);
        }

        $pickup  = $request->boolean('delivery_pickup');
        $courier = $request->boolean('delivery_courier');
        if ($pickup && !$courier) {
            $query->where('orders.delivery_type', 'pickup');
        } elseif ($courier && !$pickup) {
            $query->where('orders.delivery_type', 'courier');
        }
        // ── End custom filters ─────────────────────────────────────────────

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

        // Our filter state — passed to the blade to restore UI state
        $orderFilters = [
            'date_from'        => $request->get('date_from', ''),
            'date_to'          => $request->get('date_to', ''),
            'status_paid'      => $request->boolean('status_paid'),
            'status_pending'   => $request->boolean('status_pending'),
            'delivery_pickup'  => $request->boolean('delivery_pickup'),
            'delivery_courier' => $request->boolean('delivery_courier'),
        ];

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
            'showCheckboxColumn',
            'orderFilters'
        ));
    }

    /**
     * Export filtered orders as a real .xlsx file.
     * Uses only ZipArchive (built-in PHP) + raw XML — zero composer packages needed.
     */
    public function export(Request $request)
    {
        $orders = $this->filteredQuery($request)
            ->with(['products.product', 'user', 'pickupPoint'])
            ->get();

        $xlsx     = $this->buildXlsx($orders);
        $filename = 'orders_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return response($xlsx, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control'       => 'no-cache, no-store, must-revalidate',
            'Pragma'              => 'no-cache',
        ]);
    }

    // -------------------------------------------------------------------------
    // Shared filter query (used by export)
    // -------------------------------------------------------------------------

    private function filteredQuery(Request $request)
    {
        $query = Order::query();

        if ($dateFrom = $request->get('date_from')) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo = $request->get('date_to')) {
            $query->whereDate('created_at', '<=', $dateTo);
        }

        $statuses = [];
        if ($request->boolean('status_paid'))    $statuses[] = 'paid';
        if ($request->boolean('status_pending')) $statuses[] = 'pending';
        if (!empty($statuses)) {
            $query->whereIn('status', $statuses);
        }

        $pickup  = $request->boolean('delivery_pickup');
        $courier = $request->boolean('delivery_courier');
        if ($pickup && !$courier) {
            $query->where('delivery_type', 'pickup');
        } elseif ($courier && !$pickup) {
            $query->where('delivery_type', 'courier');
        }

        return $query->orderByDesc('created_at');
    }

    // -------------------------------------------------------------------------
    // Zero-dependency .xlsx builder (ZipArchive + raw XML, no composer package)
    // -------------------------------------------------------------------------

    private function buildXlsx($orders): string
    {
        $statusLabels = [
            'pending'    => 'Ожидает',
            'paid'       => 'Оплачен',
            'processing' => 'В обработке',
            'shipped'    => 'Отправлен',
            'delivered'  => 'Доставлен',
            'cancelled'  => 'Отменён',
        ];

        $rows   = [];
        $rows[] = [
            '№ Заказа', 'Дата', 'Клиент', 'Телефон', 'Товары',
            'Сумма', 'Доставка', 'Бонусов исп.', 'Итого оплачено',
            'Кэшбэк', 'Статус', 'Тип доставки', 'Адрес',
        ];

        foreach ($orders as $order) {
            $productNames = $order->products->map(function ($item) {
                return (optional($item->product)->name ?? 'Товар') . ' x' . $item->quantity;
            })->implode(', ');

            $deliveryLabel = $order->delivery_type === 'pickup' ? 'Самовывоз' : 'Курьер';
            $address       = $order->delivery_type === 'pickup'
                ? (optional($order->pickupPoint)->address ?? '—')
                : ($order->plain_address ?? '—');

            $rows[] = [
                $order->id,
                optional($order->created_at)->format('d.m.Y H:i') ?? '',
                optional($order->user)->name ?? "User #{$order->user_id}",
                optional($order->user)->phone ?? '—',
                $productNames,
                (float) $order->total,
                (float) $order->delivery_price,
                (float) $order->bonus_used,
                (float) ($order->paid_money + $order->delivery_price),
                (float) $order->cashback_earned,
                $statusLabels[$order->status] ?? $order->status,
                $deliveryLabel,
                $address,
            ];
        }

        if (count($rows) > 1) {
            $last   = count($rows);
            $rows[] = [
                'ИТОГО', '', '', '', '',
                "=SUM(F2:F{$last})", "=SUM(G2:G{$last})", "=SUM(H2:H{$last})",
                "=SUM(I2:I{$last})", "=SUM(J2:J{$last})",
                '', '', '',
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

        $cols       = ['A','B','C','D','E','F','G','H','I','J','K','L','M'];
        $numericIdx = [5, 6, 7, 8, 9];
        $formulaIdx = [5, 6, 7, 8, 9];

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
              '<col min="2"  max="2"  width="16" customWidth="1"/>' .
              '<col min="3"  max="3"  width="20" customWidth="1"/>' .
              '<col min="4"  max="4"  width="14" customWidth="1"/>' .
              '<col min="5"  max="5"  width="45" customWidth="1"/>' .
              '<col min="6"  max="10" width="13" customWidth="1"/>' .
              '<col min="11" max="11" width="14" customWidth="1"/>' .
              '<col min="12" max="12" width="14" customWidth="1"/>' .
              '<col min="13" max="13" width="30" customWidth="1"/>' .
            '</cols>' .
            '<sheetData>' . $sheetRows . '</sheetData>' .
            '<autoFilter ref="A1:M1"/>' .
            '</worksheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'orders_xlsx_');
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
              '<sheets><sheet name="Заказы" sheetId="1" r:id="rId1"/></sheets>' .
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
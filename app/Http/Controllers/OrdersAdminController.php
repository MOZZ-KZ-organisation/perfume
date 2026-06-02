<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;

class OrdersAdminController extends VoyagerBaseController
{
    /**
     * Override Voyager index to pass filter state into the blade view.
     */
    public function index(Request $request)
    {
        $response = parent::index($request);

        if ($response instanceof \Illuminate\View\View) {
            $response->with('orderFilters', $this->filterParams($request));
        }

        return $response;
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
    // Filter helpers
    // -------------------------------------------------------------------------

    private function filterParams(Request $request): array
    {
        return [
            'date_from'        => $request->get('date_from', ''),
            'date_to'          => $request->get('date_to', ''),
            'status_paid'      => $request->boolean('status_paid'),
            'status_pending'   => $request->boolean('status_pending'),
            'delivery_pickup'  => $request->boolean('delivery_pickup'),
            'delivery_courier' => $request->boolean('delivery_courier'),
        ];
    }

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
    // Zero-dependency .xlsx builder
    // An .xlsx is a ZIP of XML files — we build them by hand with ZipArchive.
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

        // Build rows array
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

        // Totals row (only when there is data)
        if (count($rows) > 1) {
            $last   = count($rows); // last data row number in the sheet
            $rows[] = [
                'ИТОГО', '', '', '', '',
                "=SUM(F2:F{$last})",
                "=SUM(G2:G{$last})",
                "=SUM(H2:H{$last})",
                "=SUM(I2:I{$last})",
                "=SUM(J2:J{$last})",
                '', '', '',
            ];
        }

        // Shared string table — all text values go here, referenced by index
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
        $numericIdx = [5, 6, 7, 8, 9]; // columns F-J are numbers
        $formulaIdx = [5, 6, 7, 8, 9]; // same columns carry SUM formulas in the totals row

        // Style indices (see styles.xml below):
        //  0 = normal string
        //  1 = header (blue fill, white bold font, centered)
        //  2 = number cell, white row
        //  3 = totals label (light-blue fill, bold)
        //  4 = totals formula number (light-blue fill, bold, #,##0)
        //  5 = number cell, zebra (light-blue fill)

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
                    $formula = htmlspecialchars(substr($val, 1), ENT_XML1, 'UTF-8');
                    $cells .= '<c r="' . $ref . '" s="4"><f>' . $formula . '</f></c>';

                } elseif (in_array($ci, $numericIdx) && is_numeric($val)) {
                    $style  = $isZebra ? '5' : '2';
                    $cells .= '<c r="' . $ref . '" s="' . $style . '"><v>' . (float)$val . '</v></c>';

                } else {
                    $cells .= '<c r="' . $ref . '" t="s" s="0"><v>' . $ssi((string)$val) . '</v></c>';
                }
            }

            $sheetRows .= '<row r="' . $rowNum . '">' . $cells . '</row>';
        }

        // Shared strings XML
        $ssCount = count($sharedStrings);
        $ssItems = '';
        foreach ($sharedStrings as $s) {
            $ssItems .= '<si><t xml:space="preserve">' . htmlspecialchars($s, ENT_XML1, 'UTF-8') . '</t></si>';
        }
        $sharedStringsXml =
            '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' .
            '<sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"' .
            ' count="' . $ssCount . '" uniqueCount="' . $ssCount . '">' .
            $ssItems . '</sst>';

        // Styles XML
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

        // Sheet XML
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

        // Assemble the ZIP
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
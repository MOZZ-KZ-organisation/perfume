<?php

namespace App\Http\Controllers;

use App\Models\CdekZone;
use App\Models\CdekZonePrice;
use App\Models\DeliveryPriceInterval;
use Illuminate\Http\Request;

class DeliveryPriceController extends Controller
{
    public function index()
    {
        $intervals = DeliveryPriceInterval::orderBy('min_order_sum')->get();
        $zones = CdekZone::orderBy('id')->get();
        $prices = CdekZonePrice::all()
            ->keyBy(fn ($p) => $p->delivery_price_interval_id.'_'.$p->cdek_zone_id);
        return view('vendor.voyager.delivery-prices.index', compact(
            'intervals', 'zones', 'prices'));
    }

    public function update(Request $request)
    {
        foreach ($request->input('prices', []) as $intervalId => $zonePrices) {
            foreach ($zonePrices as $zoneId => $price) {
                CdekZonePrice::updateOrCreate(
                    [
                        'delivery_price_interval_id' => $intervalId,
                        'cdek_zone_id' => $zoneId,
                    ],
                    [
                        'delivery_price' => (int) $price,
                    ]
                );
            }
        }
        return back()->with([
            'message' => 'Тарифы доставки обновлены',
            'alert-type' => 'success',
        ]);
    }
}
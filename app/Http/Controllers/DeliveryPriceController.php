<?php

namespace App\Http\Controllers;

use App\Models\CdekZone;
use App\Models\CdekZonePrice;
use App\Models\DeliveryPriceInterval;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        DB::transaction(function () use ($request) {
            foreach ($request->intervals ?? [] as $id => $data) {
                DeliveryPriceInterval::where('id', $id)->update([
                    'min_order_sum' => $data['min_order_sum'],
                    'max_order_sum' => $data['max_order_sum'] ?: null,
                ]);
            }
            foreach ($request->zones ?? [] as $id => $data) {
                CdekZone::where('id', $id)->update([
                    'min_sum' => $data['min_sum'],
                    'max_sum' => $data['max_sum'] ?: null,
                ]);
            }
            foreach ($request->prices ?? [] as $intervalId => $zones) {
                foreach ($zones as $zoneId => $price) {
                    CdekZonePrice::updateOrCreate(
                        [
                            'delivery_price_interval_id' => $intervalId,
                            'cdek_zone_id' => $zoneId,
                        ],
                        [
                            'delivery_price' => $price,
                        ]
                    );
                }
            }
        });
        return back()->with([
            'message' => 'Тарифы и пороги успешно сохранены',
            'alert-type' => 'success',
        ]);
    }
}
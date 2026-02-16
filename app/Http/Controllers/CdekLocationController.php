<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRegionRequest;
use App\Models\Order;
use App\Services\CdekService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CdekLocationController extends Controller
{
    public function search(Request $request)
    {
        $query = $request->get('name');
        if (!$query) return response()->json([], 200);
        try {
            $token = CdekService::getToken();
            $response = Http::withToken($token)
                ->acceptJson()
                ->get(config('services.cdek.base_url') . '/v2/location/suggest/cities', [
                    'name' => $query]);
            if (!$response->successful()) {
                return response()->json(['message' => 'Failed to fetch cities from CDEK'], 422);
            }
            return response()->json($response->json());
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }

    public function track(Order $order)
    {
        if (!$order->waybill_name) {
            return response()->json(['message' => 'Waybill not created'], 404);
        }
        $baseUrl = env('EXLINE_API_BASE_URL');
        $response = Http::acceptJson()->get(
            "{$baseUrl}/api/waybills/track",
            ['waybill_name' => $order->waybill_name]
        );
        if ($response->status() === 422) {
            $message = $response->json('message');
            $status = match ($message) {
                'Накладная ожидает регистрации.' => 'pending_registration',
                'Накладная в процессе регистрации.' => 'registering',
                'Заявка по данной накладной отменена.' => 'cancelled',
                default => 'pending_registration',
            };
            $order->update(['delivery_status' => $status]);
            return response()->json([
                'delivery_status' => $status,
                'message' => $message,
                'tracking' => [],
            ]);
        }
        if (!$response->successful()) {
            return response()->json([
                'delivery_status' => $order->delivery_status,
                'message' => 'Tracking service unavailable'
            ], 200);
        }
        $data = $response->json('data');
        $tracking = $data['tracking'] ?? [];
        $lastEvent = collect($tracking)->last();
        $eventCode = data_get($lastEvent, 'event');
        $deliveryStatus = match ($eventCode) {
            'registration_system'   => 'registered',
            'sent_to'               => 'in_transit',
            'arrived_at'            => 'arrived',
            'distributed_route'     => 'out_for_delivery',
            'successful_delivery'   => 'delivered',
            'unsuccessful_delivery' => 'delivery_failed',
            default                 => 'registered',
        };
        $order->update(['delivery_status' => $deliveryStatus]);
        return response()->json([
            'delivery_status' => $deliveryStatus,
            'message' => data_get($lastEvent, 'event_ru'),
            'tracking' => $data['tracking'] ?? [],
            'origin' => data_get($data, 'origin_region.name'),
            'destination' => data_get($data, 'destination_region.name'),
        ]);
    }
}

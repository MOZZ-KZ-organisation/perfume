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
                    'name' => $query,
                    'country_code' => 'KZ',
                ]);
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
        if ($order->user_id !== auth()->id()) {
            abort(403, 'Forbidden');
        }
        if (
            $order->delivery_type !== 'courier'
            || !$order->cdek_order_uuid
        ) {
            return response()->json([
                'message' => 'Tracking not available',
            ], 422);
        }
        $data = CdekService::getOrderTracking($order->cdek_order_uuid);
        if (!$data) {
            return response()->json([
                'message' => 'CDEK tracking unavailable',
            ], 503);
        }
        if (
            isset($data['cdek_number'])
            && !$order->cdek_number
        ) {
            $order->update(['cdek_number' => $data['cdek_number']]);
        }
        return response()->json($data);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\SearchRegionRequest;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExlineRegionController extends Controller
{
    public function search(SearchRegionRequest $request)
    {
        $title = $request->title;
        $url = "https://cabinet-api.exline.kz/api/public/v1/regions/destination?title=" . urlencode($title);
        try {
            $response = Http::acceptJson()->get($url);
            if (!$response->successful()) {
                Log::error("Exline API error", $response->json());
                return response()->json(['message' => 'Exline API error'], 500);
            }
            return response()->json($response->json());
        } catch (\Exception $e) {
            Log::error("Exline API request failed", ['exception' => $e]);
            return response()->json(['message' => 'Failed to fetch regions'], 500);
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
        if (!$response->successful()) {
            return response()->json($response->json(), $response->status());
        }
        return $response->json();
    }
}

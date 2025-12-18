<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserAddress;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ExlineService
{
    public static function calculate($destinationId, $weight = 1)
    {
        $originId = env('EXLINE_ORIGIN_ID');
        $response = Http::acceptJson()->get(
            "https://cabinet-api.exline.kz/api/public/v1/calculate",
            [
                'origin_id'      => $originId,
                'destination_id' => $destinationId,
                'weight'         => $weight,
                'service'        => 'standard',
            ]
        );
        if (!$response->successful()) {
            return null;
        }
        $data = $response->json('calculation');
        return [
            // 'price'       => (float) $data['price'],
            'human_range' => $data['human_range']
        ];
    }

    public static function getRegionById(int $regionId): ?array
    {
        $response = Http::acceptJson()->get(
            'https://cabinet-api.exline.kz/api/public/v1/regions/destinations',
            ['country' => 'KZ']
        );
        if (!$response->successful()) {
            return null;
        }
        return collect($response->json('regions'))->firstWhere('id', $regionId);
    }

    public function createPickupOrder(int $quantity, string $pickupDate)
    {
        $secret = env('EXLINE_SECRET');
        $body = [
            "sender_iin_bin"        => env('EXLINE_IIN_BIN'),
            "payer_iin_bin"         => env('EXLINE_IIN_BIN'),
            "payment_method"        => env('EXLINE_PAYMENT'),
            "pickup_address" => [
                "region_id" => env('EXLINE_ORIGIN_ID'),
                "street"    => env('EXLINE_STREET'),
                "home"      => env('EXLINE_HOME'),
                "apartment"  => env('EXLINE_APARTMENT')
            ],
            "quantity"     => $quantity,
            "pickup_date"  => $pickupDate,
            "contact_person" => env('EXLINE_NAME'),
            "contact_person_phone" => env('EXLINE_PHONE'),
            "note"                  => "",
        ];
        $baseUrl = env('EXLINE_API_BASE_URL');
        $response = Http::acceptJson()->post(
            "{$baseUrl}/api/client/v1/orders?secret={$secret}",
            $body
        );
        if (!$response->successful()) {
            Log::error("Exline Create Pickup Error", $response->json());
            return null;
        }
        Log::info('Exline Pickup Created', [
            'quantity'    => $quantity,
            'pickup_date' => $pickupDate
        ]);
        return $response->json();
    }

    public function createWaybill(Order $order)
    {
        $clientId = env('EXLINE_CLIENT_ID');
        $token = env('EXLINE_AUTH_TOKEN');
        $addr = $order->address;
        $quantity = $order->products->sum('quantity');
        $body = [
            "sender_contact_person" => env('EXLINE_NAME'),
            "sender_phone"          => env('EXLINE_PHONE'),
            "sender_iin_bin"        => env('EXLINE_IIN_BIN'),
            "sender_address" => [
                "region_id" => env('EXLINE_ORIGIN_ID'),
                "street"    => env('EXLINE_STREET'),
                "home"      => env('EXLINE_HOME'),
                "apartment"  => env('EXLINE_APARTMENT')
            ],
            "recipient"             => $order->user->name,
            "recipient_phone"       => $order->user->phone,
            "recipient_address" => [
                "region_id" => $addr->exline_region_id,
                "street"    => $addr->street,
                "home"      => $addr->house,
                "apartment" => $addr->apartment,
                "floor"     => $addr->floor,
            ],
            "quantity"              => $quantity,
            "service"               => "standard",
            "payment_method"        => env('EXLINE_PAYMENT'),
            "declared_value"        => 15000,
        ];
        $baseUrl = env('EXLINE_API_BASE_URL');
        $response = Http::acceptJson()->post(
            "{$baseUrl}/api/client/v1/waybills?client_id={$clientId}&auth_token={$token}",
            $body
        );
        if (!$response->successful()) {
            Log::error("Exline Create Waybill Error", $response->json());
            return null;
        }
        Log::info('Exline Waybill Created', ['quantity'    => $quantity]);
        return $response->json();
    }
}
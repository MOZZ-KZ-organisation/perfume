<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserAddress;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CdekService
{
    private const CACHE_KEY = 'cdek_access_token';

    public static function getToken(): string
    {
        return Cache::remember(self::CACHE_KEY, 3500, function () {
            $response = Http::asForm()->acceptJson()
                ->post(config('services.cdek.base_url') . '/v2/oauth/token', [
                    'grant_type'    => 'client_credentials',
                    'client_id'     => config('services.cdek.client_id'),
                    'client_secret'=> config('services.cdek.client_secret'),
                ]);
            if (!$response->successful()) {
                throw new \RuntimeException('CDEK OAuth failed');
            }
            return $response->json('access_token');
        });
    }

    public static function calculateTariff(int $toCityCode, int $weight = 250): array
    {
        $token = self::getToken();
        $response = Http::withToken($token)
            ->acceptJson()
            ->post(config('services.cdek.base_url') . '/v2/calculator/tariff', [
                'tariff_code' => 139,
                'from_location' => [
                    'code' => config('services.cdek.from_city_code'),
                ],
                'to_location' => [
                    'code' => $toCityCode,
                ],
                'packages' => [
                    [
                        'weight' => $weight,
                    ],
                ],
            ]);
        if (!$response->successful()) {
            throw new \RuntimeException(
                'CDEK tariff calculation failed: ' . $response->body()
            );
        }
        return $response->json();
    }
}
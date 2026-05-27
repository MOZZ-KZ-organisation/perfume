<?php

namespace App\Services;

use App\Models\Order;
use App\Models\UserAddress;
use Carbon\Carbon;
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
                'tariff_code' => 137,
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

    public static function createOrder(Order $order): ?array
    {
        $token = self::getToken();
        $items = [];
        $totalWeight = 0;
        foreach ($order->products as $orderItem) {
            $weight = 250 * $orderItem->quantity;
            $totalWeight += $weight;
            $items[] = [
                'name' => $orderItem->product->name,
                'ware_key' => $orderItem->product_id,
                'payment' => [
                    'value' => 0,
                ],
                'weight' => 250,
                'amount' => $orderItem->quantity,
                'cost' => 0,
            ];
        }
        foreach ($order->rewards as $reward) {
            $items[] = [
                'name' => $reward->title,
                'ware_key' => 'reward_' . $reward->id,
                'payment' => ['value' => 0],
                'weight' => 250,
                'amount' => 1,
                'cost' => 0,
            ];
            $totalWeight += 250;
        }
        $response = Http::withToken($token)->acceptJson()
            ->post(config('services.cdek.base_url') . '/v2/orders', [
                'number' => 'ORDER-' . $order->id,
                'tariff_code' => 137,
                'recipient' => [
                    'name' => $order->user->name,
                    'phones' => [
                        ['number' => $order->user->phone],
                    ],
                ],
                'shipment_point' => 'ALM182',
                'to_location' => [
                    'code' => $order->address->cdek_city_code,
                    'country_code' => 'KZ',
                    'address' => $order->address->full_address,
                ],
                'packages' => [
                    [
                        'number' => 1,
                        'weight' => $totalWeight,
                        'items' => $items,
                    ],
                ],
            ]);
        if (!$response->successful()) {
            Log::error('CDEK order create failed', [
                'order_id' => $order->id,
                'response' => $response->body(),
            ]);
            return null;
        }
        return $response->json();
    }

    public static function getOrderStatus(string $uuid): ?array
    {
        $token = self::getToken();
        $response = Http::withToken($token)->acceptJson()
            ->get(config('services.cdek.base_url') . "/v2/orders/{$uuid}");
        if (!$response->successful()) {
            Log::error('CDEK get order failed', [
                'uuid' => $uuid,
                'response' => $response->body(),
            ]);
            return null;
        }
        $entity = $response->json('entity');
        if (!$entity) {
            return null;
        }
        $statuses = $entity['statuses'] ?? [];
        if (!count($statuses)) {
            return null;
        }
        usort($statuses, fn ($a, $b) =>
            strtotime($b['date_time']) <=> strtotime($a['date_time'])
        );
        return [
            'status_name' => $statuses[0]['name'],
            'cdek_number' => $entity['cdek_number'] ?? null,
        ];
    }

    public static function getOrderTracking(string $uuid): ?array
    {
        $token = self::getToken();
        $response = Http::withToken($token)->acceptJson()
            ->get(config('services.cdek.base_url') . "/v2/orders/{$uuid}");
        if (!$response->successful()) {
            Log::error('CDEK tracking failed', [
                'uuid' => $uuid,
                'response' => $response->body(),
            ]);
            return null;
        }
        $entity = $response->json('entity');
        if (!$entity) {
            return null;
        }
        $statuses = $entity['statuses'] ?? [];
        usort($statuses, fn ($a, $b) =>
            strtotime($a['date_time']) <=> strtotime($b['date_time'])
        );
        return [
            'cdek_number' => $entity['cdek_number'] ?? null,
            'current_status' => end($statuses)['name'] ?? null,
            'history' => collect($statuses)->map(fn ($status) => [
                'name' => $status['name'] ?? null,
                'city' => $status['city'] ?? null,
                'date_time' => $status['date_time'] ?? null,
            ])->values(),
        ];
    }

    public static function getIntakeSchedule(): array
    {
        $now = Carbon::now();
        if ($now->hour < 16) {
            $date = $now->toDateString();
        } else {
            $date = $now->addDay()->toDateString();
        }
        return [
            'intake_date' => $date,
            'intake_time_from' => '16:00',
            'intake_time_to' => '18:00',
        ];
    }

    public static function getRealDeliveryPeriod(UserAddress $address): array
    {
        $now = Carbon::now('Asia/Almaty');
        $min = $address->cdek_period_min ?? 1;
        $max = $address->cdek_period_max ?? 3;
        $min += 1;
        $max += 1;
        if ($now->isFriday() && $now->hour >= 15) {
            $min += 2;
            $max += 2;
        } elseif ($now->isSaturday() || $now->isSunday()) {
            $daysToMonday = $now->isSaturday() ? 2 : 1;
            $min += $daysToMonday;
            $max += $daysToMonday;
        }
        return [
            'period_min' => $min,
            'period_max' => $max,
            'warning'    => self::getDeliveryWarning()
        ];
    }

    private static function getDeliveryWarning(): string
    {
        return "Суббота и воскресенье не являются днями забора. "
            . "Заказы, оформленные во второй половине пятницы, будут переданы в СДЭК в понедельник.";
    }

    // public static function createCourierIntake(Order $order): ?array
    // {
    //     if (!$order->cdek_order_uuid) {
    //         return null;
    //     }
    //     $token = self::getToken();
    //     $schedule = self::getIntakeSchedule();
    //     $response = Http::withToken($token)
    //         ->acceptJson()
    //         ->post(config('services.cdek.base_url') . '/v2/intakes', [
    //             'order_uuid' => $order->cdek_order_uuid,
    //             'intake_date' => $schedule['intake_date'],
    //             'intake_time_from' => $schedule['intake_time_from'],
    //             'intake_time_to' => $schedule['intake_time_to'],
    //             'comment' => 'Забор заказов интернет-магазина',
    //         ]);
    //     if (!$response->successful()) {
    //         Log::error('CDEK intake failed', [
    //             'order_id' => $order->id,
    //             'response' => $response->body(),
    //         ]);
    //         return null;
    //     }
    //     return $response->json();
    // }
}
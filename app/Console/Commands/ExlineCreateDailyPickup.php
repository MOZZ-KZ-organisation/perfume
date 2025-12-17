<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ExlineService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ExlineCreateDailyPickup extends Command
{
    protected $signature = 'exline:create-daily-pickup';
    protected $description = 'Create one Exline pickup order for all today waybills';

    public function handle()
    {
        $today = now()->toDateString();
        $orders = Order::with('products')
            ->where('delivery_type', 'courier')
            ->whereDate('created_at', $today)
            ->whereNotNull('waybill_name')
            ->get();
        if ($orders->isEmpty()) {
            $this->info('No orders for today.');
            return Command::SUCCESS;
        }
        $totalQuantity = $orders->sum(function ($order) {
            return $order->products->sum('quantity');
        });
        $pickupDate = now()->addDay()->toDateString();
        $exline = new ExlineService();
        $pickup = $exline->createPickupOrder($totalQuantity, $pickupDate);
        if (!$pickup || empty($pickup['id'])) {
            Log::error('Exline pickup creation failed');
            return Command::FAILURE;
        }
        DB::transaction(function () use ($orders, $pickup) {
            foreach ($orders as $order) {
                $order->update([
                    'pickup_order_id' => $pickup['id'],
                    'delivery_status' => 'pickup_registered',
                ]);
            }
        });
        Log::info('Daily Exline pickup created', [
            'pickup_id'    => $pickup['id'],
            'waybills'     => $orders->pluck('waybill_name')->toArray(),
            'orders_count' => $orders->count(),
        ]);
        $this->info('Daily pickup created successfully.');
        return Command::SUCCESS;
    }
}
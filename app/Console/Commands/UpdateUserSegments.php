<?php

namespace App\Console\Commands;

use App\Models\Segment;
use App\Models\User;
use Illuminate\Console\Command;

class UpdateUserSegments extends Command
{
    protected $signature = 'segments:update';
    protected $description = 'Пересчитать сегменты пользователей';

    public function handle()
    {
        $segments = Segment::all();
        foreach ($segments as $segment) {
            $query = User::query();
            if ($segment->days_without_purchase) {
                $days = $segment->days_without_purchase;
                $query->whereDoesntHave('orders', function ($q) use ($days) {
                    $q->where('created_at', '>', now()->subDays($days));
                });
            }
            // Потратили больше X
            if ($segment->min_total_spent) {
                $query->where('total_spent', '>', $segment->min_total_spent);
            }
            // Возраст
            if ($segment->min_age) {
                $date = now()->subYears($segment->min_age);
                $query->where('birth_date', '<=', $date);
            }
            // Пол
            if ($segment->gender !== 'all') {
                $query->where('gender', $segment->gender);
            }
            // Покупали конкретные товары
            $productIds = $segment->products->pluck('id')->toArray();
            if (!empty($productIds)) {
                $query->whereHas('orders.products', function ($q) use ($productIds) {
                    $q->whereIn('products.id', $productIds);
                });
            }
            $userIds = $query->pluck('id');
            $segment->users()->sync($userIds);
            $this->info("Сегмент '{$segment->name}' обновлён, пользователей: " . $userIds->count());
        }
    }
}
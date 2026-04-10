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
        $segments = Segment::with('products')->get();
        foreach ($segments as $segment) {
            $query = User::query();
            if ($segment->days_without_purchase) {
                $days = $segment->days_without_purchase;
                $query->whereDoesntHave('orders', fn($q) =>
                    $q->where('created_at', '>', now()->subDays($days))
                );
            }
            if ($segment->min_total_spent) {
                $query->where('total_spent', '>', $segment->min_total_spent);
            }
            if ($segment->min_age) {
                $query->where('birth_date', '<=', now()->subYears($segment->min_age));
            }
            if ($segment->max_age) {
                $query->where('birth_date', '>=', now()->subYears($segment->max_age));
            }
            if ($segment->gender !== 'all') {
                $query->where('gender', $segment->gender);
            }
            if ($segment->city) {
                $query->whereHas('addresses', function ($q) use ($segment) {
                    $q->where('city', $segment->city);
                });
            }
            if ($segment->min_orders_count) {
                $query->whereHas('orders', fn($q) =>
                    $q->select('user_id')
                      ->groupBy('user_id')
                      ->havingRaw('COUNT(*) >= ?', [$segment->min_orders_count])
                );
            }
            if ($segment->min_bonus_balance) {
                $query->whereRaw('(cash_bonus + promo_bonus) >= ?', [$segment->min_bonus_balance]);
            }
            if ($segment->min_tokens) {
                $query->whereRaw('(
                    SELECT COUNT(*) FROM user_tokens 
                    WHERE user_tokens.user_id = users.id
                    AND expires_at > NOW()
                    AND spent = 0
                ) >= ?', [$segment->min_tokens]);
            }
            if ($segment->status && $segment->status !== 'all') {
                $query->whereHas('loyaltyLevel', function ($q) use ($segment) {
                    $q->where('name', $segment->status);
                });
            }
            if ($segment->days_without_login) {
                $query->where('last_login_at', '<=', now()->subDays($segment->days_without_login));
            }
            $productIds = $segment->products->pluck('id')->toArray();
            if (!empty($productIds)) {
                $query->whereHas('orders.products', fn($q) =>
                    $q->whereIn('product_id', $productIds)
                );
            }
            $userIds = $query->pluck('id');
            $segment->users()->sync($userIds);
            $this->info("Сегмент '{$segment->name}' обновлён, пользователей: {$userIds->count()}");
        }
    }
}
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
            $conditions = $segment->conditions;
            $query = User::query();
            // пример: не покупали более 60 дней
            if (isset($conditions['last_purchase_days_ago'])) {
                $days = (int) filter_var($conditions['last_purchase_days_ago'], FILTER_SANITIZE_NUMBER_INT);
                $query->whereDoesntHave('orders', function ($q) use ($days) {
                    $q->where('created_at', '>', now()->subDays($days));
                });
            }
            // пример: потратили больше 100000
            if (isset($conditions['total_spent'])) {
                $amount = (int) filter_var($conditions['total_spent'], FILTER_SANITIZE_NUMBER_INT);
                $query->where('total_spent', '>', $amount);
            }
            // пример: определённый пол
            if (isset($conditions['gender'])) {
                $query->where('gender', $conditions['gender']);
            }
            $userIds = $query->pluck('id');
            $segment->users()->sync($userIds);
            $this->info("Сегмент '{$segment->name}' обновлён, пользователей: " . $userIds->count());
        }
    }
}
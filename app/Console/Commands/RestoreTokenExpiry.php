<?php

namespace App\Console\Commands;

use App\Models\UserToken;
use App\Support\TokenExpiry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class RestoreTokenExpiry extends Command
{
    protected $signature = 'tokens:restore-expiry {--apply : Записать изменения в базу} {--user= : Только один клиент}';
    protected $description = 'Пересчитывает срок жетонов по правилу продления (без --apply только отчёт)';

    public function handle(): int
    {
        $apply = (bool) $this->option('apply');
        $now = now()->format('Y-m-d H:i:s');

        $path = storage_path('app/token_expiry_' . now()->format('Ymd_His') . '.csv');
        $report = fopen($path, 'w');
        fputcsv($report, ['token_id', 'user_id', 'old_expires_at', 'new_expires_at']);

        $changed = 0;
        $revived = 0;
        $users = [];

        $userIds = UserToken::query()
            ->when($this->option('user'), fn ($q, $id) => $q->where('user_id', $id))
            ->distinct()
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            DB::transaction(function () use ($userId, $apply, $now, $report, &$changed, &$revived, &$users) {
                // toBase(): берём даты строками, без преобразования часовых поясов
                $tokens = UserToken::where('user_id', $userId)
                    ->lockForUpdate()
                    ->toBase()
                    ->get(['id', 'created_at', 'expires_at', 'spent']);

                $expiry = TokenExpiry::recalculate(
                    $tokens->pluck('created_at', 'id')->all(),
                    UserToken::LIFETIME_DAYS
                );

                foreach ($tokens as $token) {
                    $new = $expiry[$token->id];

                    // Потраченные не трогаем, срок никогда не укорачиваем
                    if ($token->spent || $new <= $token->expires_at) {
                        continue;
                    }

                    fputcsv($report, [$token->id, $userId, $token->expires_at, $new]);
                    $changed++;
                    $users[$userId] = true;

                    if ($token->expires_at <= $now && $new > $now) {
                        $revived++;
                    }

                    if ($apply) {
                        UserToken::whereKey($token->id)->update(['expires_at' => $new]);
                    }
                }
            });
        }

        fclose($report);

        $this->info(($apply ? 'Применено.' : 'Пробный запуск, база не изменена.')
            . " Клиентов: " . count($users) . ", жетонов продлено: {$changed}, из них восстановлено сгоревших: {$revived}.");
        $this->info("Отчёт со старыми и новыми датами: {$path}");

        return self::SUCCESS;
    }
}

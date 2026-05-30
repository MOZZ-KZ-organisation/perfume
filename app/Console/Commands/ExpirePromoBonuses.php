<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\BonusTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ExpirePromoBonuses extends Command
{
    protected $signature = 'bonus:expire-promo';
    protected $description = 'Помечает истёкшие промо-бонусы и вычитает их из баланса пользователей';

    public function handle(): int
    {
        $this->expirePromo();
        $this->expireCash();
 
        return Command::SUCCESS;
    }
 
    private function expirePromo(): void
    {
        $transactions = BonusTransaction::where('type', 'promo')
            ->where('expired', false)
            ->whereNotNull('expire_at')
            ->where('expire_at', '<=', now())->get();
        if ($transactions->isEmpty()) {
            $this->info('Promo: истёкших бонусов нет.');
            return;
        }
        DB::transaction(function () use ($transactions) {
            foreach ($transactions as $tx) {
                $remaining = $tx->amount - $tx->used_amount;
                if ($remaining > 0 && $user = User::find($tx->user_id)) {
                    $decrement = min($user->promo_bonus, $remaining);
                    if ($decrement > 0) {
                        $user->decrement('promo_bonus', $decrement);
                    }
                    if ($user->fresh()->promo_bonus < 0) {
                        $user->promo_bonus = 0;
                        $user->save();
                    }
                }
                $tx->update(['expired' => true]);
            }
        });
        $this->info("Promo: обработано истёкших транзакций: {$transactions->count()}");
    }

    private function expireCash(): void
    {
        $users = User::where('cash_bonus', '>', 0)
            ->whereNotNull('cash_bonus_expire_at')
            ->where('cash_bonus_expire_at', '<=', now())->get();
        if ($users->isEmpty()) {
            $this->info('Cash: истёкших бонусов нет.');
            return;
        }
        DB::transaction(function () use ($users) {
            foreach ($users as $user) {
                $burnAmount = $user->cash_bonus;
                BonusTransaction::create([
                    'user_id'  => $user->id,
                    'type'     => 'cash',
                    'amount'   => -$burnAmount,
                    'reason'   => 'Сгорание кэш-бонусов по истечении срока',
                    'expired'  => true,
                ]);
                $user->cash_bonus          = 0;
                $user->cash_bonus_expire_at = null;
                $user->save();
            }
        });
        $this->info("Cash: обнулены бонусы у {$users->count()} пользователей.");
    }
}
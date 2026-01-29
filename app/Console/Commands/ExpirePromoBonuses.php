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

    public function handle()
    {
        $transactions = BonusTransaction::where('type', 'promo')
            ->where('expired', false)
            ->whereNotNull('expire_at')
            ->where('expire_at', '<=', now())->get();
        if ($transactions->isEmpty()) {
            $this->info('Истёкших бонусов нет');
            return Command::SUCCESS;
        }
        DB::transaction(function () use ($transactions) {
            foreach ($transactions as $tx) {
                $remaining = $tx->amount - $tx->used_amount;
                if ($remaining > 0 && $user = User::find($tx->user_id)) {
                    $decrement = min($user->promo_bonus, $remaining);
                    if ($decrement > 0) {
                        $user->decrement('promo_bonus', $decrement);
                    }
                    if ($user->promo_bonus < 0) {
                        $user->promo_bonus = 0;
                        $user->save();
                    }
                }
                $tx->update(['expired' => true]);
            }
        });
        $this->info("Обработано истёкших бонусов: {$transactions->count()}");
        return Command::SUCCESS;
    }
}
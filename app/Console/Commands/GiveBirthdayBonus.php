<?php

namespace App\Console\Commands;

use App\Models\BonusTransaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Console\Command;

class GiveBirthdayBonus extends Command
{
    protected $signature = 'bonus:birthday';
    protected $description = 'Начисляет промо-бонусы пользователям в день рождения';

    public function handle()
    {
        $today = Carbon::now()->format('m-d'); // месяц-день
        $users = User::whereRaw("DATE_FORMAT(birth_date, '%m-%d') = ?", [$today])->get();
        foreach ($users as $user) {
            $bonusAmount = 5000;
            $expireAt = Carbon::now()->addDays(30);
            // начисляем бонус
            $user->promo_bonus += $bonusAmount;
            $user->promo_bonus_expire_at = $expireAt;
            $user->save();
            // логируем транзакцию
            BonusTransaction::create([
                'user_id'   => $user->id,
                'type'      => 'promo',
                'amount'    => $bonusAmount,
                'reason'    => 'День рождения',
                'expire_at' => $expireAt,
            ]);
        }
        $this->info("Начислено бонусов: {$users->count()} пользователям");
    }
}

<?php

namespace App\Console\Commands;

use App\Models\Giveaway;
use App\Models\UserToken;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AssignTokensToGiveaways extends Command
{
    protected $signature = 'tokens:assign-giveaways';
    protected $description = 'Assign unassigned tokens to currently active giveaways';

    public function handle()
    {
        // Кэшируем все розыгрыши в память (их мало) — чтобы не делать SQL-запрос на каждый токен
        $giveaways = Giveaway::orderBy('start_at')->get();
 
        if ($giveaways->isEmpty()) {
            $this->info('No giveaways found.');
            return;
        }
 
        $assigned = 0;
 
        // chunk(500) — обрабатываем по 500 токенов за раз, не грузим всё в память
        UserToken::whereNull('giveaway_id')
            ->orderBy('id')
            ->chunk(500, function ($tokens) use ($giveaways, &$assigned) {
                DB::transaction(function () use ($tokens, $giveaways, &$assigned) {
                    foreach ($tokens as $token) {
                        // Ищем подходящий розыгрыш по created_at токена — в памяти, без SQL
                        $giveaway = $giveaways->first(
                            fn($g) => $token->created_at->between($g->start_at, $g->end_at)
                        );
 
                        if (!$giveaway) {
                            // Токен создан вне диапазона любого розыгрыша — пропускаем
                            continue;
                        }
 
                        $token->giveaway_id = $giveaway->id;
                        $token->save();
                        $assigned++;
                    }
                });
            });
 
        $this->info("Done. Assigned {$assigned} tokens.");
    }
}

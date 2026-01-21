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
        $now = Carbon::now();
        $activeGiveaway = Giveaway::where('start_at', '<=', $now)
                                   ->where('end_at', '>=', $now)->first();
        if (!$activeGiveaway) {
            $this->info('No active giveaway at the moment.');
            return;
        }
        $tokensToAssign = UserToken::whereNull('giveaway_id')
            ->whereBetween('created_at', [$activeGiveaway->start_at, $activeGiveaway->end_at])
            ->get();
        if ($tokensToAssign->isEmpty()) {
            $this->info('No tokens to assign for this giveaway.');
            return;
        }
        DB::transaction(function () use ($tokensToAssign, $activeGiveaway) {
            foreach ($tokensToAssign as $token) {
                $token->giveaway_id = $activeGiveaway->id;
                $token->save();
            }
        });
        $this->info("Assigned {$tokensToAssign->count()} tokens to giveaway ID {$activeGiveaway->id}.");
    }
}

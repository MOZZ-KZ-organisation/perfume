<?php

namespace App\Http\Controllers;

use App\Http\Resources\RewardResource;
use App\Models\Reward;
use Illuminate\Http\Request;

class RewardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $tokens = $user?->active_tokens ?? 0;
        $rewards = Reward::ordered()->with('images')->get();
        return RewardResource::collection($rewards)->additional(['user_tokens' => $tokens]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Resources\RewardResource;
use App\Models\Reward;
use App\Models\RewardImage;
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

    public function moveImage(Request $request, RewardImage $image)
    {
        $direction = $request->input('direction');
        if (!in_array($direction, ['left', 'right'])) {
            return response()->json(['success' => false, 'message' => 'Invalid direction']);
        }
        $currentPos = $image->position;
        $rewardId = $image->reward_id;
        if ($direction === 'left') {
            $swap = RewardImage::where('reward_id', $rewardId)
                ->where('position', '<', $currentPos)
                ->orderBy('position', 'desc')
                ->first();
        } else {
            $swap = RewardImage::where('reward_id', $rewardId)
                ->where('position', '>', $currentPos)
                ->orderBy('position', 'asc')
                ->first();
        }
        if ($swap) {
            $swapPos = $swap->position;
            $swap->update(['position' => $currentPos]);
            $image->update(['position' => $swapPos]);
        }
        return response()->json(['success' => true]);
    }
}

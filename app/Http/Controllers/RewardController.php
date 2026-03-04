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
        $rewards = Reward::ordered()->with(['images', 'options'])->get();
        return RewardResource::collection($rewards)->additional(['user_tokens' => $tokens]);
    }

    public function move(Request $request, Reward $reward)
    {
        $request->validate([
            'after_reward_id' => 'nullable|exists:rewards,id',
            'position' => 'nullable|in:first,after',
        ]);
        if ($request->position === 'first') {
            Reward::where('id', '<>', $reward->id)->increment('position');
            $reward->position = 1;
            $reward->save();
        } elseif ($request->position === 'after' && $request->after_reward_id) {
            $afterReward = Reward::find($request->after_reward_id);
            $reward->position = $afterReward->position + 1;
            $reward->save();
            Reward::where('id', '<>', $reward->id)
                ->where('position', '>=', $reward->position)
                ->increment('position');
        }
        return response()->json(['success' => true]);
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

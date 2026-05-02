<?php

namespace App\Http\Controllers;

use App\Http\Resources\StoryBannerResource;
use App\Models\StoryBanner;
use Illuminate\Http\Request;

class StoryBannerController extends Controller
{
    public function index()
    {
        return StoryBannerResource::collection(
            StoryBanner::ordered()->get()
        );
    }

    public function move(Request $request, StoryBanner $banner)
    {
        $request->validate([
            'after_banner_id' => 'nullable|exists:story_banners,id',
            'position' => 'nullable|in:first,after',
        ]);
        if ($request->position === 'first') {
            StoryBanner::where('id', '<>', $banner->id)
                ->increment('position');
            $banner->position = 1;
            $banner->save();
        } elseif ($request->position === 'after' && $request->after_banner_id) {
            $after = StoryBanner::find($request->after_banner_id);
            $banner->position = $after->position + 1;
            $banner->save();
            StoryBanner::where('id', '<>', $banner->id)
                ->where('position', '>=', $banner->position)
                ->increment('position');
        }
        return response()->json(['success' => true]);
    }
}
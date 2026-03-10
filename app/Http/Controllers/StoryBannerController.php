<?php

namespace App\Http\Controllers;

use App\Http\Resources\StoryBannerResource;
use App\Models\StoryBanner;
use Illuminate\Http\Request;

class StoryBannerController extends Controller
{
    public function index()
    {
        $banners = StoryBanner::latest()->get();
        return StoryBannerResource::collection($banners);
    }
}
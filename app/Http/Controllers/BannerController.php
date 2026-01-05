<?php

namespace App\Http\Controllers;

use App\Http\Resources\BannerResource;
use App\Models\Banner;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    public function index()
    {
        $banner = Banner::latest()->first();
        if (!$banner) {
            return response()->json(null, 204);
        }
        return new BannerResource($banner);
    }
}

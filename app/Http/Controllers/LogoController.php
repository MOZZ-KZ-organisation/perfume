<?php

namespace App\Http\Controllers;

use App\Models\Logo;
use Illuminate\Http\Request;

class LogoController extends Controller
{
    public function show()
    {
        $logo = Logo::latest()->first();
        if (!$logo) {
            return response()->json([
                'image' => null
            ]);
        }
        return response()->json([
            'image' => $logo->image_url
        ]);
    }
}

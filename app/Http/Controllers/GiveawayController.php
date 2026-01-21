<?php

namespace App\Http\Controllers;

use App\Http\Resources\GiveawayDetailsResource;
use App\Http\Resources\GiveawayResource;
use App\Models\Giveaway;
use Illuminate\Http\Request;

class GiveawayController extends Controller
{
    public function index()
    {
        return GiveawayResource::collection(
            Giveaway::where('is_archived', false)
                ->orderByDesc('start_at')->get()
        );
    }

    public function show(Request $request, Giveaway $giveaway)
    {
        $user = auth('sanctum')->user();
        return new GiveawayDetailsResource($giveaway, $user);
    }
}
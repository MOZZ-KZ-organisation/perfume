<?php

namespace App\Http\Controllers;

use App\Http\Resources\BonusHistoryResource;
use App\Http\Resources\BonusResource;
use App\Http\Resources\BonusTransactionResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class BonusController extends Controller
{
    public function history(Request $request)
    {
        $user = $request->user();
        $transactions = $user->bonusTransactions()->latest()->paginate(20);
        return response()->json([
            'data' => new BonusResource($user),
            'history' => BonusHistoryResource::collection($transactions),
        ]);
    }
}

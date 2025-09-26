<?php

namespace App\Http\Controllers;

use App\Http\Resources\BonusTransactionResource;
use Illuminate\Support\Facades\Auth;

class BonusController extends Controller
{
    public function history()
    {
        $transactions = Auth::user()->bonusTransactions()->latest()->get();
        return BonusTransactionResource::collection($transactions);
    }
}

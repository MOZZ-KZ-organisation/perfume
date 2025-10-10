<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAnalyticsController extends Controller
{
    public function index()
    {
        // KPI
        $orders = Order::where('status', '!=', 'cancelled');
        $totalRevenue = $orders->sum('paid_money');
        $totalOrders = $orders->count();
        $averageCheck = $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0;

        // LTV
        $newClients = User::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $repeatClients = User::whereHas('orders', fn($q) => $q->groupBy('user_id')->havingRaw('count(*) > 1'))->count();

        // Бонусы
        $promoBonusGiven = BonusTransaction::where('type', 'promo')->sum('amount');
        $cashBonusGiven = Order::where('status', '!=', 'cancelled')->sum('cashback_earned');
        $bonusGiven = $promoBonusGiven + $cashBonusGiven;
        $bonusSpent = (float) Order::where('status', '!=', 'cancelled')->sum('bonus_used');
        $activeBalance = User::sum(DB::raw('cash_bonus + promo_bonus'));

        // Сегменты клиентов
        $segments = [
            'Новые клиенты' => $newClients,
            'Постоянные клиенты' => $repeatClients,
            'Без заказов' => User::doesntHave('orders')->count(),
        ];

        return view('vendor.voyager.analytics.index', compact(
            'totalRevenue',
            'averageCheck',
            'totalOrders',
            'newClients',
            'repeatClients',
            'bonusGiven',
            'bonusSpent',
            'activeBalance',
            'segments'
        ));
    }
}

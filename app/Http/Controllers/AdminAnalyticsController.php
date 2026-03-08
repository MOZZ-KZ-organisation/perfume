<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\Segment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserToken;

class AdminAnalyticsController extends Controller
{
    public function index()
    {
        // ===== KPI =====
        $orders = Order::where('status', '!=', 'cancelled');
        $totalRevenue = $orders->sum('paid_money');
        $totalOrders = $orders->count();
        $averageCheck = $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0;

        // ===== Клиенты =====
        $newClients = User::whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
        $repeatClients = User::whereHas('orders', function ($q) {
            $q->groupBy('user_id')->havingRaw('count(*) > 1');
        })->count();

        // ===== Бонусы =====
        $promoBonusGiven = BonusTransaction::where('type', 'promo')->sum('amount');
        $cashBonusGiven = Order::where('status', '!=', 'cancelled')->sum('cashback_earned');
        $bonusGiven = $promoBonusGiven + $cashBonusGiven;
        $bonusSpent = (float) Order::where('status', '!=', 'cancelled')->sum('bonus_used');
        $activeBalance = User::sum(DB::raw('cash_bonus + promo_bonus'));

        // ===== Реальные сегменты =====
        $segments = Segment::withCount('users')->get();
        $segmentsData = [];
        foreach ($segments as $segment) {
            $segmentsData[$segment->name] = $segment->users_count;
        }

        return view('vendor.voyager.analytics.index', compact(
            'totalRevenue',
            'averageCheck',
            'totalOrders',
            'newClients',
            'repeatClients',
            'bonusGiven',
            'bonusSpent',
            'activeBalance',
            'segmentsData'
        ));
    }

    public function exportTokens($id)
    {
        $tokens = UserToken::with('user')
            ->where('giveaway_id', $id)->get();
        $filename = "giveaway_tokens_$id.csv";
        $headers = [
            "Content-Type" => "text/csv; charset=UTF-8",
            "Content-Disposition" => "attachment; filename=$filename",
        ];
        $callback = function () use ($tokens) {
            $file = fopen('php://output', 'w');
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($file, [
                'Дата начисления',
                'Код жетона',
                'ФИО клиента',
                'Номер тел. клиента',
                'ID заказа'
            ], ';');
            foreach ($tokens as $token) {
                    fputcsv($file, [
                        $token->created_at->format('Y-m-d'),
                        $token->token_code,
                        optional($token->user)->name,      
                        optional($token->user)->phone,     
                        $token->order_id ?? ''             
                    ], ';');
            }
            fclose($file);
        };
        return response()->stream($callback, 200, $headers);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\BonusTransaction;
use App\Models\Order;
use App\Models\Segment;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\UserToken;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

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
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setCellValue('A1', 'Token ID');
        $sheet->setCellValue('B1', 'Token Code');
        $sheet->setCellValue('C1', 'User ID');
        $sheet->setCellValue('D1', 'User Email');
        $sheet->setCellValue('E1', 'Created At');
        $row = 2;
        foreach ($tokens as $token) {
            $sheet->setCellValue('A'.$row, $token->id);
            $sheet->setCellValue('B'.$row, $token->code);
            $sheet->setCellValue('C'.$row, $token->user_id);
            $sheet->setCellValue('D'.$row, optional($token->user)->email);
            $sheet->setCellValue('E'.$row, $token->created_at);
            $row++;
        }
        $writer = new Xlsx($spreadsheet);
        $filename = "giveaway_tokens_".$id.".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header("Content-Disposition: attachment; filename=\"$filename\"");
        header('Cache-Control: max-age=0');
        $writer->save('php://output');
        exit;
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\MassBonusRequest;
use App\Models\BonusTransaction;
use App\Models\Segment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use TCG\Voyager\Http\Controllers\VoyagerBaseController;

class BTransactionAdminController extends VoyagerBaseController
{
    public function index(Request $request)
    {
        $userId = $request->get('user_id');
        if ($userId) {
            $exists = BonusTransaction::where('user_id', $userId)->exists();
            if (! $exists) {
                return redirect()
                    ->route('voyager.bonus-transactions.index')
                    ->with([
                        'message' => "Для данного пользователя бонусы отсутствуют.",
                        'alert-type' => 'warning',
                    ]);
            }
            $request->merge([
                'filter' => 'user_id',
                'key' => 'user_id',
                'filter_type' => 'equals',
                's' => $userId,
            ]);
        }
        return parent::index($request);
    }

    public function store(Request $request)
    {
        $data = $request->all();
        $days = (int) $request->input('days_valid', 0);
        $data['expire_at'] = $days > 0 ? Carbon::now()->addDays($days) : null;
        $data['user_id'] = $request->input('user_id'); 
        $data['type'] = 'promo';
        $transaction = BonusTransaction::create($data);
        $user = User::find($data['user_id']);
        if ($user) {
            $user->promo_bonus += $transaction->amount;
            $user->promo_bonus_expire_at = $transaction->expire_at;
            $user->save();
        }
        return redirect()
            ->route('voyager.bonus-transactions.index', ['user_id' => $data['user_id']])
            ->with([
                'message'    => 'Бонус успешно начислен',
                'alert-type' => 'success',
            ]);
    }

    public function update(Request $request, $id)
    {
        $transaction = BonusTransaction::findOrFail($id);
        $oldAmount = $transaction->amount;
        $user = User::find($transaction->user_id);
        $days = (int) $request->input('days_valid', 0);
        $transaction->update([
            'amount' => $request->input('amount'),
            'reason' => $request->input('reason'),
            'expire_at' => $days > 0 
                ? Carbon::parse($transaction->created_at)->addDays($days) 
                : null,
        ]);
        if ($user) {
            $difference = $transaction->amount - $oldAmount;
            $user->promo_bonus += $difference;
            $user->promo_bonus_expire_at = $transaction->expire_at;
            $user->save();
        }
        return redirect()
            ->route('voyager.bonus-transactions.index', ['user_id' => $transaction->user_id])
            ->with([
                'message'    => 'Бонус успешно обновлён',
                'alert-type' => 'success',
            ]);
    }

    public function destroy(Request $request, $id = null)
    {
        $ids = $request->input('ids') ?? $id;
        if (!is_array($ids)) {
            $ids = explode(',', $ids);
        }
        $transactions = BonusTransaction::whereIn('id', $ids)->get();
        if ($transactions->isEmpty()) {
            return redirect()->back()->with([
                'message' => 'Транзакция(и) не найдена(ы).',
                'alert-type' => 'error',
            ]);
        }
        foreach ($transactions as $transaction) {
            $user = User::find($transaction->user_id);
            if ($user) {
                $user->promo_bonus -= $transaction->amount;
                if ($user->promo_bonus < 0) {
                    $user->promo_bonus = 0;
                }
                $user->save();
            }
            $transaction->delete();
        }
        $firstUserId = optional($transactions->first())->user_id;
        return redirect()
            ->route('voyager.bonus-transactions.index', ['user_id' => $firstUserId])
            ->with([
                'message'    => 'Выбранные бонусы успешно удалены и списаны со счетов пользователей.',
                'alert-type' => 'success',
            ]);
    }

    public function massStore(MassBonusRequest $request)
    {
        $userIds = collect($request->input('user_ids'))
            ->flatMap(fn($ids) => explode(',', $ids))
            ->filter()
            ->map('trim')
            ->toArray();
        $segmentId = $request->input('segment_id');
        $amount = $request->input('amount');
        $reason = $request->input('reason');
        $expireAt = Carbon::now()->addDays((int) $request->input('days_valid'));
        if ($segmentId) {
            $segment = Segment::with('users')->find($segmentId);
            $users = $segment?->users ?? collect();
        } elseif (in_array('all', $userIds)) {
            $users = User::all();
        } else {
            $users = User::whereIn('id', $userIds)->get();
        }
        foreach ($users as $user) {
            BonusTransaction::create([
                'user_id'   => $user->id,
                'type'      => 'promo',
                'amount'    => $amount,
                'reason'    => $reason,
                'expire_at' => $expireAt,
            ]);
            $user->promo_bonus += $amount;
            $user->promo_bonus_expire_at = $expireAt;
            $user->save();
        }
        return redirect()
            ->route('voyager.bonus-transactions.index')
            ->with([
                'message'    => 'Бонусы успешно начислены.',
                'alert-type' => 'success',
            ]);
    }
}

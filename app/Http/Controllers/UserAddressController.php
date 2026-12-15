<?php

namespace App\Http\Controllers;

use App\Http\Requests\MassPushRequest;
use App\Http\Requests\StoreUserAddressRequest;
use App\Http\Requests\UpdateUserAddressRequest;
use App\Http\Resources\UserAddressResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\CdekZone;
use App\Models\PushNotification;
use App\Models\Segment;
use App\Models\User;
use App\Models\UserAddress;
use App\Services\CdekService;
use Illuminate\Http\Request;

class UserAddressController extends Controller
{
    public function index(Request $request)
    {
        return UserAddressResource::collection($request->user()->addresses);
    }

    public function store(StoreUserAddressRequest $request)
    {
        $data = $request->validated();
        $tariff = CdekService::calculateTariff($data['cdek_city_code']);
        if (!isset($tariff['total_sum'])) {
            return response()->json([
                'message' => 'Failed to calculate CDEK tariff'
            ], 422);
        }
        $zone = CdekZone::detectByCdekSum($tariff['total_sum']);
        $data['cdek_zone_id'] = $zone->id;
        $data['cdek_period_min'] = $tariff['period_min'] ?? null;
        $data['cdek_period_max'] = $tariff['period_max'] ?? null;
        $address = $request->user()->addresses()->create($data);
        return new UserAddressResource($address);
    }

    public function update(UpdateUserAddressRequest $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $data = $request->validated();
        if (isset($data['cdek_city_code'])) {
            $tariff = CdekService::calculateTariff($data['cdek_city_code']);
            if (!isset($tariff['total_sum'])) {
                return response()->json([
                    'message' => 'Failed to calculate CDEK tariff'], 422);
            }
            $zone = CdekZone::detectByCdekSum($tariff['total_sum']);
            $data['cdek_zone_id'] = $zone->id;
            $data['cdek_period_min'] = $tariff['period_min'] ?? null;
            $data['cdek_period_max'] = $tariff['period_max'] ?? null;
        }
        $address->update($data);
        return new UserAddressResource($address);
    }

    public function show(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        return new UserAddressResource($address);
    }

    public function destroy(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $address->delete();
        return response()->noContent();
    }

    private function authorizeAddress(Request $request, UserAddress $address)
    {
        if ($address->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized');
        }
    }

    public function massPush(MassPushRequest $request)
    {
        $rawIds = collect($request->input('user_ids', []))
            ->flatMap(fn($ids) => explode(',', (string) $ids))
            ->map(fn($id) => trim($id))
            ->filter()
            ->values();

        // «Всем»: глобальное уведомление. Его подхватит планировщик (schedule:run, каждую минуту)
        // и отправит всем, у кого есть device_token; оно же показывается в списке уведомлений.
        if ($rawIds->contains('all') && !$request->filled('segment_id')) {
            try {
                PushNotification::create([
                    'title'        => $request->title,
                    'body'         => $request->body,
                    'scheduled_at' => now(),
                    'is_sent'      => false,
                    'is_global'    => true,
                ]);
            } catch (\RuntimeException $e) {
                return back()->with([
                    'message'    => $e->getMessage() . ' (подождите 10 минут или измените текст).',
                    'alert-type' => 'error',
                ]);
            }
            return redirect()
                ->route('voyager.push-notifications.index')
                ->with([
                    'message'    => 'Уведомление для всех поставлено в очередь, уйдёт в течение минуты.',
                    'alert-type' => 'success',
                ]);
        }

        $userIds = collect();
        if ($request->filled('segment_id')) {
            $segment = Segment::with('users:id')->find($request->segment_id);
            if (!$segment || $segment->users->isEmpty()) {
                return back()->with([
                    'message'    => 'В этом сегменте нет пользователей.',
                    'alert-type' => 'warning',
                ]);
            }
            $userIds = $segment->users->pluck('id');
        } elseif ($rawIds->isNotEmpty()) {
            $userIds = $rawIds
                ->map(fn($id) => (int) $id)
                ->filter(fn($id) => $id > 0)
                ->unique()
                ->values();
        }

        if ($userIds->isEmpty()) {
            return back()->with([
                'message'    => 'Нет получателей!',
                'alert-type' => 'error',
            ]);
        }

        try {
            $notification = PushNotification::create([
                'title'        => $request->title,
                'body'         => $request->body,
                'scheduled_at' => now(),
                'is_sent'      => true,
                'is_global'    => false,
            ]);
        } catch (\RuntimeException $e) {
            return back()->with([
                'message'    => $e->getMessage() . ' (подождите 10 минут или измените текст).',
                'alert-type' => 'error',
            ]);
        }
        $notification->users()->attach($userIds);
        dispatch(new SendPushNotificationJob(
            $notification,
            $userIds->toArray()
        ));
        return redirect()
            ->route('voyager.push-notifications.index')
            ->with([
                'message'    => 'Уведомление успешно отправлено.',
                'alert-type' => 'success',
            ]);
    }
}
<?php

namespace App\Http\Controllers;

use App\Http\Requests\MassPushRequest;
use App\Http\Requests\StoreUserAddressRequest;
use App\Http\Requests\UpdateUserAddressRequest;
use App\Http\Resources\UserAddressResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use App\Models\Segment;
use App\Models\UserAddress;
use App\Services\ExlineService;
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
        $region = ExlineService::getRegionById($data['exline_region_id']);
        if (!$region || empty($region['zone'])) {
            return response()->json([
                'message' => 'Failed to detect delivery zone'
            ], 422);
        }
        $data['exline_zone'] = $region['zone'];
        $address = $request->user()->addresses()->create($data);
        return new UserAddressResource($address);
    }

    public function show(Request $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        return new UserAddressResource($address);
    }

    public function update(UpdateUserAddressRequest $request, UserAddress $address)
    {
        $this->authorizeAddress($request, $address);
        $data = $request->validated();
        if (isset($data['exline_region_id'])) {
            $region = ExlineService::getRegionById($data['exline_region_id']);
            if (!$region || empty($region['zone'])) {
                return response()->json([
                    'message' => 'Failed to detect delivery zone'
                ], 422);
            }
            $data['exline_zone'] = $region['zone'];
        }
        $address->update($data);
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
        }
        elseif ($request->filled('user_ids')) {
            $userIds = collect($request->input('user_ids'))
                ->flatMap(fn($ids) => explode(',', $ids))
                ->filter()
                ->map('trim');
        }
        $notification = PushNotification::create([
            'title'        => $request->title,
            'body'         => $request->body,
            'scheduled_at' => now(),
            'is_sent'      => true,
        ]);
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

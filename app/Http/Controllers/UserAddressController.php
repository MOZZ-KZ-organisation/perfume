<?php

namespace App\Http\Controllers;

use App\Http\Requests\MassPushRequest;
use App\Http\Requests\StoreUserAddressRequest;
use App\Http\Resources\UserAddressResource;
use App\Jobs\SendPushNotificationJob;
use App\Models\PushNotification;
use App\Models\UserAddress;
use Illuminate\Http\Request;

class UserAddressController extends Controller
{
    public function index(Request $request)
    {
        return UserAddressResource::collection($request->user()->addresses);
    }

    public function store(StoreUserAddressRequest $request)
    {
        $address = $request->user()->addresses()->create($request->validated());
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
        $userIds = collect($request->input('user_ids'))
            ->flatMap(fn($ids) => explode(',', $ids))
            ->filter()
            ->map('trim')
            ->toArray();
        $notification = PushNotification::create([
            'title'        => $request->title,
            'body'         => $request->body,
            'scheduled_at' => now(),
            'is_sent'      => true,
        ]);
        dispatch(new SendPushNotificationJob(
            $notification,
            $userIds
        ));
        return redirect()
            ->route('voyager.push-notifications.index')
            ->with([
                'message'    => 'Уведомление успешно отправлено.',
                'alert-type' => 'success',
            ]);
    }
}

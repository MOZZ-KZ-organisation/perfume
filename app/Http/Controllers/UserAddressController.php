<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserAddressRequest;
use App\Http\Resources\UserAddressResource;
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
}

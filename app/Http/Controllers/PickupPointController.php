<?php

namespace App\Http\Controllers;

use App\Http\Resources\PickupPointResource;
use App\Models\PickupPoint;
use Illuminate\Http\Request;

class PickupPointController extends Controller
{
    public function index()
    {
        $pickupPoints = PickupPoint::all();
        return PickupPointResource::collection($pickupPoints);
    }
}

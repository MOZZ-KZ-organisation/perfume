<?php

namespace App\Http\Controllers;

use App\Http\Requests\FavoriteToggleRequest;
use App\Http\Resources\ProductResource;
use App\Models\Favorite;
use Illuminate\Http\Request;

class FavoriteController extends Controller
{
    public function toggle(FavoriteToggleRequest $request)
    {
        $user = $request->user();
        $productId = $request->product_id;
        $existing = Favorite::where('user_id', $user->id)
            ->where('product_id', $productId)
            ->first();
        if ($existing) {
            $existing->delete();
            return response()->json([
                'product_id' => $productId,
                'is_favorite' => false
            ]);
        }
        $favorite = Favorite::create([
            'user_id' => $user->id,
            'product_id' => $productId,
        ]);
        return response()->json([
            'product_id' => $productId,
            'is_favorite' => true
        ]);
    }

    public function index()
    {
        $products = auth()->user()
            ->favorites()
            ->with('product')
            ->get()
            ->pluck('product');
        return ProductResource::collection($products);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\CartStoreRequest;
use App\Http\Requests\CartUpdateRequest;
use App\Http\Resources\CartItemResource;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function index()
    {
        $items = CartItem::with('product')
            ->where('user_id', auth()->id())->get();
        $total = $items->sum(fn($item) => $item->product->discounted_price * $item->quantity);
        return response()->json([
            'items' => CartItemResource::collection($items),
            'total' => $total,
        ]);
    }

    public function store(CartStoreRequest $request)
    {
        $product = Product::findOrFail($request->product_id);
        if (!$product->is_available) {
            return response()->json([
                'message' => 'Товара нет в наличии'
            ], 422);
        }
        $item = CartItem::firstOrCreate(
            [
                'user_id' => auth()->id(),
                'product_id' => $request->product_id,
            ],
            ['quantity' => 0]
        );
        $item->increment('quantity', $request->quantity);
        return new CartItemResource($item->load('product'));
    }

    public function update(CartUpdateRequest $request, $id)
    {
        $item = CartItem::where('user_id', auth()->id())->findOrFail($id);
        $item->update(['quantity' => $request->quantity]);
        return new CartItemResource($item->load('product'));
    }

    public function destroy($id)
    {
        $item = CartItem::where('user_id', auth()->id())->findOrFail($id);
        $item->delete();
        return response()->json(['message' => 'Товар удалён из корзины']);
    }
}

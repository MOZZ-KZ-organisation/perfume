<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ViewedProduct;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
       if ($request->has('collection_id')) {
            $collection = Collection::findOrFail($request->get('collection_id'));
            return ProductResource::collection(
                $collection->products()->paginate(10)
            );
        }
        return ProductResource::collection(
            Product::paginate(10)
        );
    }

    public function show(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        ViewedProduct::firstOrCreate([
            'user_id' => $request->user()->id,
            'product_id' => $product->id,
        ]);
        return new ProductResource($product);
    }

    public function pickedForYou()
    {
        $products = Product::where('is_new', true)
            ->orderByDesc('id')
            ->limit(10)
            ->get();
        return ProductResource::collection($products);
    }

    public function viewed(Request $request)
    {
        $userId = $request->user()->id;
        $viewed = ViewedProduct::where('user_id', $userId)
            ->orderByDesc('id')
            ->limit(10)
            ->pluck('product_id');
        $products = Product::whereIn('id', $viewed)->get();
        return ProductResource::collection($products);
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Collection;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ViewedProduct;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $query = Product::with('images')->orderBy('position');
        if ($request->has('collection_id')) {
            $collection = Collection::findOrFail($request->get('collection_id'));
            $query = $collection->products();
        }
        if ($request->filled('search')) {
            $s = $request->get('search');
            $query->where('name', 'like', "%$s%");
        }
        if ($request->filled('gender')) {
            $query->whereIn('gender', [$request->gender, 'unisex']);
        }
        return ProductResource::collection(
            $query->paginate(10)
        );
    }

    public function show(Request $request, $id)
    {
        $product = Product::with('images')->findOrFail($id);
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

    public function move(Request $request, Product $product)
    {
        $request->validate([
            'after_product_id' => 'nullable|exists:products,id',
            'position' => 'nullable|in:first,after',
        ]);
        if ($request->position === 'first') {
            Product::where('id', '<>', $product->id)->increment('position');
            $product->position = 1;
            $product->save();
        } elseif ($request->position === 'after' && $request->after_product_id) {
            $afterProduct = Product::find($request->after_product_id);
            $product->position = $afterProduct->position + 1;
            $product->save();
            Product::where('id', '<>', $product->id)
                ->where('position', '>=', $product->position)
                ->increment('position');
        }
        return response()->json(['success' => true]);
    }

    public function moveImage(Request $request, ProductImage $image)
    {
        $direction = $request->input('direction');
        if (!in_array($direction, ['left', 'right'])) {
            return response()->json(['success' => false, 'message' => 'Invalid direction']);
        }
        $currentPos = $image->position;
        $productId = $image->product_id;
        if ($direction === 'left') {
            $swap = ProductImage::where('product_id', $productId)
                ->where('position', '<', $currentPos)
                ->orderBy('position', 'desc')
                ->first();
        } else {
            $swap = ProductImage::where('product_id', $productId)
                ->where('position', '>', $currentPos)
                ->orderBy('position', 'asc')
                ->first();
        }
        if ($swap) {
            $swapPos = $swap->position;
            $swap->update(['position' => $currentPos]);
            $image->update(['position' => $swapPos]);
        }
        return response()->json(['success' => true]);
    }
}

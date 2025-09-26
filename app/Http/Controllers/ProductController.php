<?php

namespace App\Http\Controllers;

use App\Http\Resources\ProductResource;
use App\Models\Collection;
use App\Models\Product;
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

    public function show($id)
    {
        $product = Product::findOrFail($id);
        return new ProductResource($product);
    }
}

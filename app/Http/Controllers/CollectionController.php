<?php

namespace App\Http\Controllers;

use App\Http\Resources\CollectionResource;
use App\Models\Collection;
use Illuminate\Http\Request;

class CollectionController extends Controller
{
    public function index()
    {
        return CollectionResource::collection(
            Collection::ordered()->get()
        );
    }

    public function move(Request $request, Collection $collection)
    {
        $request->validate([
            'after_collection_id' => 'nullable|exists:collections,id',
            'position' => 'nullable|in:first,after',
        ]);
        if ($request->position === 'first') {
            Collection::where('id', '<>', $collection->id)->increment('position');
            $collection->position = 1;
            $collection->save();
        } elseif ($request->position === 'after' && $request->after_collection_id) {
            $afterCollection = Collection::find($request->after_collection_id);
            $collection->position = $afterCollection->position + 1;
            $collection->save();
            Collection::where('id', '<>', $collection->id)
                ->where('position', '>=', $collection->position)
                ->increment('position');
        }
        return response()->json(['success' => true]);
    }
}

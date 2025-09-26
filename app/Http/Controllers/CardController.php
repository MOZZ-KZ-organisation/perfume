<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCardRequest;
use App\Http\Resources\CardResource;
use Illuminate\Http\Request;

class CardController extends Controller
{
    public function index(Request $request)
    {
        $cards = $request->user()->cards;
        return CardResource::collection($cards);
    }

    public function show(Request $request, $id)
    {
        $card = $request->user()->cards()->findOrFail($id);
        return new CardResource($card);
    }

    public function store(StoreCardRequest $request)
    {
        $data = $request->validated();
        if (!empty($data['is_default'])) {
            $request->user()->cards()->update(['is_default' => false]);
        }
        $card = $request->user()->cards()->create($data);
        return new CardResource($card);
    }

    public function destroy(Request $request, $id)
    {
        $card = $request->user()->cards()->findOrFail($id);
        $card->delete();
        return response()->json([
            'message' => 'Карта успешно удалена',
        ]);
    }
}

<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class GiveawayDetailsResource extends JsonResource
{
    protected ?User $user;
    public function __construct($resource, ?User $user = null)
    {
        parent::__construct($resource);
        $this->user = $user;
    }

    public function toArray(Request $request): array
    {
        $myTokens = null;
        if ($this->user) {
            $myTokens = $this->tokens()
                ->where('user_id', $this->user->id)->get()
                ->map(fn ($token) => [
                    'code'       => $token->token_code,
                    // 'created_at' => $token->created_at->format('d.m.Y H:i'),
                ]);
        }
        return [
            'id'          => $this->id,
            'title'       => $this->title,
            'description' => $this->description,
            'photo'       => url(Storage::url($this->photo)),
            'start_at'    => $this->start_at->format('d.m.Y'),
            'end_at'      => $this->end_at->format('d.m.Y'),
            'my_tokens'   => $myTokens,
            'my_tokens_count' => $myTokens?->count() ?? 0,
        ];
    }
}
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray($request)
    {
        $path = $this->file_path;
        if (is_string($path) && str_starts_with($path, '[')) {
            $json = json_decode($path, true);
            $path = $json[0]['download_link'] ?? null;
        }
        return [
            'title' => $this->title,
            'url'   => $path ? asset('storage/' . $path) : null,
        ];
    }
}
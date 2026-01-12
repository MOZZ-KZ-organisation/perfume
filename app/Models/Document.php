<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Document extends Model
{
    protected $fillable = [
        'key',
        'title',
        'file_path',
    ];

    public function getUrlAttribute(): string
    {
        return asset('storage/' . $this->file_path);
    }

    protected static function booted()
    {
        static::deleting(function (Document $document) {
            if ($document->file_path && Storage::disk('public')->exists($document->file_path)) {
                Storage::disk('public')->delete($document->file_path);
            }
        });
        static::updating(function (Document $document) {
            if ($document->isDirty('file_path')) {
                $original = $document->getOriginal('file_path');
                if ($original && Storage::disk('public')->exists($original)) {
                    Storage::disk('public')->delete($original);
                }
            }
        });
    }
}
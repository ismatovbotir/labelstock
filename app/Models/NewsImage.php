<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** The picture for one [[image:key]] placeholder of a news post (same file in every language). */
class NewsImage extends Model
{
    protected $fillable = ['key', 'path'];

    protected static function booted(): void
    {
        static::deleted(fn (NewsImage $image) => Storage::disk('public')->delete($image->path));
    }

    public function news(): BelongsTo
    {
        return $this->belongsTo(News::class);
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

/** A picture in the site gallery; the super admin assigns it to items of sale-mode categories. */
class GalleryImage extends Model
{
    protected $fillable = ['path', 'title', 'category_id'];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function listings(): BelongsToMany
    {
        return $this->belongsToMany(Listing::class)->withPivot('position');
    }

    public function url(): string
    {
        return Storage::disk('public')->url($this->path);
    }

    protected static function booted(): void
    {
        static::deleted(fn (GalleryImage $image) => Storage::disk('public')->delete($image->path));
    }
}

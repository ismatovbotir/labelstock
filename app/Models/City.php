<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A city or town of a region. */
class City extends Model
{
    use HasTranslations;

    public $timestamps = false;

    protected $fillable = ['region_id', 'name', 'is_center', 'sort'];

    protected array $translatable = ['name'];

    protected function casts(): array
    {
        return ['is_center' => 'boolean'];
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }
}

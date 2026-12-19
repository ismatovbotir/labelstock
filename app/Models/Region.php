<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A region of a country (Uzbekistan: 12 viloyats, Karakalpakstan and Tashkent city). */
class Region extends Model
{
    use HasTranslations;

    public $timestamps = false;

    protected $fillable = ['country_id', 'code', 'name', 'sort'];

    protected array $translatable = ['name'];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    /** The centre first, then by name. */
    public function cities(): HasMany
    {
        return $this->hasMany(City::class)->orderByDesc('is_center')->orderBy('sort')->orderBy('name');
    }
}

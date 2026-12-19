<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A country sellers can be in (seeded: Uzbekistan). Name in uz, other languages in name_i18n. */
class Country extends Model
{
    use HasTranslations;

    public $timestamps = false;

    protected $fillable = ['code', 'name', 'sort'];

    protected array $translatable = ['name'];

    public function regions(): HasMany
    {
        return $this->hasMany(Region::class)->orderBy('sort')->orderBy('name');
    }

    /** The default country for new companies: Uzbekistan when seeded, else the first one. */
    public static function default(): ?self
    {
        return static::where('code', 'UZ')->first() ?? static::orderBy('sort')->first();
    }
}

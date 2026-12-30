<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** A page opened by a person (App\Support\Visits). Kept 400 days. */
class PageView extends Model
{
    use MassPrunable;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(400));
    }
}

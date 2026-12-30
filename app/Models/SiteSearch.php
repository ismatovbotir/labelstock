<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/** Words typed into the catalog search and how many results they gave (App\Support\Visits). Kept 400 days. */
class SiteSearch extends Model
{
    use MassPrunable;


    protected $guarded = ['id'];

    public function prunable(): Builder
    {
        return static::where('created_at', '<', now()->subDays(400));
    }
}

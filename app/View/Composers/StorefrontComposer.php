<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Support\StorefrontStats;
use Illuminate\View\View;

/** Category menu and live-listing count for the storefront header. */
final class StorefrontComposer
{
    public function __construct(private readonly StorefrontStats $stats) {}

    public function compose(View $view): void
    {
        $menu = $this->stats->menu();
        $view->with('navCategories', $menu);
        $view->with('liveCount', (int) $menu->sum('count'));
    }
}

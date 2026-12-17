<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use Illuminate\Http\RedirectResponse;

/** A banner click: counted, then sent to the banner's target (a live banner only). */
class BannerController extends Controller
{
    public function __invoke(Banner $banner): RedirectResponse
    {
        $target = $banner->target();
        abort_if($target === null || $banner->state() !== 'live', 404);
        $banner->newQuery()->whereKey($banner->id)->increment('clicks');

        return redirect()->away($target);
    }
}

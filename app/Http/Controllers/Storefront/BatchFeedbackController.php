<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\BoxLabels;
use App\Support\Seo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Where the QR code on a box label leads (/batch/{ulid}?box=N). A live batch: its page with the feedback form open.
 * Not live (in review, ended, sold, hidden): a small page with the batch name and the same form, since the box is
 * already with the buyer.
 */
class BatchFeedbackController extends Controller
{
    public function __invoke(Request $request, string $ulid): View|RedirectResponse
    {
        abort_unless(preg_match('/^[0-9A-Za-z]{26}$/', $ulid), 404);
        $listing = Listing::where('ulid', strtoupper($ulid))->firstOrFail();
        $box = max(0, (int) $request->query('box')) ?: null;
        if (Listing::visibleOnStorefront()->whereKey($listing->id)->exists()) {
            return redirect()->to(lroute('listings.show', $listing->slug).'?feedback=1'.($box ? '&box='.$box : ''));
        }

        $listing->loadMissing('seller');

        return view('storefront.batch-feedback', [
            'listing' => $listing,
            'box' => $box,
            'number' => BoxLabels::batchNumber($listing),
            'seo' => Seo::private($listing->t('name'), __('Leave feedback about this batch'), url()->current()),
        ]);
    }
}

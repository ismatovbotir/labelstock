<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Services\QuickOffer;
use App\Support\BoxLabels;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Quick sell box labels (2026-12-18): the private offer link is the key (no password). One PDF with a 58 × 40 mm label for
 * every box of every roll-goods item of the offer (drawn in the browser); boxes[<listing id>] = how many boxes (0 skips the item).
 */
class OfferBoxLabelsController extends Controller
{
    public function __invoke(Request $request, string $token): Response
    {
        $seller = QuickOffer::find($token);
        abort_unless($seller && $seller->status !== 'blocked', 404);

        $data = $request->validate([
            'boxes' => ['nullable', 'array'],
            'boxes.*' => ['nullable', 'integer', 'min:0', 'max:'.BoxLabels::MAX],
            'mode' => ['nullable', 'in:print,download'],
        ]);

        $jobs = self::listings($seller->id)->map(function (Listing $l) use ($data) {
            $wanted = $data['boxes'][$l->id] ?? null;

            return [$l, $wanted === null ? (BoxLabels::boxCount($l) ?? 1) : (int) $wanted, 1, BoxLabels::boxCount($l)];
        })->filter(fn ($job) => $job[1] > 0)->values()->all();
        abort_if($jobs === [], 404);

        // The browser draws the labels: Print opens the print dialog, Download saves the PDF.
        return BoxLabels::page(BoxLabels::labels($jobs), $data['mode'] ?? 'print', __('Box labels'), 'box-labels.pdf');
    }

    /** The offer's roll-goods items (labels, paper, ribbons), oldest first. */
    public static function listings(int $sellerId): \Illuminate\Support\Collection
    {
        return Listing::where('seller_id', $sellerId)->with('category', 'values.attribute')->oldest('id')->get()
            ->filter(fn (Listing $l) => BoxLabels::applies($l))->values();
    }
}

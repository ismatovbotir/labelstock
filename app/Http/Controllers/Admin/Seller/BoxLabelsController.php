<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Seller;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\BoxLabels;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The seller prints 58 × 40 mm labels for the boxes of their own roll-goods batch (any status). */
class BoxLabelsController extends Controller
{
    public function __invoke(Request $request, Listing $listing): Response
    {
        \Illuminate\Support\Facades\Gate::authorize('updateStock', $listing);
        abort_unless(BoxLabels::applies($listing), 404);

        $data = $request->validate([
            'boxes' => ['nullable', 'integer', 'min:1', 'max:'.BoxLabels::MAX],
            'from' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'mode' => ['nullable', 'in:print,download,inline'],
        ]);
        // Print: a page that shows the PDF and opens the browser's print dialog at once.
        if (($data['mode'] ?? null) === 'print') {
            $src = route('admin.listings.box-labels', [$listing, 'boxes' => $data['boxes'] ?? null, 'from' => $data['from'] ?? null, 'mode' => 'inline']);

            return response()->view('pdf.box-labels-print', ['src' => $src, 'title' => __('Box labels').' № '.BoxLabels::batchNumber($listing)]);
        }
        $count = (int) ($data['boxes'] ?? BoxLabels::boxCount($listing) ?? 1);
        $from = (int) ($data['from'] ?? 1);
        $total = max(BoxLabels::boxCount($listing) ?? 0, $from + $count - 1);

        return response(BoxLabels::pdf($listing, $count, $from, $total), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => (($data['mode'] ?? null) === 'download' ? 'attachment' : 'inline')
                .'; filename="box-labels-'.BoxLabels::batchNumber($listing).'.pdf"',
        ]);
    }
}

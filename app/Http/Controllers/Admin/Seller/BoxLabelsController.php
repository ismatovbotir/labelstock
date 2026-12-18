<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Seller;

use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Support\BoxLabels;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** The seller prints 58 × 40 mm labels for the boxes of their own roll-goods batch (any status), drawn in the browser. */
class BoxLabelsController extends Controller
{
    public function __invoke(Request $request, Listing $listing): Response
    {
        \Illuminate\Support\Facades\Gate::authorize('updateStock', $listing);
        abort_unless(BoxLabels::applies($listing), 404);

        $data = $request->validate([
            'boxes' => ['nullable', 'integer', 'min:1', 'max:'.BoxLabels::MAX],
            'from' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'mode' => ['nullable', 'in:print,download'],
        ]);
        $count = (int) ($data['boxes'] ?? BoxLabels::boxCount($listing) ?? 1);
        $from = (int) ($data['from'] ?? 1);
        $total = max(BoxLabels::boxCount($listing) ?? 0, $from + $count - 1);
        $number = BoxLabels::batchNumber($listing);

        // The browser draws the labels: Print opens the print dialog, Download saves the PDF.
        return BoxLabels::page(BoxLabels::labels([[$listing, $count, $from, $total]]), $data['mode'] ?? 'print',
            __('Box labels').' · '.$number, 'box-labels-'.$number.'.pdf');
    }
}

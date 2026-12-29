<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;

/**
 * Box labels (2026-12-18): a 58 × 40 mm label for every box of a roll-goods batch (labels, thermal paper, ribbons), so
 * the seller can mark the boxes in their Stock: batch name and number, box N of M, what one box holds, a QR code
 * (batch page + feedback form for that box: /batch/{ulid}?box=N) and the print date.
 * The server only gives the data (labels()); the browser draws the labels, prints them and makes the PDF
 * (view box-labels, public/js/box-labels.js with jsPDF and qrcode-generator), so the hosting does no PDF work.
 */
final class BoxLabels
{
    public const WIDTH_MM = 58;

    public const HEIGHT_MM = 40;

    /** Most boxes in one PDF. */
    public const MAX = 500;

    /** Only roll goods: the categories whose units include rolls. */
    public static function applies(Listing $listing): bool
    {
        return SellTerms::applies($listing->category, $listing->formValues());
    }

    /** Number of boxes worked out from the quantity and the packing, or null when the packing is missing. */
    public static function boxCount(Listing $listing): ?int
    {
        if (in_array($listing->unit, ['boxes', 'cases'], true)) {
            return max(1, (int) $listing->quantity);
        }
        $perBox = Packing::of($listing->loadMissing('values.attribute'))->ratio('boxes', $listing->unit, true);

        return $perBox ? max(1, (int) ceil($listing->quantity / $perBox)) : null;
    }

    /** What one box holds, e.g. "12 rolls × 1 000 labels", or null when the packing is missing. */
    public static function perBox(Listing $listing): ?string
    {
        $packing = Packing::of($listing->loadMissing('values.attribute'));
        $n = fn (int $v) => number_format($v, 0, '.', ' ');
        if ($packing->rollsPerBox) {
            $units = Units::for($listing->category, $listing->formValues());
            $piece = collect($units)->first(fn ($u) => in_array($u, Packing::PIECES, true));

            return $n($packing->rollsPerBox).' '.__(Units::wound($units) ?? 'rolls')
                .($packing->perRoll && $piece ? ' × '.$n($packing->perRoll).' '.__($piece) : '');
        }

        return $packing->perBox ? $n($packing->perBox).' '.__('pcs') : null;
    }

    /**
     * What the last box holds when it isn't full (50 rolls at 12 a box: box 5 holds 2 rolls), or null when it is full or
     * the packing is missing. Only meaningful when the labels count the boxes worked out from the packing.
     */
    public static function lastBox(Listing $listing): ?string
    {
        if (in_array($listing->unit, ['boxes', 'cases'], true)) {
            return null;
        }
        $packing = Packing::of($listing->loadMissing('values.attribute'));
        $perBox = $packing->ratio('boxes', $listing->unit, true);
        $count = self::boxCount($listing);
        if (! $perBox || ! $count) {
            return null;
        }
        $rest = (int) round($listing->quantity - ($count - 1) * $perBox);
        if ($rest <= 0 || $rest >= $perBox) {
            return null;
        }
        $n = fn (int|float $v) => number_format($v, 0, '.', ' ');
        if (in_array($listing->unit, ['rolls', 'stacks'], true) && $packing->perRoll) {
            $units = Units::for($listing->category, $listing->formValues());
            $piece = collect($units)->first(fn ($u) => in_array($u, Packing::PIECES, true));

            return $n($rest).' '.__($listing->unit).($piece ? ' × '.$n($packing->perRoll).' '.__($piece) : '');
        }

        return $n($rest).' '.__($listing->unit);
    }

    /** Batch number: the batch's ULID (26 characters, upper case). */
    public static function batchNumber(Listing $listing): string
    {
        return strtoupper((string) $listing->ulid);
    }

    /**
     * The labels to draw, in order: boxes $from … $from + $count − 1 of $total for each job, at most MAX in all.
     *
     * @param  list<array{0: Listing, 1: int, 2?: int, 3?: ?int}>  $jobs  [batch, boxes, from box, total boxes]
     * @return list<array{name: string, number: string, box: int, total: int, perBox: ?string, part: bool, url: string}>
     */
    public static function labels(array $jobs): array
    {
        $labels = [];
        $room = self::MAX;
        foreach ($jobs as $job) {
            [$listing, $count] = $job;
            $from = max(1, (int) ($job[2] ?? 1));
            $count = max(0, min($room, $count));
            if ($count === 0) {
                continue;
            }
            $room -= $count;
            $total = max((int) ($job[3] ?? 0), $from + $count - 1);
            $listing->loadMissing('category');
            // The last box may hold less than a full one; only known when the boxes are the worked-out ones.
            $last = $total === self::boxCount($listing) ? self::lastBox($listing) : null;
            $perBox = self::perBox($listing);
            $number = self::batchNumber($listing);
            foreach (range($from, $from + $count - 1) as $box) {
                $part = $box === $total && $last !== null;
                $labels[] = [
                    'name' => (string) $listing->t('name'),
                    'number' => $number,
                    'box' => $box,
                    'total' => $total,
                    'perBox' => $part ? $last : $perBox,
                    'part' => $part,
                    // Each box's QR code opens the batch with the feedback form, knowing which box it was.
                    'url' => route('batch.feedback', ['ulid' => $number, 'box' => $box]),
                ];
            }
        }

        return $labels;
    }

    /** The page that draws the labels in the browser and prints them or saves the PDF. */
    public static function page(array $labels, string $mode, string $title, string $file): \Illuminate\Http\Response
    {
        return response()->view('box-labels', [
            'labels' => $labels,
            'mode' => $mode === 'download' ? 'download' : 'print',
            'title' => $title,
            'file' => $file,
            'date' => now()->format('d.m.Y'),
            'text' => ['batch' => __('Batch'), 'box' => __('Box'), 'inBox' => __('In a box'), 'inThisBox' => __('In this box')],
        ])->header('X-Robots-Tag', 'noindex');
    }
}

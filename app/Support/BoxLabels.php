<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Dompdf\Dompdf;
use Dompdf\Options;

/**
 * Box labels (2026-12-18): a 58 × 40 mm label for every box of a roll-goods batch (labels, thermal paper, ribbons), so
 * the seller can mark the boxes in their Stock: batch name and number, box N of M, what one box holds, a QR code
 * (batch page + feedback form for that box: /batch/{ulid}?box=N) and the print date. One PDF page per label.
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
            $piece = collect(Units::for($listing->category, $listing->formValues()))->first(fn ($u) => in_array($u, Packing::PIECES, true));

            return $n($packing->rollsPerBox).' '.__('rolls')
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
        if ($listing->unit === 'rolls' && $packing->perRoll) {
            $piece = collect(Units::for($listing->category, $listing->formValues()))->first(fn ($u) => in_array($u, Packing::PIECES, true));

            return $n($rest).' '.__('rolls').($piece ? ' × '.$n($packing->perRoll).' '.__($piece) : '');
        }

        return $n($rest).' '.__($listing->unit);
    }

    /** Batch number: the batch's ULID (26 characters, upper case). */
    public static function batchNumber(Listing $listing): string
    {
        return strtoupper((string) $listing->ulid);
    }

    /**
     * The PDF: boxes $from … $from + $count − 1 of $total. Chinese has no font in the PDF, so it prints in English.
     */
    public static function pdf(Listing $listing, int $count, int $from = 1, ?int $total = null): string
    {
        return self::pdfMany([[$listing, $count, $from, $total]]);
    }

    /**
     * Several batches in one PDF (quick sell: every item of the offer), in the given order.
     *
     * @param  list<array{0: Listing, 1: int, 2?: int, 3?: ?int}>  $jobs  [batch, boxes, from box, total boxes]
     */
    public static function pdfMany(array $jobs): string
    {
        $locale = app()->getLocale() === 'zh' ? 'en' : app()->getLocale();
        $previous = app()->getLocale();
        app()->setLocale($locale);
        try {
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
                $listing->loadMissing('seller', 'category');
                // The last box may hold less than a full one; only known when the boxes are the worked-out ones.
                $last = $total === self::boxCount($listing) ? self::lastBox($listing) : null;
                $common = [
                    'name' => $listing->t('name', $locale),
                    'number' => self::batchNumber($listing),
                    'perBox' => self::perBox($listing),
                    'total' => $total,
                ];
                foreach (range($from, $from + $count - 1) as $box) {
                    // Each box's QR code opens the batch with the feedback form, knowing which box it was.
                    $labels[] = ($box === $total && $last ? ['perBox' => $last, 'part' => true] : []) + $common + ['box' => $box, 'part' => false, 'qr' => self::qr(route('batch.feedback', ['ulid' => self::batchNumber($listing), 'box' => $box]))];
                }
            }
            $html = view('pdf.box-labels', ['labels' => $labels, 'date' => now()->format('d.m.Y')])->render();
        } finally {
            app()->setLocale($previous);
        }

        $options = new Options;
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $pdf = new Dompdf($options);
        $pt = fn (float $mm) => $mm * 72 / 25.4;
        $pdf->setPaper([0, 0, $pt(self::WIDTH_MM), $pt(self::HEIGHT_MM)]);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->render();

        return (string) $pdf->output();
    }

    /** QR code as an SVG data URI (dompdf draws SVG images). */
    private static function qr(string $data): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(240, 0), new SvgImageBackEnd)))->writeString($data);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

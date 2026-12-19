<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Listing;
use Illuminate\Support\Facades\File;
use TCPDF;

/**
 * Box labels as a PDF made on the server (2026-12-19), for the Telegram bot: one 58 × 40 mm page per box of a batch with
 * the same content as the browser version (BoxLabels::labels()): batch name, batch № (ULID on two lines), box N / M, what
 * the box holds (the last box: what it really holds), a QR code to the batch's feedback page and the date.
 * TCPDF, no system fonts: DejaVu Sans for Latin and Cyrillic, the standard CJK font for Chinese.
 * The file is temporary: SendBoxLabelsPdf sends it to Telegram, keeps Telegram's file_id and deletes it.
 */
final class BoxLabelsPdf
{
    /** The labels of a whole batch: its worked-out box count (1 without packing), at most BoxLabels::MAX. */
    public static function labels(Listing $listing): array
    {
        return BoxLabels::labels([[$listing, min(BoxLabels::MAX, BoxLabels::boxCount($listing) ?? 1)]]);
    }

    /** What the PDF shows in the current language, so a PDF already in Telegram is sent again only while it is still right. */
    public static function key(Listing $listing): string
    {
        return sha1(json_encode([app()->getLocale(), self::labels($listing)]));
    }

    /** Where the temporary file goes. */
    public static function path(Listing $listing, string $locale): string
    {
        return storage_path('app/private/box-labels/'.strtolower((string) $listing->ulid).'-'.$locale.'.pdf');
    }

    /** Build the PDF of a batch in the current language and write it to $path. */
    public static function write(Listing $listing, string $path): void
    {
        $labels = self::labels($listing);
        $cjk = app()->getLocale() === 'zh' || collect($labels)->contains(fn ($l) => preg_match('/\p{Han}/u', $l['name'].$l['perBox']));
        $text = ['batch' => __('Batch'), 'box' => __('Box'), 'inBox' => __('In a box'), 'inThisBox' => __('In this box')];
        $date = now()->format('d.m.Y');

        $pdf = new TCPDF('L', 'mm', [BoxLabels::WIDTH_MM, BoxLabels::HEIGHT_MM], true, 'UTF-8', false);
        $pdf->SetCreator('LabelStock');
        $pdf->SetTitle(__('Box labels').' · '.($labels[0]['name'] ?? ''));
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(0, 0, 0);
        $pdf->SetAutoPageBreak(false, 0);
        $pdf->setCellPaddings(0, 0, 0, 0);
        $pdf->setFontSubsetting(true);

        $w = BoxLabels::WIDTH_MM;
        $pad = 2.2;
        $qr = 15.5;
        foreach ($labels as $l) {
            $pdf->AddPage('L', [$w, BoxLabels::HEIGHT_MM]);
            $pdf->SetTextColor(21, 24, 27);

            // Name: up to two lines across the label.
            // Two lines at most: the biggest type that fits (TCPDF doesn't shrink HTML by itself).
            foreach ([7.6, 7, 6.4, 5.8, 5.2, 4.6] as $size) {
                $pdf->startTransaction();
                $pdf->SetFont('dejavusans', 'B', $size);
                $pdf->writeHTMLCell($w - 2 * $pad, 0, $pad, $pad - 0.4, self::runs($l['name'], $cjk), 0, 1, false, true, 'L', true);
                if ($pdf->GetY() <= 9 || $size === 4.6) {
                    $pdf->commitTransaction();
                    break;
                }
                $pdf->rollbackTransaction(true);
            }
            $pdf->SetDrawColor(21, 24, 27);
            $pdf->SetLineWidth(0.25);
            $pdf->Line($pad, 9.3, $w - $pad, 9.3);

            // Left: batch №, box N / M, what the box holds. Right: the QR code.
            $left = $w - 2 * $pad - $qr - 1.5;
            $pdf->SetTextColor(110, 114, 118);
            $pdf->SetFont('dejavusans', '', 5.4);
            $pdf->writeHTMLCell($left, 2.4, $pad, 10.2, self::runs(mb_strtoupper($text['batch']).' №', $cjk), 0, 0, false, true, 'L', true);
            $pdf->SetTextColor(21, 24, 27);
            $pdf->SetFont('dejavusansmono', 'B', 6.6);
            $pdf->Text($pad, 12.6, substr($l['number'], 0, 13));
            $pdf->Text($pad, 15.3, substr($l['number'], 13));

            $pdf->SetTextColor(110, 114, 118);
            $pdf->SetFont('dejavusans', '', 5.4);
            $pdf->writeHTMLCell($left, 2.4, $pad, 19.0, self::runs(mb_strtoupper($text['box']), $cjk), 0, 0, false, true, 'L', true);
            $pdf->SetTextColor(21, 24, 27);
            $pdf->SetFont('dejavusans', 'B', 15);
            $pdf->Text($pad, 21.1, $l['box'].' / '.$l['total']);

            if ($l['perBox']) {
                $pdf->SetFont('dejavusans', $l['part'] ? 'B' : '', 5.8);
                $pdf->MultiCell($left, 5.4, self::runs(($l['part'] ? $text['inThisBox'] : $text['inBox']).': '.$l['perBox'], $cjk), 0, 'L', false, 1, $pad, 28.6, true, 0, true, true, 5.4, 'T', true);
            }

            $pdf->write2DBarcode($l['url'], 'QRCODE,M', $w - $pad - $qr, 11.2, $qr, $qr, ['border' => false, 'padding' => 0, 'fgcolor' => [0, 0, 0], 'bgcolor' => false], 'N');

            $pdf->SetFont('dejavusans', '', 5);
            $pdf->SetTextColor(110, 114, 118);
            $pdf->Text($w - $pad - $qr, 27.6, 'LabelStock');
            $pdf->Text($w - $pad - $qr, 35.2, $date);
        }

        File::ensureDirectoryExists(dirname($path));
        $pdf->Output($path, 'F');
    }

    /** Text as HTML for TCPDF: Chinese runs in the CJK font, the rest (Latin, digits, ·, ², №) in DejaVu Sans. */
    private static function runs(string $text, bool $cjk): string
    {
        if (! $cjk) {
            return e($text);
        }

        return preg_replace_callback('/[\p{Han}\x{3000}-\x{303F}\x{FF00}-\x{FFEF}]+/u',
            fn ($m) => '<span style="font-family:cid0cs">'.$m[0].'</span>', e($text));
    }
}

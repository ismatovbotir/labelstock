<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Listing;
use App\Support\BoxLabelsPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Traits\Localizable;

/**
 * Box labels in Telegram, step 1 of 2 (2026-12-19): make the batch's PDF on the server into a temporary file.
 * Step 2 (SendBoxLabelsPdf) sends it, keeps Telegram's file_id on the batch and deletes the file.
 * Both run from the queue, which the scheduler works every minute (cron), so the PDF arrives within a minute or two.
 * A PDF already in Telegram that still shows the same (BoxLabelsPdf::key) is sent again by its file_id, without step 1.
 */
class MakeBoxLabelsPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Localizable, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public readonly Listing $listing, public readonly string $chatId, public readonly string $locale) {}

    /** Step 1 + step 2, or only step 2 when Telegram already has this PDF. */
    public static function start(Listing $listing, string $chatId, string $locale): void
    {
        $known = $listing->box_labels_file_id
            && (new self($listing, $chatId, $locale))->withLocale($locale, fn () => BoxLabelsPdf::key($listing)) === $listing->box_labels_key;

        $known
            ? SendBoxLabelsPdf::dispatch($listing, $chatId, $locale)
            : Bus::chain([new self($listing, $chatId, $locale), new SendBoxLabelsPdf($listing, $chatId, $locale)])->dispatch();
    }

    public function handle(): void
    {
        $this->withLocale($this->locale, function (): void {
            $path = BoxLabelsPdf::path($this->listing, $this->locale);
            BoxLabelsPdf::write($this->listing->fresh(['category', 'values.attribute']), $path);
        });
    }

    public function failed(?\Throwable $e): void
    {
        File::delete(BoxLabelsPdf::path($this->listing, $this->locale));
        SendBoxLabelsPdf::sorry($this->chatId, $this->locale);
    }
}

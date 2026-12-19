<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Listing;
use App\Services\Telegram\TelegramClient;
use App\Support\BoxLabels;
use App\Support\BoxLabelsPdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Support\Traits\Localizable;

/**
 * Box labels in Telegram, step 2 of 2: send the PDF made in step 1 (or the one Telegram already has, by its file_id),
 * keep the file_id and what it shows on the batch (listings.box_labels_file_id / box_labels_key), delete the file.
 */
class SendBoxLabelsPdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Localizable, Queueable, SerializesModels;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly Listing $listing, public readonly string $chatId, public readonly string $locale) {}

    public function handle(TelegramClient $telegram): void
    {
        $this->withLocale($this->locale, function () use ($telegram): void {
            $listing = $this->listing->fresh(['category', 'values.attribute']);
            $path = BoxLabelsPdf::path($listing, $this->locale);
            $key = BoxLabelsPdf::key($listing);
            $boxes = count(BoxLabelsPdf::labels($listing));
            $file = is_file($path) ? $path : ($listing->box_labels_key === $key ? $listing->box_labels_file_id : null);
            if (! $file) {
                throw new \RuntimeException("Box labels PDF of listing {$listing->id} is missing.");
            }

            $caption = '🏷 <b>'.e(__('Box labels')).'</b> · '.e($listing->t('name'))."\n"
                .e(trans_choice(':count label|:count labels', $boxes)).' · '.BoxLabels::WIDTH_MM.' × '.BoxLabels::HEIGHT_MM.' mm · '
                .e(__('Batch')).' '.BoxLabels::batchNumber($listing);
            $name = 'box-labels-'.Str::slug(Str::limit((string) $listing->name, 40, '')).'-'.strtolower(substr((string) $listing->ulid, -6)).'.pdf';
            $sent = $telegram->sendDocument($this->chatId, $file, $name, $caption);

            if ($id = data_get($sent, 'document.file_id')) {
                $listing->forceFill(['box_labels_file_id' => $id, 'box_labels_key' => $key])->saveQuietly();
            }
            File::delete($path); // never kept on the server
        });
    }

    public function failed(?\Throwable $e): void
    {
        File::delete(BoxLabelsPdf::path($this->listing, $this->locale));
        // A file_id Telegram no longer knows is dropped, so the next press makes the PDF anew.
        $this->listing->forceFill(['box_labels_file_id' => null, 'box_labels_key' => null])->saveQuietly();
        self::sorry($this->chatId, $this->locale);
    }

    /** Tell the seller it didn't work (never throws). */
    public static function sorry(string $chatId, string $locale): void
    {
        try {
            $old = app()->getLocale();
            app()->setLocale($locale);
            app(TelegramClient::class)->sendMessage($chatId, '⚠️ '.e(__('The box labels PDF could not be made. Try again later, or print them from your cabinet.')));
            app()->setLocale($old);
        } catch (\Throwable) {
        }
    }
}

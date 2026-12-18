<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\QuoteSource;
use App\Enums\QuoteStatus;
use App\Models\Listing;
use App\Models\QuoteRequest;
use App\Notifications\NewQuoteRequest;
use Illuminate\Support\Facades\Notification;

final class QuoteRequestService
{
    /** Store the request and notify every staff login of the seller that linked Telegram. */
    public function create(Listing $listing, array $data, string $locale, QuoteSource $source = QuoteSource::Website, ?string $sourceRef = null): QuoteRequest
    {
        $quote = new QuoteRequest($data);
        $quote->forceFill([
            'listing_id' => $listing->id,
            'seller_id' => $listing->seller_id,
            'locale' => $locale,
            'status' => QuoteStatus::New,
            'source' => $source,
            'source_ref' => $source === QuoteSource::SellerBot ? $sourceRef : null,
        ])->save();

        $recipients = $listing->seller->users()->whereNotNull('telegram_chat_id')->get();
        Notification::send($recipients, new NewQuoteRequest($quote));

        app(AdminAlerts::class)->send('quote_request', [
            'buyer' => $quote->buyer_name.($quote->buyer_company ? ' ('.$quote->buyer_company.')' : ''),
            'seller' => $listing->seller->name, 'listing' => $listing->name,
            'quantity' => $quote->setRelation('listing', $listing)->amountText(),
        ], null, ['source' => [$source->key(), ['bot' => $quote->source_ref ? '@'.$quote->source_ref : ''], $source->icon().' ']]);

        return $quote;
    }
}

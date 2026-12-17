<?php

declare(strict_types=1);

namespace App\Support;

/** Questions buyers and sellers ask first: shown on the home page and sent as FAQPage JSON-LD. */
final class HomeFaq
{
    /** @return list<array{q: string, a: string}> */
    public static function items(): array
    {
        $price = number_format((int) config('labelstock.subscription.price', 500000), 0, '.', ' ');

        return [
            ['q' => __('Is LabelStock free?'),
                'a' => __('Buying is free. Listing labels and thermal paper is free too; other categories (ribbons, printers, scanners…) are free for 3 months from your first approved listing there, then :price so\'m a month.', ['price' => $price])],
            ['q' => __('Who sells here?'),
                'a' => __('Label producers, resellers and companies that bought more labels than they need. Every company is checked by its INN before its listings go live.')],
            ['q' => __('How do I buy?'),
                'a' => __('Pick a batch and send a request with the quantity you need. The seller gets it in Telegram and contacts you to agree on price, payment and delivery. LabelStock takes no payments and no commission.')],
            ['q' => __('Can I buy just one roll?'),
                'a' => __('Yes. There is no minimum order: ask for any quantity up to what the seller has in stock.')],
            ['q' => __('Will I get an invoice (ESF)?'),
                'a' => __('Sellers are registered companies and can add the MXIK (IKPU) and package codes to each batch, so the electronic invoice can be issued in soliq.uz. VAT payers carry a badge.')],
            ['q' => __('How do I sell my extra labels?'),
                'a' => __('Open “Sell labels”, describe your rolls and enter your INN and phone: no password needed. We check the company and publish the batches after review.')],
        ];
    }
}

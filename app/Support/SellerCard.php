<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\Seller;

/**
 * A new company as the super admins see it in Telegram (2026-12-19): its details under the "New seller waiting for
 * verification" alert, and the buttons that verify it from the bot (TelegramWebhookController, "seller:verify:<id>:<vat>").
 * The text is built when the alert is sent, so a company that hippo.uz verified meanwhile gets no button.
 */
final class SellerCard
{
    /** HTML for Telegram, in the current language. */
    public static function telegram(Seller $seller): string
    {
        $seller->loadMissing(['users', 'country', 'region', 'city']);
        $row = fn (string $label, ?string $value) => filled($value) ? '<b>'.e($label).':</b> '.e((string) $value) : null;
        $login = $seller->users->first();
        $vat = $seller->vat_payer === null ? __('unknown') : ($seller->vat_payer ? __('VAT payer') : __('Not a VAT payer'));

        $lines = array_filter([
            '🏢 <b>'.e($seller->name).'</b>'.($seller->brand ? ' · '.e($seller->brand) : ''),
            $row(__('INN'), $seller->inn),
            $row(__('VAT status'), $vat),
            $row(__('Location'), collect([$seller->location(), $seller->country?->t('name')])->filter()->implode(', ')),
            $row(__('Address'), $seller->address),
            $row(__('Mobile phone'), $seller->mobile_phone),
            $row(__('Office phone'), $seller->phone !== $seller->mobile_phone ? $seller->phone : null),
            $row(__('Email'), $seller->email),
            $row(__('Website'), $seller->website),
            $row(__('Telegram'), $seller->telegram ? '@'.$seller->telegram : null),
            $row(__('Login'), $login ? $login->name.' · '.$login->email : null),
            $row(__('Signed up'), ($seller->quick_offer ? __('Quick sell') : __('Cabinet sign-up')).' · '.$seller->created_at?->format('d.m.Y H:i')),
            $seller->about ? '<i>'.e(\Illuminate\Support\Str::limit($seller->about, 300)).'</i>' : null,
        ]);
        if ($seller->status !== 'pending') {
            $lines[] = "\n".($seller->status === 'verified'
                ? '✅ '.e(__('Already verified')).($seller->verification_note ? ' ('.e($seller->verification_note).')' : '')
                : '⛔ '.e(__(ucfirst($seller->status))));
        }

        return implode("\n", $lines);
    }

    /**
     * "Confirm" while the company waits: one button when the VAT status is known (from the register), else two that
     * record it as well.
     *
     * @return list<list<array{text: string, callback_data: string}>>
     */
    public static function buttons(Seller $seller): array
    {
        if ($seller->status !== 'pending') {
            return [];
        }
        if ($seller->vat_payer !== null) {
            return [[['text' => '✅ '.__('Confirm the company'), 'callback_data' => "seller:verify:{$seller->id}:keep"]]];
        }

        return [[
            ['text' => '✅ '.__('Confirm · VAT payer'), 'callback_data' => "seller:verify:{$seller->id}:yes"],
            ['text' => '✅ '.__('Confirm · no VAT'), 'callback_data' => "seller:verify:{$seller->id}:no"],
        ]];
    }
}

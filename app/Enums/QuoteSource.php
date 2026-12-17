<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Where a buyer sent the quote request from. Every notification goes through the LabelStock bot
 * and names the source; a seller's own bot only hosts that seller's web app.
 */
enum QuoteSource: string
{
    case Website = 'website';
    case LabelStockBot = 'labelstock_bot';
    case SellerBot = 'seller_bot';

    /** Untranslated interface string (English key); use with ['bot' => '@name']. */
    public function key(): string
    {
        return match ($this) {
            self::Website => 'LabelStock website',
            self::LabelStockBot => 'LabelStock Telegram web app',
            self::SellerBot => 'Seller\'s Telegram bot :bot',
        };
    }

    /** @param  string|null  $ref  the seller bot's @username, for SellerBot */
    public function label(?string $ref = null): string
    {
        return __($this->key(), ['bot' => $ref ? '@'.ltrim($ref, '@') : '']);
    }

    public function icon(): string
    {
        return match ($this) {
            self::Website => '🌐',
            self::LabelStockBot, self::SellerBot => '📱',
        };
    }
}

<?php

declare(strict_types=1);

namespace App\Services\Telegram;

use App\Models\Concerns\HasTranslations;
use App\Models\Setting;

/**
 * The bot's public texts in every site language, edited by the super admin
 * and pushed to Telegram: description, short description and the command menu.
 */
final class BotProfile
{
    public const SETTING = 'telegram.profile';

    public const COMMANDS = ['start', 'help', 'stop'];

    public function __construct(private readonly TelegramClient $telegram) {}

    /** @return array{description: array<string, string>, short_description: array<string, string>} */
    public function texts(): array
    {
        $blank = array_fill_keys(array_keys(config('labelstock.locales')), '');
        $saved = (array) Setting::get(self::SETTING, []);

        return [
            'description' => array_merge($blank, (array) ($saved['description'] ?? [])),
            'short_description' => array_merge($blank, (array) ($saved['short_description'] ?? [])),
        ];
    }

    public function save(array $description, array $shortDescription): void
    {
        Setting::put(self::SETTING, ['description' => $description, 'short_description' => $shortDescription]);
    }

    /** @return list<array{command: string, description: string}> */
    public function commands(string $locale): array
    {
        return [
            ['command' => 'start', 'description' => __('Connect this chat to your LabelStock account', [], $locale)],
            ['command' => 'offers', 'description' => __('My items and their status', [], $locale)],
            ['command' => 'help', 'description' => __('How this bot works', [], $locale)],
            ['command' => 'stop', 'description' => __('Stop getting quote requests here', [], $locale)],
        ];
    }

    /**
     * Send everything to Telegram. Uzbek is also the default for users whose
     * Telegram language has no texts of its own.
     */
    public function publish(): void
    {
        $texts = $this->texts();
        $default = HasTranslations::defaultLocale();

        foreach ([null, ...array_keys(config('labelstock.locales'))] as $code) {
            $locale = $code ?? $default;
            $this->telegram->setMyCommands($this->commands($locale), $code);
            $this->telegram->setMyDescription($this->pick($texts['description'], $locale), $code);
            $this->telegram->setMyShortDescription($this->pick($texts['short_description'], $locale), $code);
        }
    }

    /** The text in $locale, falling back to Uzbek. */
    private function pick(array $values, string $locale): string
    {
        return trim($values[$locale] ?? '') ?: trim($values[HasTranslations::defaultLocale()] ?? '');
    }
}

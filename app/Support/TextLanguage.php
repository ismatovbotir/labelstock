<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Which of the site's languages a short message is written in (2026-12-18), so the bot answers in the language the person
 * typed, whatever language the chat was set to. Chinese characters → zh; Cyrillic → ru, or uz when it has Uzbek letters
 * (ў қ ғ ҳ) or words; Latin → uz when it looks Uzbek (o‘ g‘, common words, suffixes), en when it looks English; else null.
 */
final class TextLanguage
{
    private const UZ_LATIN = '/(?:\b[og][\'‘’ʻʼ`]|\b(?:salom|assalomu|rahmat|qancha|narxi?|bormi|kerak|uchun|bilan|menga|sizda|sizlar|qanday|qayerda|nechta|necha|yo[\'‘’ʻ]q|ha|xo[\'‘’ʻ]p|etiketka(?:lar)?|rulon|sotaman|sotib|olmoqchiman|yordam|qilib|qilsa|bo[\'‘’ʻ]ladi|mumkinmi|qachon|nima)\b|\w(?:lar|larni|ning|dagi|mi|chi|moqchiman|yapman)\b)/iu';

    private const UZ_CYRILLIC = '/[ўқғҳЎҚҒҲ]|\b(?:салом|ассалому|рахмат|раҳмат|канча|қанча|нархи?|борми|керак|учун|билан|менга|сизда|қандай|кандай|нечта)\b/iu';

    private const EN = '/\b(?:the|is|are|do|does|you|your|have|how|what|where|when|price|need|want|labels?|please|hello|hi|thanks|can|sell|buy|much|many)\b/i';

    public static function detect(string $text): ?string
    {
        if (preg_match('/\p{Han}/u', $text)) {
            return 'zh';
        }
        if (preg_match('/\p{Cyrillic}/u', $text)) {
            return preg_match(self::UZ_CYRILLIC, $text) ? 'uz' : 'ru';
        }
        if (! preg_match('/\p{Latin}/u', $text)) {
            return null;
        }
        $uz = preg_match_all(self::UZ_LATIN, $text);
        $en = preg_match_all(self::EN, $text);

        return $uz > $en ? 'uz' : ($en > 0 ? 'en' : null);
    }
}

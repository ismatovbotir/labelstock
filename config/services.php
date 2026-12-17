<?php

return [
    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],
    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'resend' => [
        'key' => env('RESEND_KEY'),
    ],
    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Claude API (catalog auto-translation). Empty key = SDK falls back to an `ant auth login` profile.
    'anthropic' => [
        'key' => env('ANTHROPIC_API_KEY'),
    ],

    // AI pictures for news (cover banner and [[image:key]] placeholders): Claude writes the prompt, OpenAI draws it.
    // Off until OPENAI_API_KEY is set.
    'openai' => [
        'key' => env('OPENAI_API_KEY'),
        'image_model' => env('OPENAI_IMAGE_MODEL', 'gpt-image-1'),
        'image_quality' => env('OPENAI_IMAGE_QUALITY', 'medium'),
    ],

    // Telegram bot: sends new quote requests to sellers. Create the bot with @BotFather.
    // hippo.uz business register (company by INN). Auth: "Authorization: Basic HIPPO_TOKEN" if set, else basic auth with
    // HIPPO_USERNAME + HIPPO_PASSWORD. On when the URL and one of the two is set.
    'hippo' => [
        'url' => env('HIPPO_URL'),
        'token' => env('HIPPO_TOKEN'),
        'username' => env('HIPPO_USERNAME'),
        'password' => env('HIPPO_PASSWORD'),
    ],

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'bot_username' => env('TELEGRAM_BOT_USERNAME'),
        // Random string; Telegram echoes it in X-Telegram-Bot-Api-Secret-Token on every webhook call.
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        // Super admins' Telegram ids (comma-separated): every admin alert goes to these chats too, no linking needed.
        // Each person must have pressed Start in the bot once, or Telegram won't deliver.
        'admin_ids' => array_values(array_filter(array_map('trim', explode(',', (string) env('TELEGRAM_ADMIN_IDS', ''))))),
    ],

];

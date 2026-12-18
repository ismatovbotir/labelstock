<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Telegram posts without a CSRF token: both webhook addresses must be exempt (tests skip CSRF, so check the list itself). */
class TelegramCsrfTest extends TestCase
{
    public function test_both_webhooks_are_exempt_from_csrf_and_other_posts_are_not(): void
    {
        config(['services.telegram.bot_token' => '123:TEST']);
        $mw = new class($this->app, $this->app['encrypter']) extends ValidateCsrfToken
        {
            public function exempt(string $uri): bool
            {
                return $this->inExceptArray(Request::create($uri, 'POST'));
            }
        };

        $this->assertTrue($mw->exempt(\App\Support\TelegramWebhook::path()));
        $this->assertTrue($mw->exempt('/telegram/seller/01jfx3k8q2m7xb9zc4t6wvn0rd/webhook'));
        $this->assertFalse($mw->exempt('/tg/session'));
        $this->assertFalse($mw->exempt('/login'));
    }
}

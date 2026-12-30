<?php

use App\Http\Controllers\Admin\DemoRoleController;
use App\Http\Controllers\Storefront\ListingController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Middleware\EnsureAdminPanelUser;
use App\Livewire\Admin;
use Illuminate\Support\Facades\Route;

// Storefront: home, the filtered catalog (all listings or one category), listing pages.
// Each exists in every language: Uzbek without a prefix ("home"), others under /en, /ru, /zh ("l.home").
// Build links with lroute(); see App\Support\Locales.
$storefront = function () {
    Route::get('/', App\Http\Controllers\Storefront\HomeController::class)->middleware(App\Http\Middleware\CacheHomePage::class)->name('home');
    Route::get('/catalog', App\Livewire\Storefront\Catalog::class)->name('catalog');
    Route::get('/c/{category:slug}', App\Livewire\Storefront\Catalog::class)->name('catalog.category');
    Route::get('/listings/{slug}', [ListingController::class, 'show'])->name('listings.show');
    Route::get('/items/{slug}', [App\Http\Controllers\Storefront\ItemController::class, 'show'])->name('items.show');
    Route::get('/news', [App\Http\Controllers\Storefront\NewsController::class, 'index'])->name('news.index');
    Route::get('/news/{slug}', [App\Http\Controllers\Storefront\NewsController::class, 'show'])->name('news.show');
    Route::get('/about', [App\Http\Controllers\Storefront\PageController::class, 'about'])->name('about');
    Route::get('/contacts', [App\Http\Controllers\Storefront\PageController::class, 'contacts'])->name('contacts');
    Route::get('/sell', App\Livewire\Storefront\QuickSell::class)->name('sell');
};
Route::middleware([App\Http\Middleware\UrlLocale::class, App\Http\Middleware\RecordVisit::class])->group($storefront);
Route::prefix('{locale}')->where(['locale' => implode('|', App\Support\Locales::prefixed())])
    ->name('l.')->middleware([App\Http\Middleware\UrlLocale::class, App\Http\Middleware\RecordVisit::class])->group($storefront);

// A banner click (counted, then redirected; robots.txt keeps crawlers out).
Route::get('/b/{banner}', App\Http\Controllers\Storefront\BannerController::class)->middleware('throttle:120,1')->name('banner.go');

Route::get('/robots.txt', [App\Http\Controllers\SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [App\Http\Controllers\SeoController::class, 'sitemap'])->name('sitemap');

// Site language: uz (default) / en / ru / zh
Route::post('/locale/{locale}', function (string $locale) {
    abort_unless(array_key_exists($locale, config('labelstock.locales')), 404);
    session(['locale' => $locale]);
    // Remember it for notifications too (Telegram messages use the user's language).
    auth()->user()?->forceFill(['locale' => $locale])->save();

    return back();
})->name('locale');

// A quick offer's private page (no password: the link is the key).
Route::get('/offer/{token}', App\Livewire\Storefront\OfferStatus::class)->middleware('throttle:60,1')->name('offer.show');
// QR code on a box label (2026-12-18): the batch page with the feedback form, or a small feedback page when not live.
Route::get('/batch/{ulid}', App\Http\Controllers\Storefront\BatchFeedbackController::class)->middleware('throttle:60,1')->name('batch.feedback');
Route::get('/offer/{token}/box-labels', App\Http\Controllers\Storefront\OfferBoxLabelsController::class)->middleware('throttle:30,1')->name('offer.box-labels');

// Seller sign-up and sign-in (sellers and super admins).
Route::middleware('guest')->group(function () {
    Route::get('/register', App\Livewire\Auth\Register::class)->name('register');
    Route::get('/login', App\Livewire\Auth\Login::class)->name('login');
    Route::get('/forgot-password', App\Livewire\Auth\ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', App\Livewire\Auth\ResetPassword::class)->name('password.reset');
});
Route::post('/logout', function () {
    auth()->logout();
    session()->invalidate();
    session()->regenerateToken();

    return redirect('/');
})->middleware('auth')->name('logout');


// Telegram web app: the LabelStock app (every listing) and a seller's own app (only theirs).
Route::prefix('tg')->name('tg.')->middleware([App\Http\Middleware\TelegramWebAppLocale::class, App\Http\Middleware\RecordVisit::class])->group(function () {
    Route::get('/', App\Livewire\Telegram\Catalog::class)->name('home');
    Route::get('/shop/{seller:ulid}', App\Livewire\Telegram\Catalog::class)->name('shop');
    Route::get('/listings/{slug}', [App\Http\Controllers\Telegram\WebAppController::class, 'listing'])->name('listing');
    // One bot for buyers and sellers (2026-12-18): the app says who opened it, then shows the right pages.
    Route::post('/session', App\Http\Controllers\Telegram\SessionController::class)->middleware('throttle:30,1')->name('session');
    Route::get('/seller', App\Http\Controllers\Telegram\SellerCabinetController::class)->name('seller'); // the cabinet in Telegram mode
    Route::get('/requests', App\Livewire\Telegram\MyRequests::class)->name('requests');
});

// A seller's own bot: /start opens their web app (secured by that bot's secret header).
Route::post('/telegram/seller/{seller}/webhook', App\Http\Controllers\Telegram\SellerBotWebhookController::class)
    ->middleware('throttle:120,1')->name('telegram.seller-webhook');

// Telegram bot updates: a unique address whose key comes from the bot token, echoed in X-Telegram-Bot-Api-Secret-Token.
Route::post('/telegram/webhook/{key}', TelegramWebhookController::class)->where('key', '[a-f0-9]{40}')->middleware('throttle:120,1')->name('telegram.webhook');

Route::prefix('admin')->name('admin.')->middleware([App\Http\Middleware\TelegramCabinetGuard::class, EnsureAdminPanelUser::class, App\Http\Middleware\EnsureSellerProfileComplete::class])->group(function () {
    Route::get('/', Admin\Dashboard::class)->name('dashboard');
    Route::post('/switch-role/{role}', DemoRoleController::class)->name('switch-role');

    // A category's items: super admin sees all sellers', a seller only their own; add/edit form on the right.
    Route::get('/categories/{category}', Admin\CategoryItems::class)->name('categories.show');

    // Super admin
    Route::middleware('can:manage-catalog')->group(function () {
        Route::get('/categories', Admin\Super\Categories::class)->name('categories');
        Route::get('/categories/{category}/attributes', Admin\Super\CategoryAttributes::class)->name('categories.attributes');
        Route::get('/parameters', Admin\Super\Parameters::class)->name('parameters');
        Route::get('/items', Admin\Super\Items::class)->name('items');
        Route::get('/related-categories', Admin\Super\CategoryLinks::class)->name('category-links');
        Route::get('/shapes', Admin\Super\LabelShapes::class)->name('shapes');
        Route::get('/moderation', Admin\Super\Moderation::class)->name('moderation');
        Route::get('/sellers', Admin\Super\Sellers::class)->name('sellers');
        Route::get('/telegram', Admin\Super\TelegramBot::class)->name('telegram');
        Route::get('/gallery', Admin\Super\Gallery::class)->name('gallery');
        Route::get('/news', Admin\Super\NewsManager::class)->name('news');
        Route::get('/banners', Admin\Super\Banners::class)->name('banners');
        Route::get('/seo', Admin\Super\SeoManager::class)->name('seo');
        Route::get('/bot-ai', Admin\Super\BotAi::class)->name('bot-ai');
        Route::get('/statistics', Admin\Super\Statistics::class)->name('statistics');
        Route::get('/monitoring', Admin\Super\Monitoring::class)->name('monitoring');
        Route::get('/spare-parts', Admin\Super\SpareParts::class)->name('spare-parts');
    });

    // Seller (stock owner). Company is open to a new seller login before its company exists (it creates it there).
    Route::get('/company', Admin\Seller\CompanyProfile::class)->name('company');
    // Seller (stock owner)
    Route::middleware('can:sell')->group(function () {
        Route::get('/listings', Admin\Seller\MyListings::class)->name('listings');
        Route::get('/listings/create', Admin\Seller\ListingForm::class)->name('listings.create');
        Route::get('/listings/{listing}/edit', Admin\Seller\ListingForm::class)->name('listings.edit');
        Route::get('/listings/{listing}/box-labels', App\Http\Controllers\Admin\Seller\BoxLabelsController::class)->name('listings.box-labels');
        Route::post('/listings/{listing}/box-labels/telegram', App\Http\Controllers\Admin\Seller\BoxLabelsToTelegramController::class)
            ->middleware('throttle:20,1')->name('listings.box-labels.telegram'); // the cabinet in Telegram: the PDF comes to the chat
        Route::get('/quotes', Admin\Seller\QuoteRequests::class)->name('quotes');
        Route::get('/welcome', Admin\Seller\Welcome::class)->name('welcome');
    });
});

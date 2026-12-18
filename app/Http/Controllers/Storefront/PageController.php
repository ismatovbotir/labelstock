<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Seller;
use App\Support\Seo;
use App\Support\StorefrontStats;
use Illuminate\Contracts\View\View;

/** About and Contacts. Contacts come from config('labelstock.contacts') (.env); empty ones are hidden. */
class PageController extends Controller
{
    public function about(StorefrontStats $stats): View
    {
        return view('storefront.about', [
            'listings' => $stats->totalListings(),
            'sellers' => Seller::visibleOnStorefront()->count(),
            'categories' => Category::where('is_active', true)->whereNull('parent_id')->count(),
            'seo' => Seo::content(__('About LabelStock'), __('LabelStock is a marketplace for surplus adhesive labels, ribbons and auto-ID equipment in Uzbekistan: verified sellers, request a quote, the seller contacts you.'), lroute('about'), page: 'about'),
        ]);
    }

    public function contacts(): View
    {
        $c = array_filter(config('labelstock.contacts'), fn ($v) => filled($v));
        $org = array_filter([
            '@context' => 'https://schema.org', '@type' => 'Organization', 'name' => 'LabelStock', 'url' => lroute('home'),
            'email' => $c['email'] ?? null, 'telephone' => $c['phone'] ?? null,
            'address' => isset($c['address']) ? ['@type' => 'PostalAddress', 'streetAddress' => $c['address'], 'addressCountry' => 'UZ'] : null,
        ]);

        return view('storefront.contacts', [
            'contacts' => $c,
            'bot' => config('services.telegram.bot_username'),
            'seo' => Seo::content(__('Contacts'), __('Contact LabelStock: questions about listing your stock, verification or the catalog.'), lroute('contacts'), [$org], page: 'contacts'),
        ]);
    }
}

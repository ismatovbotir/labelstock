<?php

declare(strict_types=1);

namespace App\View\Composers;

use App\Enums\ListingStatus;
use App\Enums\QuoteStatus;
use App\Models\Category;
use App\Models\Listing;
use App\Models\QuoteRequest;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** Sidebar data: categories as menu items (super admin) and badge counts. */
class AdminSidebarComposer
{
    public function compose(View $view): void
    {
        $user = auth()->user();

        $view->with([
            'adminUser' => $user,
            // Super admin: every category with all items; seller: active categories with their own items.
            // Each top-level category followed by its sub-categories (shown indented).
            'sidebarCategories' => match (true) {
                (bool) $user?->isSuperAdmin() => $this->tree(fn ($q) => $q->withCount('listings')),
                (bool) $user?->isSeller() => $this->tree(fn ($q) => $q->where('is_active', true)
                    ->withCount(['listings' => fn ($l) => $l->where('seller_id', $user->seller_id)])),
                default => collect(),
            },
            'pendingCount' => $user?->isSuperAdmin()
                ? Listing::status(ListingStatus::Pending)->count()
                : 0,
            'myListingsCount' => $user?->isSeller()
                ? Listing::where('seller_id', $user->seller_id)->count()
                : 0,
            'newQuotesCount' => $user?->isSeller()
                ? QuoteRequest::where('seller_id', $user->seller_id)->status(QuoteStatus::New)->count()
                : 0,
            'demoSwitcher' => (bool) config('labelstock.demo_role_switcher'),
        ]);
    }

    /** @param  callable(Builder): mixed  $scope */
    private function tree(callable $scope): Collection
    {
        $query = Category::query()->whereNull('parent_id')->ordered()->with(['children' => fn ($q) => $scope($q)]);
        $scope($query);

        return $query->get()
            ->flatMap(fn (Category $c) => collect([$c])->merge($c->children));
    }
}

<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Enums\ListingStatus;
use App\Models\Category;
use App\Models\LabelShape;
use App\Models\Listing;
use App\Models\Seller;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user();

        if ($user->isSuperAdmin()) {
            return view('livewire.admin.dashboard-super', [
                'pending' => Listing::status(ListingStatus::Pending)->count(),
                'live' => Listing::visibleOnStorefront()->count(),
                'paidSellers' => Seller::where('paid_until', '>', now())->count(),
                'unpaidSellers' => Seller::where(fn ($q) => $q->whereNull('paid_until')->orWhere('paid_until', '<=', now()))->count(),
                'expiringSoon' => Seller::whereBetween('paid_until', [now(), now()->addDays(7)])->count(),
                'categories' => Category::count(),
                'shapes' => LabelShape::where('is_active', true)->count(),
                'queue' => Listing::status(ListingStatus::Pending)
                    ->with(['seller:id,name', 'category'])
                    ->oldest('submitted_at')->limit(6)->get(),
            ])->title(__('Dashboard'));
        }

        $mine = Listing::where('seller_id', $user->seller_id);

        return view('livewire.admin.dashboard-seller', [
            'seller' => $user->seller,
            'price' => number_format((int) config('labelstock.subscription.price'), 0, '.', ' '),
            'counts' => (clone $mine)->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
            'recent' => (clone $mine)->with('category')->latest('updated_at')->limit(6)->get(),
        ])->title(__('Dashboard'));
    }
}

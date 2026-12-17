<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Super;

use App\Models\Seller;
use App\Services\AdminAlerts;
use App\Services\SubscriptionService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class Sellers extends Component
{
    public ?string $notice = null;

    public function mount(): void
    {
        $this->authorize('manage-catalog');
    }

    /** Seller open in the verification panel. */
    public ?int $checkingId = null;

    /** Tax ID: INN (9 digits, company) or PINFL (14 digits, individual entrepreneur). */
    public string $inn = '';

    /** 'yes' = VAT payer, 'no' = not a VAT payer. */
    public string $vat = '';

    public string $note = '';

    public function check(int $id): void
    {
        $seller = Seller::findOrFail($id);
        $this->checkingId = $seller->id;
        $this->inn = (string) $seller->inn;
        $this->vat = $seller->vat_payer === null ? '' : ($seller->vat_payer ? 'yes' : 'no');
        $this->note = (string) $seller->verification_note;
        $this->resetValidation();
        $this->lookupRegister();
    }

    /** What hippo.uz says about the INN: shown next to the seller's own data; pre-selects VAT if unset. */
    public ?array $register = null;

    public function lookupRegister(): void
    {
        $registry = app(\App\Contracts\CompanyRegistry::class);
        $this->register = null;
        if (! $registry->isConfigured() || ! preg_match('/^(\d{9}|\d{14})$/', $this->inn)) {
            return;
        }
        try {
            $info = $registry->find($this->inn);
        } catch (\App\Support\Company\CompanyRegistryUnavailable) {
            $this->register = ['error' => __('The business register is not answering right now.')];

            return;
        }
        if (! $info) {
            $this->register = ['error' => __('This INN was not found in the business register. Check the number.')];

            return;
        }
        $this->register = (array) $info;
        if ($this->vat === '' && $info->vatPayer !== null) {
            $this->vat = $info->vatPayer ? 'yes' : 'no';
        }
    }

    public function cancelCheck(): void
    {
        $this->reset(['checkingId', 'inn', 'vat', 'note', 'register']);
        $this->resetValidation();
    }

    /** Accept the seller after checking the company: records the INN, VAT status, who and when. */
    public function approve(): void
    {
        $this->authorize('manage-catalog');
        $seller = Seller::findOrFail($this->checkingId);
        $this->inn = preg_replace('/\D/', '', $this->inn);
        $data = $this->validate([
            'inn' => ['required', 'regex:/^(\d{9}|\d{14})$/'],
            'vat' => ['required', 'in:yes,no'],
            'note' => ['nullable', 'string', 'max:500'],
        ], ['inn.regex' => __('INN has 9 digits (PINFL: 14).')], ['inn' => __('INN'), 'vat' => __('VAT status')]);

        $seller->forceFill([
            'inn' => $data['inn'],
            'vat_payer' => $data['vat'] === 'yes',
            'status' => 'verified',
            'verified_at' => now(),
            'verified_by' => auth()->id(),
            'verification_note' => $data['note'] ?: null,
        ])->save();

        app(AdminAlerts::class)->send('seller_verified', [
            'seller' => $seller->name, 'inn' => $seller->inn, 'actor' => AdminAlerts::actor(),
        ], route('admin.sellers'), ['vat' => $seller->vat_payer ? 'VAT payer' : 'not a VAT payer']);

        $this->notice = __(':seller verified: :vat.', ['seller' => $seller->name, 'vat' => $seller->vat_payer ? __('VAT payer') : __('not a VAT payer')]);
        $this->cancelCheck();
    }

    /** Block, unblock (back to verified if checked before, otherwise pending) or send back to pending. */
    public function setStatus(int $id, string $status): void
    {
        $this->authorize('manage-catalog');
        abort_unless(in_array($status, ['pending', 'blocked', 'unblock'], true), 422);
        $seller = Seller::findOrFail($id);
        $seller->update(['status' => $status === 'unblock' ? ($seller->verified_at ? 'verified' : 'pending') : $status]);
        if ($status === 'blocked') {
            app(AdminAlerts::class)->send('seller_blocked', ['seller' => $seller->name, 'actor' => AdminAlerts::actor()], route('admin.sellers'));
        }
    }

    /** Super admin confirms a bank transfer / invoice: extend by one paid month. */
    public function recordPayment(Seller $seller, SubscriptionService $subscriptions): void
    {
        $this->authorize('manage-catalog');
        $payment = $subscriptions->recordPayment($seller, auth()->user());

        $this->notice = __(':seller paid until :date.', [
            'seller' => $seller->name,
            'date' => $payment->period_end->translatedFormat('j F Y'),
        ]);
    }

    public function render(): View
    {
        return view('livewire.admin.super.sellers', [
            // Sellers waiting for verification first.
            'sellers' => Seller::withCount(['listings', 'users'])->with(['payments', 'verifier'])
                ->orderByRaw("case status when 'pending' then 0 when 'verified' then 1 else 2 end")->orderBy('name')->get(),
            'checking' => $this->checkingId ? Seller::find($this->checkingId) : null,
            'price' => number_format((int) config('labelstock.subscription.price'), 0, '.', ' '),
        ])->title(__('Sellers'));
    }
}

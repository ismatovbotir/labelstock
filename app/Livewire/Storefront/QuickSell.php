<?php

declare(strict_types=1);

namespace App\Livewire\Storefront;

use App\Contracts\CompanyRegistry;
use App\Livewire\Storefront\Concerns\EditsOfferLines;
use App\Services\QuickOffer;
use App\Services\SellerRegistration;
use App\Support\Company\CompanyRegistryUnavailable;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * "Sell labels": one form for a company with leftover labels. No password: it gets a private link
 * (also emailed) and can follow the offer in the LabelStock bot.
 */
#[Layout('components.layouts.storefront')]
class QuickSell extends Component
{
    use EditsOfferLines;

    public string $inn = '';

    public string $company = '';

    public bool $found = false;

    /** From the business register (region for most INNs, "Toshkent" for Tashkent city). */
    #[\Livewire\Attributes\Locked]
    public string $city = '';

    public bool $registryDown = false;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    /** 1 = items, 2 = company and contacts, 3 = sent: connect Telegram. */
    public int $step = 1;

    /** After sending: the private offer link and the one-time Telegram link (shown to this visitor only). */
    #[\Livewire\Attributes\Locked]
    public ?string $offerToken = null;

    #[\Livewire\Attributes\Locked]
    public ?string $telegramLink = null;

    #[\Livewire\Attributes\Locked]
    public ?int $userId = null;

    public bool $telegramLinked = false;

    /** What hippo.uz returned for the INN; looked up again on submit, never sent to the browser. */
    protected ?\App\Support\Company\CompanyInfo $registryInfo = null;

    /** Spam trap. */
    public string $website = '';

    public function mount(): void
    {
        $this->startDraft();
    }

    /** INN typed: fill the company from the business register (hippo.uz), when connected. */
    public function updatedInn(CompanyRegistry $registry): void
    {
        $this->inn = preg_replace('/\D/', '', $this->inn);
        $this->found = false;
        if (! preg_match('/^(\d{9}|\d{14})$/', $this->inn) || ! $registry->isConfigured() || $this->registryDown) {
            return;
        }
        try {
            $info = $registry->find($this->inn);
        } catch (CompanyRegistryUnavailable $e) {
            report($e);
            $this->registryDown = true;

            return;
        }
        $this->registryInfo = $info;
        $this->company = $info?->name ?? '';
        $this->city = (string) $info?->city;
        $this->found = $info !== null;
        if (! $info) {
            $this->addError('inn', __('This INN was not found in the business register. Check the number.'));
        }
    }

    /** Step 1 → 2: at least one item (a filled-in form counts). */
    public function toCompany(): void
    {
        $this->takeDraft();
        $this->validate($this->lineRules(), [
            'lines.required' => __('Add at least one item: fill in the form and press “Add”.'),
            'lines.min' => __('Add at least one item: fill in the form and press “Add”.'),
        ], $this->lineAttributes());
        $this->step = 2;
    }

    public function back(): void
    {
        $this->step = 1;
    }

    /** Step 3: has the bot linked this login yet? (polled) */
    public function checkTelegram(): void
    {
        $this->telegramLinked = $this->userId !== null
            && \App\Models\User::whereKey($this->userId)->whereNotNull('telegram_chat_id')->exists();
    }

    public function submit(QuickOffer $offers, CompanyRegistry $registry, \App\Services\Telegram\TelegramLinker $linker): void
    {
        if ($this->step !== 2) {
            return;
        }
        if ($this->website !== '') {
            return;
        }
        $key = 'quick-sell:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', __('Too many attempts. Try again in :minutes minutes.', ['minutes' => ceil(RateLimiter::availableIn($key) / 60)]));

            return;
        }

        $this->inn = preg_replace('/\D/', '', $this->inn);
        $this->email = mb_strtolower(trim($this->email));
        $phone = SellerRegistration::normalizePhone($this->phone);

        // With the register connected, the company name is the register's, never the typed one.
        if ($registry->isConfigured() && ! $this->registryDown && preg_match('/^(\d{9}|\d{14})$/', $this->inn)) {
            $this->updatedInn($registry);
            if (! $this->found && ! $this->registryDown) {
                return;
            }
        }

        $this->takeDraft(); // a filled-in form counts as an item

        $this->validate([
            'inn' => ['required', 'regex:/^(\d{9}|\d{14})$/', Rule::unique('sellers', 'inn')],
            'company' => ['required', 'string', 'min:2', 'max:150'],
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', function ($attr, $value, $fail) use ($phone) {
                if ($phone === null) {
                    $fail(__('Enter an Uzbek phone number: +998 XX XXX XX XX.'));
                }
            }],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')],
        ] + $this->lineRules(), [
            'inn.regex' => __('INN has 9 digits (PINFL: 14).'),
            'lines.required' => __('Add at least one item: fill in the form and press “Add”.'),
            'lines.min' => __('Add at least one item: fill in the form and press “Add”.'),
            'inn.unique' => __('This company is already on LabelStock. Open the link from your email, or sign in.'),
            'email.unique' => __('This email is already on LabelStock. Open the link from your email, or sign in.'),
        ], ['inn' => __('INN'), 'company' => __('Company name'), 'name' => __('Your name'), 'phone' => __('Phone'), 'email' => __('Email')] + $this->lineAttributes());
        RateLimiter::hit($key, 3600);

        [, $token] = $offers->create([
            'company' => $this->company, 'inn' => $this->inn, 'name' => trim($this->name),
            'phone' => $phone, 'email' => $this->email, 'locale' => app()->getLocale(), 'city' => $this->city ?: null,
        ], $this->lines);

        if ($this->found && $this->registryInfo?->verifies()) {
            QuickOffer::find($token)?->verifyByRegistry($this->registryInfo); // found in hippo.uz
        }

        // Step 3 on the same page: the offer link, and Telegram by QR / button (a one-time link for this login,
        // so it works even when the phone in Telegram is not the one typed here).
        $user = QuickOffer::find($token)?->users()->first();
        $this->offerToken = $token;
        $this->userId = $user?->id;
        $this->telegramLink = $user ? $linker->linkUrl($user) : null;
        $this->step = 3;
    }

    public function render(CompanyRegistry $registry): View
    {
        return view('livewire.storefront.quick-sell', $this->lineOptions() + [
            'registryOn' => $registry->isConfigured() && ! $this->registryDown,
        ])->layoutData(['seo' => Seo::content(__('Sell your labels'), __('Have labels you no longer need? List them on LabelStock in one form: sizes, quantity and your contacts. Free, no password.'), lroute('sell'), page: 'sell')]);
    }
}

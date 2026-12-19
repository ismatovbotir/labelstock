<?php

declare(strict_types=1);

namespace App\Livewire\Admin\Seller;

use App\Contracts\CompanyRegistry;
use App\Models\Country;
use App\Services\AdminAlerts;
use App\Support\Places;
use App\Support\Company\CompanyRegistryUnavailable;
use Illuminate\Validation\Rule;
use App\Services\SellerRegistration;
use App\Services\Telegram\SellerBot;
use InvalidArgumentException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * The seller's company: details and verification status (set by the super admin: INN, VAT),
 * and the company logo, which can be uploaded once the company is verified.
 */
#[Layout('components.layouts.admin')]
class CompanyProfile extends Component
{
    use WithFileUploads;

    /** PNG/JPG/WebP up to 1 MB. No SVG: it can carry scripts. */
    #[Validate('required|image|mimes:png,jpg,jpeg,webp|max:1024|dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000')]
    public $logo;

    public ?string $notice = null;

    /** The person filling the profile (this login): first name and surname. */
    public string $first_name = '';

    public string $last_name = '';

    public string $phone = '';

    public string $mobile_phone = '';

    /** Country → region → city (lists from PlacesSeeder). city_id is a city id or "other" (then city_other is typed). */
    public ?int $country_id = null;

    public ?int $region_id = null;

    public string $city_id = '';

    public string $city_other = '';

    public string $address = '';

    public string $about = '';

    public string $website = '';

    /** Own brand name: shown as the producer of labels, paper and ribbons when none is chosen. */
    public string $brand = '';

    public string $telegram = '';

    // New login without a company yet: INN → "Get info" (hippo.uz) → profile → save creates the company.
    public string $inn = '';

    public string $company = '';

    public ?string $director = null;

    public ?bool $vatPayer = null;

    /** The company was found in the business register by INN. */
    public bool $found = false;

    /** hippo.uz didn't answer: the seller types the name, the super admin checks it. */
    public bool $registryDown = false;

    /** A seller's own bot token from @BotFather (never shown back). */
    public string $botToken = '';

    /** @var list<string> */
    public array $botWarnings = [];

    public function mount(): void
    {
        abort_unless(auth()->user()->hasSellerRole(), 403);
        $seller = auth()->user()->seller;
        $this->notice = session('notice');
        $user = auth()->user();
        // Older logins have only "name": split it once as a starting point.
        $parts = preg_split('/\s+/', trim((string) $user->name), 2);
        $this->first_name = (string) ($user->first_name ?? (str_contains((string) $user->name, '@') ? '' : ($parts[0] ?? '')));
        $this->last_name = (string) ($user->last_name ?? (str_contains((string) $user->name, '@') ? '' : ($parts[1] ?? '')));
        $this->country_id = $seller?->country_id ?? Country::default()?->id;
        if (! $seller) {
            return;
        }
        $this->region_id = $seller->region_id;
        $this->city_id = $seller->city_id ? (string) $seller->city_id : ($seller->city_other ? 'other' : '');
        $this->city_other = (string) $seller->city_other;
        foreach (['phone', 'mobile_phone', 'address', 'about', 'website', 'telegram', 'brand'] as $field) {
            $this->{$field} = (string) $seller->{$field};
        }
    }

    /** "Get info": looks the INN up in the business register and fills the company details. */
    public function getInfo(CompanyRegistry $registry): void
    {
        abort_if(auth()->user()->seller_id !== null, 409);
        $this->inn = preg_replace('/\D/', '', $this->inn);
        $this->reset(['found', 'director', 'vatPayer']);
        if ($registry->isConfigured() && ! $this->registryDown) {
            $this->company = '';
        }
        $this->validate(['inn' => $this->innRules()], $this->innMessages(), ['inn' => __('INN')]);

        if (! $registry->isConfigured()) {
            return; // no register connected: the seller types the name
        }
        $info = $this->lookup($registry);
        if ($info) {
            $this->company = $info->name;
            $this->director = $info->director;
            $this->vatPayer = $info->vatPayer;
            $this->address = $this->address !== '' ? $this->address : (string) $info->address;
            if ($this->region_id === null) {
                $this->usePlace(Places::fromRegistry($info->city));
            }
            $this->found = true;
        } elseif (! $this->registryDown) {
            $this->addError('inn', __('This INN was not found in the business register. Check the number.'));
        }
    }

    public function updatedCountryId(): void
    {
        $this->reset(['region_id', 'city_id', 'city_other']);
    }

    /** A new region: its only city (Tashkent city) is picked at once, else the seller picks. */
    public function updatedRegionId(): void
    {
        $cities = Places::cities($this->region_id);
        $this->city_id = count($cities) === 1 ? (string) array_key_first($cities) : '';
        $this->city_other = '';
    }

    /** @param  array{country_id?: int, region_id?: int, city_id?: int}  $place */
    private function usePlace(array $place): void
    {
        if (isset($place['region_id'])) {
            $this->country_id = $place['country_id'];
            $this->region_id = $place['region_id'];
            $this->city_id = isset($place['city_id']) ? (string) $place['city_id'] : '';
        }
    }

    private function lookup(CompanyRegistry $registry): ?\App\Support\Company\CompanyInfo
    {
        try {
            return $registry->find($this->inn);
        } catch (CompanyRegistryUnavailable $e) {
            report($e);
            $this->registryDown = true;

            return null;
        }
    }

    private function innRules(): array
    {
        return ['required', 'regex:/^(\d{9}|\d{14})$/', Rule::unique('sellers', 'inn')];
    }

    private function innMessages(): array
    {
        return [
            'inn.regex' => __('INN has 9 digits (PINFL: 14).'),
            'inn.unique' => __('A company with this INN is already registered. Ask its staff or the LabelStock admin to add you.'),
        ];
    }

    /** First save for a new login: the company comes from the register (server-side), then the profile. */
    private function createCompany(array $profile, CompanyRegistry $registry, SellerRegistration $registration): void
    {
        $this->inn = preg_replace('/\D/', '', $this->inn);
        $this->validate(['inn' => $this->innRules()], $this->innMessages(), ['inn' => __('INN')]);

        $info = null;
        if ($registry->isConfigured() && ! $this->registryDown) {
            $info = $this->lookup($registry);
            if (! $info && ! $this->registryDown) {
                $this->addError('inn', __('Press “Get info” to load your company from the business register.'));

                return;
            }
            if ($info) {
                $this->company = $info->name;
                $this->vatPayer = $info->vatPayer;
            }
        }
        $this->validate(['company' => ['required', 'string', 'min:2', 'max:150']], [], ['company' => __('Company name')]);

        $seller = $registration->createCompany(auth()->user(), $profile + [
            'company' => $this->company, 'inn' => $this->inn, 'vat_payer' => $this->found ? $this->vatPayer : null,
        ]);
        if ($info?->verifies()) {
            $seller->verifyByRegistry($info); // found in hippo.uz: no manual check needed
        }

        $this->redirectRoute('admin.welcome', navigate: true);
    }

    /** Company details the seller keeps up to date. Name and INN come from the register and are fixed. */
    public function saveProfile(CompanyRegistry $registry, SellerRegistration $registration): void
    {
        $seller = auth()->user()->seller;
        $phone = SellerRegistration::normalizePhone($this->phone);
        $mobile = SellerRegistration::normalizePhone($this->mobile_phone);
        $phoneRule = fn ($normalized) => function ($attr, $value, $fail) use ($normalized) {
            if ($value !== '' && $normalized === null) {
                $fail(__('Enter an Uzbek phone number: +998 XX XXX XX XX.'));
            }
        };
        $this->telegram = ltrim(trim($this->telegram), '@');

        $person = $this->validate([
            'first_name' => ['required', 'string', 'min:2', 'max:60'],
            'last_name' => ['required', 'string', 'min:2', 'max:60'],
        ], [], ['first_name' => __('First name'), 'last_name' => __('Surname')]);
        $person = array_map(fn ($v) => trim(preg_replace('/\s+/', ' ', $v)), $person);
        auth()->user()->forceFill($person + ['name' => $person['first_name'].' '.$person['last_name']])->save();

        $data = $this->validate([
            'phone' => ['nullable', $phoneRule($phone)],
            'mobile_phone' => ['required', $phoneRule($mobile)],
            'country_id' => ['required', 'integer', Rule::exists('countries', 'id')],
            'region_id' => ['required', 'integer', Rule::exists('regions', 'id')->where('country_id', $this->country_id)],
            'city_id' => ['required', $this->city_id === 'other' ? 'in:other' : Rule::exists('cities', 'id')->where('region_id', $this->region_id)],
            'city_other' => ['required_if:city_id,other', 'nullable', 'string', 'max:80'],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'about' => ['required', 'string', 'min:20', 'max:2000'],
            'website' => ['nullable', 'url:http,https', 'max:255'],
            'brand' => ['nullable', 'string', 'max:80'],
            'telegram' => ['nullable', 'regex:/^[A-Za-z0-9_]{5,32}$/'],
        ], ['telegram.regex' => __('A Telegram username: 5–32 letters, digits or _.')], [

            'mobile_phone' => __('Mobile phone'), 'address' => __('Address'), 'about' => __('About the company'),
            'country_id' => __('Country'), 'region_id' => __('Region'), 'city_id' => __('City'), 'city_other' => __('City'),
        ]);
        $data['phone'] = $phone;
        $data['mobile_phone'] = $mobile;
        $data['city_other'] = $this->city_id === 'other' ? trim((string) $this->city_other) : null;
        $data['city_id'] = $this->city_id === 'other' ? null : (int) $this->city_id;
        $data = array_map(fn ($v) => $v === '' ? null : $v, $data);

        if (! $seller) {
            $this->createCompany($data, $registry, $registration);

            return;
        }

        $first = ! $seller->hasCompleteProfile();
        $seller->fill($data);
        $seller->profile_completed_at ??= now();
        $seller->save();

        if ($first) {
            $this->redirectRoute('admin.welcome', navigate: true);

            return;
        }
        $this->notice = __('Company profile saved.');
    }

    public function saveLogo(): void
    {
        $seller = auth()->user()->seller;
        abort_unless($seller->isVerified(), 403, __('The logo can be uploaded once your company is verified.'));
        $this->validate();

        $old = $seller->logo_path;
        $seller->forceFill(['logo_path' => $this->logo->store('logos', 'public')])->save();
        if ($old) {
            Storage::disk('public')->delete($old);
        }

        app(AdminAlerts::class)->send('logo_uploaded', ['seller' => $seller->name], route('admin.sellers'));
        $this->reset('logo');
        $this->notice = __('Logo saved. Buyers see it next to your company name.');
    }

    public function removeLogo(): void
    {
        $seller = auth()->user()->seller;
        if ($seller->logo_path) {
            Storage::disk('public')->delete($seller->logo_path);
            $seller->forceFill(['logo_path' => null])->save();
        }
        $this->notice = __('Logo removed.');
    }

    public function connectBot(SellerBot $bots): void
    {
        $seller = auth()->user()->seller;
        abort_unless($seller->isVerified(), 403);
        $this->validate(['botToken' => ['required', 'string', 'max:100']]);

        try {
            $this->botWarnings = $bots->connect($seller, $this->botToken);
        } catch (InvalidArgumentException $e) {
            $this->addError('botToken', $e->getMessage());

            return;
        }

        $this->reset('botToken');
        app(AdminAlerts::class)->send('seller_bot_connected', ['seller' => $seller->name, 'bot' => '@'.$seller->fresh()->bot?->username], route('admin.sellers'));
        $this->notice = __('Your bot is connected. Its menu button opens a catalog of only your products.');
    }

    public function syncBot(SellerBot $bots): void
    {
        $seller = auth()->user()->seller;
        abort_unless($seller->hasOwnBot(), 404);
        $this->botWarnings = $bots->sync($seller);
        $this->notice = $this->botWarnings ? null : __('The bot is updated.');
    }

    public function disconnectBot(SellerBot $bots): void
    {
        $bots->disconnect(auth()->user()->seller);
        $this->botWarnings = [];
        $this->notice = __('The bot is disconnected.');
    }

    public function render(): View
    {
        return view('livewire.admin.seller.company-profile', [
            'seller' => auth()->user()->seller?->fresh(['verifier']),
            'registryOn' => app(CompanyRegistry::class)->isConfigured() && ! $this->registryDown,
            'countries' => Places::countries(),
            'regions' => Places::regions($this->country_id),
            'cities' => Places::cities($this->region_id),
        ])
            ->title(__('Company'));
    }
}

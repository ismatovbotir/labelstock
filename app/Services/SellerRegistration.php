<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\Role;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Self-serve sign-up in two steps:
 *  1. login: language, email and password (no company yet);
 *  2. company: from the Company page, by INN (hippo.uz fills the name and address). The company is
 *     pending until the super admin checks the INN and VAT status; super admins are alerted in Telegram.
 */
final class SellerRegistration
{
    public function registerLogin(string $email, string $password, ?string $locale = null): User
    {
        $email = mb_strtolower(trim($email));
        $user = new User(['name' => Str::limit(Str::before($email, '@'), 100, ''), 'email' => $email, 'password' => $password]);
        $user->forceFill(['role' => Role::Seller, 'seller_id' => null, 'locale' => $locale])->save();

        return $user;
    }

    /**
     * @param  array{company: string, inn: string, vat_payer?: ?bool, phone?: ?string, mobile_phone: string, country_id: int, region_id: int, city_id: ?int, city_other: ?string, address: string, about: string, website?: ?string, telegram?: ?string}  $data
     */
    public function createCompany(User $user, array $data): Seller
    {
        return DB::transaction(function () use ($user, $data): Seller {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_if($user->seller_id !== null, 409, 'This login already has a company.');

            $seller = new Seller([
                'name' => $data['company'],
                'inn' => $data['inn'],
                'vat_payer' => $data['vat_payer'] ?? null,
                'phone' => $data['phone'] ?? null,
                'mobile_phone' => $data['mobile_phone'],
                'email' => $user->email,
                'country_id' => $data['country_id'],
                'region_id' => $data['region_id'],
                'city_id' => $data['city_id'] ?? null,
                'city_other' => $data['city_other'] ?? null,
                'address' => $data['address'],
                'about' => $data['about'],
                'website' => $data['website'] ?? null,
                'telegram' => $data['telegram'] ?? null,
                'status' => 'pending',
            ]);
            $seller->slug = $this->uniqueSlug($data['company']);
            $seller->profile_completed_at = now();
            $seller->save();

            $user->forceFill(['seller_id' => $seller->id])->save();

            return $seller;
        });
    }

    private function uniqueSlug(string $company): string
    {
        $base = Str::slug($company) ?: 'seller';
        $slug = $base;
        for ($i = 2; Seller::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** "+998 (90) 123-45-67", "90 123 45 67" → "+998901234567"; null if it isn't an Uzbek number. */
    public static function normalizePhone(string $phone): ?string
    {
        $digits = preg_replace('/\D/', '', $phone);
        if (strlen($digits) === 9) {
            $digits = '998'.$digits;
        }

        return preg_match('/^998\d{9}$/', $digits) ? '+'.$digits : null;
    }
}

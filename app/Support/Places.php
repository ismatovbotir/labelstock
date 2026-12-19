<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\City;
use App\Models\Country;
use App\Models\Region;
use App\Support\Company\HippoCompanyRegistry;
use Illuminate\Support\Str;

/** Country → region → city choices for the company address, and the region a business register gives. */
final class Places
{
    /**
     * The place a business register (hippo.uz) gives: a region name ("Samarqand viloyati", "Toshkent" = Tashkent city).
     * Returns the country and region ids, plus the city when the region has only one (Tashkent city). Empty when unknown.
     *
     * @return array{country_id?: int, region_id?: int, city_id?: int}
     */
    public static function fromRegistry(?string $name): array
    {
        $name = trim((string) $name);
        if ($name === '') {
            return [];
        }
        $code = array_search($name, HippoCompanyRegistry::REGIONS, true);
        $region = $code !== false ? Region::where('code', $code)->first() : null;
        $region ??= Region::all()->first(fn (Region $r) => collect($r->translationsOf('name'))
            ->contains(fn ($v) => self::key($v) === self::key($name)));
        if (! $region) {
            return [];
        }
        $cities = $region->cities()->pluck('id');

        return array_filter(['country_id' => $region->country_id, 'region_id' => $region->id, 'city_id' => $cities->count() === 1 ? $cities->first() : null]);
    }

    /** @return array<int, string> id => name, in the current language */
    public static function countries(): array
    {
        return Country::orderBy('sort')->orderBy('name')->get()->mapWithKeys(fn (Country $c) => [$c->id => $c->t('name')])->all();
    }

    /** @return array<int, string> */
    public static function regions(?int $countryId): array
    {
        return $countryId ? Region::where('country_id', $countryId)->orderBy('sort')->orderBy('name')->get()
            ->mapWithKeys(fn (Region $r) => [$r->id => $r->t('name')])->all() : [];
    }

    /** @return array<int, string> the centre first */
    public static function cities(?int $regionId): array
    {
        return $regionId ? City::where('region_id', $regionId)->orderByDesc('is_center')->orderBy('sort')->orderBy('name')->get()
            ->mapWithKeys(fn (City $c) => [$c->id => $c->t('name')])->all() : [];
    }

    private static function key(string $value): string
    {
        return Str::lower(preg_replace("/[\s'‘ʻ’`]+/u", '', $value));
    }
}

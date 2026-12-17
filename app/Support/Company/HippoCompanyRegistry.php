<?php

declare(strict_types=1);

namespace App\Support\Company;

use App\Contracts\CompanyRegistry;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * hippo.uz roaming reference: GET {HIPPO_URL}/company/get/{inn}, with "Authorization: Basic {HIPPO_TOKEN}" or HTTP basic auth (username + password).
 * Found companies are cached for a day, unknown INNs for 10 minutes.
 */
final class HippoCompanyRegistry implements CompanyRegistry
{
    public function __construct(
        private readonly ?string $baseUrl,
        private readonly ?string $username,
        private readonly ?string $password,
        private readonly ?string $token = null,
    ) {}

    public function isConfigured(): bool
    {
        return filled($this->baseUrl) && (filled($this->token) || (filled($this->username) && filled($this->password)));
    }

    /** @throws CompanyRegistryUnavailable when hippo.uz can't be reached or refuses the credentials */
    public function find(string $inn): ?CompanyInfo
    {
        if (! $this->isConfigured() || ! preg_match('/^(\d{9}|\d{14})$/', $inn)) {
            return null;
        }

        $key = 'hippo:company:'.$inn;
        if (Cache::has($key)) {
            $cached = Cache::get($key);

            return $cached === false ? null : $cached;
        }

        $info = $this->fetch($inn);
        Cache::put($key, $info ?? false, $info ? now()->addDay() : now()->addMinutes(10));

        return $info;
    }

    private function fetch(string $inn): ?CompanyInfo
    {
        try {
            $request = filled($this->token)
                ? Http::withToken((string) $this->token, 'Basic')
                : Http::withBasicAuth((string) $this->username, (string) $this->password);
            $response = $request
                ->acceptJson()->connectTimeout(3)->timeout(5)->retry(1, 200, throw: false)
                ->get(rtrim((string) $this->baseUrl, '/').'/company/get/'.$inn);
        } catch (ConnectionException $e) {
            throw new CompanyRegistryUnavailable('hippo.uz is unreachable: '.$e->getMessage(), 0, $e);
        }

        if ($response->status() === 404) {
            return null;
        }
        if ($response->failed()) {
            Log::warning('hippo.uz lookup failed', ['inn' => $inn, 'status' => $response->status()]);
            throw new CompanyRegistryUnavailable('hippo.uz answered '.$response->status());
        }

        $data = $response->json();
        $info = is_array($data) ? self::parse($data) : null;
        if ($info === null && filled($data)) {
            // A shape we don't know yet: keep the keys (not the values) so the mapping can be fixed.
            Log::notice('hippo.uz: unrecognised company response', ['inn' => $inn, 'keys' => is_array($data) ? array_keys(Arr::dot($data)) : gettype($data)]);
        }

        return $info;
    }

    /** Reads the company from the answer; tolerant of wrappers (data/result/company) and naming styles. */
    public static function parse(array $data): ?CompanyInfo
    {
        foreach (['data', 'result', 'company', 'payload'] as $wrap) {
            if (isset($data[$wrap]) && is_array($data[$wrap]) && ! array_is_list($data[$wrap])) {
                $data = $data[$wrap];
            }
        }
        $flat = [];
        foreach (Arr::dot($data) as $k => $v) {
            $flat[strtolower(str_replace(['_', '-'], '', (string) $k))] = $v;
        }
        $pick = function (array $keys) use ($flat): ?string {
            foreach ($keys as $k) {
                $v = $flat[$k] ?? null;
                if (is_scalar($v) && trim((string) $v) !== '') {
                    return trim((string) $v);
                }
            }

            return null;
        };

        $name = $pick(['shortname', 'name', 'companyname', 'fullname', 'title', 'nameru', 'nameuz']);
        if ($name === null) {
            return null;
        }

        $vat = null;
        foreach (['isvat', 'vatpayer', 'isvatpayer', 'vat', 'vatstatus', 'statusvat'] as $k) {
            if (array_key_exists($k, $flat) && $flat[$k] !== null && $flat[$k] !== '') {
                $vat = filter_var($flat[$k], FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? (is_numeric($flat[$k]) ? (int) $flat[$k] > 0 : null);
                break;
            }
        }
        if ($vat === null && ($code = $pick(['vatregcode', 'vatcode', 'vatnumber', 'vatregnumber']))) {
            $vat = true; // a VAT registration code means a VAT payer
        }

        return new CompanyInfo(
            name: html_entity_decode($name, ENT_QUOTES),
            director: $pick(['director', 'directorname', 'directorfullname', 'head', 'manager']),
            address: $pick(['address', 'legaladdress', 'fulladdress']),
            city: $pick(['regionname', 'region', 'city', 'ns10name', 'districtname']) ?? self::regionFromDistrict($pick(['districtid', 'district', 'ns11code'])),
            vatPayer: $vat,
            registeredOn: $pick(['registrationdate', 'regdate', 'registeredat', 'createdat']),
            // status_code 0 = active; anything else (liquidated, suspended…) is not auto-verified.
            active: ($status = $pick(['statuscode'])) === null ? null : (int) $status === 0,
        );
    }

    /**
     * hippo.uz gives only a district id (e.g. 2605); its first two digits are the region code. Tashkent city is
     * exact; elsewhere this is the region, which the seller can refine.
     */
    public const REGIONS = [
        '03' => "Andijon viloyati", '06' => 'Buxoro viloyati', '08' => 'Jizzax viloyati', '10' => 'Qashqadaryo viloyati',
        '12' => 'Navoiy viloyati', '14' => 'Namangan viloyati', '18' => 'Samarqand viloyati', '22' => 'Surxondaryo viloyati',
        '24' => 'Sirdaryo viloyati', '26' => 'Toshkent', '27' => 'Toshkent viloyati', '30' => "Farg'ona viloyati",
        '33' => 'Xorazm viloyati', '35' => "Qoraqalpog'iston Respublikasi",
    ];

    public static function regionFromDistrict(?string $districtId): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $districtId);

        return strlen($digits) >= 3 ? (self::REGIONS[str_pad(substr($digits, 0, strlen($digits) - 2), 2, '0', STR_PAD_LEFT)] ?? null) : null;
    }
}

<?php

namespace Tests\Feature\Auth;

use App\Contracts\CompanyRegistry;
use App\Support\Company\HippoCompanyRegistry;
use Illuminate\Support\Facades\Http;
use Tests\Feature\Admin\AdminTestCase;

/** hippo.uz company lookup by INN: basic auth, parsing, caching, and sign-up when it is down. */
class HippoRegistryTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['services.hippo' => ['url' => 'https://hippo.test/api', 'username' => 'u', 'password' => 'p']]);
    }

    public function test_finds_company_with_basic_auth_and_caches_it(): void
    {
        Http::fake(['hippo.test/api/company/get/306123456' => Http::response(['data' => [
            'tin' => '306123456', 'name' => '"ETIKET PRINT" MCHJ', 'address' => 'Toshkent sh., Chilonzor', 'director' => 'Aliyev A.', 'vatRegCode' => '326010012345',
        ]])]);
        $registry = app(CompanyRegistry::class);

        $info = $registry->find('306123456');
        $registry->find('306123456');

        $this->assertSame('"ETIKET PRINT" MCHJ', $info->name);
        $this->assertSame('Aliyev A.', $info->director);
        $this->assertTrue($info->vatPayer);
        Http::assertSentCount(1);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Basic '.base64_encode('u:p')));
    }

    public function test_not_configured_without_credentials(): void
    {
        config(['services.hippo.password' => null]);
        $this->assertFalse(app(CompanyRegistry::class)->isConfigured());
    }

    public function test_parses_common_shapes(): void
    {
        $this->assertSame('ACME', HippoCompanyRegistry::parse(['result' => ['company_name' => 'ACME', 'is_vat' => false]])->name);
        $this->assertFalse(HippoCompanyRegistry::parse(['result' => ['company_name' => 'ACME', 'is_vat' => false]])->vatPayer);
        $this->assertNull(HippoCompanyRegistry::parse(['error' => 'x']));
    }

    public function test_token_is_sent_as_basic_authorization_header(): void
    {
        \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::response(['name' => 'TOKEN CO'])]);
        $registry = new \App\Support\Company\HippoCompanyRegistry('https://hippo.test/api', 'user', 'pass', 'secret-token');

        $this->assertTrue($registry->isConfigured());
        $this->assertSame('TOKEN CO', $registry->find('303414502')?->name);
        \Illuminate\Support\Facades\Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Basic secret-token')
            && $r->url() === 'https://hippo.test/api/company/get/303414502');

        // A token alone is enough to switch the register on.
        $this->assertTrue((new \App\Support\Company\HippoCompanyRegistry('https://hippo.test/api', null, null, 't'))->isConfigured());
        $this->assertFalse((new \App\Support\Company\HippoCompanyRegistry('https://hippo.test/api', null, null, null))->isConfigured());
    }

    public function test_city_comes_from_the_district_region_code(): void
    {
        $info = \App\Support\Company\HippoCompanyRegistry::parse(['inn' => '303414502', 'short_name' => '"RSG" MCHJ', 'district_id' => 2605]);
        $this->assertSame('Toshkent', $info->city);
        $this->assertSame('Samarqand viloyati', \App\Support\Company\HippoCompanyRegistry::regionFromDistrict('1812'));
        $this->assertSame('Andijon viloyati', \App\Support\Company\HippoCompanyRegistry::regionFromDistrict('305'));
        $this->assertNull(\App\Support\Company\HippoCompanyRegistry::regionFromDistrict('9901'));
        $this->assertNull(\App\Support\Company\HippoCompanyRegistry::regionFromDistrict(null));
    }

    public function test_closed_company_is_not_auto_verified(): void
    {
        $this->assertTrue(\App\Support\Company\HippoCompanyRegistry::parse(['short_name' => 'A', 'status_code' => 0])->verifies());
        $this->assertFalse(\App\Support\Company\HippoCompanyRegistry::parse(['short_name' => 'A', 'status_code' => 2])->verifies());
        $this->assertTrue(\App\Support\Company\HippoCompanyRegistry::parse(['short_name' => 'A'])->verifies());
    }
}

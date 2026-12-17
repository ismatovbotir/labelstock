<?php

declare(strict_types=1);

namespace App\Support\Company;

use App\Contracts\CompanyRegistry;

/** Used until a real register (hippo.uz) is connected: finds nothing, so sellers type their details. */
final class NullCompanyRegistry implements CompanyRegistry
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function find(string $inn): ?CompanyInfo
    {
        return null;
    }
}

<?php

declare(strict_types=1);

namespace App\Contracts;

use App\Support\Company\CompanyInfo;

/**
 * Looks a company up by its INN in a public business register, so sign-up and verification
 * don't retype what the register already knows. Planned driver: hippo.uz (needs an API key).
 */
interface CompanyRegistry
{
    /** False until the register (hippo.uz) is connected; sign-up then lets the seller type the company name. */
    public function isConfigured(): bool;

    /** Null when the register is not configured, unreachable, or has no such INN. */
    public function find(string $inn): ?CompanyInfo;
}

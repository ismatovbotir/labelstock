<?php

declare(strict_types=1);

namespace App\Support\Company;

/** What a business register returns for one INN. Every field but the name is optional. */
final readonly class CompanyInfo
{
    public function __construct(
        public string $name,
        public ?string $director = null,
        public ?string $address = null,
        public ?string $city = null,
        public ?bool $vatPayer = null,
        public ?string $registeredOn = null,
        public ?bool $active = null,
    ) {}

    /** Found in the register and not marked closed/liquidated: enough to verify the company without the admin. */
    public function verifies(): bool
    {
        return $this->active !== false;
    }
}

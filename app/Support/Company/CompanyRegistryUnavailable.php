<?php

declare(strict_types=1);

namespace App\Support\Company;

use RuntimeException;

/** The register could not answer (network error, timeout, 5xx, bad credentials). Not the same as "no such INN". */
final class CompanyRegistryUnavailable extends RuntimeException {}

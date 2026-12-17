<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** The message is safe to show to the super admin. */
class TranslationFailed extends RuntimeException {}

<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

/** An AI picture could not be made; the message is safe to show to the super admin. */
class ImageGenerationFailed extends RuntimeException {}

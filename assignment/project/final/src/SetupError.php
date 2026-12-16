<?php
declare(strict_types=1);

namespace App;

/**
 * Thrown when the settings are missing or wrong. The message names a file or a key,
 * never a value, so it is safe to write in the log.
 */
final class SetupError extends \RuntimeException
{
}

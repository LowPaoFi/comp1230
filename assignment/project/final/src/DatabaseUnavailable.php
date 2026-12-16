<?php
declare(strict_types=1);

namespace App;

/** Thrown only when the connection to the database fails. The app answers 503. */
final class DatabaseUnavailable extends \RuntimeException
{
}

<?php

declare(strict_types=1);

namespace Eppresso\Log;

/**
 * Thrown by FileLogger when the log file cannot be opened, locked or written.
 */
final class LogWriteException extends \RuntimeException
{
}

<?php

/**
 * Worker process of the multi-process tests: sends N domain checks with a RegistroItClient
 * that shares its session through a FileSessionStore.
 *
 * Usage: php worker.php <base URL> <state file> <number of commands> [<slots>]
 *
 * With <slots>, the requests go through a FileSemaphore with that many slots.
 */

declare(strict_types=1);

use Eppresso\Client\RegistroItClient;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Session\FileSessionStore;

require dirname(__DIR__, 3) . '/vendor/autoload.php';

[, $baseUrl, $statePath, $count, $slots] = array_pad($argv, 5, '');

$client = new RegistroItClient(
    baseUrl:            $baseUrl,
    login:              'registrar',
    password:           'secret123',
    sessionStore:       new FileSessionStore($statePath),
    concurrencyLimiter: $slots !== '' ? new FileSemaphore($statePath . '.slots', (int) $slots) : null,
);

for ($i = 0; $i < (int) $count; $i++) {
    $client->execute(new DomainCheck(['esempio.it']));
}

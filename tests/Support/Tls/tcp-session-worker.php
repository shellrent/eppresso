<?php

/**
 * One process of the connection limit test: connects through FileSemaphore::forAccount(), sends a
 * command, waits, closes. Usage: php tcp-session-worker.php <port> <ca.pem> <lock directory> <slots>
 */

declare(strict_types=1);

require dirname(__DIR__, 3) . '/vendor/autoload.php';

use Eppresso\Client\EppClient;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Transport\TlsOptions;

[, $port, $caFile, $lockDirectory, $slots] = $argv;

$client = EppClient::overTls(
    tls:               new TlsOptions('127.0.0.1', (int) $port, peerName: 'localhost', caFile: $caFile),
    login:             'registrar',
    password:          'secret123',
    connectionLimiter: FileSemaphore::forAccount($lockDirectory, '127.0.0.1', 'registrar', (int) $slots, 20.0),
);

$client->executeRaw(new DomainCheck(['example.com']));
$client->executeRaw(new DomainCheck(['example.net']));
$client->close();

echo "ok\n";

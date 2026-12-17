<?php

/**
 * Measures an EPP server over TCP/TLS (RFC 5734): TCP connect, TLS handshake, greeting and
 * <hello>, and optionally login and logout, from a host registered with the registry. A
 * development tool written for ADR 0001, not part of the library (see TlsStreamTransport).
 *
 * Usage:
 *   php tools/epp-tls-probe.php <host> [port=700] [rounds=3]
 *
 * Login and logout are measured only when EPP_LOGIN and EPP_PASSWORD are set in the environment
 * (never pass credentials as arguments: they end up in the shell history and in `ps`). A client
 * certificate (.it.com, gTLDs) is used when EPP_CERT (PEM with the key, or certificate only with
 * EPP_KEY) is set. The server only accepts registered IP addresses.
 */

declare(strict_types=1);

$host   = $argv[1] ?? '';
$port   = (int) ($argv[2] ?? 700);
$rounds = max(1, (int) ($argv[3] ?? 3));

if ($host === '') {
    fwrite(STDERR, "Usage: php tools/epp-tls-probe.php <host> [port=700] [rounds=3]\n");
    exit(2);
}

$login    = getenv('EPP_LOGIN') ?: null;
$password = getenv('EPP_PASSWORD') ?: null;
$crypto   = STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT;

/**
 * Reads exactly $length bytes: fread() on a TLS stream may return fewer.
 *
 * @param resource $stream
 */
$readExactly = static function ($stream, int $length): string {
    $data = '';
    while (strlen($data) < $length) {
        $chunk = fread($stream, $length - strlen($data));
        if ($chunk === false || $chunk === '') {
            $meta = stream_get_meta_data($stream);
            throw new RuntimeException($meta['timed_out'] ? 'read timeout' : sprintf(
                'connection closed after %d of %d bytes',
                strlen($data),
                $length,
            ));
        }
        $data .= $chunk;
    }

    return $data;
};

/**
 * @param resource $stream
 */
$readFrame = static function ($stream) use ($readExactly): string {
    $header = unpack('Nlength', $readExactly($stream, 4));
    $length = is_array($header) && is_int($header['length']) ? $header['length'] : 0;
    if ($length <= 4 || $length > 16 * 1024 * 1024) {
        throw new RuntimeException("invalid frame length {$length}");
    }

    return $readExactly($stream, $length - 4);
};

/**
 * Writes the frame with a length in bytes, looping over partial writes.
 *
 * @param resource $stream
 */
$writeFrame = static function ($stream, string $xml): void {
    $data = pack('N', strlen($xml) + 4) . $xml;
    for ($offset = 0; $offset < strlen($data); $offset += $written) {
        $written = fwrite($stream, substr($data, $offset));
        if ($written === false || $written === 0) {
            throw new RuntimeException('write failed');
        }
    }
};

$eppMessage = static fn (string $body): string => '<?xml version="1.0" encoding="UTF-8" standalone="no"?>'
    . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0">' . $body . '</epp>';

$resultOf = static fn (string $xml): string => preg_match(
    '~<result code="(\d+)">\s*<msg[^>]*>([^<]*)~',
    $xml,
    $match,
) === 1 ? $match[1] . ' ' . $match[2] : 'no result';

$milliseconds = static fn (int|float $from): string => sprintf('%.0f ms', (hrtime(true) - $from) / 1e6);

for ($round = 1; $round <= $rounds; $round++) {
    $ssl = [
        'verify_peer'       => true,
        'verify_peer_name'  => true,
        'peer_name'         => $host,
        'crypto_method'     => $crypto,
    ];
    if (getenv('EPP_CERT')) {
        $ssl['local_cert'] = getenv('EPP_CERT');
        if (getenv('EPP_KEY')) {
            $ssl['local_pk'] = getenv('EPP_KEY');
        }
    }

    $steps = [];
    $start = hrtime(true);
    $tcp   = @stream_socket_client(
        "tcp://{$host}:{$port}",
        $errno,
        $errstr,
        15,
        STREAM_CLIENT_CONNECT,
        stream_context_create(['ssl' => $ssl]),
    );
    if ($tcp === false) {
        echo "round {$round}: TCP connect failed: {$errstr} ({$errno})\n";
        continue;
    }
    $steps[] = 'tcp ' . $milliseconds($start);
    stream_set_timeout($tcp, 30);

    try {
        $start = hrtime(true);
        if (@stream_socket_enable_crypto($tcp, true, $crypto) !== true) {
            throw new RuntimeException('TLS handshake failed (unregistered IP or TLS settings)');
        }
        $cryptoMeta = stream_get_meta_data($tcp)['crypto'] ?? [];
        $steps[]     = sprintf(
            'tls %s (%s %s)',
            $milliseconds($start),
            $cryptoMeta['protocol'] ?? '?',
            $cryptoMeta['cipher_name'] ?? '?',
        );

        $start    = hrtime(true);
        $greeting = $readFrame($tcp);
        $steps[]  = 'greeting ' . $milliseconds($start) . ' (' . strlen($greeting) . ' bytes)';

        $start = hrtime(true);
        $writeFrame($tcp, $eppMessage('<hello/>'));
        $readFrame($tcp);
        $steps[] = 'hello ' . $milliseconds($start);

        if ($login !== null && $password !== null) {
            $start = hrtime(true);
            $writeFrame($tcp, $eppMessage(
                '<command><login><clID>' . htmlspecialchars($login, ENT_XML1) . '</clID><pw>'
                . htmlspecialchars($password, ENT_XML1) . '</pw><options><version>1.0</version>'
                . '<lang>en</lang></options><svcs><objURI>urn:ietf:params:xml:ns:domain-1.0</objURI>'
                . '<objURI>urn:ietf:params:xml:ns:contact-1.0</objURI></svcs></login>'
                . '<clTRID>probe-' . bin2hex(random_bytes(6)) . '</clTRID></command>',
            ));
            $steps[] = 'login ' . $milliseconds($start) . ' [' . $resultOf($readFrame($tcp)) . ']';

            $start = hrtime(true);
            $writeFrame($tcp, $eppMessage('<command><logout/><clTRID>probe-' . bin2hex(random_bytes(6))
                . '</clTRID></command>'));
            $steps[] = 'logout ' . $milliseconds($start) . ' [' . $resultOf($readFrame($tcp)) . ']';
        }
    } catch (RuntimeException $e) {
        $steps[] = 'error: ' . $e->getMessage();
    } finally {
        fclose($tcp);
    }

    echo "round {$round}: " . implode(', ', $steps) . "\n";
}

<?php

/**
 * Local EPP server over TLS (RFC 5734) for the TlsStreamTransport tests, started by LocalEppServer
 * in a separate process. Usage: php epp-tls-server.php <scenario> <server.pem> <ca.pem>
 *
 * It prints the port it listens on, serves one connection according to the scenario and exits.
 */

declare(strict_types=1);

[, $scenario, $serverPem, $caFile] = $argv + [null, 'echo', '', ''];

$ssl = [
    'local_cert'    => $serverPem,
    'crypto_method' => STREAM_CRYPTO_METHOD_TLSv1_2_SERVER
        | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_SERVER') ? STREAM_CRYPTO_METHOD_TLSv1_3_SERVER : 0),
];
if ($scenario === 'tls12') {
    $ssl['crypto_method'] = STREAM_CRYPTO_METHOD_TLSv1_2_SERVER; // as EURid (§2.4)
}
if ($scenario === 'client-cert') {
    $ssl += ['verify_peer' => true, 'verify_peer_name' => false, 'cafile' => $caFile];
}

$server = stream_socket_server(
    'tcp://127.0.0.1:0',
    $errno,
    $errstr,
    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN,
    stream_context_create(['ssl' => $ssl]),
);
if ($server === false) {
    fwrite(STDERR, "listen failed: {$errstr}\n");
    exit(1);
}
$name = (string) stream_socket_get_name($server, false);
echo substr($name, (int) strrpos($name, ':') + 1), "\n";
fflush(STDOUT);

$client = @stream_socket_accept($server, 15);
if ($client === false) {
    exit(1);
}
stream_set_timeout($client, 15);
if (@stream_socket_enable_crypto($client, true, $ssl['crypto_method']) !== true) {
    exit(0); // e.g. client certificate missing
}

$frame = static fn (string $xml): string => pack('N', strlen($xml) + 4) . $xml;
$epp   = static fn (string $body): string => '<?xml version="1.0" encoding="UTF-8"?>'
    . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0">' . $body . '</epp>';
$greeting = $epp('<greeting><svID>Test server Città àèé</svID><svDate>2026-12-15T00:00:00Z</svDate></greeting>');

$readExactly = static function ($stream, int $length): ?string {
    $data = '';
    while (strlen($data) < $length) {
        $chunk = fread($stream, max(1, $length - strlen($data)));
        if ($chunk === false || $chunk === '') {
            if (feof($stream) || stream_get_meta_data($stream)['timed_out']) {
                return null;
            }
            continue;
        }
        $data .= $chunk;
    }

    return $data;
};
$readRequest = static function ($stream) use ($readExactly): ?string {
    $header = $readExactly($stream, 4);
    if ($header === null) {
        return null;
    }
    $unpacked = unpack('Nlength', $header);
    $length   = is_array($unpacked) && is_int($unpacked['length']) ? $unpacked['length'] : 0;

    return $length > 4 ? $readExactly($stream, $length - 4) : null;
};
$writeInFragments = static function ($stream, string $data, int $size): void {
    for ($offset = 0; $offset < strlen($data); $offset += $size) {
        fwrite($stream, substr($data, $offset, $size));
        fflush($stream);
        usleep(200);
    }
};

if ($scenario === 'idle-close') {
    fwrite($client, $frame($greeting));
    usleep(100_000);
    fclose($client);
    exit(0);
}

fwrite($client, $frame($greeting));

while (($request = $readRequest($client)) !== null) {
    switch ($scenario) {
        case 'bad-header':
            fwrite($client, pack('N', 2));
            usleep(500_000);
            exit(0);
        case 'huge-header':
            fwrite($client, pack('N', 100 * 1024 * 1024) . 'partial');
            usleep(500_000);
            exit(0);
        case 'close-after-request':
            fclose($client);
            exit(0);
        case 'silent':
            sleep(5);
            exit(0);
    }

    if (str_contains($request, '<hello')) {
        fwrite($client, $frame($greeting));
    } elseif (str_contains($request, '<logout')) {
        fwrite($client, $frame($epp('<response><result code="1500"><msg>Command completed successfully; '
            . 'ending session</msg></result></response>')));
        fclose($client);
        exit(0);
    } elseif (str_contains($request, '<big/>')) {
        $padding = str_repeat('<value>' . str_repeat('àèìòù', 20) . '</value>', 1000);
        $writeInFragments($client, $frame($epp('<response><result code="1000"><msg>big</msg>' . $padding
            . '</result></response>')), 997);
    } else {
        fwrite($client, $frame($epp(sprintf(
            '<response><result code="1000"><msg>bytes=%d md5=%s Città</msg></result></response>',
            strlen($request),
            md5($request),
        ))));
    }
}

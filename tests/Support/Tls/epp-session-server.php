<?php

/**
 * Local EPP server over TLS that serves several connections at once, for the TCP session tests;
 * scenario "credit" adds a Registro.it credit to the login response; scenario "loginsec"
 * behaves like .it.com with the Login Security Extension.
 * Usage: php epp-session-server.php <scenario> <server.pem> <stats.json>
 *
 * It prints its port, then serves until it has been idle for 3 seconds (or 60 seconds pass),
 * writing what it saw to stats.json: connections, the highest number of concurrent ones, the
 * passwords (also loginSec:pw) and the declared services of the logins, the commands and the
 * logouts. The greeting announces the domain, contact and host objects and no extension; in the
 * "loginsec" scenario also the .it.com extensions, loginSec included.
 *
 * Scenarios: normal; drop-idle (closes the connection after the first command it answers);
 * drop-after-request (on the first connection, reads the first command and closes without an
 * answer); closing-2500 (answers 2500 to the first command and closes); slow (every answer after
 * 300 ms); loginsec (answers 2003 to "[LOGIN-SECURITY]" without loginSec:pw, otherwise 1000 with
 * the loginSecData of the .it.com manual v1.9 §2 and an expired-key error event); eurid-kick
 * (ends the session of the first connection after its first answer, keeping the connection open,
 * and answers the commands without a session as the EURid tryout does: 2201 "Not logged in.").
 */

declare(strict_types=1);

[, $scenario, $serverPem, $statsFile] = $argv + [null, 'normal', '', ''];

$crypto = STREAM_CRYPTO_METHOD_TLSv1_2_SERVER
    | (defined('STREAM_CRYPTO_METHOD_TLSv1_3_SERVER') ? STREAM_CRYPTO_METHOD_TLSv1_3_SERVER : 0);
$server = stream_socket_server(
    'tcp://127.0.0.1:0',
    $errno,
    $errstr,
    STREAM_SERVER_BIND | STREAM_SERVER_LISTEN,
    stream_context_create(['ssl' => ['local_cert' => $serverPem, 'crypto_method' => $crypto]]),
);
if ($server === false) {
    fwrite(STDERR, "listen failed: {$errstr}\n");
    exit(1);
}
$name = (string) stream_socket_get_name($server, false);
echo substr($name, (int) strrpos($name, ':') + 1), "\n";
fflush(STDOUT);

$stats = ['connections' => 0, 'maxConcurrent' => 0, 'logins' => [], 'commands' => [], 'logouts' => 0];
$save  = static function () use (&$stats, $statsFile): void {
    file_put_contents($statsFile . '.tmp', (string) json_encode($stats));
    rename($statsFile . '.tmp', $statsFile);
};
$save();

$frame = static fn (string $xml): string => pack('N', strlen($xml) + 4) . $xml;
$epp   = static fn (string $body): string => '<?xml version="1.0" encoding="UTF-8"?>'
    . '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0">' . $body . '</epp>';
$greeting = $epp('<greeting><svID>Session test server</svID><svDate>2026-12-16T00:00:00Z</svDate>'
    . '<svcMenu><version>1.0</version><lang>en</lang>'
    . '<objURI>urn:ietf:params:xml:ns:domain-1.0</objURI><objURI>urn:ietf:params:xml:ns:contact-1.0</objURI>'
    . '<objURI>urn:ietf:params:xml:ns:host-1.0</objURI>'
    . ($scenario === 'loginsec'
        ? '<svcExtension><extURI>urn:ietf:params:xml:ns:secDNS-1.1</extURI>'
            . '<extURI>urn:ietf:params:xml:ns:epp:fee-1.0</extURI><extURI>urn:ietf:params:xml:ns:rgp-1.0</extURI>'
            . '<extURI>urn:ietf:params:xml:ns:launch-1.0</extURI>'
            . '<extURI>urn:ietf:params:xml:ns:epp:secure-authinfo-transfer-1.0</extURI>'
            . '<extURI>urn:ietf:params:xml:ns:epp:unhandled-namespaces-1.0</extURI>'
            . '<extURI>urn:ietf:params:xml:ns:epp:loginSec-1.0</extURI></svcExtension>'
        : '')
    . '</svcMenu></greeting>');
$result = static fn (int $code, string $msg, string $sv): string => $epp(sprintf(
    '<response><result code="%d"><msg>%s</msg></result><trID><svTRID>%s</svTRID></trID></response>',
    $code,
    $msg,
    $sv,
));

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

/** @var array<int, resource> $clients */
$clients    = [];
/** @var array<int, bool> $loggedIn */
$loggedIn   = [];
/** @var array<int, int> $answered */
$answered   = [];
$started    = microtime(true);
$lastActive = microtime(true);

while (microtime(true) - $started < 60 && ($clients !== [] || microtime(true) - $lastActive < 3)) {
    $read = [$server];
    foreach ($clients as $client) {
        $read[] = $client;
    }
    $write  = null;
    $except = null;
    if (@stream_select($read, $write, $except, 0, 200_000) < 1) {
        continue;
    }
    $lastActive = microtime(true);

    foreach ($read as $stream) {
        if ($stream === $server) {
            $accepted = @stream_socket_accept($server, 1);
            if ($accepted === false) {
                continue;
            }
            stream_set_timeout($accepted, 10);
            if (@stream_socket_enable_crypto($accepted, true, $crypto) !== true) {
                fclose($accepted);
                continue;
            }
            $stats['connections']++;
            $id           = $stats['connections'];
            $clients[$id]  = $accepted;
            $loggedIn[$id] = false;
            $answered[$id] = 0;
            $stats['maxConcurrent'] = max($stats['maxConcurrent'], count($clients));
            fwrite($accepted, $frame($greeting));
            $save();
            continue;
        }

        $id = array_search($stream, $clients, true);
        if (!is_int($id)) {
            continue;
        }

        $close   = static function () use (&$clients, $id, $save): void {
            @fclose($clients[$id]);
            unset($clients[$id]);
            $save();
        };
        $request = $readRequest($stream);
        if ($request === null) {
            $close();
            continue;
        }

        if (str_contains($request, '<hello')) {
            fwrite($stream, $frame($greeting));
            $stats['commands'][] = 'hello';
            $save();
            continue;
        }

        if (str_contains($request, '<login>')) {
            preg_match('~<pw>(.*?)</pw>~', $request, $pw);
            preg_match('~<newPW>(.*?)</newPW>~', $request, $newPw);
            preg_match('~<loginSec:pw>(.*?)</loginSec:pw>~', $request, $loginSecPw);
            preg_match_all('~<objURI>(.*?)</objURI>~', $request, $objURIs);
            preg_match_all('~<extURI>(.*?)</extURI>~', $request, $extURIs);
            $stats['logins'][] = [
                'connection' => $id,
                'pw'         => $pw[1] ?? '',
                'newPW'      => $newPw[1] ?? null,
                'loginSecPw' => $loginSecPw[1] ?? null,
                'objURIs'    => $objURIs[1],
                'extURIs'    => $extURIs[1],
            ];
            if (($pw[1] ?? '') === 'wrong') {
                fwrite($stream, $frame($result(2200, 'Authentication error', 'sv-login')));
            } elseif (($pw[1] ?? '') === '[LOGIN-SECURITY]' && !isset($loginSecPw[1])) {
                fwrite($stream, $frame($result(2003, 'Required parameter missing', 'sv-login')));
            } elseif ($scenario === 'loginsec') {
                $loggedIn[$id] = true;
                fwrite($stream, $frame($epp(
                    '<response><result code="1000"><msg>Command completed successfully</msg></result>'
                    . '<extension><loginSec:loginSecData xmlns:loginSec="urn:ietf:params:xml:ns:epp:loginSec-1.0">'
                    . '<loginSec:event type="password" level="warning" exDate="2026-11-29T10:00:00Z">Password'
                    . "\n expiration soon</loginSec:event>"
                    . '<loginSec:event type="certificate" level="error" exDate="2026-11-20T00:00:00Z"/>'
                    . '</loginSec:loginSecData></extension>'
                    . '<trID><svTRID>sv-login</svTRID></trID></response>',
                )));
            } else {
                $loggedIn[$id] = true;
                $credit = $scenario === 'credit'
                    ? $epp('<response><result code="1000"><msg>Command completed successfully</msg></result>'
                        . '<extension><extepp:creditMsgData xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">'
                        . '<extepp:credit>48739.112</extepp:credit></extepp:creditMsgData></extension>'
                        . '<trID><svTRID>sv-login</svTRID></trID></response>')
                    : $result(1000, 'Command completed successfully', 'sv-login');
                fwrite($stream, $frame($credit));
            }
            $save();
            continue;
        }

        if (str_contains($request, '<logout')) {
            $stats['logouts']++;
            fwrite($stream, $frame($result(1500, 'Command completed successfully; ending session', 'sv-out')));
            $close();
            continue;
        }

        preg_match('~<(\w+):(\w+)\s~', $request, $command);
        $stats['commands'][] = isset($command[1]) ? $command[1] . ':' . $command[2] : 'unknown';
        $first = $answered[$id] === 0;

        if ($scenario === 'drop-after-request' && $id === 1 && $first) {
            $close();
            continue;
        }
        if (!$loggedIn[$id] && $scenario === 'eurid-kick') {
            fwrite($stream, $frame($epp(
                '<response><result code="2201"><msg>Authorization error</msg><extValue><value><undef/></value>'
                . '<reason>Not logged in.</reason></extValue></result>'
                . '<trID><svTRID>sv-nologin</svTRID></trID></response>',
            )));
            $save();
            continue;
        }
        if (!$loggedIn[$id]) {
            fwrite($stream, $frame($result(2002, 'Command use error', 'sv-nologin')));
            $save();
            continue;
        }
        if ($scenario === 'closing-2500' && $id === 1 && $first) {
            fwrite($stream, $frame($result(2500, 'Command failed; server closing connection', 'sv-2500')));
            $close();
            continue;
        }
        if ($scenario === 'slow') {
            usleep(300_000);
        }

        $answered[$id]++;
        $svTRID = sprintf('sv-%d-%d', $id, $answered[$id]);
        fwrite($stream, $frame($result(1000, 'Command completed successfully', $svTRID)));
        $save();

        if ($scenario === 'drop-idle' && $first) {
            usleep(50_000);
            $close();
        }
        if ($scenario === 'eurid-kick' && $id === 1 && $first) {
            $loggedIn[$id] = false;
        }
    }
}

$save();

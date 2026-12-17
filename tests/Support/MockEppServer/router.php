<?php

/**
 * Mock Registro.it EPP endpoint for the multi-process tests, run with "php -S".
 *
 * Sessions are bound to the JSESSIONID cookie as on epp.nic.it: a login opens a new session,
 * a command on a session that is not open gets 2002/4015, a login sent with the cookie of an
 * open session gets 2002/4014. It also records the peak number of requests handled at the
 * same time. GET /expire closes every session, GET /reset-peak resets the peak, GET /stats
 * returns the counters. The state is
 * a JSON file (EPPRESSO_MOCK_STATE) locked with flock().
 */

declare(strict_types=1);

$counterNames = ['nextId', 'logins', 'loginsWithOpenSession', 'commands', 'notOpen', 'inFlight', 'maxInFlight'];

/**
 * Applies $change to the shared state under the lock.
 *
 * @param \Closure(array<string, int>, list<string>): array{array<string, int>, list<string>} $change
 */
$updateState = static function (string $statePath, \Closure $change) use ($counterNames): void {
    $handle = fopen($statePath, 'c+');
    if ($handle === false || !flock($handle, LOCK_EX)) {
        throw new \RuntimeException('Cannot lock the mock state.');
    }

    $content = stream_get_contents($handle);
    $decoded = is_string($content) && $content !== '' ? json_decode($content, true) : null;
    $decoded = is_array($decoded) ? $decoded : [];

    $counters = [];
    foreach ($counterNames as $name) {
        $counters[$name] = is_int($decoded[$name] ?? null) ? $decoded[$name] : 0;
    }
    $sessions = array_values(array_filter(
        is_array($decoded['sessions'] ?? null) ? $decoded['sessions'] : [],
        'is_string',
    ));

    [$counters, $sessions] = $change($counters, $sessions);

    ftruncate($handle, 0);
    rewind($handle);
    fwrite($handle, (string) json_encode($counters + ['sessions' => $sessions]));
    flock($handle, LOCK_UN);
    fclose($handle);
};

$statePath = getenv('EPPRESSO_MOCK_STATE');
if (!is_string($statePath) || $statePath === '') {
    http_response_code(500);
    return;
}

$path   = parse_url(is_string($_SERVER['REQUEST_URI'] ?? null) ? $_SERVER['REQUEST_URI'] : '/', PHP_URL_PATH);
$cookie = is_string($_COOKIE['JSESSIONID'] ?? null) ? $_COOKIE['JSESSIONID'] : null;
$body   = (string) file_get_contents('php://input');
$code   = 1000;
$reason = null;
$output = null;
$epp    = !in_array($path, ['/expire', '/stats', '/reset-peak'], true);

$updateState(
    $statePath,
    static function (array $counters, array $sessions) use ($path, $cookie, $body, $epp, &$code, &$reason, &$output) {
        $isOpen = $cookie !== null && in_array($cookie, $sessions, true);

        if ($path === '/expire') {
            $sessions = [];
            $output   = 'ok';
        } elseif ($path === '/reset-peak') {
            $counters['maxInFlight'] = 0;
            $output                  = 'ok';
        } elseif ($path === '/stats') {
            $output = (string) json_encode($counters + ['sessions' => $sessions]);
        } elseif (str_contains($body, '<login>')) {
            if ($isOpen) {
                $counters['loginsWithOpenSession']++;
                [$code, $reason] = [2002, 4014];
            } else {
                $counters['nextId']++;
                $sessionId  = 'S' . $counters['nextId'];
                $sessions[] = $sessionId;
                $counters['logins']++;
                header('Set-Cookie: JSESSIONID=' . $sessionId . '; Path=/; HttpOnly');
            }
        } elseif ($isOpen) {
            $counters['commands']++;
        } else {
            $counters['notOpen']++;
            [$code, $reason] = [2002, 4015];
        }

        if ($epp) {
            $counters['inFlight']++;
            $counters['maxInFlight'] = max($counters['maxInFlight'], $counters['inFlight']);
        }

        return [$counters, $sessions];
    },
);

if ($output !== null) {
    echo $output;
    return;
}

// Keep requests of different workers overlapping.
usleep(20000);

$updateState($statePath, static function (array $counters, array $sessions): array {
    $counters['inFlight']--;

    return [$counters, $sessions];
});

header('Content-Type: text/xml');
echo '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
    . '<result code="' . $code . '"><msg>message</msg>'
    . ($reason === null ? '' : '<extValue><value><extepp:reasonCode '
        . 'xmlns:extepp="http://www.nic.it/ITNIC-EPP/extepp-2.0">' . $reason
        . '</extepp:reasonCode></value><reason>reason</reason></extValue>')
    . '</result><trID><clTRID>cl</clTRID><svTRID>sv</svTRID></trID></response></epp>';

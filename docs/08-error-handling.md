# Error Handling

## Exception hierarchy

```
\RuntimeException
└── EppException (abstract)
    ├── EppConnectionException   HTTP or transport error; the command was not executed
    │   └── EppOutcomeUnknownException   the command may have been executed
    ├── EppParseException        response is not valid XML, or a field is missing or invalid
    └── EppCommandException      EPP result code >= 2000
        └── ItReasonCodeException   Registro.it error with extepp:reasonCode
```

All classes are in `Eppresso\Exception`. Every public method of the clients documents the
exceptions it can throw.

## EppConnectionException

The request did not produce an EPP response: network failure, timeout or an HTTP status other
than 200. It exposes `statusCode` (0 when there is no HTTP response) and `responseBody`.

A plain `EppConnectionException` means that the command did not reach the server: the connection
could not be opened, the request was invalid, or the HTTP server refused it with a 4xx status.
It is safe to send it again.

```php
use Eppresso\Exception\EppConnectionException;

try {
    $client->domainCheck(['example.it']);
} catch (EppConnectionException $e) {
    echo "{$e->getMessage()} (HTTP {$e->statusCode})\n";
}
```

## EppOutcomeUnknownException

The connection failed after the command may have reached the server: a timeout while waiting for
the answer, a connection closed while reading, or an HTTP 5xx status. The registry may have
executed the command. The exception extends `EppConnectionException` and adds `command` (e.g.
`domain:create`) and `clTRID`.

The client never sends such a command again by itself. Before repeating a command that changes
something (create, renew, transfer, update, delete, poll ack), check its effect: an `info` on the
object, or the poll queue, where the registry reports the operations it completed.

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Model\Period;

try {
    $client->domainCreate(new DomainCreateData('example.com', new Period(1), ['ns1.example.com'], 'jd1234'));
} catch (EppOutcomeUnknownException $e) {
    // Reconcile before retrying: the domain may exist already.
    error_log("Outcome unknown for {$e->command} (clTRID {$e->clTRID}): {$e->getMessage()}");
    $info = $client->domainInfo('example.com');
}
```

How the client tells the two cases apart: with Guzzle's cURL handler it reads the number of bytes
sent (`request_size`); with another PSR-18 client, or without that information, a network error
is treated as an unknown outcome, because that is the safe assumption.

## EppParseException

The server answered with HTTP 200, but the body is not valid XML (for example an HTML page from
a proxy), or a typed response cannot be built because a mandatory field is missing or has an
unexpected value. Responses never fill a missing field with a made-up value: optional fields,
such as `exDate` in create and renew responses, are `null` when the server omits them.

When the XML was readable, the exception keeps `field`, `value`, `resultCode`, `clTRID` and
`svTRID`. `commandSucceeded()` is `true` when the result code is below 2000: the server executed
the command and only the response could not be parsed, so do not simply retry a create or a
transfer.

```php
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Enum\TransferOp;
use Eppresso\Exception\EppParseException;

try {
    $response = $client->domainTransfer(
        new DomainTransferData('example.com', TransferOp::Request, authInfo: 'secret-Auth1'),
    );
    echo "Transfer {$response->trStatus->value}\n";
} catch (EppParseException $e) {
    if (!$e->commandSucceeded()) {
        throw $e;
    }
    // Accepted by the server (e.g. EURid answers a transfer request without resData).
    echo "Transfer accepted [svTRID {$e->svTRID}], missing {$e->field}\n";
}
```

## EppCommandException

The server returned a result code of 2000 or more. The exception keeps `resultCode`,
`resultMsg` and `reason` of the first `<result>`, `clTRID` and `svTRID`, and every result in
`results` (`list<EppResult>`): a response can carry several `<result>` elements (RFC 5730 §2.6),
each with `<value>` and `<extValue>` elements that point to the part of the request that caused
it. `EppResult::$values` lists them in order as `ResultValue` (`value`, the XML of the request
element; `reason`, for an `<extValue>`). EURid, for example, reports each XML validation error
with line and column in its own `<extValue>`. `getReasons()` returns every reason, and the
exception message includes them (not the values, which may hold request data).

```php
use Eppresso\Exception\EppCommandException;

try {
    $client->domainInfo('example.it');
} catch (EppCommandException $e) {
    echo "Error {$e->resultCode}: {$e->resultMsg}\n";
    foreach ($e->results as $result) {
        foreach ($result->values as $value) {
            echo "  {$result->code}: " . ($value->reason ?? '-') . ' at ' . ($value->value ?? '-') . "\n";
        }
    }
    echo 'clTRID: ' . ($e->clTRID ?? '-') . ', svTRID: ' . ($e->svTRID ?? '-') . "\n";
}
```

## ItReasonCodeException

`RegistroItClient` throws it when the error contains `extepp:reasonCode`; it adds `reasonCode`
and, when the registry sends it, `wrongValue` (`ItWrongValue`: `element`, `namespace` and `value`
of the request field with the wrong value). Catch it before `EppCommandException`. See
[Registro.it](06-registro-it.md#reason-codes).

```php
use Eppresso\Exception\ItReasonCodeException;

try {
    $client->domainInfo('example.it');
} catch (ItReasonCodeException $e) {
    echo "Reason code {$e->reasonCode}: " . implode('; ', $e->getReasons()) . "\n";
    if ($e->wrongValue !== null) {
        echo "Wrong {$e->wrongValue->element}: {$e->wrongValue->value}\n";
    }
}
```

## Common result codes

| Code | Meaning |
|------|---------|
| 1000 | Command completed successfully |
| 1001 | Command completed successfully; action pending |
| 1300 | No messages in the poll queue |
| 1301 | Poll message returned |
| 2002 | Command use error (for example a command sent without a session) |
| 2003 | Required parameter missing |
| 2004 | Parameter value range error |
| 2005 | Parameter value syntax error |
| 2101 | Unimplemented command |
| 2200 | Authentication error |
| 2201 | Authorization error |
| 2302 | Object exists |
| 2303 | Object does not exist |
| 2304 | Object status prohibits operation |
| 2305 | Object association prohibits operation |
| 2306 | Parameter value policy error |
| 2400 | Command failed |
| 2500 | Command failed; server closing connection |
| 2501 | Authentication error; server closing connection |
| 2502 | Session limit exceeded; server closing connection |

After 1500 and 2500–2502 the server has closed the session: the client marks it as closed, and
the next command logs in again. A command rejected because the session is not open (Registro.it
2002/4015) is sent again by the client after a new login, so it never reaches the caller unless
the second attempt fails too.

## Logging errors

With a PSR-3 `logger` (see [Logging](01-getting-started.md#logging)), every failure is an `error`
record before the exception is thrown:

| Message | Context |
|---------|---------|
| `EPP request failed: …` | `exception` (class), `durationMs`, `outcome` (`not sent` or `unknown`) |
| `EPP request not sent: …` | no free concurrency slot |
| `EPP server returned HTTP …` | `httpStatus`, `responseBody` (redacted, at most 4 KiB), `outcome` |
| `Failed to parse EPP XML response: …` | |
| `EPP command failed: [code] message — reasons` | `resultCode`, `resultMsg`, `reasons`, `results` (when more than one), `reasonCode` and `wrongValue` (Registro.it), `svTRID` |

Every record also has `registry`, `endpoint`, `command` and `clTRID`. The `wrongValue` is
redacted when the field is a password and masked with `Redactor(maskPersonalData: true)`.

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Log\FileLogger;
use Psr\Log\LogLevel;

$client = new RegistroItClient(
    baseUrl:  'https://epp.nic.it',
    login:    'your-registrar-id',
    password: 'your-password',
    logger:   new FileLogger('/var/log/eppresso/errors.log', LogLevel::ERROR),
);
```

## Recommended pattern

```php
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\ItReasonCodeException;

try {
    $response = $client->domainCheck(['example.it']);
} catch (ItReasonCodeException $e) {
    error_log("EPP {$e->resultCode}/{$e->reasonCode}: {$e->resultMsg} [svTRID {$e->svTRID}]");
} catch (EppCommandException $e) {
    error_log("EPP {$e->resultCode}: {$e->resultMsg} [svTRID {$e->svTRID}]");
} catch (EppConnectionException $e) {
    error_log("EPP transport error (HTTP {$e->statusCode}): {$e->getMessage()}");
} catch (EppParseException $e) {
    error_log('EPP response cannot be parsed: ' . $e->getMessage());
}
```

## Retrying transient errors

Retry transport errors and the 25xx codes with a backoff; do not retry other EPP errors, which
are deterministic. The client logs in again by itself after 25xx. After an
`EppOutcomeUnknownException` the server may have executed the command: retry only commands that
are safe to repeat (`CommandInterface::isRetrySafe()`: check, info, a transfer query, poll req).

```php
use Eppresso\Client\EppClient;
use Eppresso\Command\CommandInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Response\ResponseInterface;

/**
 * @param CommandInterface<ResponseInterface> $command
 */
function executeWithRetry(EppClient $client, CommandInterface $command, int $maxAttempts = 3): ResponseInterface
{
    for ($attempt = 1; ; $attempt++) {
        try {
            return $client->execute($command);
        } catch (EppConnectionException $e) {
            $unsafe = $e instanceof EppOutcomeUnknownException && !$command->isRetrySafe();
            if ($unsafe || $attempt >= $maxAttempts) {
                throw $e;
            }
        } catch (EppCommandException $e) {
            if ($e->resultCode < 2500 || $attempt >= $maxAttempts) {
                throw $e;
            }
        }

        usleep(2 ** $attempt * 500_000); // 1 s, 2 s, 4 s
    }
}
```

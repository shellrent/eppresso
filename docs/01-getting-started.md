# Getting Started

## Installation

```bash
composer require shellrent/eppresso
```

Requirements: PHP 8.3+, `ext-dom`, `ext-libxml` and Guzzle 7.19.1+ (installed by Composer).

## Choosing a client

| Client | Registry | Usable today |
|---|---|---|
| `RegistroItClient` | Registro.it (`.it`, `edu.it`) over HTTPS | Yes |
| `RegistroItDeletedClient` | Registro.it `epp-deleted.nic.it`, for domains deleted less than 7 days ago | Yes |
| `EuridClient` | EURid (`.eu`) over TCP/TLS (`overTls()`) | Verified on the tryout, except transfers between Registrars and the poll queue, which the tryout does not allow |
| `ItComClient` | `.it.com` over TCP/TLS with a client certificate (`overTls()`) | Not verified on the registry yet: OT&E tests pending ([#1](https://github.com/shellrent/eppresso/issues/1)) |
| `EppClient` | Any RFC EPP registry, over HTTPS (constructor) or TCP/TLS (`overTls()`) | Yes |

All clients share the same constructors: `new XClient(baseUrl: …)` for EPP over HTTPS, and
`XClient::overTls(tls: new TlsOptions(…), …)` for EPP over TCP/TLS (see
[Sessions over TCP/TLS](05-session-and-poll.md#sessions-over-tcptls)). Each one exposes only the operations its registry
supports, with that registry's DTOs: a registry client is not an `EppClient`, so a generic
`DomainCreateData` cannot reach Registro.it, for example.

## Configuring the client

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Log\FileLogger;
use Eppresso\Session\FileSessionStore;
use Psr\Log\LogLevel;

$client = new RegistroItClient(
    baseUrl:      'https://epp.nic.it',
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
    logger:       new FileLogger('/var/log/eppresso/epp.log', LogLevel::INFO),
);
```

| Parameter        | Type                              | Required | Description |
|------------------|-----------------------------------|----------|-------------|
| `baseUrl`        | `string`                          | Yes      | EPP server URL |
| `login`          | `string`                          | Yes      | Registrar login ID |
| `password`       | `string`                          | Yes      | EPP password |
| `sessionStore`   | `?SessionStoreInterface`          | No       | Where the session is kept; default in memory (one process). `FileSessionStore` shares it between processes |
| `sessionTimeout` | `int`                             | No       | Seconds of inactivity after which the client logs in before sending (default 240) |
| `httpOptions`    | `?HttpOptions`                    | No       | Timeouts, proxy and TLS options of the default Guzzle client |
| `httpClient`     | `?Psr\Http\Client\ClientInterface` | No       | Any PSR-18 client instead of the default one; it must not manage cookies |
| `logger`         | `?Psr\Log\LoggerInterface`         | No       | PSR-3 logger (Monolog, `FileLogger`, …); see [Logging](#logging) |
| `redactor`       | `?Redactor`                       | No       | What the log hides; `new Redactor(maskPersonalData: true)` also masks personal data |
| `concurrencyLimiter` | `?ConcurrencyLimiterInterface` | No       | Limit of the requests in flight across processes (`FileSemaphore`) |

Keep `sessionTimeout` below the idle timeout of the registry (5 minutes for Registro.it). The
session file identifies a logged-in session: keep its directory private and persistent, not
`/tmp`.

## Sending commands

Each client has a typed method per operation: it logs in if needed, sends the command and
returns the typed response.

```php
$response = $client->domainCheck(['example.it']);

echo $response->results[0]->available ? "available\n" : "not available\n";
```

| Client | Typed methods |
|---|---|
| `EppClient` | `domainCheck/Info/Create/Update/Delete/Renew/Transfer`, `contactCheck/Info/Create/Update/Delete`, `hostCheck/Info/Create/Update/Delete` |
| `RegistroItClient` | `domainCheck/Info/Create/Update/Transfer/Delete`, `contactCheck/Info/Create/Update/Delete`, `getCredit`, `processPollQueue` (no hosts, no renew) |
| `RegistroItDeletedClient` | `domainCheck/Info/Create`, `contactCreate/Update` (what `epp-deleted.nic.it` accepts) |
| `EuridClient` | `domainCheck/Info/Create/Update/Renew`, `contactInfo/Create/Update/Delete`, `pollEurid` |
| `ItComClient` | `domainCheck/Info/Create/Update/Renew/Transfer/Restore/Delete` |

Every client also has `poll()`, `hello()`, `keepAlive()`, `login()` and `logout()`.

`execute()` sends any command object and returns the response class the command declares, with
the type known to static analysis (`execute(new DomainCheck([...]))` is a
`DomainCheckResponse`). `executeRaw()` returns the parsed XML (`XmlParser`) for data that no
response class exposes yet. Registry clients reject, before sending, the commands their registry
does not accept or that have a registry-specific replacement, for example a generic
`DomainCreate` on `RegistroItClient` or host commands on Registro.it and EURid.

```php
use Eppresso\Command\Domain\DomainInfo;

$info = $client->execute(new DomainInfo('example.com'));
echo $info->domain->name . "\n";

$xml = $client->executeRaw(new DomainInfo('example.com'));
echo $xml->getResultMsg() . "\n";
```

Every response exposes the result code and message, the transaction IDs and the message queue
(`resultCode`, `resultMsg`, `clTRID`, `svTRID`, `messageQueue`, also through
`ResponseInterface`); `isPending()` is true for 1001, when the server will complete the command
later.

## Session management

The client sends `<login>` before the first command and after `sessionTimeout` seconds of
inactivity, and logs in again by itself when the server reports that the session is no longer
open, sending the command once more. With the same `FileSessionStore` every process on the host
shares one session, and only one of them logs in when it ends. See
[Session and Poll](05-session-and-poll.md).

## Logging

The clients write to any PSR-3 logger passed as `logger`:

| Level     | Records |
|-----------|---------|
| `debug`   | Every exchange (`EPP exchange`): request and response XML, HTTP status and headers, redacted |
| `info`    | `EPP login` (with `trigger`: `no session`, `session idle`, `session not open`, `explicit`, `password change`), `EPP password changed`, `EPP logout`, `EPP session closed by the server` |
| `warning` | Warnings of the login response: the warning events of the Login Security Extension (password or API key about to expire, weak cipher...) and the low credit of Registro.it |
| `error`   | Transport errors, HTTP errors (with the body, redacted), XML parse errors, EPP errors, and the error events of the Login Security Extension (expired password or API key), also of a refused login |

Every record carries a structured context, where available: `registry`, `endpoint` (without user
info), `command` (e.g. `domain:info`), `clTRID`, `svTRID`, `resultCode`, `reasonCode`, `durationMs`
and `httpStatus`; errors add `resultMsg`, `reasons`, `outcome` for transport errors (`not sent` or `unknown`, see
[Error Handling](08-error-handling.md#eppoutcomeunknownexception)) and, for Registro.it,
`wrongValue`.

With Monolog:

```php
use Eppresso\Client\RegistroItClient;
use Monolog\Handler\StreamHandler;
use Monolog\Level;
use Monolog\Logger;

$logger = new Logger('epp');
$logger->pushHandler(new StreamHandler('/var/log/eppresso/epp.log', Level::Info));

$client = new RegistroItClient(
    baseUrl:  'https://epp.nic.it',
    login:    'your-registrar-id',
    password: 'your-password',
    logger:   $logger,
);
```

Without a logging library, `Eppresso\Log\FileLogger` appends one line per record to a file or
PHP stream: an ISO 8601 UTC timestamp, the level, the message and the context as JSON, followed by
the XML of the debug records. It checks the file when it is created and throws
`LogWriteException` when a write fails. A logger that throws never interrupts a command: the
client reports the failure with `error_log()` and goes on, because a command executed by the
registry must not look failed to the caller.

### Redaction and personal data

Every record passes through a `Redactor`. Passwords (`pw`, `newPW`, also in `loginSec`), the
content of every `authInfo`, the `Authorization`, `Cookie` and `Set-Cookie` headers and the user
info of the endpoint are always hidden.

The `debug` records contain the complete XML, with the personal data of registrants and contacts
(names, addresses, phones, emails, tax codes). Under the GDPR that is processing of personal
data: keep `debug` off in production, or mask the personal data:

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Log\FileLogger;
use Eppresso\Log\Redactor;

$client = new RegistroItClient(
    baseUrl:  'https://epp.nic.it',
    login:    'your-registrar-id',
    password: 'your-password',
    logger:   new FileLogger('/var/log/eppresso/epp-debug.log'),
    redactor: new Redactor(maskPersonalData: true),
);
```

With `maskPersonalData` the name, organization, address, phone, fax and email of contacts, the
Registro.it `regCode`, the EURid VAT and WHOIS email, and the value of a Registro.it `wrongValue`
become `[masked]`; content that is not valid XML is left out of the record. Logs with personal
data need a retention period and restricted access like any other copy of that data.

## Complete example

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Session\FileSessionStore;

$client = new RegistroItClient(
    baseUrl:      'https://epp.nic.it',
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
);

try {
    $check = $client->domainCheck(['example.it']);
    if (!$check->results[0]->available) {
        echo 'Not available: ' . ($check->results[0]->reason ?? 'taken') . "\n";
        return;
    }

    $created = $client->domainCreate(new ItDomainCreateData(new DomainCreateData(
        name:         'example.it',
        period:       new Period(1),
        nameservers:  [
            new Nameserver('ns1.example.it', [new HostAddress('192.0.2.1', HostAddressType::V4)]),
            new Nameserver('ns2.example.it', [new HostAddress('192.0.2.2', HostAddressType::V4)]),
        ],
        registrant:   'REG001',
        authInfo:     'secret-Auth1',
    )));
    echo "Created {$created->name}, expires " . ($created->exDate?->format('Y-m-d') ?? 'unknown') . "\n";

    $info = $client->domainInfo('example.it');
    echo "Status: {$info->domain->status}\n"; // e.g. "inactive/dnsHold"
} catch (ItReasonCodeException $e) {
    echo "Registro.it error {$e->resultCode}, reason code {$e->reasonCode}: {$e->resultMsg}\n";
} catch (EppCommandException $e) {
    echo "EPP error {$e->resultCode}: {$e->resultMsg}\n";
} catch (EppConnectionException $e) {
    echo "Connection error: {$e->getMessage()}\n";
}
```

Since Guidelines v4.0 a `.it` domain has only the Registrant: admin and tech contacts no longer
exist (see [Registro.it](06-registro-it.md)).

## Explicit login and logout

Manual session management is rarely needed:

```php
$client->login();  // sends <login> now
$client->logout(); // ends the session; does nothing if it is not active
```

See [Error Handling](08-error-handling.md) for the exceptions.

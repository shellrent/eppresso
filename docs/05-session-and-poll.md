# Session and Poll

## Automatic session management

Over HTTP the EPP session is bound to a cookie. The client keeps the session (cookie, login
generation and last activity) in a session store and:

1. before a command, logs in when the stored session is closed or idle for at least
   `sessionTimeout` seconds (default 240, below the 5-minute timeout of Registro.it);
2. sends the command with the session cookie;
3. when the server answers that the session is not open (Registro.it: 2002 with reason code
   4015), logs in again and sends the command once more: the server did not execute it;
4. after a successful command records the activity time; after 1500 or 2500–2502 marks the
   session as closed.

`<login>` is always sent without cookies, so the server never sees a login on a session that is
still open (Registro.it 2002/4014).

### Sharing the session between processes

The default store keeps the session in memory, for one process. `FileSessionStore` shares it
between every process of the host that uses the same endpoint and login: the state is a JSON
file replaced atomically, and a lock file makes sure that, when the session ends, only one
process logs in while the others reuse its new session.

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Session\FileSessionStore;

$client = new RegistroItClient(
    baseUrl:      'https://epp.nic.it',
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
);

$client->domainCheck(['example.it']); // logs in, then sends the check
$client->domainInfo('example.it');    // reuses the session
```

`forEndpoint()` derives the file name from the endpoint and the login, so `epp.nic.it` and
`epp-deleted.nic.it`, or two registrar accounts, never share a session. The file holds the
session cookie: keep the directory private (the files are created with mode 0600) and
persistent, not `/tmp`. A missing, empty or corrupted file counts as a closed session.

Another storage (e.g. Redis) can be used by implementing `SessionStoreInterface`: `load()`,
an atomic `save()` and `synchronized()`, a lock exclusive across processes.

### HTTP client

The client builds a Guzzle client from `HttpOptions` (timeouts, proxy, TLS verification and
client certificate), or uses any PSR-18 client passed as `httpClient`. The session cookie is
added to each request by the EPP client, so a custom HTTP client keeps the shared session; it
must not manage cookies itself.

```php
use Eppresso\Client\HttpOptions;
use Eppresso\Client\RegistroItClient;

$client = new RegistroItClient(
    baseUrl:     'https://epp.nic.it',
    login:       'your-registrar-id',
    password:    'your-password',
    httpOptions: new HttpOptions(timeout: 20.0, proxy: 'http://proxy.example:3128'),
);
```

### Limiting concurrent requests

Some registries accept a limited number of connections per client IP address (Registro.it:
3, `USER_CONNECTIONS_LIMIT`). `FileSemaphore` limits the requests in flight across the
processes of the host: each request waits for one of N slots (`flock` on N files) and throws
`EppConcurrencyException` when none frees up within the wait timeout. With a limiter every
request closes its connection, otherwise idle kept-alive connections would stay open outside
the limit: this costs a new TCP and TLS handshake per request (about 75 ms on the Registro.it
test environment).

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Session\FileSessionStore;

$client = new RegistroItClient(
    baseUrl:            'https://epp.nic.it',
    login:              'your-registrar-id',
    password:           'your-password',
    sessionStore:       FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
    concurrencyLimiter: FileSemaphore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', slots: 3, waitTimeout: 30.0),
);
```

The limiter is off by default. `forEndpoint()` keys the slots on the host, so every login and
client of the host share them; other components can implement `ConcurrencyLimiterInterface`.

## Sessions over TCP/TLS

EURid, `.it.com` and the gTLD registries serve EPP over a TLS connection (RFC 5734), and the
session is the connection: it cannot be shared between processes like the cookie of
Registro.it. Clients created with `overTls()` work as follows
([ADR 0001](architecture/0001-transport-and-session.md)):

- **One connection per client object.** The first command connects, reads the greeting and logs
  in; the next commands use the same connection. `close()`, the destruction of the client or the
  end of the process log out. Under PHP-FPM that means one connection and one login per request,
  whatever the number of commands; a long-lived worker keeps its connection across jobs.
- **Idle connections.** A command sent after more than `keepAliveAfter` seconds of inactivity
  (default 240) is preceded by a `<hello>`; if the connection is gone, the client opens a new
  one before sending. Long-lived workers can call `keepAlive()` from their loop.
- **Connection limit.** Pass a `connectionLimiter`: the connection holds a slot from connect to
  close, so the processes of the host never open more connections than the slots, and a crashed
  process frees its slot. Use `FileSemaphore::forAccount()`, the same directory for every process
  of the account, with 5 slots for EURid (6 allowed, a seventh closes the oldest) and 10 for
  `.it.com` (30 allowed). A long-lived worker holds its slot all the time: count it.
- **Failures.** If the connection fails before a command is written, the client reconnects, logs
  in and sends it. If it fails after, check, info, transfer query and poll req are sent again on a
  new connection; any other command throws `EppOutcomeUnknownException` with its `clTRID`
  ([Error Handling](08-error-handling.md#eppoutcomeunknownexception)).

```php
use Eppresso\Client\EppClient;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Transport\TlsOptions;

$client = EppClient::overTls(
    tls:               new TlsOptions(host: 'epp.example.net', port: 700),
    login:             'your-registrar-id',
    password:          'your-password',
    connectionLimiter: FileSemaphore::forAccount('/var/lib/eppresso', 'epp.example.net', 'your-registrar-id', 4),
);

$client->domainCheck(['example.net']); // connects and logs in
$client->domainInfo('example.net');    // same connection
$client->close();                      // logout
```

`sessionStore` and `sessionTimeout` belong to the HTTP constructor and do not apply here;
`getSessionState()` describes the connection of this client.

## Explicit login, logout and keep-alive

Commands log in by themselves. `login()` opens a new session now and returns its
`LoginResponse`. It logs out the current session first, inside the store lock, so the registrar
never has one more session open on the server; with a shared store the other processes get
2002/4015 on the old session and reuse the new one. `getLastLoginResponse()` returns the response of the last login made by the
client, also an automatic one (logins made by other processes sharing the store are not seen).
`logout()` closes the stored session. With a shared store, `logout()` ends the session of every
process: it is an administrative operation, not something to call at the end of a worker.

```php
$login = $client->login();                // sends <login> now
echo "Logged in: {$login->resultMsg}\n";
$last = $client->getLastLoginResponse();  // after an automatic login too
$client->logout();                        // sends <logout>; does nothing if the session is not active
```

Registry data in the login response are parsed by registry-specific subclasses of
`LoginResponse`: the Registro.it credit by `ItLoginResponse` (see
[Registro.it](06-registro-it.md#credit)). The credit is kept in the session state
(`SessionState::$credit` and `$creditTime`), so every process sharing the store can read it.
Security events of the Login Security Extension are in `LoginResponse::$loginSecEvents` (see
[Login Security Extension](#login-security-extension-rfc-8807)).

### Changing the password

`changePassword()` sends a login with `<newPW>`: the server changes the password and opens a new
session, which replaces the stored one. The client uses the new password from then on. The new
password is checked before sending: 6 to 16 characters without tabs or repeated spaces (RFC 5730),
8 to 16 on Registro.it, where passwords expire after 180 days, and at least 6 with no maximum when
the Login Security Extension is on; it must differ from the current one.

```php
$client->changePassword('New-pass-2026');
```

Other processes that share the session keep working on it, but they still have the old password:
update the stored credentials right away, before their next login.

`keepAlive()` sends `<hello>` on the session (logging in first if needed) and records the
activity, to keep an idle session open from a scheduled job. On Registro.it a hello resets the
server-side timer (verified on the test environment); on a registry where it does not, the next
command simply logs in again.

```php
$client->keepAlive();
```

## Login Security Extension (RFC 8807)

RFC 5730 limits `<pw>` and `<newPW>` to 16 characters. With the Login Security Extension
(`urn:ietf:params:xml:ns:epp:loginSec-1.0`) the login sends `[LOGIN-SECURITY]` in `<pw>` and
`<newPW>` and the real passwords in `<loginSec:pw>` and `<loginSec:newPW>`, which have no maximum
length. The server can answer with security events: a password or certificate about to expire or
expired, a weak cipher or TLS protocol, statistics such as failed logins.

- **.it.com** uses it by default for the API key ([.it.com](09-it-com.md#connection)).
- **Generic client**: pass `loginSec: true` to the `EppClient` constructor or to
  `EppClient::overTls()`. Registro.it and EURid do not support it.
- Over TCP/TLS the extension is used only if the greeting announces it; otherwise the password
  goes in `<pw>` as usual, and the warning about the services not announced lists the extension.
- With loginSec the password must have at least 6 characters, no tabs or line breaks and no
  leading, trailing or repeated spaces, and must not be `[LOGIN-SECURITY]`: the client checks it
  at construction (`InvalidArgumentException`), since the server would answer 2004.

Every event of the last login is a `Model\LoginSec\LoginSecEvent`, with the raw `type` and
`level`, `type()` and `level()` as enums (`LoginSecEventType`, `LoginSecEventLevel`, null for
values outside RFC 8807), `name`, `exDate`, `value`, `duration`, `lang` and `message`. The client
also logs them: warnings at `warning`, errors at `error`; the events of a refused login are logged
at `error` before the `EppCommandException`.

```php
use Eppresso\Enum\LoginSecEventType;

foreach ($client->login()->loginSecEvents as $event) {
    if ($event->type() === LoginSecEventType::Password && $event->exDate !== null) {
        echo "The password expires on {$event->exDate->format('Y-m-d H:i')} UTC\n";
    }
}
```

`Command\Session\Dto\LoginData` also accepts a `LoginSecUserAgent` (application, technology and
operating system) for servers that use it; the clients do not send one.

## hello

`hello()` sends `<hello>` and returns the server `<greeting>`. It does not need a session.

```php
$greeting = $client->hello();

echo "Server: {$greeting->svID}\n";
echo 'Server time: ' . $greeting->svDate->format('Y-m-d H:i:s') . "\n";
echo 'Objects: ' . implode(', ', $greeting->objURIs) . "\n";
echo 'Extensions: ' . implode(', ', $greeting->extURIs) . "\n";
```

## poll req and ack

`poll()` returns a typed `PollResponse`. Result code 1300 means the queue is empty, 1301 that a
message is returned. The transfer and pending action messages of RFC 5731 and RFC 5733 are typed
in `transfer` and `pendingAction` (see [Generic gTLD](10-generic-gtld.md#poll)). The first element of `<resData>` is available as `msgData` (`?\DOMElement`);
when the server moved it into `<extValue>` because its namespace was not declared at login
(RFC 9038, see [Unhandled namespaces](#unhandled-namespaces-rfc-9038)), `msgData` is the first
element moved there.
Registry clients type the payload: `RegistroItClient::poll()` returns `ItPollResponse` with
`message` and offers `processPollQueue()` for the req/ack loop (see
[Registro.it](06-registro-it.md#poll-messages)); `EuridClient::pollEurid()` returns
`EuridPollResponse`.

Acknowledge a message only after it has been processed: an unacknowledged message is returned
again by the next `req`.

```php
use Eppresso\Enum\PollOp;

while (true) {
    $message = $client->poll(PollOp::Req);
    if ($message->resultCode === 1300 || $message->msgID === null) {
        break;
    }

    echo "Message {$message->msgID} of {$message->msgCount}: " . ($message->msgText ?? '') . "\n";
    if ($message->msgData !== null) {
        echo 'Payload: ' . $message->msgData->nodeName . "\n";
    }

    $client->poll(PollOp::Ack, $message->msgID);
}
```

For Registro.it messages see [Registro.it](06-registro-it.md#poll-messages), for EURid messages
see [EURid](07-eurid-eu.md#poll-messages).

## Unhandled namespaces (RFC 9038)

A server that follows RFC 9038 does not drop response data in a namespace that the client did
not declare at login: it moves the element into `<result><extValue>`, with the reason
"`<namespace URI>` not in login services". `.it.com` does it for every response when the login
declares `unhandled-namespaces-1.0` (`ItComClient` does), and for poll messages always (manual
v1.9 §26).

Every response exposes that data in `unhandledNamespaces` (`list<UnhandledNamespace>`: `namespace`,
`element`, `reason`, `toXml()`) and `unhandledNamespace($uri)`. The client also logs a warning,
"EPP response data in namespaces not declared at login", with the `namespaces` in the context:
declaring the namespace at login, or adding support for it, brings the data back where the
typed responses read it. The RGP statuses are read from `<extValue>` too.

```php
use Eppresso\Xml\Namespace\RfcNamespaces;

$info = $client->domainInfo('example.it.com');
foreach ($info->unhandledNamespaces as $unhandled) {
    echo "{$unhandled->namespace}: {$unhandled->toXml()}\n";
}
$rgp = $info->unhandledNamespace(RfcNamespaces::RGP); // null when rgp-1.0 was declared
```

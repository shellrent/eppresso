<p align="center" class="readme-logo">
  <a href="https://eppresso.shellrent.dev">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="docs/assets/eppresso-logo-horizontal-negative.svg">
      <img src="docs/assets/eppresso-logo-horizontal.svg" alt="eppresso" width="420">
    </picture>
  </a>
</p>

<p align="center">
  <a href="https://github.com/shellrent/eppresso/actions/workflows/ci.yml"><img src="https://github.com/shellrent/eppresso/actions/workflows/ci.yml/badge.svg?branch=main" alt="CI"></a>
  <a href="https://packagist.org/packages/shellrent/eppresso"><img src="https://img.shields.io/packagist/v/shellrent/eppresso?include_prereleases" alt="Packagist version"></a>
  <a href="https://packagist.org/packages/shellrent/eppresso"><img src="https://img.shields.io/packagist/dependency-v/shellrent/eppresso/php" alt="PHP version"></a>
  <a href="LICENSE"><img src="https://img.shields.io/badge/license-MIT-blue" alt="MIT License"></a>
</p>

A PHP 8.3+ EPP (Extensible Provisioning Protocol) client library for domain registries:
standard RFC EPP plus registry extensions for Registro.it (`.it`, `edu.it`), EURid (`.eu`),
`.it.com` and the ICANN gTLD registries.

**Documentation: [eppresso.shellrent.dev](https://eppresso.shellrent.dev)**

> **Status.** Registro.it (HTTPS) is verified on the registry test environment and EURid
> (TCP/TLS) on the tryout. The `.it.com` and generic gTLD clients are tested against the official
> schemas and a local TLS server, but not yet on a registry. See
> [Registry support](#registry-support) and [Known limitations](#known-limitations).

## Features

- EPP commands from RFC 5730–5733: session, domain, contact and host, with typed methods for
  each registry and a typed response for every command
- EPP over HTTPS (Registro.it) and over TCP/TLS (RFC 5734) with client certificates
- Registro.it: Technical Guidelines v4.0 and the edu.it addendum, `reasonCode` errors
  (`ItReasonCodeException`), DNSSEC, typed poll messages, credit
- EURid: `contact-ext-1.4`, `domain-ext-2.6`, DNSSEC keys, name server and key groups,
  registrar infos
- `.it.com` and ICANN gTLDs: Login Security (RFC 8807), fee (RFC 8748), launch phases
  (RFC 8334), RGP (RFC 3915), secure authInfo transfer (RFC 9154), Verisign profile
- Sessions shared by every PHP process on the host (HTTPS) or bound to the connection
  (TCP/TLS), with a new login only when the server ends them and limits of connections and
  concurrent requests across processes (`FileSemaphore`)
- PSR-3 logging with structured context, redaction of secrets and optional masking of personal
  data
- Immutable `readonly` DTOs for command inputs, checked against the registry rules before sending
- PHPStan level 9; PHPUnit suite with XSD validation of every request

## Requirements

- PHP 8.3+
- `ext-dom`, `ext-libxml`, `ext-openssl`
- Guzzle 7.19.1+ (installed by Composer); any PSR-18 HTTP client can be used instead

## Installation

```bash
composer require shellrent/eppresso
```

## Quick Start

Every client has typed methods for the operations its registry supports, such as
`domainCheck()` or `contactCreate()`, each returning its response class. `execute()` takes any
command object and returns the response that command declares.

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Session\FileSessionStore;

$client = new RegistroItClient(
    baseUrl:      'https://epp.nic.it',
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
);

// The client logs in automatically before the first command.
$response = $client->domainCheck(['example.it', 'example2.it']);

foreach ($response->results as $result) {
    echo $result->name . ': ' . ($result->available ? 'available' : 'not available') . "\n";
}
```

`FileSessionStore` keeps the session cookie in a file shared by every process that uses the same
endpoint and registrar account: they reuse one EPP session instead of opening a new one each,
and when the server ends it exactly one of them logs in again. Keep the directory private and
persistent (not `/tmp`). See [Sessions](docs/05-session-and-poll.md).

The registries reached over TCP/TLS (EURid, `.it.com`, gTLDs) bind the EPP session to the
connection: the client connects and logs in on the first command, keeps the connection for the
life of the process and bounds the connections of the account across processes.

```php
use Eppresso\Client\EuridClient;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Transport\TlsOptions;

$client = EuridClient::overTls(
    tls:               new TlsOptions(host: 'epp.registry.eu', port: 700),
    login:             'your-registrar-id',
    password:          'your-password',
    connectionLimiter: FileSemaphore::forAccount('/var/lib/eppresso', 'epp.registry.eu', 'your-registrar-id', 5),
    keepAliveAfter:    240,
);
$client->domainCheck(['example.eu']);
$client->close(); // logout; also done when the client is destroyed
```

## Registry support

| Registry | Transport | Session | Commands | Extensions | Status |
|---|---|---|---|---|---|
| **Registro.it** (`.it`, `edu.it`) | HTTPS ✅ | Shared between processes; new login when the server ends the session | Domain, contact, poll (no host objects) | `extepp`, `extcon`, `extdom` (partial), `rgp`, `secDNS-1.1` and `extsecDNS` (DNSSEC-accredited) | **Partial**: usable, aligned to Guidelines v4.0 and the edu.it addendum; verified on the registry test environment, except transfers between registrars and the registration of recently deleted domains |
| **EURid** (`.eu`) | TCP/TLS ✅ | One connection per process, connection limit across processes | Domain, contact, poll, name server and key groups, registrar credit, hit points and limits, DNS quality, DNSSEC eligibility | `contact-ext-1.4`, `domain-ext-2.6`, `secDNS-1.1` (Key Data Interface) | Verified on the tryout, except transfers between Registrars and the poll queue |
| **.it.com** | TCP/TLS with client certificate ✅ | One connection per process, connection limit across processes | Domain (fee, DNSSEC, restore, launch phases, transfer codes), contact, host, poll | `loginSec-1.0` (API key), `fee-1.0`, `secDNS-1.1`, `rgp-1.0` (with restore report), `launch-1.0`; RFC 9154 transfer codes, RFC 9038 unhandled namespaces | **Not verified**: OT&E tests pending ([#1]) |
| **Generic / ICANN gTLD** | TCP/TLS ✅ | One connection per process | RFC 5730–5733, contact transfer, typed poll; Verisign profile | `loginSec-1.0`, `fee-1.0`, `launch-1.0`, `secDNS-1.1`, `rgp-1.0` as arguments; Verisign `namestoreExt`, `idnLang` | **Not verified** on a registry |

The EURid and `.it.com` classes build and parse the registry XML and are tested against the
official schemas; the connection and the session are tested against a local TLS server.

## Known limitations

- **`.it.com`**: the client is tested against the official schemas and a local TLS server; the
  tests on the `.it.com` OT&E environment are pending ([#1]).
- **EURid**: transfers between Registrars and the poll queue cannot be tried on the tryout; they
  are tested against the official EURid examples.
- **Generic / ICANN gTLD**: not verified on a registry.

[#1]: https://github.com/shellrent/eppresso/issues/1

## Commands

| Command  | Domain | Contact | Host |
|----------|--------|---------|------|
| check    | ✅     | ✅      | ✅   |
| info     | ✅     | ✅      | ✅   |
| create   | ✅     | ✅      | ✅   |
| delete   | ✅     | ✅      | ✅   |
| update   | ✅     | ✅      | ✅   |
| renew    | ✅     | —       | —    |
| transfer | ✅     | —       | —    |

Session: `hello`, `login` (automatic), `logout`, `poll` (`req` and `ack`).

## Documentation

The guides are published at [eppresso.shellrent.dev](https://eppresso.shellrent.dev):

- [Getting Started](docs/01-getting-started.md)
- [Domain Commands](docs/02-domain-commands.md)
- [Contact Commands](docs/03-contact-commands.md)
- [Host Commands](docs/04-host-commands.md)
- [Session and Poll](docs/05-session-and-poll.md)
- [Registro.it (.it, edu.it)](docs/06-registro-it.md)
- [EURid (.eu)](docs/07-eurid-eu.md)
- [Error Handling](docs/08-error-handling.md)
- [.it.com](docs/09-it-com.md)
- [Generic gTLD / ICANN](docs/10-generic-gtld.md)
- [ADR 0001: Transport, session and process model](docs/architecture/0001-transport-and-session.md)

## Development

```bash
composer test        # PHPUnit (known-issue group excluded)
composer analyse     # PHPStan level 9
composer cs-check    # PSR-12
composer docs-check  # PHPStan on the PHP snippets of the documentation
composer qa          # all of the above
```

See [CONTRIBUTING.md](CONTRIBUTING.md) for the CI workflow, schema validation, the
`known-issue` test group and the documentation site.

## Security

See [SECURITY.md](SECURITY.md).

## License

MIT — see [LICENSE](LICENSE).

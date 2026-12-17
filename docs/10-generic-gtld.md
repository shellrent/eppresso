# Generic gTLD / ICANN

> **Not verified on a registry.** The generic client follows RFC 5730–5734 and the common EPP
> extensions; the Verisign profile follows the Verisign extension documents. None of them has
> been tested on a gTLD registry yet.

`EppClient` speaks plain EPP and takes the registry extensions as arguments, so it works with
the ICANN gTLD registries without a dedicated client. Create it with `overTls()` (RFC 5734):

```php
use Eppresso\Client\EppClient;
use Eppresso\Transport\TlsOptions;

$client = EppClient::overTls(
    tls:      new TlsOptions(
        host:      'epp.registry.example',
        port:      700,
        localCert: '/etc/eppresso/registry/client.crt',
        localKey:  '/etc/eppresso/registry/client.key',
    ),
    login:    'your-registrar-id',
    password: 'a long password or API key',
    loginSec: true, // RFC 8807, for passwords over 16 characters, if the registry offers it
);
```

## Declared services

Over TCP/TLS the login declares only the services of the profile that the greeting announces.
`declaredServices()` returns what the last login declared:

```php
$services = $client->declaredServices();
echo implode("\n", [...$services['objURIs'], ...$services['extURIs']]) . "\n";
```

## Extensions

Every typed method of `EppClient` takes extensions after its arguments. Each is a
`Command\Extension\RequestExtension`:

| Extension | Element | For |
|---|---|---|
| `FeeCheckExtension` | `fee:check` (RFC 8748) | `domainCheck()` |
| `FeeExtension($command, $charge)` | `fee:create`, `fee:renew`, `fee:transfer`, `fee:update` | the transform commands |
| `LaunchExtension::check()`, `create()`, `info()`, `update()`, `delete()` | `launch:*` (RFC 8334) | the domain commands |
| `SecDnsExtension` | `secDNS:create`, `secDNS:update` (RFC 5910) | `domainCreate()`, `domainUpdate()` |
| `RgpRestoreExtension` | `rgp:update` (RFC 3915) | `domainRestore()` adds it |
| `NamestoreExtension`, `IdnLangExtension` | Verisign | see [Verisign](#verisign) |

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Extension\FeeCheckExtension;
use Eppresso\Command\Extension\FeeExtension;
use Eppresso\Command\Extension\SecDnsExtension;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\SecDnsData;

$check = $client->domainCheck(
    ['example.com'],
    new FeeCheckExtension([new FeeCheckCommand(FeeCommandName::Create, new Period(1))], 'USD'),
);
$price = $check->fee?->resultFor('example.com')?->commands[0]->total();

$created = $client->domainCreate(
    new DomainCreateData('example.com', new Period(1), ['ns1.example.net', 'ns2.example.net']),
    new FeeExtension('create', new FeeCharge($price ?? '0', 'USD')),
    new SecDnsExtension(new SecDnsData([new DsData(12345, 13, 2, 'E2D3C916F6DEEAC73294E8268FB5885044A833FC5459588F4A9184CFC41A5766')])),
);
echo 'Charged: ' . ($created->fee?->total() ?? '-') . "\n";
```

The generic responses read the extensions the registry sends back: `fee` (check, create, renew,
transfer, update, delete), `launch` (check, create, info) and `rgpStatuses` (info, update). The
generic commands (domain, contact and host) take extensions also with `execute()`:
`(new DomainCheck(['example.com']))->withExtension(...)`.

`domainRestore($name, $report)` restores a deleted domain (RFC 3915): the request, or the
restore report when a `Model\Rgp\RestoreReport` is given; `contactTransfer()` manages contact
transfers (RFC 5733). The create works without registrant and contacts, as thin registries want.

## Client transaction IDs

Each command has a random UUID as clTRID. For a registrar prefix or format, set a generator: it
applies to every command sent afterwards, login and logout included.

```php
use Eppresso\Command\ClTrid\UuidClTridGenerator;

$client->useClTridGenerator(new UuidClTridGenerator('SHELLRENT-')); // SHELLRENT-<uuid>
```

Any `ClTridGeneratorInterface` works; RFC 5730 allows 3 to 64 characters without spaces.

## Poll

`poll()` returns a `PollResponse` with, besides `msgData`, the typed payloads of RFC 5731 and
RFC 5733: `transfer` (`Model\TransferData`: object, ID, status, requesting and acting registrar,
dates) and `pendingAction` (`Model\PendingActionData`: object, ID, `approved`, the clTRID and
svTRID of the original command, date) for the actions the server answered 1001 to. A payload
that cannot be read stays only in `msgData`, so the queue is never blocked.

## Verisign

`VerisignClient` is `EppClient` with the Verisign profile, for the shared registry system
(.com, .net, .cc, .tv...):

- every domain and host command carries `<namestoreExt:subProduct>` from the TLD of its names
  (`example.net` gives `dotNET`); a check with names of different TLDs is rejected, since a
  command goes to one logical registry;
- contact commands use `dotCOM`; pass a `NamestoreExtension` to choose another sub-product;
- the login declares `namestoreExt-1.1`, `idnLang-1.0`, `secDNS-1.1` and `rgp-1.0`;
- .com and .net are thin: create domains without registrant and contacts.

```php
use Eppresso\Client\VerisignClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Extension\IdnLangExtension;
use Eppresso\Model\Period;
use Eppresso\Transport\TlsOptions;

$verisign = VerisignClient::overTls(
    tls:      new TlsOptions(host: 'epp.verisign.example', port: 700),
    login:    'your-registrar-id',
    password: 'your-password',
);

// An IDN needs its language tag.
$verisign->domainCreate(
    new DomainCreateData('xn--bcher-kva.com', new Period(1), ['ns1.example.net']),
    new IdnLangExtension('GER'),
);
```

The client was written from the Verisign "Namestore Extension Mapping" and "IDN Language Tag"
documents, which are proprietary: their schemas and examples are not in this repository, and
the tests check the generated XML without them.

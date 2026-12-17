# .it.com

> **Not verified on the registry yet.** `ItComClient::overTls()` connects over TCP/TLS with the
> registrar client certificate and a session bound to the connection; it is tested against a
> local TLS server, and the first tests on the `.it.com` OT&E environment are pending
> ([#1](https://github.com/shellrent/eppresso/issues/1)).

Reference: it.com Domains, *EPP Manual* v1.9 (2026-11-24). Every command of the manual has a
typed method on `ItComClient`.

## Connection

The registry authenticates the connection with a client certificate (manual v1.9 §1, §2,
"API key creation"):

- the CN of the certificate is the registrar login;
- the API key, used as the password, is created in the dashboard (EPP Settings) together with
  the certificate, either generated there or signed from your CSR, and is bound to it;
- each API key has a whitelist of the IP addresses that may connect with it;
- production and OT&E have separate logins, certificates and keys.

Hosts: `epp.it.com` in production, `ote-epp.it.com` in OT&E. The manual does not state the
port: 700 is the RFC 5734 default, to be confirmed in OT&E. A registrar has at most 30
simultaneous sessions (§2): with one connection per process, size the `connectionLimiter`
below that. Every login error is 2200 with a message that tells the cause (see below).

```php
use Eppresso\Client\ItComClient;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Transport\TlsOptions;

$client = ItComClient::overTls(
    tls:               new TlsOptions(
        host:      'ote-epp.it.com',
        port:      700,
        localCert: '/etc/eppresso/it-com/client.crt',
        localKey:  '/etc/eppresso/it-com/client.key',
    ),
    login:             'your-registrar-login',
    password:          'your-api-key',
    // 30 simultaneous sessions per registrar.
    connectionLimiter: FileSemaphore::forAccount('/var/lib/eppresso', 'ote-epp.it.com', 'your-registrar-login', 10),
);
$client->domainCheck(new ItComDomainCheckData(['example.it.com']));
$client->close();
```

Keep the key readable only by the PHP user. The session works as described in
[Sessions over TCP/TLS](05-session-and-poll.md#sessions-over-tcptls).

### API key in the Login Security Extension

The API key travels in the Login Security Extension (manual v1.9 §2, RFC 8807): the login sends
`[LOGIN-SECURITY]` in `<pw>` and the key in `<loginSec:pw>`, never in `<pw>`. The key must have
at least 6 characters (2004 otherwise); the client checks it when it is created. If the greeting
did not announce the extension, the key would go in `<pw>`.

The login response warns when the key expires within 7 days (`type="password"
level="warning"`, with `exDate`) and reports an expired key (`level="error"`). The client logs
the first at `warning` and the second at `error`, and keeps both in
`getLastLoginResponse()->loginSecEvents` (see
[Login Security Extension](05-session-and-poll.md#login-security-extension-rfc-8807)):

```php
foreach ($client->login()->loginSecEvents as $event) {
    if ($event->exDate !== null) {
        echo "The API key expires on {$event->exDate->format('Y-m-d H:i')} UTC\n";
    }
}
```

To send the key in `<pw>` instead, pass `loginSec: false` to `overTls()`.

Every login error of .it.com has code 2200, with a message that tells the cause: user not found,
not a registrar or blocked; certificate not matching the login; API key not found or not bound
to the certificate; IP address not in the whitelist of the key; API key expired or not
submitted; more than 30 simultaneous sessions. The message is in `EppCommandException::$resultMsg`.

## ItComClient

`ItComClient` (created with `overTls()`, see [Connection](#connection)) declares the `loginSec-1.0`, `fee-1.0`,
`secDNS-1.1`, `rgp-1.0` and `launch-1.0` extensions and the `secure-authinfo-transfer-1.0` and
`unhandled-namespaces-1.0` practices at login, and offers typed domain wrappers:

| Method | Command | Extensions |
|---|---|---|
| `domainCheck()` | `domain:check` | optional `fee:check` quotes and `launch:check` |
| `domainInfo()` | `domain:info` | parses `secDNS:infData` and `rgp:infData`; optional `launch:info` |
| `domainCreate()` | `domain:create` | optional `secDNS:create`, `fee:create` and `launch:create` |
| `domainUpdate()` | `domain:update` | optional `secDNS:update` and `launch:update` |
| `domainRenew()` | `domain:renew` | optional `fee:renew` |
| `domainTransfer()` | `domain:transfer` | optional `fee:transfer` |
| `domainRestore()` | `domain:update` with `rgp:restore op="request"` | optional `fee:update` |
| `domainDelete()` | `domain:delete` | parses `fee:delData` refunds; optional `launch:delete` |
| `setTransferCode()`, `removeTransferCode()` | `domain:update` | RFC 9154 transfer codes |

Contacts and hosts use the generic DTOs and responses:

| Method | Command | Manual |
|---|---|---|
| `contactCheck()`, `contactInfo()`, `contactCreate()`, `contactUpdate()`, `contactDelete()` | `contact:*` | §7, §13, §14, §16, §22 |
| `hostCheck()`, `hostInfo()`, `hostCreate()`, `hostUpdate()`, `hostDelete()` | `host:*` | §8–§12 |
| `poll()` | `poll`, with the transfer message in `transfer` | §24 |

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

$client->contactCreate(new ContactCreateData(
    id:         'REG132',
    postalInfo: [new PostalInfo(PostalInfoType::Int, 'Mario Rossi', 'Company', new Address(['Street 1'], 'City', null, '12345', 'GB'))],
    email:      'mario.rossi@example.com',
    voice:      new Phone('+44.123453445665'),
    authInfo:   'secret-Auth1',
));

// A host under a registry domain needs at least one address; other hosts have none (§10).
$client->hostCreate(new HostCreateData('ns1.example.it.com', [
    new HostAddress('192.0.2.10'),
    new HostAddress('2001:db8::10', HostAddressType::V6),
]));
```

The queue holds only transfer messages today (§24): `poll()` returns their `domain:trnData` in
`transfer` (`Model\TransferData`, as on every client; the registry omits `acID` and `acDate`). Acknowledging a `msgID`
that is not in the queue answers 1300, not an error.

```php
use Eppresso\Enum\PollOp;

$message = $client->poll();
if ($message->transfer !== null) {
    echo "Transfer of {$message->transfer->id} requested by {$message->transfer->reID}\n";
}
if ($message->msgID !== null) {
    $client->poll(PollOp::Ack, $message->msgID);
}
```

The losing registrar has 120 hours to approve or reject a transfer; then the registry approves
it (§20).

## Rules checked before sending

`ItComCommandValidator` applies the rules of the manual v1.9 when the `.it.com` DTOs are built,
and throws `InvalidArgumentException` with the code the registry would return:

| Rule | Manual |
|---|---|
| periods in years, or in months rounded up to whole years: 1 to 10 years (1 to 120 months) | §5, §15, §19, §21 |
| name servers of a create optional, at most 6 | §15 |
| host objects (strings) and host attributes (`Nameserver`) never together, in create and in each list of an update | §15, §17 |
| fee check only for create, renew, transfer and restore; restore without a period | §5 |
| fee currency absent or `USD` | §5, §15, §18, §19, §21 |
| sunrise create: application only, at least one SMD, name servers only as host objects | §25 |
| claims create: at least one accepted claims notice | §25 |

`ItComProfile` applies these rules to every command, generic ones sent with `execute()`
included:

| Rule | Manual |
|---|---|
| `clTRID` at most 100 characters | general notes |
| at most 100 names in a domain or host check | §5, §8 |
| contacts with exactly one `postalInfo` of type `int` | §14, §16 |
| only client statuses: `clientDeleteProhibited`, `clientUpdateProhibited` and `clientTransferProhibited` on contacts, the first two on hosts | §11, §16 |

## Check with fee quotes

Each `FeeCheckCommand` has at most one period, as the RFC 8748 schema requires: to price
several periods, send one command per period. Without a period the registry prices one year.

```php
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Enum\FeeCommandName;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Model\Period;

$response = $client->domainCheck(new ItComDomainCheckData(
    names:       ['example.it.com'],
    feeCommands: [
        new FeeCheckCommand(FeeCommandName::Create, new Period(1)),
        new FeeCheckCommand(FeeCommandName::Create, new Period(2)),
        new FeeCheckCommand(FeeCommandName::Restore),
    ],
));

$fee = $response->fee; // null if the response has no fee data
if ($fee !== null) {
    foreach ($fee->results as $result) {
        if (!$result->available) {
            echo "{$result->objectId}: {$result->reason}\n";
            continue;
        }
        foreach ($result->commands as $command) {
            echo "{$result->objectId} {$command->name->value}: {$command->total()} {$fee->currency}\n";
        }
    }
}
```

`$response->fee` is a `FeeCheckData`. Each
`FeeCheckResult` has `available` (true when the server omits it), `class` (e.g. `standard` or
`premium`), `reason` and the `FeeCommandResult` of each command: `period`, `fees` and `credits`
(`FeeItem` with `amount`, `description`, `refundable`, `gracePeriod`, `applied`), `standard`,
`reason`, and `total()`, the exact sum of fees and credits.

## Create with DNSSEC and fee

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\SecDnsData;

$response = $client->domainCreate(new ItComDomainCreateData(
    base: new DomainCreateData(
        name:           'example.it.com',
        period:         new Period(1),
        nameservers:    ['ns1.example.net', 'ns2.example.net'],
        registrant:     'REG132',
        adminContact:   'ADM132',
        techContact:    'TECH132',
        billingContact: 'BILL132',
        authInfo:       'secret-Auth1',
    ),
    secDns: new SecDnsData([new DsData(12345, 13, 2, 'E2D3C916F6DEEAC73294E8268FB5885044A833FC5459588F4A9184CFC41A5766')]),
    fee:    new FeeCharge('25.00', 'USD'),
));

echo "Created {$response->name}; charged " . ($response->fee?->total() ?? '-') . "\n";
echo 'Balance: ' . ($response->fee->balance ?? '-') . "\n";
```

The name servers are optional: a domain can be created without them. Premium domains need the
`fee` (§15). Fee amounts are decimal strings, never floats; `FeeCharge` takes an optional
currency, and `.it.com` accepts only `USD`. Create, renew, transfer, restore and delete
responses carry a `FeeTransactionData` in `fee`: `currency`, `fees`, `credits`, `balance`,
`creditLimit`, `period` (transfer query) and `total()`.

`SecDnsData` and `SecDnsUpdateData` take DS records (`dsData`, each with an optional `keyData`)
or keys only (`keyData`, Key Data Interface), never both. `domainInfo()` returns either form in
`secDns`.

### Transfer codes (RFC 9154)

`.it.com` follows secure authorization information for transfer (RFC 9154,
`secure-authinfo-transfer-1.0`, declared at login): a domain has a transfer code only while a
transfer is in progress. Create domains without `authInfo` (an empty `<domain:pw/>` is sent), and
when the registrant asks to transfer the domain away:

```php
$code = $client->setTransferCode('example.it.com'); // random, 20 characters, 128 bits
// give $code to the registrant; do not store it
// ... if the transfer does not happen within your deadline:
$client->removeTransferCode('example.it.com');      // <domain:null/>
```

`setTransferCode()` generates the code with `Model\AuthInfo::generate()` (printable ASCII,
upper and lower case, digits and symbols) unless one is given. If the registry finds a code weak
it answers 2202: call it again for a new one. After a completed transfer the registry removes the
code. For the sponsoring registrar, `domainInfo()` tells whether a code is set with
`authInfoSet`: the registry may return it empty, since it keeps only a hash.

`ItComDomainUpdateData(removeAuthInfo: true)` removes the code in any other update.

## Launch phases

Each zone of the registry is in a launch phase of RFC 8334: sunrise, landrush, claims, open or a
custom one (manual v1.9 §25). Outside the open phase a create without `launch` is refused with
2306, and the phase sent must be the current one (for a custom phase, also its name). In the
open phase nothing changes.

**Claims check.** During the claims phase, check whether a name matches a trademark of the
Trademark Clearinghouse. The response has no availability (`results` is empty): `launch` has, for
each name, `exists` and the claim keys to fetch the claims notice.

```php
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Model\Launch\LaunchCheck;

$check = $client->domainCheck(new ItComDomainCheckData(['brand.it.com'], launch: LaunchCheck::claims()));

$claims = $check->launch?->resultFor('brand.it.com');
if ($claims !== null && $claims->exists) {
    foreach ($claims->claimKeys as $claimKey) {
        echo "Claims notice needed: {$claimKey->key} ({$claimKey->validatorId})\n";
    }
}
```

`LaunchCheck::availability($phase)` checks the availability in a phase instead: the response
is then the usual one.

**Claims create.** Pass the claims notice accepted by the registrant; at least one must be valid
(not expired, accepted at most 12 months ago, matching the name), otherwise 2004. The domain is
then registered as in the open phase.

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchNotice;
use Eppresso\Model\Period;

$client->domainCreate(new ItComDomainCreateData(
    base:   new DomainCreateData('brand.it.com', new Period(1), [], 'REG132', authInfo: 'secret-Auth1'),
    launch: LaunchCreate::claims([new LaunchNotice(
        noticeId:     '370d0b7c9223372036854775807',
        notAfter:     new \DateTimeImmutable('2026-11-26T09:00:00Z'),
        acceptedDate: new \DateTimeImmutable('2026-11-24T09:00:00Z'),
        validatorId:  'tmch',
    )]),
));
```

**Sunrise.** A sunrise create makes an application (1001) with the Signed Mark Data file (SMD)
of the trademark holder, base64-encoded as the validator provides it; the client sends it as it
is. Name servers only as host objects (strings). The response has the application ID:

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Model\Period;

$smd = (string) file_get_contents('/path/to/brand.smd'); // base64 SMD, without the header lines
$created = $client->domainCreate(new ItComDomainCreateData(
    base:   new DomainCreateData('brand.it.com', new Period(1), [], 'REG132', authInfo: 'secret-Auth1'),
    launch: LaunchCreate::sunrise([$smd]),
));

if ($created->launch !== null) {
    $application = $created->launch; // phase and applicationId
    $info = $client->domainInfo('brand.it.com', launch: new LaunchInfo($application->phase, $application->applicationId));
    echo 'Status: ' . ($info->launch->status->value ?? '-') . "\n";

    $client->domainDelete('brand.it.com', $application); // withdraws the application
}
```

`domainUpdate()` takes a `LaunchApplication` in `launch` to change an application. The models
(`Model\Launch`) and `Xml\LaunchXml` follow RFC 8334 and do not depend on `.it.com`; the
`.it.com` rules (sunrise only as application with an SMD and host objects, claims with a notice)
are in `ItComCommandValidator`.

## Restore

```php
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Model\Fee\FeeCharge;

$info = $client->domainInfo('example.it.com');
if ($info->isRestorable()) { // rgpStatuses contains redemptionPeriod (§6)
    $response = $client->domainRestore(new ItComDomainRestoreData('example.it.com', new FeeCharge('10.00')));
    echo 'RGP statuses: ' . implode(', ', array_map(static fn ($s) => $s->value, $response->rgpStatuses)) . "\n";
}
```

The manual describes only the restore request (§18). For registries that also want the restore
report of RFC 3915 §4.2.5, pass a `Model\Rgp\RestoreReport` (data before and after, delete and
restore times, reason, the two statements of RFC 3915 by default) in
`ItComDomainRestoreData(report:)`: the update then carries `<rgp:restore op="report">`.

## Server behaviour

The official examples show responses that do not follow the RFC schemas: an empty `<svTRID/>`,
numeric ROIDs, contact IDs longer than 16 characters, a contact info without `roid`, `clID`,
`crID` and `crDate`, a transfer message without `acID` and `acDate`. The parsers accept them.

The manual says that contact IDs have 3 to 16 characters (§7, §14), but its own examples use
longer ones: the client does not check the length and leaves it to the registry (2004).

Other behaviour of the registry: commands sent before the login answer 2201;
`contact:transfer` answers 2101 (not implemented); the manual asks that `clTRID` "contain the
session identifier", but its examples use `IT.COM-<command>-<timestamp>`, and any unique value
is expected to work (to be confirmed in OT&E).

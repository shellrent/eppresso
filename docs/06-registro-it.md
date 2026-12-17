# Registro.it (.it, edu.it)

Reference: Registro.it, *Linee Guida Tecniche Sincrone* v4.0 (2026-11-23), which is in
production. Version 4.0 removed admin and tech contacts and the fax field: every contact is a
Registrant and a domain references only its Registrant.

## RegistroItClient

`RegistroItClient`:

- declares the `contact` and `domain` objects and the `extepp`, `extcon`, `extdom` and `rgp`
  extensions at login, plus `secDNS` and `extsecDNS` with `dnssecAccredited: true` (see
  [DNSSEC](#dnssec));
- throws `ItReasonCodeException` when an error response contains `extepp:reasonCode`;
- logs in again and sends the command once more when the registry answers 2002/4015;
- offers typed methods with the .it DTOs: `domainCheck()`, `domainInfo()` (returns
  `ItDomainInfoResponse`), `domainCreate()` (`ItDomainCreateData`, returns
  `ItDomainCreateResponse`), `domainUpdate()` (`ItDomainUpdateData`, returns
  `ItDomainUpdateResponse`), `domainTransfer()` (`ItDomainTransferData`, returns
  `ItDomainTransferResponse`), `domainDelete()`, `contactCheck()`, `contactInfo()` (`ItContactInfoResponse`),
  `contactCreate()` (`ItContactCreateData`), `contactUpdate()` (`ItContactUpdateData`),
  `contactDelete()`, `poll()` (returns `ItPollResponse`), `processPollQueue()` and `getCredit()`;
- rejects in `execute()` the generic `DomainCreate`, `DomainUpdate`, `DomainTransfer`,
  `ContactCreate` and `ContactUpdate`, and host commands and renew, which Registro.it does not
  have.

```php
use Eppresso\Client\RegistroItClient;
use Eppresso\Session\FileSessionStore;

$client = new RegistroItClient(
    baseUrl:      'https://epp.nic.it',
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint('/var/lib/eppresso', 'https://epp.nic.it', 'your-registrar-id'),
);
```

In production share the store between all processes (PHP-FPM workers, queue workers, cron
jobs) that use the account: they reuse one EPP session, and when the registry closes it
(2002/4015 after 5 minutes of inactivity) one process logs in again and the others reuse its
session. A cron job calling `keepAlive()` every few minutes keeps the session open: on the test
environment a hello resets the 5-minute timer.

### Registry limits

| Limit | Value | Notes |
|---|---|---|
| Session idle timeout (`USER_SESSION_TIMEOUT`) | 5 minutes | The default `sessionTimeout` is 240 s; 2002/4015 makes the client log in again. |
| Concurrent sessions per registrar (`USER_SESSIONS_LIMIT`) | 5 | Share one session between processes with a `FileSessionStore`. |
| TCP connections per IP (`USER_CONNECTIONS_LIMIT`) | 3 | Optional `FileSemaphore` with 3 slots (see [Session and Poll](05-session-and-poll.md#limiting-concurrent-requests)). The test environment does not enforce it: 8 parallel connections on one session all succeeded. |
| Names per check (`MAX_CHECK`) | 5 | |
| Name servers per domain | 2–6 | |

Domains deleted less than 7 days ago are registered on `epp-deleted.nic.it` with
`RegistroItDeletedClient` (see [Registering a recently deleted domain](#registering-a-recently-deleted-domain)).

Registro.it does not use host objects: name servers are sent inline as `domain:hostAttr`.

## Creating a registrant contact

Every `.it` contact is a Registrant: `ItContactCreateData` requires `consentForPublishing` and
`ItRegistrantData` (`nationalityCode`, `entityType`, `regCode`), and its constructor checks the
rules of Guidelines v4.0 §3.1.1.1 with `InvalidArgumentException`:

- the contact ID has 1 to 16 letters, digits or hyphens and does not start with `DUP`;
- exactly one `PostalInfo`, of type `PostalInfoType::Loc`, with province (`sp`) and postal code;
- `voice` is required and `fax` is not supported (reason code 8071);
- `org`, when given, equals `name`; it is required unless the entity type is 1 (natural person),
  and then the country (`cc`) must equal the nationality;
- `consentForPublishing` must be `true` unless the entity type is 1 or 3.

Tax code formats, Italian provinces and the list of allowed countries are checked by the server.

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

$response = $client->contactCreate(new ItContactCreateData(
    base: new ContactCreateData(
        id:         'MR0001',
        postalInfo: [
            new PostalInfo(
                type: PostalInfoType::Loc,
                name: 'Mario Rossi',
                org:  null,
                addr: new Address(['Via Moruzzi 1'], 'Pisa', 'PI', '56124', 'IT'),
            ),
        ],
        email:      'mario.rossi@example.it',
        voice:      new Phone('+39.050315'),
    ),
    consentForPublishing: true,
    registrant: new ItRegistrantData(
        nationalityCode: 'IT',
        entityType:      EntityType::ItalianAndForeignNaturalPerson,
        regCode:         'RSSMRA64C14G702Q',
    ),
));

echo "Created contact {$response->id}\n";
```

Registro.it ignores the contact authInfo, so the example leaves it out and an empty
`<contact:pw/>` is sent, as the schema requires.

### Updating a contact

Registro.it allows changing the address, `voice`, `email`, the statuses and
`consentForPublishing`. Name, `org` and the Registrant data cannot be changed: pass the new
address as `newAddress` (it is sent without name and `org`). `ItContactUpdateData` rejects
`newPostalInfo` and `newFax`.

```php
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;

$client->contactUpdate(new ItContactUpdateData(
    base:       new ContactUpdateData(id: 'MR0001', newVoice: new Phone('+39.05863152111')),
    newAddress: new Address(['Via Garibaldi 2'], 'Pisa', 'PI', '56124', 'IT'),
));
```

`contactInfo()` still parses contacts without `extcon:registrant`, which may exist from before
v4.0.

### EntityType values

| `EntityType` case                | Value | Description |
|----------------------------------|-------|-------------|
| `ItalianAndForeignNaturalPerson` | 1     | Natural persons (Italian or foreign) |
| `CompanyOrOneMemberCompany`      | 2     | Companies, one-member companies |
| `FreelanceProfessional`          | 3     | Sole proprietorships, freelancers, professional associations |
| `NonProfitOrganization`          | 4     | Non-profit organizations |
| `PublicOrganization`             | 5     | Public organizations |
| `OtherSubjects`                  | 6     | Other subjects |
| `ForeignNonNaturalPerson`        | 7     | Foreign subjects equivalent to types 2–6, natural persons excluded |

## Creating a domain

`ItDomainCreate` checks the `.it` rules before sending: 2 to 6 name servers, an authInfo of 8 to
32 characters, and only the Registrant (`adminContact`, `techContact` and `billingContact` must
be `null`, reason code 9089). It always sends name servers as `domain:hostAttr`. Name servers
follow §6.11: a host subordinate to the domain (e.g. `ns1.example.it` for `example.it`) needs
one IPv4 address and at most one IPv6 address, other hosts are sent without addresses, and no
name or address may be listed twice.

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;

$response = $client->domainCreate(new ItDomainCreateData(new DomainCreateData(
    name:         'example.it',
    period:       new Period(1),
    nameservers:  [
        new Nameserver('ns1.example.it', [new HostAddress('192.0.2.1', HostAddressType::V4)]),
        new Nameserver('ns2.example.it', [new HostAddress('192.0.2.2', HostAddressType::V4)]),
    ],
    registrant:   'MR0001',
    authInfo:     'secret-Auth1',
)));

echo "Created {$response->name}, expires " . ($response->exDate?->format('Y-m-d') ?? 'unknown') . "\n";
```

An IDN name with "remapped" characters (Guidelines §2.2.2) is registered with the replacement
characters: `$response->name` is the name actually created and `$response->remappedIdn` holds
the name requested and the name created (`ItRemappedIdn`); it is `null` for any other name.

## Updating a domain

Registro.it accepts one operation per update: name servers (with DS records), statuses,
Registrant or restore (reason code 9041). A new authInfo can go with any of them, or alone
(Guidelines §3.2.2). `ItDomainUpdateData`
has a named constructor for each operation, so an update that combines them cannot be built,
and `domainUpdate()` sends it with `ItDomainUpdate`:

| Constructor | Operation | Rules checked before sending |
|-------------|-----------|------------------------------|
| `nameservers($name, add:, remove:, newAuthInfo:)` | add and remove name servers | at most 6 to add, glue as for create, no duplicates |
| `statuses($name, add:, remove:, newAuthInfo:)` | add and remove client statuses | only `clientHold`, `clientTransferProhibited`, `clientUpdateProhibited`, `clientDeleteProhibited`; no duplicates |
| `registrant($name, $newRegistrant, $newAuthInfo)` | change the Registrant (§3.3) | the new authInfo is required |
| `authInfo($name, $newAuthInfo)` | change the authInfo | 8 to 32 characters |
| `restore($name, newAuthInfo:)` | restore a deleted domain (§3.7.4) | — |
| `dsRecords($name, $secDns, newAuthInfo:)` | change the DS records ([DNSSEC](#dnssec)) | §5.11 |

Name servers are always sent as `domain:hostAttr`: the hosts in `add` with the addresses of the
subordinate ones, the hosts in `remove` by name only. How to build the lists depends on the
status of the domain (§3.2.2):

- **inactive/dnsHold** (no validated configuration yet): the whole new configuration in `add`,
  nothing in `remove`;
- **ok or pendingUpdate**: the differences from the last validated configuration;
- **new address of a subordinate host**: the host in `add` with the new address and in
  `remove`;
- **back to the validated configuration during pendingUpdate**: all its hosts in both lists.

```php
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;

// Replace ns1.example.net with a name server subordinate to the domain.
$response = $client->domainUpdate(ItDomainUpdateData::nameservers(
    'example.it',
    add:    [new Nameserver('ns1.example.it', [new HostAddress('192.0.2.1', HostAddressType::V4)])],
    remove: ['ns1.example.net'],
));
echo "Status: {$response->targetStatus}\n"; // "pendingUpdate" until the DNS check

$client->domainUpdate(ItDomainUpdateData::statuses('example.it', add: [DomainStatus::ClientTransferProhibited]));
$client->domainUpdate(ItDomainUpdateData::registrant('example.it', 'MR0002', 'new-Auth2'));
$client->domainUpdate(ItDomainUpdateData::authInfo('example.it', 'new-Auth3'));
```

A change of name servers puts the domain in `pendingUpdate` (`ItDomainUpdateResponse::$targetStatus`)
for up to 5 days; the outcome of the DNS check arrives in the [poll queue](#poll-messages). The
rules that depend on the current state of the domain (statuses that block the update, hosts
already associated, the authInfo equal to the current one) are left to the registry.

Example 1 of §3.2.2.2 changes name servers and adds a status in the same update, which §3.2.2.1
and reason code 9041 forbid; the client follows the rule.

### Restoring a deleted domain

`ItDomainUpdateData::restore()` sends an empty `<domain:chg/>` with `rgp:update` and
`restore op="request"` (§3.7.4). It recovers a domain in `pendingDelete/redemptionPeriod`
(within 30 days of the delete), or in `ok/noRegistrar`, `inactive/dnsHold/noRegistrar` or
`inactive/noRegistrar` for its current Registrar. The domain goes back to the status it had
before the delete (`targetStatus` of the response) and the restore is charged. Registro.it does
not need the restore report of RFC 3915.

```php
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;

$response = $client->domainUpdate(ItDomainUpdateData::restore('example.it'));
echo "Restored: {$response->targetStatus}\n"; // e.g. "ok"
```

## Transferring a domain

`domainTransfer()` sends an `ItDomainTransfer` built with one constructor of
`ItDomainTransferData` per operation (Guidelines §3.4, §3.5 and §4.2.3):

| Constructor | Sent by | Effect |
|-------------|---------|--------|
| `request($name, $authInfo)` | new Registrar | the domain goes to `pendingTransfer` (1001) for up to one day |
| `trade($name, $authInfo, $newRegistrant, $newAuthInfo)` | new Registrar | transfer with change of Registrant (transfer-trade, `extdom:trade`); the new authInfo is 8–32 characters and differs from the current one |
| `cancel($name, $authInfo?)` | new Registrar | withdraws the request |
| `approve($name, $authInfo?)` | current Registrar | accepts the transfer at once |
| `reject($name, $authInfo?)` | current Registrar | refuses it, only after an order of the competent authorities |
| `query($name, $authInfo?)` | both | the state of the transfer in progress or of the last one |

While the domain is in `pendingTransfer` cancel, approve, reject and query need no authInfo;
without an answer the registry approves the transfer after one day. Both Registrars receive
every step in the [poll queue](#poll-messages) (`ItTransferMessage`).

`ItDomainTransferResponse::$transfer` is an `ItTransfer` with the `domain:trnData` of the
response (`trStatus`, `reID`, `reDate`, `acID`, `acDate`) and, for a transfer-trade, the new
Registrant and authInfo in `trade`, which the registry shows only to the Registrar that
requested it. It is `null` when the response has no `domain:trnData`.

```php
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;

$response = $client->domainTransfer(ItDomainTransferData::trade('example.it', 'old-Auth1', 'MR0002', 'new-Auth2'));
if ($response->transfer !== null) {
    echo "Transfer {$response->transfer->trStatus->value}, approved by {$response->transfer->acDate->format('c')} at the latest\n";
}

$state = $client->domainTransfer(ItDomainTransferData::query('example.it'));
```

After the transfer the Registrant is duplicated with a new `DUP…` ID (§3.4.10).

## Domain info

`domainInfo()` returns `ItDomainInfoResponse` (Guidelines §4.2.2). `domain` is an `ItDomain`:

| Property | Content |
|----------|---------|
| `base` | the standard `Domain` model: name, `domain:status`, Registrant ID, name servers, dates, authInfo |
| `status` | `ItDomainStatus`, the complete .it status |
| `nsToValidate` | the name servers of the last DNS configuration submitted for validation (`extdom:infNsToValidateData`): sent while the domain is in `inactive/dnsHold` or `pendingUpdate`, empty otherwise |
| `registrantContact` | the Registrant as an `ItContact`, only when requested with `withRegistrant` |

A .it status combines up to three parts sent in different places (Guidelines §2.3.1): the
standard `domain:status` (`DomainStatus`), the grace period `rgp:rgpStatus` (`RgpStatus`) and the
Registry own status `extdom:ownStatus` (`ItOwnStatus`). `ItDomainStatus` keeps them in
`statuses`, `rgpStatuses` and `ownStatuses`, plus `unknown` for values that no enum knows;
`has()` checks any of them and `compound()` (or a string cast) gives the notation of the
Guidelines:

| Guidelines status | `statuses` | `rgpStatuses` | `ownStatuses` |
|-------------------|------------|---------------|---------------|
| `inactive/dnsHold` | `Inactive` | | `DnsHold` |
| `ok/autoRenewPeriod` | `Ok` | `AutoRenewPeriod` | |
| `pendingDelete/redemptionPeriod` | `PendingDelete` | `RedemptionPeriod` | |
| `inactive/dnsHold/noRegistrar` | `Inactive` | | `DnsHold`, `NoRegistrar` |
| `pendingTransfer/bulk` | `PendingTransfer` | | `Bulk` |

```php
use Eppresso\Enum\It\ItOwnStatus;
use Eppresso\Enum\RgpStatus;

$domain = $client->domainInfo('example.it')->domain;

echo "{$domain->base->name}: {$domain->status}\n"; // e.g. "example.it: inactive/dnsHold"

if ($domain->status->has(ItOwnStatus::DnsHold)) {
    foreach ($domain->nsToValidate as $ns) {
        echo "Waiting for the DNS check: {$ns->hostName}\n";
    }
}
if ($domain->status->has(RgpStatus::RedemptionPeriod)) {
    echo "Deleted: it can be restored within 30 days\n";
}
```

With `withRegistrant: true` the request carries the `infContacts` extension with
`op="registrant"` and the response includes the Registrant data, the same as a contact info.
The registry requires the domain authInfo in this case, and the client rejects the call without
it (`InvalidArgumentException`). Guidelines v4.0 accept only `registrant` and `all`, which return
the same data.

```php
$domain = $client->domainInfo('example.it', authInfo: 'secret-Auth1', withRegistrant: true)->domain;

$registrant = $domain->registrantContact;
echo $registrant?->base->postalInfo[0]->name . ', ' . $registrant?->registrant?->regCode . "\n";
```

For a signed domain, `dsData` holds the validated DS records, `dsDataToValidate` the ones
waiting for the DNS check and `removeAllDsToValidate` tells whether the removal of every record
is waiting for it (see [DNSSEC](#dnssec)).

## DNSSEC

Only a Registrar that passed the DNSSEC accreditation test can send DS records (Guidelines
chapter 5). Its login must declare `secDNS-1.1` and `extsecDNS-1.0`, which the registry refuses
from the other Registrars: enable them with `dnssecAccredited: true`. Without it the login
declares neither, and the client rejects commands with DS records before sending.

```php
use Eppresso\Client\RegistroItClient;

$client = new RegistroItClient(
    baseUrl:          'https://epp.nic.it',
    login:            'your-registrar-id',
    password:         'your-password',
    dnssecAccredited: true,
);
```

Registro.it uses the DS Data Interface of RFC 5910 (`DsData`: key tag, algorithm, digest type,
digest). The client checks the rules of §5.1, §5.11 and §6.11 before sending:

| Rule | Values |
|------|--------|
| Key tag | 0–65535 |
| Algorithm | 3, 5, 6, 7, 8, 10, 12, 13, 14 |
| Digest type and digest length | 1 (SHA-1, 40 hex digits), 2 (SHA-256, 64), 3 (GOST, 64), 4 (SHA-384, 96) |
| DS records in a create | at most 1 (`MAX_DS_IN_CREATE`) |
| DS records added in an update | at most 2 (`MAX_DS_IN_UPDATE`) |
| Duplicates, `maxSigLife` | not allowed |

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Model\Period;
use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;

// Create a signed domain (§5.5).
$client->domainCreate(new ItDomainCreateData(
    new DomainCreateData('example.it', new Period(1), ['x.dns.it', 'y.dns.it'], 'MR0001', authInfo: 'secret-Auth1'),
    dsData: new DsData(12345, 13, 2, '9D2E9A5DA30CBE4606DDC7B450F70243BFD18A68ECC53D112A6F9915617B2556'),
));

// Replace the DS record (§5.6).
$client->domainUpdate(ItDomainUpdateData::dsRecords('example.it', new SecDnsUpdateData(
    addDsData: [new DsData(45063, 13, 2, 'E9B696C3AC8644735BF0A6409BE6D77BBFB4142D667E0EB0D41AD75BCC9D0D43')],
    remDsData: [new DsData(12345, 13, 2, '9D2E9A5DA30CBE4606DDC7B450F70243BFD18A68ECC53D112A6F9915617B2556')],
)));

// Remove every DS record.
$client->domainUpdate(ItDomainUpdateData::dsRecords('example.it', new SecDnsUpdateData(removeAll: true)));
```

Name servers and DS records are the same operation for the registry (§3.2.2): to change both
in one update, pass `dsRecords:` to `ItDomainUpdateData::nameservers()`. The new configuration
goes through the DNS check, which for a signed domain also compares the DS records with the
DNSKEY records (§5.12): the domain stays in `pendingUpdate` (or `inactive/dnsHold` after a
create), and the outcome arrives in the poll queue, with the DNSSEC tests in
`ItDnsErrorMessage::$secDns` and `ItDnsWarningMessage::$secDns`.

In `inactive/dnsHold` the DS records follow the rule of the name servers: the records in
`addDsData` replace the configuration waiting for validation (`dsDataToValidate`), and
`remDsData` and `removeAll` refer only to validated records, so with none they fail with
2306/10012 "dsData to remove is not associated with the domain" (seen on the test environment).

## Poll messages

Registro.it puts the events of domains, transfers, credit and account in the poll queue
(Guidelines §6.7). `RegistroItClient::poll()` returns `ItPollResponse`: the queue data of
`PollResponse` (`msgID`, `msgCount`, `qDate`, `msgText`) plus `message`, the typed payload. Most
.it payloads are in `<extension>`, which the generic `PollResponse::$msgData` does not show.

| `message` class | `type()` | Payload | Messages (examples) |
|-----------------|----------|---------|---------------------|
| `ItPasswordReminderMessage` | `PasswordReminder` | `extepp:passwdReminder` | Password will expire soon (`exDate`) |
| `ItWrongNamespaceMessage` | `WrongNamespace` | `extepp:wrongNamespaceReminder` | Wrong namespace in Login Request |
| `ItCreditMessage` | `Credit` | `extepp:creditMsgData` | low credit, out of funds, normal balance |
| `ItRemappedIdnMessage` | `RemappedIdn` | `extdom:remappedIdnData` | Requested IDN domain contains remapped chars |
| `ItDnsErrorMessage` | `DnsError` | `extdom:dnsErrorMsgData` | DNS check ended unsuccessfully |
| `ItDnsWarningMessage` | `DnsWarning` | `extdom:dnsWarningMsgData` | DNS check ended successfully with warning |
| `ItStatusChangeMessage` | `StatusChange` | `extdom:chgStatusMsgData` | DNS check ended successfully, grace periods, holds, locks, noRegistrar, challenge… |
| `ItSimpleMessage` | `Simple` | `extdom:simpleMsgData` | Domain has been deleted / reassigned, Reserved domain has been registered |
| `ItLostDelegationMessage` | `LostDelegation` | `extdom:dlgMsgData` | Lost delegation |
| `ItTransferMessage` | `Transfer` | `domain:trnData` (+ `extdom:trade`) | transfer requested, rejected, cancelled, executed, expired |
| `ItDebitOrRefundMessage` | `DebitOrRefund` | `extdom:delayedDebitAndRefundMsgData` | Refund renew for…, Debit renew for… |
| `ItBulkTransferRefundMessage` | `BulkTransferRefund` | `extdom:refundRenewsForBulkTransferMsgData` | Refund renews for bulk transferring domains |
| `ItContactUpdateMessage` | `ContactUpdate` | `contact:infData` + `extcon:infData` | Contact has been updated by Registry… |
| `ItUnknownMessage` | `Unknown` | anything else | `xml` holds the payload |

Several events share a payload: the message text tells them apart, e.g. "redemptionPeriod is
started" and "Hold by server is started" are both an `ItStatusChangeMessage`, whose
`targetStatus` is the `ItDomainStatus` the domain moved to (see [Domain info](#domain-info)).
The DNS check messages carry an `ItDnsValidation` with every test, its outcome per name server
(`ItDnsCheckStatus`) and the DNS queries; for a domain with DS records, `secDns` holds the
DNSSEC tests (Guidelines §5.10). A payload the client does not know, or a known one that fails
to parse, becomes an `ItUnknownMessage` with the XML and the error: the message can still be
acknowledged, so it never blocks the queue.

`processPollQueue()` runs the loop: it reads a message, passes the `ItPollResponse` to the
handler, acknowledges it, and stops when the queue is empty or after `limit` messages. A
message is acknowledged only after the handler returns: if the handler throws, the exception
propagates and the message stays in the queue for the next run.

```php
use Eppresso\Enum\It\ItDnsCheckStatus;
use Eppresso\Model\It\Poll\ItCreditMessage;
use Eppresso\Model\It\Poll\ItDnsErrorMessage;
use Eppresso\Model\It\Poll\ItStatusChangeMessage;
use Eppresso\Model\It\Poll\ItTransferMessage;
use Eppresso\Model\It\Poll\ItUnknownMessage;
use Eppresso\Response\It\ItPollResponse;

$processed = $client->processPollQueue(static function (ItPollResponse $poll): void {
    $message = $poll->message;
    echo "{$poll->msgID}: {$poll->msgText}\n";

    match (true) {
        $message instanceof ItDnsErrorMessage => printf(
            "DNS check of %s failed: %s\n",
            $message->validation->domain,
            implode(', ', array_map(
                static fn ($test) => $test->name,
                $message->validation->testsWithStatus(ItDnsCheckStatus::Failed),
            )),
        ),
        $message instanceof ItStatusChangeMessage => printf("%s is now %s\n", $message->name, $message->targetStatus),
        $message instanceof ItTransferMessage     => printf("Transfer of %s: %s\n", $message->transfer->name, $message->transfer->trStatus->value),
        $message instanceof ItCreditMessage       => printf("Credit: %s\n", $message->credit),
        $message instanceof ItUnknownMessage      => printf("Unknown payload: %s\n", $message->xml),
        default                                   => null,
    };
}, limit: 100);
```

## Registering a recently deleted domain

A domain deleted less than 7 days ago (`RECENTLY_DELETED_DOMAINS_PERIOD`) can be registered only
on `epp-deleted.nic.it` (Guidelines §3.1.3): `epp.nic.it` rejects its create with reason code
9078, and `epp-deleted.nic.it` rejects the create of any other domain with 9083.
`RegistroItDeletedClient` talks to that server and offers only what it accepts:

| Method | Notes |
|--------|-------|
| `domainCheck()` | at most 3000 checks a day on this server (§6.11) |
| `domainInfo()` | as on `RegistroItClient` |
| `domainCreate()` | `ItDomainCreateData`, same rules as on `RegistroItClient`; a daily limit applies (§6.11) |
| `contactCreate()`, `contactUpdate()` | the Registrant of the domain to register |

Any other command, `poll()` included, is rejected before sending with an
`InvalidArgumentException`: domain update, delete and transfer would get 2002/4007 ("Command is
prohibited on this server"). After the create, manage the domain with `RegistroItClient` on
`epp.nic.it`.

The client has its own session: give it its own store. `FileSessionStore::forEndpoint()` derives
the file from the URL, so the two clients never share a session. Its sessions count towards the
5 sessions of the Registrar, whatever the server. To keep the TCP connections of the host within
`USER_CONNECTIONS_LIMIT`, pass the same `FileSemaphore` to both clients. The test server is
`RegistroItDeletedClient::TEST_URL` (`https://epp-deleted.pubtest.nic.it`).

```php
use Eppresso\Client\RegistroItDeletedClient;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Model\Period;
use Eppresso\Session\FileSessionStore;

$deleted = new RegistroItDeletedClient(
    baseUrl:      RegistroItDeletedClient::PRODUCTION_URL,
    login:        'your-registrar-id',
    password:     'your-password',
    sessionStore: FileSessionStore::forEndpoint(
        '/var/lib/eppresso',
        RegistroItDeletedClient::PRODUCTION_URL,
        'your-registrar-id',
    ),
);

$data = new ItDomainCreateData(new DomainCreateData(
    'example.it',
    new Period(1),
    ['ns1.example.net', 'ns2.example.net'],
    'MR0001',
    authInfo: 'secret-Auth1',
));

try {
    $created = $client->domainCreate($data);           // epp.nic.it
} catch (ItReasonCodeException $e) {
    if ($e->reasonCode !== 9078) {
        throw $e;
    }
    $created = $deleted->domainCreate($data);          // deleted less than 7 days ago
}
```

## Credit

When charging is active, Registro.it reports the credit of the Registrar in the response to every
login (`extepp:creditMsgData`, Guidelines §7.1.3) and in the credit messages of the poll queue
(§6.7.1). The client keeps the last value, with its time, in the session state: with a shared
`FileSessionStore` every process reads it without logging in. `getCredit()` returns it as an
`ItCredit` (`amount`, a decimal string such as `"48739.112"`, and `at`), or `null` when none is
known yet.

`getCredit(refresh: true)` logs in again to read the current credit. The shared session is logged
out first, inside the store lock, so the Registrar never has one more session open (the limit is
5); the other processes go on with the new session.

```php
$credit = $client->getCredit();                    // last known, no request
if ($credit === null || $credit->at < new \DateTimeImmutable('-1 hour')) {
    $credit = $client->getCredit(refresh: true);   // logout + login
}
echo 'Credit: ' . ($credit->amount ?? 'unknown') . "\n";
```

`poll()` updates the credit when it reads a credit message and logs it: at warning level for
"Credit is under the threshold set by the registrar", "The Registrar is in low credit" and
"Out of funds: only not invoiced operations are allowed", at info level for "Normal balance: all
operations are allowed".

## Reason codes

`ItReasonCodeException` extends `EppCommandException` and adds `reasonCode`. Catch it first:

```php
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\ItReasonCodeException;

try {
    $client->domainInfo('example.it');
} catch (ItReasonCodeException $e) {
    echo "Error {$e->resultCode} ({$e->resultMsg}), reason code {$e->reasonCode}: " . ($e->reason ?? '') . "\n";
} catch (EppCommandException $e) {
    echo "Error {$e->resultCode}: {$e->resultMsg}\n";
}
```

The codes are listed in appendix D of the Guidelines; they are grouped by thousands (for
example 8xxx contact errors, 9xxx domain errors).

## edu.it

`edu.it` domains are reserved to Italian schools, identified by their mechanographic code
(addendum v1.0 to the Guidelines). Only Registrars that signed the edu.it addendum can manage
them (reason code 9100 otherwise). The operations are the ones of `.it`, with these differences:

- **Registrant.** A Registrant with a `schoolCode` is an edu.it Registrant. `ItContactCreateData`
  checks its rules when it is built, so a non-compliant contact fails before sending
  (`EduItValidator::assertRegistrant()`):
  - nationality `IT`;
  - entity type 2 (private school run for profit), 4 (private school run by a non-profit) or 5
    (school run by a public body), `EntityType::isValidForEduIt()` (reason code 8100);
  - `regCode`: the numeric tax code of the school, 11 digits;
  - `schoolCode`: the mechanographic code, not empty.

  Whether the code is valid, exists, is active and belongs to the tax code is checked by the
  registry (reason codes 8101–8105).
- **Domain create.** The Registrant of an edu.it domain must have a `schoolCode`: the registry
  rejects the create otherwise (9102), and also when the domain is reserved to another school
  (9103). The client does not check it, because it would need a contact info first;
  `EduItValidator::isEduItDomain()` tells whether a name is in edu.it.
- **Delete.** edu.it domains are not subject to the Drop Time: after 30 days in
  `pendingDelete/redemptionPeriod` they move to `pendingDelete/pendingDelete` and are deleted the
  next day.

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\It\ItRegistrantData;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

// The Registrant of the example of the addendum (§2).
$client->contactCreate(new ItContactCreateData(
    base: new ContactCreateData(
        id:         'SCHOOL001',
        postalInfo: [
            new PostalInfo(
                type: PostalInfoType::Loc,
                name: 'Istituto Comprensivo Esempio',
                org:  'Istituto Comprensivo Esempio',
                addr: new Address(['Via Roma 1'], 'Roma', 'RM', '00100', 'IT'),
            ),
        ],
        email:      'segreteria@example.edu.it',
        voice:      new Phone('+39.0612345678'),
    ),
    consentForPublishing: true,
    registrant: new ItRegistrantData(
        nationalityCode: 'IT',
        entityType:      EntityType::PublicOrganization,
        regCode:         '80231570583',
        schoolCode:      'RMIC8BK005',
    ),
));
```

The reason codes are in `Exception\It\EduItReasonCodes`.

edu.it reason codes (addendum, Appendix A):

| Code | Description |
|------|-------------|
| 8100 | Entity type is not consistent with schoolCode |
| 8101 | schoolCode is not valid |
| 8102 | schoolCode does not exist |
| 8103 | schoolCode is inactive |
| 8104 | regCode is not consistent with schoolCode |
| 8105 | Unable to validate schoolCode |
| 9100 | Registrar is not enabled to manage edu.it domains |
| 9101 | Unable to check whether an edu.it domain is reserved |
| 9102 | edu.it domain cannot be associated to a Registrant without schoolCode |
| 9103 | edu.it domain is reserved to a Registrant with a different schoolCode |

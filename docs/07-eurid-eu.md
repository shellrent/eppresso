# EURid (.eu)

> **Verified on the EURid tryout (December 2026)** for connection, login and logout, the
> connection limit with parallel processes, contacts, domains (IDN included), name server and key
> groups, DNSSEC keys, renew, transfer codes, scheduled and immediate delete, renew from
> quarantine and the registrar infos. Not tried, because the tryout does not allow it: transfers
> between Registrars (they need a second account) and the poll queue (EPP poll cannot be enabled
> on the tryout). Both are tested only against the official EURid examples.

Reference: EURid, *Registration Guidelines Part 2 – EPP*, June 2026, with the `contact-ext-1.4`
and `domain-ext-2.6` extensions and DNSSEC keys (`secDNS-1.1`, Key Data Interface). The requests
are compared with the official EPP examples of the EURid Registrar Extranet.

## Connection

EURid serves EPP over TLS 1.2 on port 700, only to registered IP addresses (§2.4); the current
host names are on the registrar extranet (§4.2): `epp.registry.eu` in production and
`epp.tryout.registry.eu` in OT&E.

Create the client with `EuridClient::overTls()`. It connects and logs in on the first command and
keeps the connection until `close()` or the end of the process: one connection per PHP-FPM
request, one per long-lived worker (see [Sessions over TCP/TLS](05-session-and-poll.md#sessions-over-tcptls)).

```php
use Eppresso\Client\EuridClient;
use Eppresso\Concurrency\FileSemaphore;
use Eppresso\Transport\TlsOptions;

$client = EuridClient::overTls(
    tls:               new TlsOptions(host: 'epp.tryout.registry.eu', port: 700),
    login:             'your-registrar-id',
    password:          'your-password',
    // 6 connections per account; a seventh closes the oldest (§2.5). Keep one free.
    connectionLimiter: FileSemaphore::forAccount('/var/lib/eppresso', 'epp.tryout.registry.eu', 'your-registrar-id', 5),
    // EURid network equipment drops connections idle for 5 minutes (§2.4).
    keepAliveAfter:    240,
);
$client->domainCheck(['example.eu']);
$client->close(); // logout; also done when the client is destroyed
```

**The connection limit.** On the tryout a seventh login ends the session of the oldest connection:
the server closes it, or answers its next command with 2201 "Not logged in.". The client takes
both as the end of the session: it logs in again and sends the command once more, since the
server did not execute it. Each of these logins ends another session in turn, so keep every
process of the account behind the same `FileSemaphore` (with a slot to spare for the other
systems that use the account) rather than relying on it.

OpenSSL offers the suites of §2.4 by default; to allow only them, pass
`ciphers: 'ECDHE-ECDSA-AES128-GCM-SHA256:ECDHE-ECDSA-AES256-GCM-SHA384:ECDHE-RSA-AES128-GCM-SHA256:ECDHE-RSA-AES256-GCM-SHA384'`
to `TlsOptions`.

## EuridClient

`EuridClient` (created with `overTls()`, see [Connection](#connection)):

- declares at login the services of the official EURid greeting: the objects `contact`,
  `domain`, `dnsQuality`, `registrarFinance`, `registrarHitPoints`, `registrationLimit`,
  `nsgroup`, `keygroup` and `dnssecEligibility`, and the extensions `contact-ext`, `domain-ext`,
  `secDNS-1.1`, `idn`, `authInfo`, `poll` and `homoglyph` (Table 10 of the guidelines lists some
  objects as extensions; the greeting is authoritative). A login may only declare what the
  greeting announces (§4.4.3), so the services the server does not announce are left out and
  logged as a warning, and the commands that need them fail with 2002;
- offers typed methods with the EURid DTOs: `domainCheck()`, `domainInfo()` (returns
  `EuridDomainInfoResponse`), `domainCreate()`, `domainUpdate()`, `domainRenew()`,
  `domainDelete()` (see [Deleting a domain](#deleting-a-domain)), `domainTransfer()`,
  `requestTransferCode()` and `cancelTransferCode()` (see
  [Transferring a domain](#transferring-a-domain)),
  `contactInfo()` (`EuridContactInfoResponse`), `contactCreate()`, `contactUpdate()`,
  `contactDelete()` and `pollEurid()`;
- rejects in `execute()` the generic create and update commands, `contact:check` (EURid has
  none), host commands, a `contact:info` with an authInfo (2102), a renew period that EURid
  refuses (see [Periods](#periods)), a plain domain delete, which EURid executes at once, and a
  plain domain transfer, which needs `domain-ext:transfer`.

The EURid DTOs check the rules of the guidelines when they are built and throw
`InvalidArgumentException` with the result code the registry would return (see the sections
below), so a request that EURid would refuse is never sent.

It also offers the EURid commands of §2.3.5: the Registrar data (`getCredit()`,
`getHitPoints()`, `getRegistrationLimit()`), `dnsQualityInfo()` and `dnssecEligibilityInfo()`,
and the name server and key groups (`nsgroupCheck()`, `nsgroupCreate()`, `nsgroupInfo()`,
`nsgroupUpdate()`, `nsgroupDelete()` and the same for `keygroup`). See
[Registrar account](#registrar-account) and [Name server and key groups](#name-server-and-key-groups).

## Contact types

Every EURid contact declares a type in `contact-ext`:

| `EuridContactType` | Value |
|---|---|
| `Registrant` | `registrant` |
| `Billing` | `billing` |
| `Tech` | `tech` |
| `Onsite` | `onsite` |
| `Reseller` | `reseller` |

The values follow the element tables of the June 2026 guidelines, which spell the on-site type
`onsite`. `contactInfo()` throws `EppParseException` when the server returns a type that is not
in this table, instead of guessing one.

A contact can only be used in the role it was created for, and its type cannot change: create a
new contact for another role.

## Creating a contact

`type`, `naturalPerson` and `lang` (two letters, Annex B) are mandatory. EURid assigns the
contact ID (`c` followed by a number) and returns it in the response. `EuridContactCreateData`
checks §5.2:

- exactly one `postalInfo`, of type `loc`, with the postal code (`pc`);
- `voice` is required; phone and fax extensions (`x`) and `disclose` are not supported (2102);
- `org` is required for billing and tech contacts;
- `whoisEmail` only for registrants; `countryOfCitizenship` only for registrants who are
  natural persons (required by the registry when they reside outside the EU/EEA);
- `vat` at most 20 characters, with the country code.

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Enum\Eurid\EuridContactType;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

$response = $client->contactCreate(new EuridContactCreateData(
    base: new ContactCreateData(
        id:         'auto',
        postalInfo: [
            new PostalInfo(PostalInfoType::Loc, 'Jan De Smet', null, new Address(['Rue de la Loi 1'], 'Brussels', null, '1000', 'BE')),
        ],
        email:      'jan@example.eu',
        voice:      new Phone('+32.22345678'),
    ),
    type:                 EuridContactType::Registrant,
    naturalPerson:        true,
    lang:                 'nl',
    countryOfCitizenship: 'BE',
));

echo "Created contact {$response->id}\n";
```

A Registrar has exactly one billing contact, created by EURid with the account: use its ID in
`billingContact` (creating another gives 2308). It can have at most 10 tech contacts (2308 for
the 11th); registrant and on-site contacts are unlimited.

Companies use `naturalPerson: false` and can set `vat`. EURid ignores the contact authInfo, so
the example leaves it out and an empty `<contact:pw/>` is sent, as the schema requires.

## Updating a contact

Only the changed fields are sent; a new address is a whole `postalInfo` (§5.4). The
`contact-ext` fields (`newNaturalPerson`, `newLang`, `newVat`, `newWhoisEmail`,
`newCountryOfCitizenship`) are sent only when set; the `contact-ext:update` extension is always
present, with an empty `chg` otherwise, as in the official examples. An empty `org` (`''`)
sends `<contact:org/>`, which removes it. An update that changes nothing (the values are the
current ones) is refused with 2308 "At least one element should be changed"; the same holds for a
domain update. Statuses, `disclose`, the contact authInfo and
phone extensions are rejected.

```php
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Model\Phone;

$client->contactUpdate(new EuridContactUpdateData(
    base:    new ContactUpdateData(id: 'c4382948', newVoice: new Phone('+32.22345600')),
    newLang: 'fr',
));
```

The registry refuses some changes to the registrant of a reserved or locked domain (2305):
`contactInfo()` reports them with `hasReservedDomain`, `hasDomainOnHold`,
`hasDomainRegistryLock` and `hasDomainRegistrarLock` (null for other contact types).

## Creating a domain

`EuridDomainCreateData` requires one billing contact and at least one tech or on-site contact;
there is no admin contact (2102). It also checks the [period](#periods), at most 9 name servers
and 36 glue records, at most 5 on-site contacts and 9 nsgroups, and no duplicates (2308).
`registrarReference` is the Registrar's own reference for the domain: Latin letters, digits,
`+`, `-`, `/` and `_`, at most 255 characters.

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;

$response = $client->domainCreate(new EuridDomainCreateData(
    base: new DomainCreateData(
        name:           'example.eu',
        period:         new Period(1),
        nameservers:    [
            new Nameserver('ns1.example.eu', [new HostAddress('192.0.2.1', HostAddressType::V4)]),
            new Nameserver('ns1.example.net'),
        ],
        registrant:     'c4382948',
        techContact:    'c9876543',
        billingContact: 'c1111111',
    ),
    onsiteContacts:     ['c2222222'],
    nsgroups:           ['my-nsgroup'],
    registrarReference: 'order-2026-0042',
));

echo "Created {$response->name}\n";
```

EURid does not use `domain:pw` in domain create: the example leaves `authInfo` out and an empty
`<domain:pw/>` is sent, as the schema requires. Transfer codes are requested separately (see
[Transferring a domain](#transferring-a-domain)).

EURid uses `domain:hostAttr` only: pass `Nameserver` objects.

## Periods

A create or a renew takes 1-10 years, or 12-96 months in multiples of 12 (Table 35); other
values are rejected before sending (2306). Use years for 9 and 10 years: EPP does not allow more
than two digits.

## Updating a domain

In the RFC part, only tech contacts can be added or removed, and the registrant changed;
statuses and the domain authInfo cannot be updated (2102). On-site and reseller contacts,
nsgroups and the keygroup go in `domain-ext`, the registrar reference in `newRegistrarReference`.

```php
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;

$client->domainUpdate(new EuridDomainUpdateData(
    base:              new DomainUpdateData(name: 'example.eu'),
    addOnsiteContacts: ['c5555555'],
    addNsgroups:       ['new-nsgroup'],
    remNsgroups:       ['my-nsgroup'],
    newRegistrarReference: 'order-2026-0043',
));
```

## Deleting a domain

> **A `domain:delete` without a deletion date deletes the domain at once** (Table 71): it goes
> into quarantine immediately. `domainDelete()` has no default: choose the mode explicitly.

| `EuridDomainDeleteData` | Request | Effect | Result |
|---|---|---|---|
| `scheduled($name, $date)` | `domain-ext:schedule/delDate` | quarantine at the first deletion job after the date; a date in the past means the next job; a new date replaces the previous one | 1001 |
| `cancelScheduled($name)` | `domain-ext:cancel` | clears the scheduled date, only before the quarantine (§6.8.5) | 1000 |
| `immediate($name)` | plain `domain:delete` | the domain goes into quarantine at once | 1000 |

The deletion date cannot be more than 10 years ahead (2306, checked before sending). EURid runs
scheduled operations in Belgian time (CET/CEST) and the date is sent in UTC, in the format of
the EURid examples (`2024-02-28T00:00:00.0Z`): build it with its time zone, as in the example,
so that it means the same instant for both.

```php
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;

$response = $client->domainDelete(EuridDomainDeleteData::scheduled(
    'example.eu',
    new \DateTimeImmutable('2027-01-15 00:00:00', new \DateTimeZone('Europe/Brussels')),
));
echo $response->isScheduled() ? "Deletion scheduled\n" : "Unexpected result {$response->resultCode}\n";

// Changed your mind: clear the date.
$client->domainDelete(EuridDomainDeleteData::cancelScheduled('example.eu'));
```

`EuridDomainDeleteResponse::isDeleted()` is true only when an immediate delete was answered
with 1000. The delete is never sent again automatically when its outcome is unknown.

## Transferring a domain

EURid has only `request` and `query` (§6.7): no approve, reject or cancel, and no transfer of
contacts, which belong to one Registrar.

**1. The current Registrar** generates the transfer code and gives it to the registrant. The
code is valid for 40 days, for that domain and that registrant only.

```php
$code = $client->requestTransferCode('example.eu')->domain->transferCode;
echo "Code {$code?->code}, valid until {$code?->validUntil?->format('Y-m-d')}\n";
// A code exists already (2302): domainInfo() shows it. To revoke it:
$client->cancelTransferCode('example.eu');
```

**2. The new Registrar** can read the domain with the code (no contact details are shown), then
requests the transfer with its own contacts: a registrant, one billing contact and at least one
tech or on-site contact. Name servers, nsgroups and the keygroup depend on the transfer profile
of the Registrar (COPY, COPY FLATTEN or REPLACE, §6.7.3): leave them out with COPY.

```php
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Period;

$client->domainInfo('example.eu', 'XXXX-3TZ2-RNSJ-4ACY');

$response = $client->domainTransfer(EuridDomainTransferData::request(
    name:           'example.eu',
    authInfo:       'XXXX-3TZ2-RNSJ-4ACY',
    registrant:     'c263',
    billingContact: 'c262',
    techContacts:   ['c264'],
    period:         new Period(1),
));

if ($response->transfer?->trStatus === TransferStatus::Pending) {
    echo "In the validation queue until {$response->transfer->acDate->format('c')}\n";
}
```

EURid answers 1000 (`serverApproved`: the domain is transferred) or 1001 (`pending`: the
transfer is in the validation queue). `transfer` is null when the response has no
`domain:trnData`.

**3. Pending transfers:** `domainTransfer(EuridDomainTransferData::query($name))` (2303 when the
domain has no transfer) returns the
status and, in `transfer->details`, the data of the domain after the transfer and the `reason`
(e.g. `RANDOM CHECK`). The outcome also arrives as a poll message.

Only the query is sent again automatically when its outcome is unknown.

## DNSSEC

EURid supports only the Key Data Interface of RFC 5910 (§6.1.4): the Registrar sends the public
keys (`Model\SecDns\KeyData`) and the registry computes the DS records. DS records and
`maxSigLife` are rejected before sending (2102). The DTOs check §6.3.2: at most 4 keys, flags 256
(ZSK) or 257 (KSK), protocol 3, algorithm 3, 5, 6, 7, 8, 10, 13, 14, 15 or 16, a base64 public
key of at most 4096 characters, no key twice, and never keys together with a key group (2308).
Spaces and line breaks in a key are removed before sending.

```php
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsUpdateData;

$ksk = new KeyData(flags: 257, protocol: 3, alg: 13, pubKey: 'mdsswUyr3DPW132mOi8V9xESWE8jTo0dxCjjnopKl+GqJxpVXckHAeF+KkxLbxILfDLUT0rAK9iUzy1L53eKGQ==');

// Add a key, remove a key, or remove all (the key group, if any, stays).
$client->domainUpdate(new EuridDomainUpdateData(
    base:   new DomainUpdateData(name: 'example.eu'),
    secDns: new SecDnsUpdateData(addKeyData: [$ksk]),
));
$client->domainUpdate(new EuridDomainUpdateData(
    base:   new DomainUpdateData(name: 'example.eu'),
    secDns: new SecDnsUpdateData(removeAll: true),
));

foreach ($client->domainInfo('example.eu')->domain->keyData as $key) {
    echo "{$key->flags} {$key->alg}\n";
}
```

A create (`EuridDomainCreateData::$keyData`) and a transfer request
(`EuridDomainTransferData::request(keyData: ...)`) take the keys in `secDNS:create`; the keys of a
pending transfer are in `transfer->details->keyData`.

## Checking domains

`domainCheck()` returns `EuridDomainCheckResponse`: each result (`EuridDomainAvailability`) has
the availability and the reason (`registered`, `quarantine`, `withdrawn`, `reserved`, `blocked`,
...), the date a domain in quarantine becomes available, the statuses of a registered domain
(e.g. `serverTransferProhibited` when it is locked), the domains that block it as homoglyphs,
and the ACE and Unicode forms of an IDN (§6.2.3).

```php
foreach ($client->domainCheck(['example.eu', 'crédit-suisse.eu'])->results as $result) {
    echo "{$result->name}: " . ($result->available ? 'available' : $result->reason) . "\n";
    if ($result->availableDate !== null) {
        echo "  available from {$result->availableDate->format('c')}\n";
    }
    if ($result->blockedBy !== []) {
        echo '  blocked by ' . implode(', ', $result->blockedBy) . "\n";
    }
}
```

## Domain and contact info

`domainInfo()` returns the RFC data and, in `extData`, every field of `domain-ext:infData`
(§6.4.3): `onHold`, `reserved`, `quarantined`, `suspended`, `seized`, `delayed`,
`maxExtensionPeriod`, `registrantCountry`, `registrantCountryOfCitizenship`, the on-site and
reseller contacts, nsgroups, keygroup, `registrarReference`, and the dates `availableDate`,
`deletionDate`, `scheduledSuspensionDate` and `scheduledWithdrawalDate`. The domain also carries
the transfer code (`transferCode`), the DNSSEC keys (`keyData`) and its IDN forms (`idn`).

```php
$domain = $client->domainInfo('example.eu')->domain;

echo "Name: {$domain->base->name}\n";
if ($domain->extData !== null) {
    echo 'On hold: ' . ($domain->extData->onHold ? 'yes' : 'no') . "\n";
    echo 'Suspended: ' . ($domain->extData->suspended ? 'yes' : 'no') . "\n";
    echo 'Can be extended by ' . ($domain->extData->maxExtensionPeriod ?? 0) . " years\n";
    echo 'Deletion: ' . ($domain->extData->deletionDate?->format('c') ?? '-') . "\n";
    echo 'Reference: ' . ($domain->extData->registrarReference ?? '-') . "\n";
}

// EURid shows only the contacts of the Registrar's own domains; no authInfo (2102).
$contact = $client->contactInfo('c4382948')->contact;
echo "Type: {$contact->type->value}, language: {$contact->lang}\n";
```

## Poll messages

The poll queue is served over EPP only if the Registrar enables it on the extranet; otherwise the
notifications go by e-mail and `pollEurid()` throws `EppCommandException` with 2201 ("EPP Poll is
not enabled"). EPP poll cannot be enabled on the tryout, so the parsing below is tested only with
the official examples.

`pollEurid()` returns `EuridPollResponse`, with the EURid `poll-1.2` data parsed in `pollData`
(`EuridPollMessage`): context, object type, object (ACE and Unicode), action, numeric code,
detail and registrar. The code identifies the event within its context (§9.7.1): for example
`TRANSFER`/`AWAY` is 2306 (2312 from quarantine), `LEGAL`/`AWAY` 2101, `DOMAIN`/`QUARANTINED`
1700. `context()` and `objectType()` return `EuridPollContext` and `EuridPollObjectType`, or
null for a value the client does not know yet (the raw string stays in `context` and
`objectType`); `domainName()` gives the domain of a `DOMAIN` message. Acknowledge messages with
`poll()`:

```php
use Eppresso\Enum\Eurid\EuridPollContext;
use Eppresso\Enum\PollOp;

while (true) {
    $message = $client->pollEurid();
    if ($message->resultCode === 1300 || $message->msgID === null) {
        break;
    }

    if ($message->pollData !== null) {
        $data = $message->pollData;
        echo "{$data->context} {$data->action}: {$data->objectType} {$data->object} ({$data->code})\n";

        if ($data->context() === EuridPollContext::Transfer && $data->action === 'AWAY') {
            echo "Transferred away: {$data->domainName()}\n";
        }
    }

    $client->poll(PollOp::Ack, $message->msgID);
}
```

## Registrar account

```php
$finance = $client->getCredit()->finance;            // info registrarFinance (§10.2)
echo "{$finance->paymentMode}: balance {$finance->accountBalance}, available {$finance->availableAmount}\n";

$hitPoints = $client->getHitPoints()->hitPoints;     // info registrarHitPoints (§10.3)
if ($hitPoints->isBlocked()) {
    echo "Blocked until {$hitPoints->blockedUntil?->format('c')}\n";
}

$limit = $client->getRegistrationLimit()->limit;     // info registrationLimit (§10.4)
echo "{$limit->monthlyRegistrations} of " . ($limit->maxMonthlyRegistrations ?? 'unlimited') . " this month\n";
```

Amounts are decimal strings in euro: pre-payment accounts have `availableAmount`, post-payment
accounts `overdueAmount` and `dueAmount`. `dnsQualityInfo($name)` returns the DNSQuality score
of a domain (chapter 11) and `dnssecEligibilityInfo($name)` whether it gets the DNSSEC discount,
with the reason and its code (chapter 12).

## Name server and key groups

A name server group (chapter 7) holds up to 9 name servers and a key group (chapter 8) up to 4
DNSSEC keys; a domain links to them with `nsgroups` and `keygroup` in create, update and
transfer. Changing a group changes every domain linked to it. An update replaces the whole
content of the group: there is no add or remove, and an empty list empties the group.

```php
use Eppresso\Model\SecDns\KeyData;

$client->nsgroupCreate('my-nsgroup', ['ns1.example.net', 'ns2.example.net']);
$client->nsgroupUpdate('my-nsgroup', ['ns1.example.net', 'ns2.example.net', 'ns3.example.net']);
echo implode(', ', $client->nsgroupInfo('my-nsgroup')->group->nameservers) . "\n";

$client->keygroupCreate('my-keygroup', [
    new KeyData(257, 3, 13, 'mdsswUyr3DPW132mOi8V9xESWE8jTo0dxCjjnopKl+GqJxpVXckHAeF+KkxLbxILfDLUT0rAK9iUzy1L53eKGQ=='),
]);

foreach ($client->nsgroupCheck(['my-nsgroup', 'other'])->results as $result) {
    echo "{$result->name}: " . ($result->available ? 'available' : $result->reason) . "\n";
}
```

New group names use `a-z`, `0-9`, `-` and `.` (at most 50 characters, not only dots); older
name server groups may contain `_`, which update, info and delete accept. Name servers are 4-255
characters, without duplicates; keys follow the rules of [DNSSEC](#dnssec). A group linked to
domains cannot be deleted (2305), and neither can a contact: domains in quarantine keep their
links until the quarantine ends.

## Notes

- Transfers are requested with an authorisation code; EURid does not accept transfer approve,
  reject or cancel over EPP (see [Transferring a domain](#transferring-a-domain)).
- Deleted domains go into quarantine (40 days) instead of the RFC 3915 grace period; a renew
  of a domain in quarantine reactivates it (§6.6.1).
- EURid ends sessions idle for 30 minutes, and network equipment can drop idle connections after
  about five minutes: once the transport exists, send `hello` or `poll` regularly.

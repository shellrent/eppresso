# Domain Commands

The examples use the typed methods of a generic `EppClient`; each returns a response class of
`Eppresso\Response\Domain` (see [Sending commands](01-getting-started.md#sending-commands)).
For Registro.it, EURid and `.it.com` use the registry clients and their DTOs ([Registro.it](06-registro-it.md),
[EURid](07-eurid-eu.md), [.it.com](09-it-com.md)).

## domain:check

```php
$response = $client->domainCheck(['example.com', 'example.net']);

foreach ($response->results as $result) {
    echo $result->name . ': ' . ($result->available ? 'available' : 'not available');
    echo $result->reason !== null ? " ({$result->reason})\n" : "\n";
}
```

`DomainCheckResponse`: `results` (`list<DomainAvailability>` with `name`, `available`,
`reason`), `clTRID`, `svTRID`.

## domain:info

```php
$domain = $client->domainInfo('example.com')->domain;

echo "Name: {$domain->name}\n";
echo 'Registrant: ' . ($domain->registrant ?? '-') . "\n";
echo 'Expires: ' . ($domain->exDate?->format('Y-m-d') ?? '-') . "\n";
echo 'Statuses: ' . implode(', ', array_map(static fn ($s) => $s->value, $domain->statuses)) . "\n";

foreach ($domain->contacts as $contact) {
    echo "Contact {$contact->type->value}: {$contact->id}\n";
}
foreach ($domain->nameservers as $nameserver) {
    echo "NS: {$nameserver->hostName}\n";
}
```

To read a domain of another registrar, pass its authInfo (and optionally the ROID of the
contact that owns it): `new DomainInfo('example.com', authInfo: 'secret', roid: 'SH8013-REP')`.
The `hosts` argument (`DomainInfoHosts::All` by default, `Delegated`, `Subordinate` or `None`)
chooses which host information the response has.

The `Domain` model has `name`, `roid`, `statuses` (`list<DomainStatus>`), `registrant`,
`contacts` (`list<ContactReference>`), `nameservers` (`list<Nameserver>`), `subordinateHosts`,
`clID`, `crID`, `crDate`, `upID`, `upDate`, `exDate`, `trDate` and `authInfo`. The response also
has `rgpStatuses` (`list<RgpStatus>`), the grace period statuses of `<rgp:infData>` (RFC 3915):
`redemptionPeriod` means that the deleted domain can still be restored.

## domain:create

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Model\Period;

$response = $client->domainCreate(new DomainCreateData(
    name:         'example.com',
    period:       new Period(1),
    nameservers:  ['ns1.example.net', 'ns2.example.net'],
    registrant:   'jd1234',
    adminContact: 'sh8013',
    techContact:  'sh8013',
    authInfo:     '2fooBAR',
));

echo "Created {$response->name}, expires " . ($response->exDate?->format('Y-m-d') ?? 'unknown') . "\n";
```

The registrant and the contacts are optional in RFC 5731: thin registries (Verisign .com and
.net) have none, so `DomainCreateData` accepts a create without them. The Registro.it, EURid and
`.it.com` DTOs require the registrant (`InvalidArgumentException`, as the registry would answer
2003).

`domain:authInfo` is mandatory in the schema and always sent. When `authInfo` is not given, an
empty `<domain:pw/>` is sent: it is valid for the schema, but most registries require a value
for domains. Registro.it requires 8 to 32 characters and `ItDomainCreate` rejects other lengths
with `InvalidArgumentException`; EURid ignores the value; `.it.com` declares RFC 9154, which
requires accepting an empty one.

Nameservers given as strings are sent as `domain:hostObj` (host objects that must already
exist, see [Host Commands](04-host-commands.md)). `Nameserver` objects are sent as
`domain:hostAttr`, with their addresses as glue records. RFC 5731 does not allow mixing the two
forms in one command, and the client does not check it: use only strings or only `Nameserver`
objects.

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;

$data = new DomainCreateData(
    name:        'example.com',
    period:      new Period(1),
    nameservers: [
        new Nameserver('ns1.example.com', [
            new HostAddress('192.0.2.1', HostAddressType::V4),
            new HostAddress('2001:db8::1', HostAddressType::V6),
        ]),
        new Nameserver('ns2.example.net'),
    ],
    registrant:  'jd1234',
    authInfo:    '2fooBAR',
);
```

## domain:delete

```php
$response = $client->domainDelete('example.com');

// 1000: deleted; 1001: deletion pending (for example a redemption grace period)
echo "Result: {$response->resultCode}\n";
```

## domain:renew

```php
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Model\Period;

$response = $client->domainRenew(new DomainRenewData(
    name:              'example.com',
    currentExpiryDate: new \DateTimeImmutable('2027-04-03'),
    period:            new Period(1),
));

echo 'New expiry: ' . ($response->exDate?->format('Y-m-d') ?? 'unknown') . "\n";
```

## domain:transfer

```php
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Enum\TransferOp;
use Eppresso\Model\Period;

$response = $client->domainTransfer(new DomainTransferData(
    name:     'example.com',
    op:       TransferOp::Request,
    period:   new Period(1),
    authInfo: '2fooBAR',
));

echo "Transfer {$response->trStatus->value}, requested by {$response->reID}\n";
```

`TransferOp`: `Request`, `Query`, `Approve`, `Reject`, `Cancel`. Registries restrict some
operations; for example EURid does not accept approve, reject or cancel over EPP.

## domain:update

`DomainUpdateResponse` only carries the result code and transaction IDs.

```php
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Enum\ContactType;
use Eppresso\Enum\DomainStatus;
use Eppresso\Model\ContactReference;

// Add a tech contact and a status
$client->domainUpdate(new DomainUpdateData(
    name:        'example.com',
    addContacts: [new ContactReference('mak21', ContactType::Tech)],
    addStatuses: [DomainStatus::ClientHold],
));

// Change registrant and authInfo
$client->domainUpdate(new DomainUpdateData(
    name:          'example.com',
    newRegistrant: 'sh8013',
    newAuthInfo:   '2BARfoo',
));

// Replace a nameserver
$client->domainUpdate(new DomainUpdateData(
    name:           'example.com',
    addNameservers: ['ns3.example.net'],
    remNameservers: ['ns1.example.net'],
));
```

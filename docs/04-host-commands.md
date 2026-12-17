# Host Commands

Host objects represent name servers. The examples use the typed methods of a generic
`EppClient`; each returns a response class of `Eppresso\Response\Host`. Registro.it and EURid
have no host objects: name servers are part of the domain.

- A **subordinate host** is inside a domain of the registry (for example `ns1.example.com` for
  `example.com`) and needs IP addresses (glue records).
- An **external host** belongs to another registry and needs only its name.

Registro.it and EURid do not use host objects: name servers are sent inline as
`domain:hostAttr` in domain commands, so these commands are not used with them.

## host:check

```php
$response = $client->hostCheck(['ns1.example.com', 'ns2.example.com']);

foreach ($response->results as $result) {
    echo $result->name . ': ' . ($result->available ? 'available' : 'exists') . "\n";
}
```

## host:info

```php
$host = $client->hostInfo('ns1.example.com')->host;

echo "Name: {$host->name}\n";
echo 'Statuses: ' . implode(', ', array_map(static fn ($s) => $s->value, $host->statuses)) . "\n";
foreach ($host->addresses as $address) {
    echo "Address {$address->type->value}: {$address->address}\n";
}
```

## host:create

```php
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;

// Subordinate host with glue records
$response = $client->hostCreate(new HostCreateData(
    name:      'ns1.example.com',
    addresses: [
        new HostAddress('192.0.2.1', HostAddressType::V4),
        new HostAddress('2001:db8::1', HostAddressType::V6),
    ],
));

// External host
$client->hostCreate(new HostCreateData(name: 'ns1.example.net'));
```

## host:delete

A host still used by a domain cannot be deleted (result code 2305).

```php
$client->hostDelete('ns1.example.com');
```

## host:update

```php
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\HostStatus;
use Eppresso\Model\HostAddress;

// Replace an address and add a status
$client->hostUpdate(new HostUpdateData(
    name:         'ns1.example.com',
    addAddresses: [new HostAddress('198.51.100.1', HostAddressType::V4)],
    remAddresses: [new HostAddress('192.0.2.1', HostAddressType::V4)],
    addStatuses:  [HostStatus::ClientDeleteProhibited],
));

// Rename the host
$client->hostUpdate(new HostUpdateData(
    name:    'ns1.example.com',
    newName: 'ns2.example.com',
));
```

## Using a subordinate host in a domain

Create the host first, then reference it by name (a string is sent as `domain:hostObj`):

```php
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Enum\HostAddressType;
use Eppresso\Model\HostAddress;
use Eppresso\Model\Period;

$client->hostCreate(new HostCreateData(
    name:      'ns1.example.com',
    addresses: [new HostAddress('192.0.2.1', HostAddressType::V4)],
));

$client->domainCreate(new DomainCreateData(
    name:        'example.com',
    period:      new Period(1),
    nameservers: ['ns1.example.com', 'ns1.example.net'],
    registrant:  'jd1234',
    authInfo:    '2fooBAR',
));
```

Registries that accept host objects usually require a subordinate host to be created after its
parent domain exists; check the registry policy.

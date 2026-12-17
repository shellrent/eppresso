# Contact Commands

The examples use the typed methods of a generic `EppClient`; each returns a response class of
`Eppresso\Response\Contact`. Registro.it and EURid add mandatory extensions: use their clients
and DTOs
([Registro.it](06-registro-it.md), [EURid](07-eurid-eu.md)).

## Contact roles

A contact is linked to a domain as registrant (`domain:registrant`) or with a role in
`domain:contact`: `ContactType::Admin`, `ContactType::Tech` or `ContactType::Billing` (RFC 5731
has no registrant contact type). Which roles are allowed or required depends on the registry;
thin registries, such as Verisign .com and .net, have no contacts at all.

## contact:check

```php
$response = $client->contactCheck(['sh8013', 'sah8013']);

foreach ($response->results as $result) {
    echo $result->id . ': ' . ($result->available ? 'available' : 'in use') . "\n";
}
```

## contact:info

```php
$contact = $client->contactInfo('sh8013')->contact;

echo 'Name: ' . ($contact->postalInfo[0]->name ?? '-') . "\n";
echo "Email: {$contact->email}\n";
echo 'Voice: ' . ($contact->voice->number ?? '-') . "\n";
echo 'Statuses: ' . implode(', ', array_map(static fn ($s) => $s->value, $contact->statuses)) . "\n";
```

Pass the authInfo as second argument to read a contact of another registrar.

## contact:create

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

$response = $client->contactCreate(new ContactCreateData(
    id:         'sh8013',
    postalInfo: [
        new PostalInfo(
            type: PostalInfoType::Int,
            name: 'John Doe',
            org:  'Example Inc.',
            addr: new Address(
                street: ['123 Example Dr.', 'Suite 100'],
                city:   'Dulles',
                sp:     'VA',
                pc:     '20166-6503',
                cc:     'US',
            ),
        ),
    ],
    email:      'jdoe@example.com',
    voice:      new Phone('+1.7035555555', ext: '1234'),
    authInfo:   '2fooBAR',
));

echo "Created contact {$response->id}\n";
```

`contact:authInfo` is mandatory in the schema and always sent. When `authInfo` is not given, an
empty `<contact:pw/>` is sent, which Registro.it and EURid accept: both ignore the contact authInfo.

`postalInfo` accepts up to two entries, one `PostalInfoType::Loc` (local characters) and one
`PostalInfoType::Int` (ASCII).

### Disclosure

`Disclose` lists the fields whose disclosure preference is set: with `flag: false` the listed
fields are not disclosed, with `flag: true` they are.

```php
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Disclose;
use Eppresso\Model\PostalInfo;

$data = new ContactCreateData(
    id:         'sh8013',
    postalInfo: [new PostalInfo(PostalInfoType::Int, 'John Doe', null, new Address(['1 Main St'], 'Dulles', 'VA', '20166', 'US'))],
    email:      'jdoe@example.com',
    authInfo:   '2fooBAR',
    disclose:   new Disclose(flag: false, voice: true, email: true),
);
```

`Disclose` fields: `nameInt`, `nameLoc`, `orgInt`, `orgLoc`, `addrInt`, `addrLoc`, `voice`,
`fax`, `email`.

## contact:delete

A contact linked to a domain cannot be deleted (result code 2305).

```php
$response = $client->contactDelete('sh8013');
```

## contact:update

```php
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\Address;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

// Change email and phone
$client->contactUpdate(new ContactUpdateData(
    id:       'sh8013',
    newEmail: 'jdoe2@example.com',
    newVoice: new Phone('+1.7035555556'),
));

// Replace the postal info and add a status
$client->contactUpdate(new ContactUpdateData(
    id:            'sh8013',
    addStatuses:   [ContactStatus::ClientDeleteProhibited],
    newPostalInfo: [
        new PostalInfo(
            type: PostalInfoType::Int,
            name: 'Jane Doe',
            org:  'Example Inc.',
            addr: new Address(['456 Example Ave.'], 'Dulles', 'VA', '20166', 'US'),
        ),
    ],
));
```

RFC 5733 removes the phone, the fax or the organization with an empty element: pass
`removeVoice`, `removeFax` or `removeOrg` (the latter with the new postal info, whose type the
change refers to). Registro.it and EURid do not allow removals: their DTOs reject them.

```php
use Eppresso\Command\Contact\Dto\ContactUpdateData;

$client->contactUpdate(new ContactUpdateData(id: 'sh8013', removeFax: true));
```

## contact:transfer

`contactTransfer()` requests, approves, rejects, cancels or queries the transfer of a contact
(RFC 5733 §3.2.4). Only the query is sent again when its outcome is unknown.

```php
use Eppresso\Enum\TransferOp;

$transfer = $client->contactTransfer('sh8013', TransferOp::Request, '2fooBAR');
echo "{$transfer->id}: {$transfer->trStatus->value}, act by " . ($transfer->acDate?->format('Y-m-d') ?? '-') . "\n";
```

<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactTransfer;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\NamestoreExtension;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\Namespace\VerisignNamespaces;

/**
 * Verisign shared registry system (.com, .net and the other Verisign TLDs): RFC objects, secDNS,
 * RGP and the Verisign namestoreExt and idnLang extensions.
 *
 * Every object command carries <namestoreExt:subProduct>, the logical registry: the profile adds
 * it from the TLD of the domain or host ("example.net" gives dotNET), and uses the default
 * sub-product for contacts. A command that already has a NamestoreExtension keeps it.
 *
 * Implemented from the Verisign "Namestore Extension Mapping" and "IDN Language Tag" documents;
 * not verified on a Verisign environment.
 */
final class VerisignProfile extends RfcProfile
{
    /**
     * @param string $defaultSubProduct Sub-product of contact commands (e.g. "dotCOM").
     * @param bool   $loginSec          Send the password in the Login Security Extension (RFC 8807).
     * @throws \InvalidArgumentException If the default sub-product is not a valid token.
     */
    public function __construct(
        private readonly string $defaultSubProduct = 'dotCOM',
        bool $loginSec = false,
    ) {
        parent::__construct($loginSec);
        new NamestoreExtension($defaultSubProduct);
    }

    public function name(): string
    {
        return 'verisign';
    }

    public function extensionUris(): array
    {
        return [
            ...parent::extensionUris(),
            VerisignNamespaces::NAMESTORE_EXT,
            VerisignNamespaces::IDN_LANG,
            RfcNamespaces::SEC_DNS,
            RfcNamespaces::RGP,
        ];
    }

    /**
     * @throws \InvalidArgumentException If a check mixes names of different TLDs.
     */
    public function requestExtensions(ExtensibleCommand $command): array
    {
        $names = match (true) {
            $command instanceof DomainCheck, $command instanceof HostCheck => $command->names,
            $command instanceof DomainInfo, $command instanceof DomainDelete,
            $command instanceof HostInfo, $command instanceof HostDelete => [$command->name],
            $command instanceof DomainCreate, $command instanceof DomainUpdate,
            $command instanceof DomainRenew, $command instanceof DomainTransfer,
            $command instanceof HostCreate, $command instanceof HostUpdate => [$command->data->name],
            $command instanceof ContactCheck, $command instanceof ContactInfo,
            $command instanceof ContactCreate, $command instanceof ContactUpdate,
            $command instanceof ContactDelete, $command instanceof ContactTransfer => [],
            default => null,
        };

        if ($names === null) {
            return [];
        }

        if ($names === []) {
            return [new NamestoreExtension($this->defaultSubProduct)];
        }

        $tlds = array_values(array_unique(array_map(
            static fn (string $name): string => strtolower(
                (string) substr(strrchr('.' . rtrim($name, '.'), '.') ?: '', 1),
            ),
            $names,
        )));
        if (count($tlds) !== 1 || $tlds[0] === '') {
            throw new \InvalidArgumentException(sprintf(
                'Verisign routes a command to one registry: the names must have one TLD, %s given.',
                implode(', ', $tlds),
            ));
        }

        return [NamestoreExtension::forTld($tlds[0])];
    }

    public function assertCommandAllowed(CommandInterface $command): void
    {
        $this->reject(
            $command,
            [],
            ['Eppresso\\Command\\It\\', 'Eppresso\\Command\\Eurid\\', 'Eppresso\\Command\\ItCom\\'],
            'Verisign',
        );
    }
}

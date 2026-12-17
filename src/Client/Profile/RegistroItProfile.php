<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Command\It\ItContactCreate;
use Eppresso\Command\It\ItContactUpdate;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Response\It\ItLoginResponse;
use Eppresso\Xml\Namespace\ItNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * Registro.it (Technical Guidelines v4.0): domain and contact objects, extepp/extcon/extdom/rgp
 * extensions (plus secDNS/extsecDNS for DNSSEC-accredited Registrars), ItReasonCodeException
 * for errors with a reason code, 2002/4015 for a closed session.
 */
final class RegistroItProfile extends RfcProfile
{
    private const string REGISTRY = 'Registro.it';

    /**
     * The commands epp-deleted.nic.it accepts besides the session ones (Guidelines §2 and
     * §3.1.3): domain check and info, domain create, contact create and update. Domain update,
     * delete and transfer get 2002/4007 there.
     */
    public const array DELETED_SERVER_COMMANDS = [
        DomainCheck::class,
        DomainInfo::class,
        ItDomainInfo::class,
        ItDomainCreate::class,
        ItContactCreate::class,
        ItContactUpdate::class,
    ];

    /**
     * @param bool $dnssecAccredited Whether the Registrar passed the DNSSEC accreditation test: the
     *                               login then declares secDNS-1.1 and extsecDNS-1.0 (Guidelines
     *                               §5.4), and DNSSEC commands are allowed.
     * @param bool $deletedServer    Whether the profile serves epp-deleted.nic.it, which accepts only
     *                               DELETED_SERVER_COMMANDS.
     */
    public function __construct(
        private readonly bool $dnssecAccredited = false,
        private readonly bool $deletedServer = false,
    ) {
    }

    public function name(): string
    {
        return 'registro.it';
    }

    /**
     * In the order of the login examples of Guidelines §7.1.
     */
    public function objectUris(): array
    {
        return [RfcNamespaces::CONTACT, RfcNamespaces::DOMAIN];
    }

    public function extensionUris(): array
    {
        $uris = [ItNamespaces::EXTEPP, ItNamespaces::EXTCON, ItNamespaces::EXTDOM, RfcNamespaces::RGP];
        if ($this->dnssecAccredited) {
            $uris[] = RfcNamespaces::SEC_DNS;
            $uris[] = ItNamespaces::EXTSEC_DNS;
        }

        return $uris;
    }

    /**
     * 2002 with reason code 4015: "First request on a new session was not Login".
     */
    public function isSessionNotOpen(XmlParser $parser): bool
    {
        return $parser->getResultCode() === 2002 && $parser->getItReasonCode() === 4015;
    }

    public function commandException(XmlParser $parser): EppCommandException
    {
        $reasonCode = $parser->getItReasonCode();
        if ($reasonCode === null) {
            return parent::commandException($parser);
        }

        return new ItReasonCodeException(
            resultCode: $parser->getResultCode(),
            resultMsg:  $parser->getResultMsg(),
            reasonCode: $reasonCode,
            reason:     $parser->getReason(),
            clTRID:     $parser->getClTRID(),
            svTRID:     $parser->getSvTRID(),
            results:    $parser->getResults(),
            wrongValue: $parser->getItWrongValue(),
        );
    }

    /**
     * The login response carries the credit of the Registrar (§7.1.3).
     */
    public function parseLoginResponse(XmlParser $parser): ItLoginResponse
    {
        return ItLoginResponse::fromXmlParser($parser);
    }

    /**
     * Guidelines v4.0 §6.11: MIN_NEWPWUSER_LENGTH 8, MAX_PWUSER_LENGTH 16; a new password equal
     * to the current one gets 2200/6008.
     */
    public function assertValidNewPassword(string $currentPassword, string $newPassword): void
    {
        $this->assertNewPassword($currentPassword, $newPassword, 8, 16);
    }

    public function assertCommandAllowed(CommandInterface $command): void
    {
        $this->reject($command, [
            DomainCreate::class  => 'use ItDomainCreate (RegistroItClient::domainCreate()).',
            DomainUpdate::class  => 'use ItDomainUpdate (RegistroItClient::domainUpdate()).',
            DomainTransfer::class => 'use ItDomainTransfer (RegistroItClient::domainTransfer()).',
            ContactCreate::class => 'use ItContactCreate (RegistroItClient::contactCreate()).',
            ContactUpdate::class => 'use ItContactUpdate (RegistroItClient::contactUpdate()).',
            DomainRenew::class   => 'domains are renewed automatically; there is no renew command.',
            HostCheck::class     => 'there are no host objects; name servers are part of the domain.',
            HostInfo::class      => 'there are no host objects; name servers are part of the domain.',
            HostCreate::class    => 'there are no host objects; name servers are part of the domain.',
            HostUpdate::class    => 'there are no host objects; name servers are part of the domain.',
            HostDelete::class    => 'there are no host objects; name servers are part of the domain.',
        ], ['Eppresso\\Command\\Eurid\\', 'Eppresso\\Command\\ItCom\\'], self::REGISTRY);

        if ($this->deletedServer && !in_array($command::class, self::DELETED_SERVER_COMMANDS, true)) {
            throw new \InvalidArgumentException(sprintf(
                '%s cannot be sent to epp-deleted.nic.it, which accepts only domain check, domain info, domain '
                . 'create, contact create and contact update (Guidelines §3.1.3; reason code 4007): use '
                . 'RegistroItClient on epp.nic.it.',
                $command::class,
            ));
        }

        $dnssec = ($command instanceof ItDomainCreate && $command->data->dsData !== null)
            || ($command instanceof ItDomainUpdate && $command->data->dsRecords !== null);
        if ($dnssec && !$this->dnssecAccredited) {
            throw new \InvalidArgumentException(
                'Registro.it accepts DS records only from DNSSEC-accredited Registrars, whose login declares '
                . 'the DNSSEC extensions (Guidelines §5.4): create the client with dnssecAccredited: true.',
            );
        }
    }
}

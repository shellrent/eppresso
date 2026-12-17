<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Validator\Eurid\EuridDomainValidator;
use Eppresso\Xml\Namespace\EuridNamespaces;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;

/**
 * EURid (Registration Guidelines Part 2, June 2026): domain, contact, nsgroup and keygroup
 * objects and the EURid extensions.
 */
final class EuridProfile extends RfcProfile
{
    private const string REGISTRY = 'EURid';
    private const string NO_HOSTS = 'there are no host objects; name servers are part of the domain.';

    public function name(): string
    {
        return 'eurid';
    }

    /**
     * The objects of the EURid greeting, in the order of the official login02 example. The
     * registrar finance, hit points, registration limit, DNS quality and DNSSEC eligibility
     * services are objURIs in the greeting, although Table 10 of the guidelines lists them as
     * extURIs.
     */
    public function objectUris(): array
    {
        return [
            RfcNamespaces::CONTACT,
            RfcNamespaces::DOMAIN,
            EuridNamespaces::DNS_QUALITY,
            EuridNamespaces::REGISTRAR_FINANCE,
            EuridNamespaces::REGISTRAR_HIT_POINTS,
            EuridNamespaces::REGISTRATION_LIMIT,
            EuridNamespaces::NSGROUP,
            EuridNamespaces::KEYGROUP,
            EuridNamespaces::DNSSEC_ELIGIBILITY,
        ];
    }

    public function extensionUris(): array
    {
        return [
            EuridNamespaces::CONTACT_EXT,
            EuridNamespaces::DOMAIN_EXT,
            RfcNamespaces::SEC_DNS,
            EuridNamespaces::IDN,
            EuridNamespaces::AUTH_INFO,
            EuridNamespaces::POLL,
            EuridNamespaces::HOMOGLYPH,
        ];
    }

    /**
     * 2201 with the reason "Not logged in.": the server did not execute the command because the
     * connection has no session (seen on the tryout, e.g. on a connection reopened without a
     * login). Other 2201 answers (an object of another Registrar, poll disabled) are errors.
     */
    public function isSessionNotOpen(XmlParser $parser): bool
    {
        return $parser->getResultCode() === 2201
            && str_starts_with(strtolower($parser->getReason() ?? ''), 'not logged in');
    }

    public function assertCommandAllowed(CommandInterface $command): void
    {
        $this->reject($command, [
            DomainCreate::class   => 'use EuridDomainCreate (EuridClient::domainCreate()).',
            DomainUpdate::class   => 'use EuridDomainUpdate (EuridClient::domainUpdate()).',
            ContactCreate::class  => 'use EuridContactCreate (EuridClient::contactCreate()).',
            ContactUpdate::class  => 'use EuridContactUpdate (EuridClient::contactUpdate()).',
            ContactCheck::class   => 'there is no contact:check command.',
            DomainDelete::class   => 'a plain domain:delete deletes the domain immediately; use EuridDomainDelete '
                . '(EuridClient::domainDelete()) and choose scheduled(), cancelScheduled() or immediate().',
            DomainTransfer::class => 'domain:transfer needs domain-ext:transfer; use EuridDomainTransfer '
                . '(EuridClient::domainTransfer()) with request() or query().',
            HostCheck::class      => self::NO_HOSTS,
            HostInfo::class       => self::NO_HOSTS,
            HostCreate::class     => self::NO_HOSTS,
            HostUpdate::class     => self::NO_HOSTS,
            HostDelete::class     => self::NO_HOSTS,
        ], ['Eppresso\\Command\\It\\', 'Eppresso\\Command\\ItCom\\'], self::REGISTRY);

        if ($command instanceof ContactInfo && $command->authInfo !== null) {
            throw new \InvalidArgumentException(sprintf(
                '%s: contact:info does not accept an authInfo (2102).',
                self::REGISTRY,
            ));
        }

        if ($command instanceof DomainRenew) {
            EuridDomainValidator::assertPeriod('domain renew', $command->data->period);
        }
    }
}

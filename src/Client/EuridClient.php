<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\EuridProfile;
use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactCreateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainCreateData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainDeleteData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainTransferData;
use Eppresso\Command\Domain\Dto\Eurid\EuridDomainUpdateData;
use Eppresso\Command\Eurid\EuridContactCreate;
use Eppresso\Command\Eurid\EuridContactUpdate;
use Eppresso\Command\Eurid\EuridDnsQualityInfo;
use Eppresso\Command\Eurid\EuridDnssecEligibilityInfo;
use Eppresso\Command\Eurid\EuridDomainCreate;
use Eppresso\Command\Eurid\EuridDomainDelete;
use Eppresso\Command\Eurid\EuridDomainInfo;
use Eppresso\Command\Eurid\EuridDomainTransfer;
use Eppresso\Command\Eurid\EuridDomainUpdate;
use Eppresso\Command\Eurid\EuridKeygroupCheck;
use Eppresso\Command\Eurid\EuridKeygroupCreate;
use Eppresso\Command\Eurid\EuridKeygroupDelete;
use Eppresso\Command\Eurid\EuridKeygroupInfo;
use Eppresso\Command\Eurid\EuridKeygroupUpdate;
use Eppresso\Command\Eurid\EuridNsgroupCheck;
use Eppresso\Command\Eurid\EuridNsgroupCreate;
use Eppresso\Command\Eurid\EuridNsgroupDelete;
use Eppresso\Command\Eurid\EuridNsgroupInfo;
use Eppresso\Command\Eurid\EuridNsgroupUpdate;
use Eppresso\Command\Eurid\EuridRegistrarFinanceInfo;
use Eppresso\Command\Eurid\EuridRegistrarHitPointsInfo;
use Eppresso\Command\Eurid\EuridRegistrationLimitInfo;
use Eppresso\Command\Session\Poll;
use Eppresso\Enum\Eurid\EuridTransferCodeAction;
use Eppresso\Enum\PollOp;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Response\Eurid\EuridContactInfoResponse;
use Eppresso\Response\Eurid\EuridDnsQualityResponse;
use Eppresso\Response\Eurid\EuridDnssecEligibilityResponse;
use Eppresso\Response\Eurid\EuridDomainCheckResponse;
use Eppresso\Response\Eurid\EuridDomainDeleteResponse;
use Eppresso\Response\Eurid\EuridDomainInfoResponse;
use Eppresso\Response\Eurid\EuridDomainRenewResponse;
use Eppresso\Response\Eurid\EuridDomainTransferResponse;
use Eppresso\Response\Eurid\EuridGroupCheckResponse;
use Eppresso\Response\Eurid\EuridGroupResponse;
use Eppresso\Response\Eurid\EuridHitPointsResponse;
use Eppresso\Response\Eurid\EuridKeygroupInfoResponse;
use Eppresso\Response\Eurid\EuridNsgroupInfoResponse;
use Eppresso\Response\Eurid\EuridPollResponse;
use Eppresso\Response\Eurid\EuridRegistrarFinanceResponse;
use Eppresso\Response\Eurid\EuridRegistrationLimitResponse;

/**
 * EPP client for EURid (.eu), Registration Guidelines Part 2 (June 2026).
 *
 * Typed operations use the EURid DTOs; execute() rejects the generic commands that have a
 * EURid replacement (a plain domain:delete would delete at once: use domainDelete(); a
 * transfer needs domain-ext: use domainTransfer()), contact:check (not offered by EURid) and
 * host commands.
 *
 * Every typed method throws, besides its own documented exceptions:
 * EppConnectionException, EppConcurrencyException, EppCommandException, EppParseException and
 * EppSessionException.
 */
class EuridClient extends AbstractEppClient
{
    /**
     * Checks names with the EURid data of each result: available date of a domain in quarantine,
     * statuses, homoglyph blocks and IDN forms (§6.2.3).
     *
     * @param array<string> $names
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCheck(array $names): EuridDomainCheckResponse
    {
        return EuridDomainCheckResponse::fromXmlParser($this->connection->executeRaw(new DomainCheck($names)));
    }

    /**
     * Returns the domain with the domain-ext data (on-site and reseller contacts, nsgroups,
     * keygroup, onHold, quarantined) and the transfer code when one exists. With the transfer
     * code of a domain of another Registrar, the reply has no contact details (§6.4.1).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainInfo(string $name, ?string $authInfo = null): EuridDomainInfoResponse
    {
        return $this->connection->execute(new EuridDomainInfo($name, $authInfo));
    }

    /**
     * Generates the transfer code of a domain of this Registrar, for the registrant who moves it
     * to another Registrar (authInfo:request, §6.4.2): read it in
     * `$response->domain->transferCode` (code and validity, 40 days). EURid answers 2302 when a
     * code exists already: domainInfo() shows it.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function requestTransferCode(string $name): EuridDomainInfoResponse
    {
        return $this->connection->execute(new EuridDomainInfo($name, transferCode: EuridTransferCodeAction::Request));
    }

    /**
     * Cancels the transfer code of a domain of this Registrar (authInfo:cancel, §6.4.2).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function cancelTransferCode(string $name): EuridDomainInfoResponse
    {
        return $this->connection->execute(new EuridDomainInfo($name, transferCode: EuridTransferCodeAction::Cancel));
    }

    /**
     * Requests the transfer of a domain to this Registrar, or queries a pending transfer
     * (EuridDomainTransferData::request() or query(), §6.7). EURid has no approve, reject or
     * cancel.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainTransfer(EuridDomainTransferData $data): EuridDomainTransferResponse
    {
        return $this->connection->execute(new EuridDomainTransfer($data));
    }

    /**
     * The rules of the Registration Guidelines (§6.3) are checked by EuridDomainCreateData.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCreate(EuridDomainCreateData $data): DomainCreateResponse
    {
        return $this->connection->execute(new EuridDomainCreate($data));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainUpdate(EuridDomainUpdateData $data): DomainUpdateResponse
    {
        return $this->connection->execute(new EuridDomainUpdate($data));
    }

    /**
     * Deletes a domain in the mode chosen with EuridDomainDeleteData: scheduled(),
     * cancelScheduled() or immediate(). EURid deletes at once a domain:delete without a date,
     * so there is no default mode.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainDelete(EuridDomainDeleteData $data): EuridDomainDeleteResponse
    {
        return $this->connection->execute(new EuridDomainDelete($data));
    }

    /**
     * deletionDateRemoved tells that the renew cancelled a scheduled deletion (§6.6.1).
     *
     * @throws \InvalidArgumentException If the period is not 1-10 years or 12-96 months in multiples of 12.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainRenew(DomainRenewData $data): EuridDomainRenewResponse
    {
        return EuridDomainRenewResponse::fromXmlParser($this->connection->executeRaw(new DomainRenew($data)));
    }

    /**
     * Returns the contact with the contact-ext data (type, naturalPerson, language, VAT, domain
     * flags). EURid does not accept an authInfo here (2102): only the contacts of the
     * Registrar's own domains can be read.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactInfo(string $id): EuridContactInfoResponse
    {
        return EuridContactInfoResponse::fromXmlParser($this->connection->executeRaw(new ContactInfo($id)));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCreate(EuridContactCreateData $data): ContactCreateResponse
    {
        return $this->connection->execute(new EuridContactCreate($data));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactUpdate(EuridContactUpdateData $data): ContactUpdateResponse
    {
        return $this->connection->execute(new EuridContactUpdate($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactDelete(string $id): ContactDeleteResponse
    {
        return $this->connection->execute(new ContactDelete($id));
    }

    /**
     * Polls the next message with the EURid poll data parsed.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function pollEurid(): EuridPollResponse
    {
        return EuridPollResponse::fromXmlParser($this->connection->executeRaw(new Poll(PollOp::Req)));
    }

    /**
     * The credit of the Registrar account (info registrarFinance, §10.2): payment mode, balance
     * and the available, overdue and due amounts, as decimal strings.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function getCredit(): EuridRegistrarFinanceResponse
    {
        return $this->connection->execute(new EuridRegistrarFinanceInfo());
    }

    /**
     * The hit points of the Registrar and the block they cause (info registrarHitPoints, §10.3).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function getHitPoints(): EuridHitPointsResponse
    {
        return $this->connection->execute(new EuridRegistrarHitPointsInfo());
    }

    /**
     * The monthly registration limit of the Registrar (info registrationLimit, §10.4).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function getRegistrationLimit(): EuridRegistrationLimitResponse
    {
        return $this->connection->execute(new EuridRegistrationLimitInfo());
    }

    /**
     * The DNSQuality score of a domain (chapter 11).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function dnsQualityInfo(string $name): EuridDnsQualityResponse
    {
        return $this->connection->execute(new EuridDnsQualityInfo($name));
    }

    /**
     * Whether a domain is eligible for the DNSSEC discount (chapter 12).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function dnssecEligibilityInfo(string $name): EuridDnssecEligibilityResponse
    {
        return $this->connection->execute(new EuridDnssecEligibilityInfo($name));
    }

    /**
     * @param list<string> $names
     * @throws \InvalidArgumentException If no name is given.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function nsgroupCheck(array $names): EuridGroupCheckResponse
    {
        return $this->connection->execute(new EuridNsgroupCheck($names));
    }

    /**
     * @param list<string> $nameservers 0-9 host names.
     * @throws \InvalidArgumentException If the name or the name servers break a rule of §7.3.2.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function nsgroupCreate(string $name, array $nameservers = []): EuridGroupResponse
    {
        return $this->connection->execute(new EuridNsgroupCreate($name, $nameservers));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function nsgroupInfo(string $name, ?string $authInfo = null): EuridNsgroupInfoResponse
    {
        return $this->connection->execute(new EuridNsgroupInfo($name, $authInfo));
    }

    /**
     * Replaces the name servers of the group (§7.5): every domain linked to it changes too.
     *
     * @param list<string> $nameservers 0-9 host names.
     * @throws \InvalidArgumentException If the name or the name servers break a rule of §7.5.2.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function nsgroupUpdate(string $name, array $nameservers): EuridGroupResponse
    {
        return $this->connection->execute(new EuridNsgroupUpdate($name, $nameservers));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function nsgroupDelete(string $name): EuridGroupResponse
    {
        return $this->connection->execute(new EuridNsgroupDelete($name));
    }

    /**
     * @param list<string> $names
     * @throws \InvalidArgumentException If no name is given.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function keygroupCheck(array $names): EuridGroupCheckResponse
    {
        return $this->connection->execute(new EuridKeygroupCheck($names));
    }

    /**
     * @param list<KeyData> $keyData 0-4 keys.
     * @throws \InvalidArgumentException If the name or the keys break a rule of §8.4.2.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function keygroupCreate(string $name, array $keyData = []): EuridGroupResponse
    {
        return $this->connection->execute(new EuridKeygroupCreate($name, $keyData));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function keygroupInfo(string $name, ?string $authInfo = null): EuridKeygroupInfoResponse
    {
        return $this->connection->execute(new EuridKeygroupInfo($name, $authInfo));
    }

    /**
     * Replaces the keys of the group (§8.6): every domain linked to it changes too.
     *
     * @param list<KeyData> $keyData 0-4 keys.
     * @throws \InvalidArgumentException If the name or the keys break a rule of §8.6.2.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function keygroupUpdate(string $name, array $keyData): EuridGroupResponse
    {
        return $this->connection->execute(new EuridKeygroupUpdate($name, $keyData));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function keygroupDelete(string $name): EuridGroupResponse
    {
        return $this->connection->execute(new EuridKeygroupDelete($name));
    }

    protected function profile(): RegistryProfileInterface
    {
        return new EuridProfile();
    }
}

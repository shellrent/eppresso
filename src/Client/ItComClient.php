<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\ItComProfile;
use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRenewData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainRestoreData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainTransferData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainUpdateData;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Command\ItCom\ItComDomainCreate;
use Eppresso\Command\ItCom\ItComDomainDelete;
use Eppresso\Command\ItCom\ItComDomainInfo;
use Eppresso\Command\ItCom\ItComDomainRenew;
use Eppresso\Command\ItCom\ItComDomainRestore;
use Eppresso\Command\ItCom\ItComDomainTransfer;
use Eppresso\Command\ItCom\ItComDomainUpdate;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Log\Redactor;
use Eppresso\Model\AuthInfo;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\Launch\LaunchInfo;
use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Host\HostCheckResponse;
use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Response\Host\HostDeleteResponse;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Response\Host\HostUpdateResponse;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Response\ItCom\ItComDomainDeleteResponse;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Response\ItCom\ItComDomainRenewResponse;
use Eppresso\Response\ItCom\ItComDomainRestoreResponse;
use Eppresso\Response\ItCom\ItComDomainTransferResponse;
use Eppresso\Response\ItCom\ItComDomainUpdateResponse;
use Eppresso\Transport\TlsOptions;
use Psr\Log\LoggerInterface;

/**
 * EPP client for .it.com (EPP Manual v1.9): domain operations with the fee, secDNS and RGP
 * extensions.
 *
 * Create it with overTls(): .it.com requires EPP over TCP/TLS with a client certificate. The
 * API key travels in the Login Security Extension (RFC 8807) by default. Every command of the
 * manual v1.9 has a typed method: domains, contacts, hosts and poll.
 *
 * Every typed method throws, besides its own documented exceptions:
 * EppConnectionException, EppConcurrencyException, EppCommandException, EppParseException and
 * EppSessionException.
 */
class ItComClient extends AbstractEppClient
{
    private bool $loginSec = true;

    /**
     * See AbstractEppClient::overTls() for the common parameters.
     *
     * @param bool $loginSec Send the API key in <loginSec:pw> (manual v1.9 §2, RFC 8807),
     *                       with "[LOGIN-SECURITY]" in <pw>, and receive its expiry warnings
     *                       (logged, and in LoginResponse::$loginSecEvents). On by default;
     *                       used only if the greeting announces the extension.
     * @throws \InvalidArgumentException If the password would be refused (see AbstractEppClient::overTls()).
     */
    public static function overTls(
        TlsOptions $tls,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?ConcurrencyLimiterInterface $connectionLimiter = null,
        int $keepAliveAfter = 240,
        ?LoggerInterface $logger = null,
        ?Redactor $redactor = null,
        bool $loginSec = true,
    ): static {
        return static::buildOverTls(
            static function (self $client) use ($loginSec): void {
                $client->loginSec = $loginSec;
            },
            $tls,
            $login,
            $password,
            $connectionLimiter,
            $keepAliveAfter,
            $logger,
            $redactor,
        );
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCheck(ItComDomainCheckData $data): ItComDomainCheckResponse
    {
        return $this->connection->execute(new ItComDomainCheck($data));
    }

    /**
     * With $launch, the application of a launch phase (§25) in ItComDomainInfoResponse::$launch.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainInfo(
        string $name,
        ?string $authInfo = null,
        ?LaunchInfo $launch = null,
    ): ItComDomainInfoResponse {
        return $this->connection->execute(new ItComDomainInfo($name, $authInfo, $launch));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCreate(ItComDomainCreateData $data): ItComDomainCreateResponse
    {
        return $this->connection->execute(new ItComDomainCreate($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainUpdate(ItComDomainUpdateData $data): ItComDomainUpdateResponse
    {
        return $this->connection->execute(new ItComDomainUpdate($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainRestore(ItComDomainRestoreData $data): ItComDomainRestoreResponse
    {
        return $this->connection->execute(new ItComDomainRestore($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainRenew(ItComDomainRenewData $data): ItComDomainRenewResponse
    {
        return $this->connection->execute(new ItComDomainRenew($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainTransfer(ItComDomainTransferData $data): ItComDomainTransferResponse
    {
        return $this->connection->execute(new ItComDomainTransfer($data));
    }

    /**
     * With $launch, deletes the application of a launch phase (§25).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainDelete(string $name, ?LaunchApplication $launch = null): ItComDomainDeleteResponse
    {
        return $this->connection->execute(new ItComDomainDelete($name, $launch));
    }

    /**
     * @param array<string> $ids
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCheck(array $ids): ContactCheckResponse
    {
        return $this->connection->execute(new ContactCheck($ids));
    }

    /**
     * Only contacts of the registrar can be read (2201 otherwise, §13).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactInfo(string $id, ?string $authInfo = null): ContactInfoResponse
    {
        return $this->connection->execute(new ContactInfo($id, $authInfo));
    }

    /**
     * One postalInfo of type "int" (§14).
     *
     * @throws \InvalidArgumentException If the postalInfo is not one of type "int".
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCreate(ContactCreateData $data): ContactCreateResponse
    {
        return $this->connection->execute(new ContactCreate($data));
    }

    /**
     * Only the client statuses (clientDeleteProhibited, clientUpdateProhibited,
     * clientTransferProhibited) can be added or removed (§16).
     *
     * @throws \InvalidArgumentException If a rule of §16 is broken.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactUpdate(ContactUpdateData $data): ContactUpdateResponse
    {
        return $this->connection->execute(new ContactUpdate($data));
    }

    /**
     * A contact linked to a domain cannot be deleted (2305, §22).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactDelete(string $id): ContactDeleteResponse
    {
        return $this->connection->execute(new ContactDelete($id));
    }

    /**
     * @param array<string> $names At most 100 (§8).
     * @throws \InvalidArgumentException If more than 100 names are given.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostCheck(array $names): HostCheckResponse
    {
        return $this->connection->execute(new HostCheck($names));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostInfo(string $name): HostInfoResponse
    {
        return $this->connection->execute(new HostInfo($name));
    }

    /**
     * A host subordinate to a registry domain needs an address; other hosts have none (§10).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostCreate(HostCreateData $data): HostCreateResponse
    {
        return $this->connection->execute(new HostCreate($data));
    }

    /**
     * Only clientDeleteProhibited and clientUpdateProhibited can be set; a linked host changes
     * only its statuses (§11).
     *
     * @throws \InvalidArgumentException If another status is given.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostUpdate(HostUpdateData $data): HostUpdateResponse
    {
        return $this->connection->execute(new HostUpdate($data));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostDelete(string $name): HostDeleteResponse
    {
        return $this->connection->execute(new HostDelete($name));
    }

    /**
     * Sets a transfer code for an outgoing transfer (RFC 9154 §5.2) and returns it, to give to the
     * registrant. Without $code a secure random one is generated (AuthInfo::generate()). Remove it
     * with removeTransferCode() if the transfer does not happen: the registry removes it after a
     * completed transfer. A 2202 means the registry found the code weak: call it again.
     *
     * @throws \InvalidArgumentException If $code is blank.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function setTransferCode(string $name, #[\SensitiveParameter] ?string $code = null): string
    {
        $code ??= AuthInfo::generate();
        if (trim($code) === '') {
            throw new \InvalidArgumentException('The transfer code must not be blank: use removeTransferCode().');
        }

        $this->connection->execute(new ItComDomainUpdate(new ItComDomainUpdateData(
            new DomainUpdateData($name, newAuthInfo: $code),
        )));

        return $code;
    }

    /**
     * Removes the transfer code with <domain:null/> (RFC 9154 §5.2).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function removeTransferCode(string $name): ItComDomainUpdateResponse
    {
        return $this->connection->execute(new ItComDomainUpdate(new ItComDomainUpdateData(
            new DomainUpdateData($name),
            removeAuthInfo: true,
        )));
    }

    protected function profile(): RegistryProfileInterface
    {
        return new ItComProfile($this->loginSec);
    }
}

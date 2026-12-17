<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistroItProfile;
use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\It\ItContactCreate;
use Eppresso\Command\It\ItContactUpdate;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Log\Redactor;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\It\ItDomainCreateResponse;
use Eppresso\Response\It\ItDomainInfoResponse;
use Eppresso\Session\SessionStoreInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * EPP client for epp-deleted.nic.it, the Registro.it server that registers the domains deleted
 * less than 7 days ago (Technical Guidelines v4.0, §3.1.3). epp.nic.it rejects their create
 * with reason code 9078; this server rejects the create of any other domain with 9083.
 *
 * It offers only what the server accepts: domain check and info, domain create, and the create
 * and update of Registrant contacts. Every other command, poll included, is rejected before
 * sending; domain update, delete and transfer would get 2002/4007. Use RegistroItClient on
 * epp.nic.it for the rest.
 *
 * The client has its own session: give it its own store (FileSessionStore::forEndpoint() with
 * this server URL). Its sessions count towards the 5 sessions of the Registrar, together with
 * those of epp.nic.it.
 */
class RegistroItDeletedClient extends AbstractEppClient
{
    public const string PRODUCTION_URL = 'https://epp-deleted.nic.it';
    public const string TEST_URL       = 'https://epp-deleted.pubtest.nic.it';

    private bool $dnssecAccredited = false;

    /**
     * See AbstractEppClient::__construct() for the common parameters.
     *
     * @param bool $dnssecAccredited As for RegistroItClient: declare the DNSSEC extensions at login and
     *                               allow a DS record in domainCreate().
     */
    public function __construct(
        string $baseUrl,
        string $login,
        #[\SensitiveParameter]
        string $password,
        ?SessionStoreInterface $sessionStore = null,
        int $sessionTimeout = 240,
        ?HttpOptions $httpOptions = null,
        ?ClientInterface $httpClient = null,
        ?LoggerInterface $logger = null,
        ?Redactor $redactor = null,
        ?ConcurrencyLimiterInterface $concurrencyLimiter = null,
        bool $dnssecAccredited = false,
    ) {
        // Set before the parent constructor, which builds the profile.
        $this->dnssecAccredited = $dnssecAccredited;

        parent::__construct(
            baseUrl:            $baseUrl,
            login:              $login,
            password:           $password,
            sessionStore:       $sessionStore,
            sessionTimeout:     $sessionTimeout,
            httpOptions:        $httpOptions,
            httpClient:         $httpClient,
            logger:             $logger,
            redactor:           $redactor,
            concurrencyLimiter: $concurrencyLimiter,
        );
    }

    /**
     * The server accepts at most 3000 checks a day (Guidelines §6.11).
     *
     * @param array<string> $names
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCheck(array $names): DomainCheckResponse
    {
        return $this->connection->execute(new DomainCheck($names));
    }

    /**
     * See RegistroItClient::domainInfo().
     *
     * @throws \InvalidArgumentException If $withRegistrant is true and $authInfo is missing.
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainInfo(
        string $name,
        ?string $authInfo = null,
        bool $withRegistrant = false,
    ): ItDomainInfoResponse {
        return $this->connection->execute(new ItDomainInfo($name, $authInfo, $withRegistrant));
    }

    /**
     * Registers a domain deleted less than 7 days ago (Guidelines §3.1.3), with the rules of
     * RegistroItClient::domainCreate(). The server accepts a limited number of these creates a
     * day (§6.11); any other domain gets reason code 9083.
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCreate(ItDomainCreateData $data): ItDomainCreateResponse
    {
        return $this->connection->execute(new ItDomainCreate($data));
    }

    /**
     * Creates the Registrant of the domain to register, as RegistroItClient::contactCreate().
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCreate(ItContactCreateData $data): ContactCreateResponse
    {
        return $this->connection->execute(new ItContactCreate($data));
    }

    /**
     * Updates a Registrant contact, as RegistroItClient::contactUpdate().
     *
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactUpdate(ItContactUpdateData $data): ContactUpdateResponse
    {
        return $this->connection->execute(new ItContactUpdate($data));
    }

    protected function profile(): RegistryProfileInterface
    {
        return new RegistroItProfile($this->dnssecAccredited, deletedServer: true);
    }
}

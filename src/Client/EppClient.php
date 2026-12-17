<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Client\Profile\RfcProfile;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\ContactTransfer;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainCreate;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\DomainInfo;
use Eppresso\Command\Domain\DomainRenew;
use Eppresso\Command\Domain\DomainTransfer;
use Eppresso\Command\Domain\DomainUpdate;
use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\DomainRenewData;
use Eppresso\Command\Domain\Dto\DomainTransferData;
use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Command\Extension\RequestExtension;
use Eppresso\Command\Extension\RgpRestoreExtension;
use Eppresso\Command\Host\Dto\HostCreateData;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostCreate;
use Eppresso\Command\Host\HostDelete;
use Eppresso\Command\Host\HostInfo;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Enum\DomainInfoHosts;
use Eppresso\Enum\TransferOp;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Log\Redactor;
use Eppresso\Model\Rgp\RestoreReport;
use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Response\Contact\ContactInfoResponse;
use Eppresso\Response\Contact\ContactTransferResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\Domain\DomainRenewResponse;
use Eppresso\Response\Domain\DomainTransferResponse;
use Eppresso\Response\Domain\DomainUpdateResponse;
use Eppresso\Response\Host\HostCheckResponse;
use Eppresso\Response\Host\HostCreateResponse;
use Eppresso\Response\Host\HostDeleteResponse;
use Eppresso\Response\Host\HostInfoResponse;
use Eppresso\Response\Host\HostUpdateResponse;
use Eppresso\Session\SessionStoreInterface;
use Eppresso\Transport\TlsOptions;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * Generic EPP client for registries that follow RFC 5730-5733, over HTTPS or over TCP/TLS
 * (overTls()): typed operations on domain, contact and host objects, and optionally the Login
 * Security Extension (RFC 8807). Every typed method takes extensions (RequestExtension: fee,
 * launch, secDNS, RGP, Verisign...) after its arguments; the responses read fee, launch and RGP
 * data when the registry sends them.
 *
 * Every typed method throws, besides its own documented exceptions:
 * EppConnectionException (HTTP errors), EppConcurrencyException (no free slot),
 * EppCommandException (result code >= 2000), EppParseException (malformed response) and
 * EppSessionException (session store failure).
 */
class EppClient extends AbstractEppClient
{
    protected bool $loginSec = false;

    /**
     * See AbstractEppClient::__construct() for the common parameters.
     *
     * @param bool $loginSec Send the passwords in the Login Security Extension (RFC 8807),
     *                       with "[LOGIN-SECURITY]" in <pw>: needed for passwords over 16
     *                       characters, such as API keys. Over TLS it is used only if the
     *                       greeting announces it. Expiry warnings are logged and available
     *                       in LoginResponse::$loginSecEvents.
     * @throws \InvalidArgumentException If the password would be refused (see AbstractEppClient::__construct()).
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
        bool $loginSec = false,
    ) {
        // Set before the parent constructor, which builds the profile.
        $this->loginSec = $loginSec;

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
     * See AbstractEppClient::overTls() for the common parameters.
     *
     * @param bool $loginSec Send the passwords in the Login Security Extension (RFC 8807),
     *                       with "[LOGIN-SECURITY]" in <pw>: needed for passwords over 16
     *                       characters, such as API keys. Over TLS it is used only if the
     *                       greeting announces it. Expiry warnings are logged and available
     *                       in LoginResponse::$loginSecEvents.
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
        bool $loginSec = false,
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
     * @param array<string> $names
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCheck(array $names, RequestExtension ...$extensions): DomainCheckResponse
    {
        return $this->connection->execute((new DomainCheck($names))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainInfo(
        string $name,
        ?string $authInfo = null,
        ?string $roid = null,
        DomainInfoHosts $hosts = DomainInfoHosts::All,
        RequestExtension ...$extensions,
    ): DomainInfoResponse {
        return $this->connection->execute(
            (new DomainInfo($name, $authInfo, $roid, $hosts))->withExtension(...$extensions),
        );
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCreate(DomainCreateData $data, RequestExtension ...$extensions): DomainCreateResponse
    {
        return $this->connection->execute((new DomainCreate($data))->withExtension(...$extensions));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainUpdate(DomainUpdateData $data, RequestExtension ...$extensions): DomainUpdateResponse
    {
        return $this->connection->execute((new DomainUpdate($data))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainDelete(string $name, RequestExtension ...$extensions): DomainDeleteResponse
    {
        return $this->connection->execute((new DomainDelete($name))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainRenew(DomainRenewData $data, RequestExtension ...$extensions): DomainRenewResponse
    {
        return $this->connection->execute((new DomainRenew($data))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainTransfer(DomainTransferData $data, RequestExtension ...$extensions): DomainTransferResponse
    {
        return $this->connection->execute((new DomainTransfer($data))->withExtension(...$extensions));
    }

    /**
     * @param array<string> $ids
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCheck(array $ids, RequestExtension ...$extensions): ContactCheckResponse
    {
        return $this->connection->execute((new ContactCheck($ids))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactInfo(
        string $id,
        ?string $authInfo = null,
        RequestExtension ...$extensions,
    ): ContactInfoResponse {
        return $this->connection->execute((new ContactInfo($id, $authInfo))->withExtension(...$extensions));
    }

    /**
     * @throws \InvalidArgumentException If the data has no postal info.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCreate(ContactCreateData $data, RequestExtension ...$extensions): ContactCreateResponse
    {
        return $this->connection->execute((new ContactCreate($data))->withExtension(...$extensions));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactUpdate(ContactUpdateData $data, RequestExtension ...$extensions): ContactUpdateResponse
    {
        return $this->connection->execute((new ContactUpdate($data))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactDelete(string $id, RequestExtension ...$extensions): ContactDeleteResponse
    {
        return $this->connection->execute((new ContactDelete($id))->withExtension(...$extensions));
    }

    /**
     * @param array<string> $names
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostCheck(array $names, RequestExtension ...$extensions): HostCheckResponse
    {
        return $this->connection->execute((new HostCheck($names))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostInfo(string $name, RequestExtension ...$extensions): HostInfoResponse
    {
        return $this->connection->execute((new HostInfo($name))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostCreate(HostCreateData $data, RequestExtension ...$extensions): HostCreateResponse
    {
        return $this->connection->execute((new HostCreate($data))->withExtension(...$extensions));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostUpdate(HostUpdateData $data, RequestExtension ...$extensions): HostUpdateResponse
    {
        return $this->connection->execute((new HostUpdate($data))->withExtension(...$extensions));
    }

    /**
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function hostDelete(string $name, RequestExtension ...$extensions): HostDeleteResponse
    {
        return $this->connection->execute((new HostDelete($name))->withExtension(...$extensions));
    }

    /**
     * Restores a deleted domain (RFC 3915): the request, or the restore report when given. The
     * update has an empty <domain:chg/>.
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainRestore(
        string $name,
        ?RestoreReport $report = null,
        RequestExtension ...$extensions,
    ): DomainUpdateResponse {
        return $this->connection->execute(
            (new DomainUpdate(new DomainUpdateData($name), extensionOnly: true))
                ->withExtension(new RgpRestoreExtension($report), ...$extensions),
        );
    }

    /**
     * Requests, approves, rejects, cancels or queries the transfer of a contact (RFC 5733).
     *
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactTransfer(
        string $id,
        TransferOp $op,
        #[\SensitiveParameter]
        ?string $authInfo = null,
        RequestExtension ...$extensions,
    ): ContactTransferResponse {
        return $this->connection->execute((new ContactTransfer($id, $op, $authInfo))->withExtension(...$extensions));
    }

    protected function profile(): RegistryProfileInterface
    {
        return new RfcProfile($this->loginSec);
    }
}

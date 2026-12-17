<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistroItProfile;
use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Command\Contact\ContactCheck;
use Eppresso\Command\Contact\ContactDelete;
use Eppresso\Command\Contact\ContactInfo;
use Eppresso\Command\Contact\Dto\It\ItContactCreateData;
use Eppresso\Command\Contact\Dto\It\ItContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\DomainDelete;
use Eppresso\Command\Domain\Dto\It\ItDomainCreateData;
use Eppresso\Command\Domain\Dto\It\ItDomainTransferData;
use Eppresso\Command\Domain\Dto\It\ItDomainUpdateData;
use Eppresso\Command\It\ItContactCreate;
use Eppresso\Command\It\ItContactUpdate;
use Eppresso\Command\It\ItDomainCreate;
use Eppresso\Command\It\ItDomainInfo;
use Eppresso\Command\It\ItDomainTransfer;
use Eppresso\Command\It\ItDomainUpdate;
use Eppresso\Command\Session\Poll;
use Eppresso\Concurrency\ConcurrencyLimiterInterface;
use Eppresso\Enum\PollOp;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppParseException;
use Eppresso\Exception\EppSessionException;
use Eppresso\Exception\ItReasonCodeException;
use Eppresso\Log\Redactor;
use Eppresso\Model\It\ItCredit;
use Eppresso\Model\It\Poll\ItCreditMessage;
use Eppresso\Response\Contact\ContactCheckResponse;
use Eppresso\Response\Contact\ContactCreateResponse;
use Eppresso\Response\Contact\ContactDeleteResponse;
use Eppresso\Response\Contact\ContactUpdateResponse;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Response\Domain\DomainDeleteResponse;
use Eppresso\Response\It\ItContactInfoResponse;
use Eppresso\Response\It\ItDomainCreateResponse;
use Eppresso\Response\It\ItDomainInfoResponse;
use Eppresso\Response\It\ItDomainTransferResponse;
use Eppresso\Response\It\ItDomainUpdateResponse;
use Eppresso\Response\It\ItPollResponse;
use Eppresso\Session\SessionStoreInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Log\LoggerInterface;

/**
 * EPP client for Registro.it (.it, edu.it) on epp.nic.it, Technical Guidelines v4.0. The domains
 * deleted less than 7 days ago are registered on epp-deleted.nic.it with RegistroItDeletedClient.
 *
 * Typed operations on domains and contacts with the .it DTOs; errors with an extepp:reasonCode
 * throw ItReasonCodeException, and a command sent on a closed session (2002/4015) is sent
 * again after a new login. execute() rejects the generic commands that have a .it
 * replacement (DomainCreate, DomainUpdate, DomainTransfer, ContactCreate, ContactUpdate), host
 * commands and renew.
 *
 * Every typed method throws, besides its own documented exceptions:
 * EppConnectionException, EppConcurrencyException, EppCommandException (ItReasonCodeException
 * when the registry sends a reason code), EppParseException and EppSessionException.
 */
class RegistroItClient extends AbstractEppClient
{
    private bool $dnssecAccredited = false;

    /**
     * See AbstractEppClient::__construct() for the common parameters.
     *
     * @param bool $dnssecAccredited Set it only if the Registrar passed the DNSSEC accreditation test
     *                               (Guidelines §5.2): the login declares secDNS-1.1 and
     *                               extsecDNS-1.0, which the registry refuses otherwise, and DS
     *                               records can be sent. Without it, commands with DS records are
     *                               rejected before sending.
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
     * @param array<string> $names
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCheck(array $names): DomainCheckResponse
    {
        return $this->connection->execute(new DomainCheck($names));
    }

    /**
     * Returns the domain with its complete .it status (domain:status, rgpStatus and ownStatus)
     * and the name servers waiting for validation. With $withRegistrant the response also
     * carries the Registrant data (infContacts extension); the registry then requires the
     * domain authInfo.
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
     * The registry usually answers 1001: the domain stays pending until the DNS check. For an
     * IDN name with "remapped" characters the response reports the name actually created.
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainCreate(ItDomainCreateData $data): ItDomainCreateResponse
    {
        return $this->connection->execute(new ItDomainCreate($data));
    }

    /**
     * Updates a domain with one operation (Guidelines v4.0, §3.2.2, §3.3 and §3.7.4): name
     * servers and DS records, client statuses, Registrant or restore, each optionally with a new
     * authInfo, or the authInfo alone. Build the data with ItDomainUpdateData::nameservers(),
     * dsRecords(), statuses(), registrant(), restore() or authInfo(). A change of name servers
     * leaves the domain in pendingUpdate until the DNS check (ItDomainUpdateResponse::$targetStatus);
     * the outcome arrives in the poll queue.
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainUpdate(ItDomainUpdateData $data): ItDomainUpdateResponse
    {
        return $this->connection->execute(new ItDomainUpdate($data));
    }

    /**
     * Transfers a domain (Guidelines v4.0, §3.4 and §3.5): request, transfer-trade, query,
     * cancel, approve or reject, built with ItDomainTransferData. A request leaves the domain in
     * pendingTransfer (1001) for up to one day; the outcome arrives in the poll queue.
     * $transfer of the response is null when the registry sends no domain:trnData.
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainTransfer(ItDomainTransferData $data): ItDomainTransferResponse
    {
        return $this->connection->execute(new ItDomainTransfer($data));
    }

    /**
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function domainDelete(string $name): DomainDeleteResponse
    {
        return $this->connection->execute(new DomainDelete($name));
    }

    /**
     * @param array<string> $ids
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCheck(array $ids): ContactCheckResponse
    {
        return $this->connection->execute(new ContactCheck($ids));
    }

    /**
     * Returns the contact with its .it data (consentForPublishing and Registrant data).
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactInfo(string $id, ?string $authInfo = null): ItContactInfoResponse
    {
        return ItContactInfoResponse::fromXmlParser($this->connection->executeRaw(new ContactInfo($id, $authInfo)));
    }

    /**
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactCreate(ItContactCreateData $data): ContactCreateResponse
    {
        return $this->connection->execute(new ItContactCreate($data));
    }

    /**
     * @throws \InvalidArgumentException If the update changes nothing.
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactUpdate(ItContactUpdateData $data): ContactUpdateResponse
    {
        return $this->connection->execute(new ItContactUpdate($data));
    }

    /**
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function contactDelete(string $id): ContactDeleteResponse
    {
        return $this->connection->execute(new ContactDelete($id));
    }

    /**
     * Polls the message queue like AbstractEppClient::poll(), with the payload of the message
     * typed in ItPollResponse::$message (Guidelines v4.0, §6.7).
     *
     * @throws \InvalidArgumentException If op=ack is used without a msgID.
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function poll(PollOp $op = PollOp::Req, ?string $msgID = null): ItPollResponse
    {
        $response = ItPollResponse::fromXmlParser($this->connection->executeRaw(new Poll($op, $msgID)));

        // A credit message updates the credit of the session state and is logged; every message
        // but "Normal balance: all operations are allowed" is a warning (Guidelines §6.7.1).
        if ($response->message instanceof ItCreditMessage) {
            $event = $response->msgText ?? 'credit message';
            $this->connection->rememberCredit(
                $response->message->credit,
                $event,
                low: !str_starts_with($event, 'Normal balance'),
            );
        }

        return $response;
    }

    /**
     * The last credit of the Registrar reported by the registry, with when it was reported, or
     * null when none is known yet (no login so far, or charging not active).
     *
     * The registry sends the credit in the response to each login and in the credit messages of
     * the poll queue; the client keeps it in the session state, so with a shared session store
     * every process reads the last value without logging in.
     *
     * With $refresh the client logs in again to read the current credit. The shared session is
     * logged out first, inside the store lock, so the Registrar never has one more session open;
     * the other processes go on with the new session.
     *
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function getCredit(bool $refresh = false): ?ItCredit
    {
        if ($refresh) {
            $this->connection->login();
        }

        $state = $this->connection->getSessionState();
        if ($state->credit === null || $state->creditTime === null) {
            return null;
        }

        return new ItCredit($state->credit, (new \DateTimeImmutable())->setTimestamp($state->creditTime));
    }

    /**
     * Reads the queue and passes each message to $handler, then acknowledges it, until the queue
     * is empty or $limit messages are processed. Returns the number of messages processed.
     *
     * A message is acknowledged only after $handler returns: when $handler throws, the exception
     * propagates and the message stays in the queue, so the next call gets it again. A handler
     * that cannot process a message should still return (e.g. after logging it), or the queue
     * stops at that message.
     *
     * @param callable(ItPollResponse): void $handler
     * @param int|null                       $limit   At most this many messages; null for no limit.
     * @throws \InvalidArgumentException If $limit is lower than 1.
     * @throws ItReasonCodeException
     * @throws EppConnectionException|EppConcurrencyException|EppCommandException|EppParseException|EppSessionException
     */
    public function processPollQueue(callable $handler, ?int $limit = null): int
    {
        if ($limit !== null && $limit < 1) {
            throw new \InvalidArgumentException('The poll limit must be at least 1.');
        }

        $processed = 0;
        while ($limit === null || $processed < $limit) {
            $response = $this->poll();
            if ($response->resultCode === 1300 || $response->msgID === null) {
                break;
            }

            $handler($response);
            $this->poll(PollOp::Ack, $response->msgID);
            $processed++;
        }

        return $processed;
    }

    protected function profile(): RegistryProfileInterface
    {
        return new RegistroItProfile($this->dnssecAccredited);
    }
}

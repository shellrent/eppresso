<?php

declare(strict_types=1);

namespace Eppresso\Client;

use Eppresso\Client\Profile\RegistryProfileInterface;
use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\EppConcurrencyException;
use Eppresso\Exception\EppConnectionException;
use Eppresso\Exception\EppOutcomeUnknownException;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Response\UnhandledNamespace;
use Eppresso\Transport\TransportInterface;
use Eppresso\Transport\TransportReply;
use Eppresso\Xml\XmlParser;

/**
 * Sends a message on a transport, parses the answer and logs the exchange with its result: the
 * steps shared by the session strategies and the client core.
 *
 * @internal
 */
final readonly class Exchanger
{
    public function __construct(
        private TransportInterface $transport,
        private RegistryProfileInterface $profile,
        private ConnectionLog $log,
    ) {
    }

    public function log(): ConnectionLog
    {
        return $this->log;
    }

    /**
     * Sends a command and parses its <response>; logs the exchange with the result.
     *
     * @return array{parser: XmlParser, context: array<string, mixed>}
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppParseException
     */
    public function command(string $requestXml): array
    {
        ['reply' => $reply, 'context' => $context] = $this->send($requestXml);

        try {
            $parser = new XmlParser($reply->body);
        } catch (EppParseException $e) {
            $this->logExchange($context, $requestXml, $reply);
            $this->log->error($e->getMessage(), $context);
            throw $e;
        }

        try {
            $resultCode = $parser->getResultCode();
        } catch (EppParseException) {
            $resultCode = null; // reported by the caller
        }

        $context += [
            'svTRID'     => $parser->getSvTRID(),
            'resultCode' => $resultCode,
            'reasonCode' => $parser->getItReasonCode(),
        ];
        $this->logExchange($context, $requestXml, $reply);

        $unhandled = $parser->getUnhandledNamespaces();
        if ($unhandled !== []) {
            // RFC 9038: the data is kept in the response, but the client did not declare it at login.
            $this->log->warning('EPP response data in namespaces not declared at login', $context + [
                'namespaces' => array_values(array_unique(array_map(
                    static fn (UnhandledNamespace $u): string => $u->namespace,
                    $unhandled,
                ))),
            ]);
        }

        return ['parser' => $parser, 'context' => $context];
    }

    /**
     * Sends a <hello> and parses the <greeting>.
     *
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     * @throws EppParseException
     */
    public function greeting(string $helloXml): GreetingResponse
    {
        ['reply' => $reply, 'context' => $context] = $this->send($helloXml);
        $this->logExchange($context, $helloXml, $reply);

        try {
            return GreetingResponse::fromXml($reply->body);
        } catch (EppParseException $e) {
            $this->log->error($e->getMessage(), $context);
            throw $e;
        }
    }

    /**
     * Logs an error response and throws the exception of the registry profile.
     *
     * @param array<string, mixed> $context
     * @throws EppCommandException
     */
    public function fail(XmlParser $parser, array $context): never
    {
        $exception = $this->profile->commandException($parser);
        $this->log->commandError($exception, $context);

        throw $exception;
    }

    /**
     * @return array{reply: TransportReply, context: array<string, mixed>}
     * @throws EppConnectionException
     * @throws EppConcurrencyException
     */
    private function send(string $xml): array
    {
        $context = ConnectionLog::requestContext($xml);
        $start   = hrtime(true);

        try {
            $reply = $this->transport->send($xml);
        } catch (EppConcurrencyException $e) {
            $this->log->error('EPP request not sent: ' . $e->getMessage(), $context);
            throw $e;
        } catch (EppConnectionException $e) {
            $context['durationMs'] = self::millisecondsSince($start);
            $this->logFailure($e, $xml, $context);

            if ($e instanceof EppOutcomeUnknownException) {
                $command = is_string($context['command'] ?? null) ? $context['command'] : null;
                $clTRID  = is_string($context['clTRID'] ?? null) ? $context['clTRID'] : null;

                throw $e->forCommand($command, $clTRID);
            }

            throw $e;
        }

        return [
            'reply'   => $reply,
            'context' => $context + ['durationMs' => self::millisecondsSince($start)] + $reply->context,
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function logFailure(EppConnectionException $e, string $xml, array $context): void
    {
        $context['outcome'] = $e instanceof EppOutcomeUnknownException ? 'unknown' : 'not sent';

        if ($e->statusCode > 0) {
            $context['httpStatus'] = $e->statusCode;
            $this->log->exchange($context, $xml, $e->responseBody);
            $this->log->httpError($e->statusCode, $e->responseBody, $context);

            return;
        }

        $cause = $e->getPrevious() ?? $e;
        $this->log->exchange($context, $xml, null);
        $this->log->error('EPP request failed: ' . $cause->getMessage(), $context + ['exception' => $cause::class]);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function logExchange(array $context, string $requestXml, TransportReply $reply): void
    {
        $this->log->exchange($context, $requestXml, $reply->body, $reply->requestHeaders, $reply->responseHeaders);
    }

    private static function millisecondsSince(int|float $start): int
    {
        return (int) round((hrtime(true) - $start) / 1_000_000);
    }
}

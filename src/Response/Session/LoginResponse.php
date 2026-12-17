<?php

declare(strict_types=1);

namespace Eppresso\Response\Session;

use Eppresso\Model\LoginSec\LoginSecEvent;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a <login> command (RFC 5730 §2.9.1.1).
 *
 * A login response contains no <resData>. With the Login Security Extension (RFC 8807) it may
 * carry security events in <loginSec:loginSecData>, such as an API key about to expire.
 */
readonly class LoginResponse extends AbstractResponse
{
    /**
     * @param list<LoginSecEvent> $loginSecEvents The events of loginSec:loginSecData, in document order.
     */
    public function __construct(
        ResponseMeta $meta,
        public array $loginSecEvents = [],
    ) {
        parent::__construct($meta);
    }

    /**
     * Warnings in the login data, such as a password or API key about to expire or a low credit;
     * the clients log them at warning level. Registries with more data extend it.
     *
     * @return list<string>
     */
    public function warnings(): array
    {
        return array_values(array_map(
            static fn (LoginSecEvent $event): string => $event->describe(),
            array_filter($this->loginSecEvents, static fn (LoginSecEvent $event): bool => !$event->isError()),
        ));
    }

    /**
     * Errors in the login data that did not prevent the login, such as an expired password or
     * API key that the server still accepted; the clients log them at error level.
     *
     * @return list<string>
     */
    public function errors(): array
    {
        return array_values(array_map(
            static fn (LoginSecEvent $event): string => $event->describe(),
            array_filter($this->loginSecEvents, static fn (LoginSecEvent $event): bool => $event->isError()),
        ));
    }

    /**
     * The credit of the registrar reported by the login, as a decimal string, or null when the
     * registry reports none. The clients keep it in the session state.
     */
    public function credit(): ?string
    {
        return null;
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If a loginSec event has an invalid exDate.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta:           ResponseMeta::fromXmlParser($parser),
            loginSecEvents: self::loginSecEventsFrom($parser),
        );
    }

    /**
     * The events of loginSec:loginSecData (RFC 8807 §4.1), also of a refused login. Unknown types
     * and levels are kept as sent: a login must never fail because of them.
     *
     * @return list<LoginSecEvent>
     * @throws \Eppresso\Exception\EppParseException If an exDate is not a valid date.
     */
    public static function loginSecEventsFrom(XmlParser $parser): array
    {
        $nodes = $parser->getXPath()->query('//epp:response/epp:extension/loginSec:loginSecData/loginSec:event');
        if ($nodes === false) {
            return [];
        }

        $events = [];
        foreach ($nodes as $node) {
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $events[] = new LoginSecEvent(
                type:     $node->getAttribute('type'),
                level:    $node->getAttribute('level'),
                name:     self::attribute($node, 'name'),
                exDate:   $parser->optionalDate('@exDate', 'loginSec:event/@exDate', $node),
                value:    self::attribute($node, 'value'),
                duration: self::attribute($node, 'duration'),
                lang:     self::attribute($node, 'lang') ?? 'en',
                message:  self::normalized($node->textContent),
            );
        }

        return $events;
    }

    private static function attribute(\DOMElement $node, string $name): ?string
    {
        return $node->hasAttribute($name) ? self::normalized($node->getAttribute($name)) : null;
    }

    /**
     * Collapses whitespace: event texts may be wrapped over several lines.
     */
    private static function normalized(string $text): ?string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        return $text !== '' ? $text : null;
    }
}

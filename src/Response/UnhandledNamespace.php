<?php

declare(strict_types=1);

namespace Eppresso\Response;

/**
 * Response data in a namespace that the client did not declare at login, moved by the server
 * into <result><extValue> (RFC 9038): a <resData> object (e.g. a poll message) or an <extension>
 * element. Nothing is lost: the element is here, as the server sent it.
 */
final readonly class UnhandledNamespace
{
    /**
     * @param string      $namespace The namespace URI of the element.
     * @param \DOMElement $element   The element, e.g. <domain:trnData> or <rgp:infData>.
     * @param string|null $reason    The reason, normally "<namespace URI> not in login services".
     */
    public function __construct(
        public string $namespace,
        public \DOMElement $element,
        public ?string $reason,
    ) {
    }

    /**
     * The element as XML.
     */
    public function toXml(): string
    {
        return (string) $this->element->ownerDocument?->saveXML($this->element);
    }
}

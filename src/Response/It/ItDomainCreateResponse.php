<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Model\It\ItRemappedIdn;
use Eppresso\Response\Domain\DomainCreateResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\XmlParser;

/**
 * Response from a Registro.it domain:create command (Technical Guidelines v4.0, §3.1.2).
 *
 * When the requested IDN name contains "remapped" characters, the registry registers the
 * name with the replacement characters and reports both names in extdom:remappedIdnData
 * (§2.2.2); $name is then the name actually created.
 */
readonly class ItDomainCreateResponse extends DomainCreateResponse
{
    public function __construct(
        ResponseMeta $meta,
        string $name,
        \DateTimeImmutable $crDate,
        ?\DateTimeImmutable $exDate,
        public ?ItRemappedIdn $remappedIdn = null,
    ) {
        parent::__construct($meta, $name, $crDate, $exDate);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException If <domain:creData> lacks the name or crDate, a
     *                                               date is invalid, or remappedIdnData is incomplete.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base = DomainCreateResponse::fromXmlParser($parser);

        return new self(
            meta:        ResponseMeta::fromXmlParser($parser),
            name:        $base->name,
            crDate:      $base->crDate,
            exDate:      $base->exDate,
            remappedIdn: self::remappedIdnFrom($parser),
        );
    }

    /**
     * Reads extdom:remappedIdnData from the extension of a response, if present.
     *
     * @internal
     * @throws \Eppresso\Exception\EppParseException If one of the two names is missing.
     */
    public static function remappedIdnFrom(XmlParser $parser): ?ItRemappedIdn
    {
        $nodes = $parser->getXPath()->query('//epp:response/epp:extension/extdom:remappedIdnData');
        $node  = $nodes !== false ? $nodes->item(0) : null;
        if (!$node instanceof \DOMElement) {
            return null;
        }

        return new ItRemappedIdn(
            requested: $parser->requiredText('extdom:idnRequested', 'extdom:idnRequested', $node),
            created:   $parser->requiredText('extdom:idnCreated', 'extdom:idnCreated', $node),
        );
    }
}

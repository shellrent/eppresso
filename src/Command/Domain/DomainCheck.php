<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain;

use Eppresso\Command\AbstractCommand;
use Eppresso\Command\Extension\ExtensibleCommand;
use Eppresso\Command\Extension\HasRequestExtensions;
use Eppresso\Response\Domain\DomainCheckResponse;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use Eppresso\Xml\XmlParser;

/**
 * EPP domain:check command (RFC 5731 §3.1.1).
 *
 * Queries the availability of one or more domain names.
 *
 * @extends AbstractCommand<DomainCheckResponse>
 * @implements ExtensibleCommand<DomainCheckResponse>
 */
final class DomainCheck extends AbstractCommand implements ExtensibleCommand
{
    use HasRequestExtensions;

    /**
     * @param array<string> $names Domain names to check.
     */
    public function __construct(public readonly array $names)
    {
        parent::__construct();
    }

    public function isRetrySafe(): bool
    {
        return true;
    }

    public function toXml(): string
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $command = $builder->getCommandElement();

        $check = $dom->createElement('check');
        $command->appendChild($check);

        $domainCheck = $dom->createElementNS(RfcNamespaces::DOMAIN, 'domain:check');
        $check->appendChild($domainCheck);

        foreach ($this->names as $name) {
            $domainCheck->appendChild(XmlBuilder::textElementNS($dom, RfcNamespaces::DOMAIN, 'domain:name', $name));
        }

        $this->appendRequestExtensions($dom, $command);
        $command->appendChild(XmlBuilder::textElement($dom, 'clTRID', $this->getClTRID()));

        return $builder->toXml();
    }

    public function parseResponse(XmlParser $parser): DomainCheckResponse
    {
        return DomainCheckResponse::fromXmlParser($parser);
    }
}

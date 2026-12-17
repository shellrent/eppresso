<?php

declare(strict_types=1);

namespace Eppresso\Response\ItCom;

use Eppresso\Enum\RgpStatus;
use Eppresso\Model\Domain;
use Eppresso\Model\Launch\LaunchInfoData;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\Domain\DomainInfoResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\XmlParser;

readonly class ItComDomainInfoResponse extends AbstractResponse
{
    /**
     * @param list<RgpStatus> $rgpStatuses The grace period statuses (§6, RFC 3915): redemptionPeriod
     *                                     means the domain can be restored with domainRestore().
     * @param bool            $authInfoSet True when the response has <domain:authInfo>: for the
     *                                     sponsoring registrar, a transfer code is set (RFC 9154
     *                                     §5.3; with secure authinfo the value may be empty).
     */
    public function __construct(
        ResponseMeta $meta,
        public Domain $domain,
        public ?SecDnsData $secDns,
        public ?LaunchInfoData $launch = null,
        public array $rgpStatuses = [],
        public bool $authInfoSet = false,
    ) {
        parent::__construct($meta);
    }

    /**
     * True when the domain is in redemptionPeriod and can be restored.
     */
    public function isRestorable(): bool
    {
        return in_array(RgpStatus::RedemptionPeriod, $this->rgpStatuses, true);
    }

    /**
     * @throws \Eppresso\Exception\EppParseException
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        $base     = DomainInfoResponse::fromXmlParser($parser);
        $authInfo = $parser->getXPath()->query('//epp:response/epp:resData/domain:infData/domain:authInfo');

        return new self(
            meta:        ResponseMeta::fromXmlParser($parser),
            domain:      $base->domain,
            secDns:      ItComSecDnsParser::parseInfo($parser),
            launch:      LaunchXml::parseInfo($parser),
            rgpStatuses: $base->rgpStatuses,
            authInfoSet: $authInfo !== false && $authInfo->length > 0,
        );
    }
}

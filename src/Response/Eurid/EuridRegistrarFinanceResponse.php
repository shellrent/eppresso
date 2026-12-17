<?php

declare(strict_types=1);

namespace Eppresso\Response\Eurid;

use Eppresso\Exception\EppParseException;
use Eppresso\Model\Eurid\EuridRegistrarFinance;
use Eppresso\Response\AbstractResponse;
use Eppresso\Response\ResponseMeta;
use Eppresso\Xml\Eurid\EuridXml;
use Eppresso\Xml\XmlParser;

/**
 * Response from an EURid info registrarFinance (§10.2).
 */
readonly class EuridRegistrarFinanceResponse extends AbstractResponse
{
    public function __construct(
        ResponseMeta $meta,
        public EuridRegistrarFinance $finance,
    ) {
        parent::__construct($meta);
    }

    /**
     * @throws EppParseException If registrarFinance:infData or a mandatory element is missing.
     */
    public static function fromXmlParser(XmlParser $parser): self
    {
        EuridXml::registerNamespaces($parser);
        $base = '//epp:response/epp:resData/registrarFinance:infData/registrarFinance:';

        return new self(ResponseMeta::fromXmlParser($parser), new EuridRegistrarFinance(
            paymentMode:     $parser->requiredText($base . 'paymentMode', 'registrarFinance:paymentMode'),
            accountBalance:  $parser->requiredText($base . 'accountBalance', 'registrarFinance:accountBalance'),
            availableAmount: $parser->optionalText($base . 'availableAmount'),
            overdueAmount:   $parser->optionalText($base . 'overdueAmount'),
            dueAmount:       $parser->optionalText($base . 'dueAmount'),
        ));
    }
}

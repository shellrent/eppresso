<?php

declare(strict_types=1);

namespace Eppresso\Response\It;

use Eppresso\Response\ResponseMeta;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\XmlParser;

/**
 * Response to a Registro.it login (Technical Guidelines v4.0, §7.1.3). When charging is active
 * the registry reports the credit of the Registrar in extepp:creditMsgData.
 */
readonly class ItLoginResponse extends LoginResponse
{
    /**
     * @param string|null $creditAmount The credit as sent (a decimal string, e.g. "48739.112"); null when
     *                                  the response has none (charging not active).
     */
    public function __construct(
        ResponseMeta $meta,
        public ?string $creditAmount = null,
    ) {
        parent::__construct($meta);
    }

    public function credit(): ?string
    {
        return $this->creditAmount;
    }

    public static function fromXmlParser(XmlParser $parser): self
    {
        return new self(
            meta:         ResponseMeta::fromXmlParser($parser),
            creditAmount: $parser->optionalText('//epp:response/epp:extension/extepp:creditMsgData/extepp:credit'),
        );
    }
}

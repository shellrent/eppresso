<?php

declare(strict_types=1);

namespace Eppresso\Command\Extension;

use Eppresso\Model\Fee\FeeCharge;
use Eppresso\Model\Fee\FeeCheckCommand;
use Eppresso\Xml\FeeXml;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * <fee:check> of a domain check (RFC 8748 §5.1.1).
 */
final readonly class FeeCheckExtension implements RequestExtension
{
    /**
     * @param list<FeeCheckCommand> $commands
     * @throws \InvalidArgumentException If there are no commands or the currency is invalid.
     */
    public function __construct(public array $commands, public ?string $currency = null)
    {
        if ($commands === []) {
            throw new \InvalidArgumentException('A fee check needs at least one command.');
        }
        if ($currency !== null) {
            FeeCharge::assertCurrency($currency);
        }
    }

    public function namespace(): string
    {
        return RfcNamespaces::FEE;
    }

    public function appendTo(\DOMDocument $dom, \DOMElement $extension): void
    {
        FeeXml::appendCheck($dom, $extension, $this->commands, $this->currency);
    }
}

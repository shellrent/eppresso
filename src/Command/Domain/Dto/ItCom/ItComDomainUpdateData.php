<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto\ItCom;

use Eppresso\Command\Domain\Dto\DomainUpdateData;
use Eppresso\Model\Launch\LaunchApplication;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use Eppresso\Validator\ItCom\ItComCommandValidator;

readonly class ItComDomainUpdateData
{
    /**
     * @param DomainUpdateData       $base   The changes.
     * @param SecDnsUpdateData|null  $secDns DS records or keys to add or remove.
     * @param LaunchApplication|null $launch The application to update, outside the Open phase (§25).
     * @param bool                   $removeAuthInfo Unset the transfer code with <domain:null/> (RFC 9154
     *                                               §5.2), e.g. when a transfer is cancelled or expired.
     * @throws \InvalidArgumentException If host objects and host attributes are mixed (§17), or the
     *                                   transfer code is both set and removed.
     */
    public function __construct(
        public DomainUpdateData $base,
        public ?SecDnsUpdateData $secDns = null,
        public ?LaunchApplication $launch = null,
        public bool $removeAuthInfo = false,
    ) {
        if ($removeAuthInfo && $base->newAuthInfo !== null) {
            throw new \InvalidArgumentException('The transfer code cannot be both set and removed.');
        }

        ItComCommandValidator::assertSameNameserverForm($this->base->addNameservers);
        ItComCommandValidator::assertSameNameserverForm($this->base->remNameservers);
    }
}

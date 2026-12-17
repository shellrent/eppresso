<?php

declare(strict_types=1);

namespace Eppresso\Command\Domain\Dto;

use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;

/**
 * DTO for the domain:create command (RFC 5731 §3.2.1).
 *
 * Nameservers can be either plain host names (string, rendered as <domain:hostObj>)
 * or Nameserver objects with glue records (rendered as <domain:hostAttr>).
 *
 * <domain:authInfo> is mandatory in the schema and always sent: an empty $authInfo is sent as an
 * empty <domain:pw/>. Registries may require a value (Registro.it: 8-32 characters, checked by
 * ItDomainCreate) or ignore it (EURid); RFC 9154 registries, which .it.com declares, must accept an empty one.
 */
readonly class DomainCreateData
{
    /**
     * @param array<string|Nameserver> $nameservers Nameservers: string for external hosts,
     *                                              Nameserver for subordinates with glue.
     * @param string                   $authInfo    Domain password; '' sends an empty <domain:pw/>.
     */
    public function __construct(
        public string $name,
        public Period $period,
        public array $nameservers,
        public ?string $registrant = null,
        public ?string $adminContact = null,
        public ?string $techContact = null,
        public ?string $billingContact = null,
        public string $authInfo = '',
    ) {
    }

    /**
     * The registrant, for the registries that require one (all but the thin ones, such as
     * Verisign .com and .net).
     *
     * @throws \InvalidArgumentException If there is none (the registries answer 2003).
     */
    public function requireRegistrant(): string
    {
        if ($this->registrant === null || trim($this->registrant) === '') {
            throw new \InvalidArgumentException(sprintf('The domain %s needs a registrant (2003).', $this->name));
        }

        return $this->registrant;
    }
}

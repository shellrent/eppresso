<?php

declare(strict_types=1);

namespace Eppresso\Model\Eurid;

use Eppresso\Enum\Eurid\EuridPollContext;
use Eppresso\Enum\Eurid\EuridPollObjectType;

/**
 * The poll-1.2:pollData of an EURid poll message (Registration Guidelines Part 2, June 2026,
 * §9.5 and §9.7). The raw values are kept; context() and objectType() return the enums of the
 * documented values, or null for values the client does not know yet.
 */
readonly class EuridPollMessage
{
    /**
     * @param string      $context       Context of the event (e.g. TRANSFER, LEGAL, DOMAIN).
     * @param string      $objectType    Type of the object (DOMAIN, CONTACT, WATERMARK...).
     * @param string      $object        The object: a domain in ACE form, a contact, an amount...
     * @param string|null $objectUnicode The object in Unicode form.
     * @param string      $action        What happened (AWAY, QUARANTINED, SUSPENDED...).
     * @param int         $code          The event code, unique within the context (§9.7.1).
     * @param string|null $detail        Free text, or the original domain of a clone, or a date.
     * @param string|null $registrar     The registrar involved, when the registry sends it.
     */
    public function __construct(
        public string $context,
        public string $objectType,
        public string $object,
        public ?string $objectUnicode,
        public string $action,
        public int $code,
        public ?string $detail = null,
        public ?string $registrar = null,
    ) {
    }

    public function context(): ?EuridPollContext
    {
        return EuridPollContext::tryFrom($this->context);
    }

    public function objectType(): ?EuridPollObjectType
    {
        return EuridPollObjectType::tryFrom($this->objectType);
    }

    /**
     * The domain of a DOMAIN message, in Unicode form when available.
     */
    public function domainName(): ?string
    {
        return $this->objectType() === EuridPollObjectType::Domain ? ($this->objectUnicode ?? $this->object) : null;
    }
}

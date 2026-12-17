<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto;

use Eppresso\Model\Disclose;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

/**
 * DTO for the contact:create command (RFC 5733 §3.2.1).
 *
 * At least one PostalInfo block is required; validated by ContactCreate's constructor.
 *
 * <contact:authInfo> is mandatory in the schema and always sent: an empty $authInfo is sent as an
 * empty <contact:pw/>, which Registro.it and EURid accept (they ignore the contact authInfo).
 */
readonly class ContactCreateData
{
    /**
     * @param array<PostalInfo> $postalInfo One or two postal info blocks (int and/or loc).
     * @param string            $authInfo   Contact password; '' sends an empty <contact:pw/>.
     */
    public function __construct(
        public string $id,
        public array $postalInfo,
        public string $email,
        public ?Phone $voice = null,
        public ?Phone $fax = null,
        public string $authInfo = '',
        public ?Disclose $disclose = null,
    ) {
    }
}

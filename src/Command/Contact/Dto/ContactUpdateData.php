<?php

declare(strict_types=1);

namespace Eppresso\Command\Contact\Dto;

use Eppresso\Enum\ContactStatus;
use Eppresso\Model\Disclose;
use Eppresso\Model\Phone;
use Eppresso\Model\PostalInfo;

/**
 * DTO for the contact:update command (RFC 5733 §3.2.3).
 *
 * At least one field must be changed; validated by ContactUpdate's constructor.
 *
 * @property array<ContactStatus>  $addStatuses
 * @property array<ContactStatus>  $remStatuses
 * @property array<PostalInfo>|null $newPostalInfo
 */
readonly class ContactUpdateData
{
    /**
     * @param array<ContactStatus>  $addStatuses
     * @param array<ContactStatus>  $remStatuses
     * @param array<PostalInfo>|null $newPostalInfo Postal info blocks to replace (null = no change).
     * @param bool                   $removeVoice   Remove the phone: an empty <contact:voice/> (RFC 5733 §3.2.5).
     * @param bool                   $removeFax     Remove the fax: an empty <contact:fax/>.
     * @param bool                   $removeOrg     Remove the organization of the postal info in
     *                                              $newPostalInfo without one: an empty <contact:org/>.
     * @throws \InvalidArgumentException If a field is both changed and removed, or $removeOrg has no
     *                                   postal info.
     */
    public function __construct(
        public string $id,
        public array $addStatuses = [],
        public array $remStatuses = [],
        public ?array $newPostalInfo = null,
        public ?Phone $newVoice = null,
        public ?Phone $newFax = null,
        public ?string $newEmail = null,
        public ?string $newAuthInfo = null,
        public ?Disclose $newDisclose = null,
        public bool $removeVoice = false,
        public bool $removeFax = false,
        public bool $removeOrg = false,
    ) {
        if (($removeVoice && $newVoice !== null) || ($removeFax && $newFax !== null)) {
            throw new \InvalidArgumentException('A contact field cannot be both changed and removed.');
        }

        if ($removeOrg && $newPostalInfo === null) {
            throw new \InvalidArgumentException(
                'Removing the organization needs the new postal info, whose type the change refers to.',
            );
        }
    }

    /**
     * For registries without field removal (Registro.it, EURid).
     *
     * @throws \InvalidArgumentException If the update removes a field.
     */
    public function assertNoRemoval(string $registry): void
    {
        if ($this->removeVoice || $this->removeFax || $this->removeOrg) {
            throw new \InvalidArgumentException(sprintf(
                '%s contact updates cannot remove the phone, fax or organization.',
                $registry,
            ));
        }
    }

    /**
     * True when the update has a change for <contact:chg>.
     */
    public function hasChange(): bool
    {
        return $this->newPostalInfo !== null
            || $this->newVoice !== null
            || $this->newFax !== null
            || $this->newEmail !== null
            || $this->newAuthInfo !== null
            || $this->newDisclose !== null
            || $this->removeVoice
            || $this->removeFax;
    }
}

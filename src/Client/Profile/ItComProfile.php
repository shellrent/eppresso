<?php

declare(strict_types=1);

namespace Eppresso\Client\Profile;

use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\HostStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Model\PostalInfo;
use Eppresso\Xml\Namespace\RfcNamespaces;

/**
 * .it.com (EPP Manual v1.9): RFC objects with the fee, secDNS, RGP and launch extensions, the
 * secure authinfo (RFC 9154) and unhandled namespaces (RFC 9038) practices, and by default
 * the API key in the Login Security Extension (§2, RFC 8807).
 */
final class ItComProfile extends RfcProfile
{
    /** Longest clTRID (manual v1.9, general notes). */
    public const int MAX_CLTRID_LENGTH = 100;

    /** Most names in a domain or host check (§5, §8). */
    public const int MAX_CHECK_NAMES = 100;

    /**
     * @param bool $loginSec Send the API key in <loginSec:pw> (§2, "Login security extension"),
     *                       with "[LOGIN-SECURITY]" in <pw>, and receive its expiry warnings.
     */
    public function __construct(bool $loginSec = true)
    {
        parent::__construct($loginSec);
    }

    public function name(): string
    {
        return 'it.com';
    }

    public function extensionUris(): array
    {
        return [
            ...parent::extensionUris(),
            RfcNamespaces::FEE,
            RfcNamespaces::SEC_DNS,
            RfcNamespaces::RGP,
            RfcNamespaces::LAUNCH,
            RfcNamespaces::SECURE_AUTHINFO_TRANSFER,
            RfcNamespaces::UNHANDLED_NAMESPACES,
        ];
    }

    /**
     * Rules of the manual v1.9 that apply to the generic commands too: clTRID length (general
     * notes), at most 100 names in a check (§5, §8), contacts with one "int" postalInfo (§14, §16),
     * only client statuses on contacts (§16) and hosts (§11).
     */
    public function assertCommandAllowed(CommandInterface $command): void
    {
        $this->reject($command, [], ['Eppresso\\Command\\It\\', 'Eppresso\\Command\\Eurid\\'], '.it.com');

        if (strlen($command->getClTRID()) > self::MAX_CLTRID_LENGTH) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com: the clTRID must not exceed %d characters (2004).',
                self::MAX_CLTRID_LENGTH,
            ));
        }

        match (true) {
            $command instanceof DomainCheck, $command instanceof HostCheck => self::assertCheckSize($command->names),
            $command instanceof ItComDomainCheck => self::assertCheckSize($command->data->names),
            $command instanceof ContactCreate => self::assertPostalInfo($command->data->postalInfo),
            $command instanceof ContactUpdate => self::assertContactUpdate($command),
            $command instanceof HostUpdate => self::assertStatuses(
                [...$command->data->addStatuses, ...$command->data->remStatuses],
                [HostStatus::ClientDeleteProhibited, HostStatus::ClientUpdateProhibited],
                'host',
            ),
            default => null,
        };
    }

    /**
     * @param array<mixed> $names
     * @throws \InvalidArgumentException
     */
    private static function assertCheckSize(array $names): void
    {
        if (count($names) > self::MAX_CHECK_NAMES) {
            throw new \InvalidArgumentException(sprintf(
                '.it.com checks at most %d names at a time, %d given (2004).',
                self::MAX_CHECK_NAMES,
                count($names),
            ));
        }
    }

    /**
     * @param array<PostalInfo> $postalInfo
     * @throws \InvalidArgumentException
     */
    private static function assertPostalInfo(array $postalInfo): void
    {
        if (count($postalInfo) !== 1 || reset($postalInfo)->type !== PostalInfoType::Int) {
            throw new \InvalidArgumentException(
                '.it.com contacts have exactly one postalInfo of type "int" (2004, §14).',
            );
        }
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function assertContactUpdate(ContactUpdate $command): void
    {
        if ($command->data->newPostalInfo !== null) {
            self::assertPostalInfo($command->data->newPostalInfo);
        }

        self::assertStatuses(
            [...$command->data->addStatuses, ...$command->data->remStatuses],
            [
                ContactStatus::ClientDeleteProhibited,
                ContactStatus::ClientUpdateProhibited,
                ContactStatus::ClientTransferProhibited,
            ],
            'contact',
        );
    }

    /**
     * @param array<\BackedEnum> $statuses
     * @param list<\BackedEnum>  $allowed
     * @throws \InvalidArgumentException
     */
    private static function assertStatuses(array $statuses, array $allowed, string $object): void
    {
        foreach ($statuses as $status) {
            if (!in_array($status, $allowed, true)) {
                throw new \InvalidArgumentException(sprintf(
                    '.it.com: a registrar can set only the client statuses of a %s, not %s (2002).',
                    $object,
                    $status->value,
                ));
            }
        }
    }
}

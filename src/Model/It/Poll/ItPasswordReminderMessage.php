<?php

declare(strict_types=1);

namespace Eppresso\Model\It\Poll;

use Eppresso\Enum\It\ItPollMessageType;

/**
 * "Password will expire soon" (extepp:passwdReminder): the date the password of the Registrar
 * expires; change it with changePassword().
 */
readonly class ItPasswordReminderMessage implements ItPollMessage
{
    public function __construct(
        public \DateTimeImmutable $exDate,
    ) {
    }

    public function type(): ItPollMessageType
    {
        return ItPollMessageType::PasswordReminder;
    }
}

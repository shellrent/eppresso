<?php

declare(strict_types=1);

namespace Eppresso\Model\LoginSec;

/**
 * The loginSec:userAgent of a login (RFC 8807 §4.1): the software of the client, its technology
 * and its operating system, which the server may use to report security events. At least one is
 * required.
 */
readonly class LoginSecUserAgent
{
    /**
     * @param string|null $app  Client application and version (e.g. "eppresso 1.0.0").
     * @param string|null $tech Technology and version (e.g. "PHP 8.3.14").
     * @param string|null $os   Operating system and version (e.g. "Linux 6.6").
     * @throws \InvalidArgumentException If all three are missing or one is blank.
     */
    public function __construct(
        public ?string $app = null,
        public ?string $tech = null,
        public ?string $os = null,
    ) {
        if ($app === null && $tech === null && $os === null) {
            throw new \InvalidArgumentException('The loginSec user agent needs at least one of app, tech and os.');
        }

        foreach (['app' => $app, 'tech' => $tech, 'os' => $os] as $field => $value) {
            if ($value !== null && trim($value) === '') {
                throw new \InvalidArgumentException(sprintf('The loginSec user agent %s must not be blank.', $field));
            }
        }
    }
}

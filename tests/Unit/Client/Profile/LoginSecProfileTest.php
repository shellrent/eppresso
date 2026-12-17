<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Client\Profile;

use Eppresso\Client\Profile\EuridProfile;
use Eppresso\Client\Profile\ItComProfile;
use Eppresso\Client\Profile\RegistroItProfile;
use Eppresso\Client\Profile\RfcProfile;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

/**
 * Which registries use the Login Security Extension.
 */
final class LoginSecProfileTest extends TestCase
{
    public function testItComUsesItByDefault(): void
    {
        $profile = new ItComProfile();

        self::assertTrue($profile->usesLoginSec());
        self::assertSame(
            [
                RfcNamespaces::LOGIN_SEC,
                RfcNamespaces::FEE,
                RfcNamespaces::SEC_DNS,
                RfcNamespaces::RGP,
                RfcNamespaces::LAUNCH,
                RfcNamespaces::SECURE_AUTHINFO_TRANSFER,
                RfcNamespaces::UNHANDLED_NAMESPACES,
            ],
            $profile->extensionUris(),
        );
    }

    public function testItComWithoutIt(): void
    {
        $profile = new ItComProfile(loginSec: false);

        self::assertFalse($profile->usesLoginSec());
        self::assertNotContains(RfcNamespaces::LOGIN_SEC, $profile->extensionUris());
    }

    public function testTheGenericProfileUsesItOnRequest(): void
    {
        self::assertFalse((new RfcProfile())->usesLoginSec());
        self::assertSame([], (new RfcProfile())->extensionUris());
        self::assertTrue((new RfcProfile(loginSec: true))->usesLoginSec());
        self::assertSame([RfcNamespaces::LOGIN_SEC], (new RfcProfile(loginSec: true))->extensionUris());
    }

    public function testRegistroItAndEuridNeverUseIt(): void
    {
        self::assertFalse((new RegistroItProfile())->usesLoginSec());
        self::assertFalse((new EuridProfile())->usesLoginSec());
    }

    public function testWithLoginSecANewPasswordHasNoMaximumLength(): void
    {
        (new ItComProfile())->assertValidNewPassword('old-api-key', str_repeat('k', 64));

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('6 to 16 characters long, 64 given');
        (new ItComProfile(loginSec: false))->assertValidNewPassword('old-api-key', str_repeat('k', 64));
    }
}

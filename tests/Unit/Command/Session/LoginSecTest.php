<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Session;

use Eppresso\Command\Session\Dto\LoginData;
use Eppresso\Command\Session\Login;
use Eppresso\Model\LoginSec\LoginSecUserAgent;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The Login Security Extension of the login command (RFC 8807).
 */
final class LoginSecTest extends TestCase
{
    private const string KEY = '0123456789abcdef0123456789abcdef';

    public function testWithLoginSecThePasswordsAreReplacedByLoginSecurity(): void
    {
        $xml = (new Login($this->data(newPw: 'a new long password')))->toXml();

        self::assertStringContainsString('<pw>[LOGIN-SECURITY]</pw><newPW>[LOGIN-SECURITY]</newPW>', $xml);
        self::assertStringContainsString('<loginSec:pw>' . self::KEY . '</loginSec:pw>', $xml);
        self::assertStringContainsString('<loginSec:newPW>a new long password</loginSec:newPW>', $xml);
        self::assertSame(1, substr_count($xml, self::KEY), 'The password appears only in loginSec:pw.');
    }

    public function testWithoutLoginSecThereIsNoExtension(): void
    {
        $xml = (new Login(new LoginData('ClientX', 'foo-BAR2', extURIs: [RfcNamespaces::LOGIN_SEC])))->toXml();

        self::assertStringContainsString('<pw>foo-BAR2</pw>', $xml);
        self::assertStringNotContainsString('<extension>', $xml);
    }

    public function testAUserAgentAloneKeepsThePasswordInPw(): void
    {
        $data = new LoginData(
            'ClientX',
            'foo-BAR2',
            extURIs:   [RfcNamespaces::LOGIN_SEC],
            userAgent: new LoginSecUserAgent(os: 'Linux'),
        );
        $xml = (new Login($data))->toXml();

        self::assertStringContainsString('<pw>foo-BAR2</pw>', $xml);
        self::assertStringContainsString(
            '<loginSec:loginSec xmlns:loginSec="urn:ietf:params:xml:ns:epp:loginSec-1.0"><loginSec:userAgent>'
            . '<loginSec:os>Linux</loginSec:os></loginSec:userAgent></loginSec:loginSec>',
            $xml,
        );
        self::assertTrue($data->hasLoginSecExtension());
    }

    public function testLoginSecNeedsItsExtUri(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage(RfcNamespaces::LOGIN_SEC);

        new LoginData('ClientX', self::KEY, loginSec: true);
    }

    public function testAUserAgentNeedsTheExtUri(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LoginData('ClientX', 'foo-BAR2', userAgent: new LoginSecUserAgent('eppresso'));
    }

    /**
     * @return iterable<string, array{string, ?string, string}>
     */
    public static function refusedPasswords(): iterable
    {
        yield 'password shorter than 6' => ['abc12', null, 'at least 6 characters long, 5 given (2004)'];
        yield 'new password shorter than 6' => [self::KEY, 'abc12', 'new password must be at least 6'];
        yield 'password [LOGIN-SECURITY]' => ['[LOGIN-SECURITY]', null, 'must not be the literal'];
        yield 'new password [LOGIN-SECURITY]' => [self::KEY, '[LOGIN-SECURITY]', 'must not be the literal'];
        yield 'leading space' => [' ' . self::KEY, null, 'leading, trailing or repeated spaces'];
        yield 'repeated spaces' => ['long  password', null, 'leading, trailing or repeated spaces'];
        yield 'line break' => ["long\npassword", null, 'line breaks'];
    }

    #[DataProvider('refusedPasswords')]
    public function testPasswordsTheServerWouldRefuseAreRejected(string $pw, ?string $newPw, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        $this->data($pw, $newPw);
    }

    public function testSingleSpacesAndLongPasswordsAreAccepted(): void
    {
        $data = $this->data('this is a long password ' . str_repeat('x', 200));

        self::assertTrue($data->loginSec);
    }

    public function testLoginSecurityIsRejectedEvenWithoutLoginSec(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new LoginData('ClientX', '[LOGIN-SECURITY]');
    }

    public function testTheUserAgentNeedsAtLeastOneValue(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one of app, tech and os');

        new LoginSecUserAgent();
    }

    public function testTheUserAgentRejectsBlankValues(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('tech must not be blank');

        new LoginSecUserAgent('eppresso', ' ');
    }

    private function data(string $pw = self::KEY, ?string $newPw = null): LoginData
    {
        return new LoginData('ClientX', $pw, $newPw, extURIs: [RfcNamespaces::LOGIN_SEC], loginSec: true);
    }
}

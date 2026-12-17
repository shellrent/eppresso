<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Session;

use Eppresso\Enum\LoginSecEventLevel;
use Eppresso\Enum\LoginSecEventType;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Session\LoginResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

/**
 * loginSec:loginSecData in the login response (RFC 8807 §4.1, .it.com manual v1.9 §2).
 */
final class LoginSecResponseTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../fixtures/xml/';

    public function testTheItComExpiryWarning(): void
    {
        $response = $this->parse('it-com/login-loginsec-response.xml');

        self::assertCount(1, $response->loginSecEvents);
        $event = $response->loginSecEvents[0];
        self::assertSame(LoginSecEventType::Password, $event->type());
        self::assertSame(LoginSecEventLevel::Warning, $event->level());
        self::assertSame('2026-11-29T10:00:00+00:00', $event->exDate?->format(\DATE_ATOM));
        self::assertSame('Password expiration soon', $event->message, 'The wrapped text is joined.');
        self::assertSame('en', $event->lang);
        self::assertSame(
            ['loginSec password warning (expires 2026-11-29T10:00:00+00:00): Password expiration soon'],
            $response->warnings(),
        );
        self::assertSame([], $response->errors());
    }

    public function testTheRfcWarningWithFractionalSeconds(): void
    {
        $response = $this->parse('rfc/login-loginsec-warning-response.xml');

        $event = $response->loginSecEvents[0];
        self::assertSame('2020-04-01T22:00:00+00:00', $event->exDate?->format(\DATE_ATOM));
        self::assertSame('Password expiring in a week', $event->message);
    }

    public function testErrorsAreSeparatedFromWarnings(): void
    {
        $response = $this->parse('rfc/login-loginsec-failed-response.xml');

        self::assertSame([], $response->warnings());
        self::assertSame(
            [
                'loginSec password error (expires 2020-03-24T22:00:00+00:00): Password has expired',
                'loginSec newPW error: New password does not meet complexity requirements',
            ],
            $response->errors(),
        );
        self::assertSame(LoginSecEventType::NewPw, $response->loginSecEvents[1]->type());
    }

    public function testEveryEventTypeIsRead(): void
    {
        $events = $this->parse('rfc/login-loginsec-events-response.xml')->loginSecEvents;

        self::assertSame(
            [
                LoginSecEventType::Password,
                LoginSecEventType::Certificate,
                LoginSecEventType::Cipher,
                LoginSecEventType::TlsProtocol,
                LoginSecEventType::Stat,
                LoginSecEventType::Custom,
            ],
            array_map(static fn ($event) => $event->type(), $events),
        );
        self::assertSame(
            'loginSec stat warning (failedLogins, value 100, duration P1D): Excessive invalid daily logins',
            $events[4]->describe(),
        );
        self::assertSame(
            'loginSec tlsProtocol warning (value TLSv1.0): Insecure TLS protocol negotiated',
            $events[3]->describe(),
        );
    }

    public function testAResponseWithoutLoginSecHasNoEvents(): void
    {
        $response = $this->parse('rfc/login-response-success.xml');

        self::assertSame([], $response->loginSecEvents);
        self::assertSame([], $response->warnings());
    }

    public function testUnknownTypesAndLevelsAreKept(): void
    {
        $response = LoginResponse::fromXmlParser(new XmlParser($this->response(
            '<loginSec:event type="quantum" level="notice">Something new</loginSec:event>',
        )));

        $event = $response->loginSecEvents[0];
        self::assertSame('quantum', $event->type);
        self::assertNull($event->type());
        self::assertNull($event->level());
        self::assertSame(['loginSec quantum notice: Something new'], $response->warnings());
    }

    public function testAnInvalidExDateIsAParseError(): void
    {
        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage('loginSec:event/@exDate');

        LoginResponse::fromXmlParser(new XmlParser($this->response(
            '<loginSec:event type="password" level="warning" exDate="29 Februar"/>',
        )));
    }

    private function parse(string $fixture): LoginResponse
    {
        return LoginResponse::fromXmlParser(new XmlParser((string) file_get_contents(self::FIXTURES . $fixture)));
    }

    private function response(string $events): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="1000"><msg>ok</msg></result><extension>'
            . '<loginSec:loginSecData xmlns:loginSec="urn:ietf:params:xml:ns:epp:loginSec-1.0">' . $events
            . '</loginSec:loginSecData></extension><trID><svTRID>sv-1</svTRID></trID></response></epp>';
    }
}

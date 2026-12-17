<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Client\Profile;

use Eppresso\Client\Profile\EuridProfile;
use Eppresso\Response\Session\GreetingResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The EURid login declares the services of the greeting (§4.4.3); a command answered without a
 * session is recognised.
 */
final class EuridProfileTest extends TestCase
{
    /**
     * The official greeting (hello-resp.xml) lists the registrar finance, hit points,
     * registration limit, DNS quality and DNSSEC eligibility services as objURIs: declaring
     * them as extURIs, as Table 10 suggests, would leave them out of the login.
     */
    public function testTheProfileDeclaresExactlyTheServicesOfTheOfficialGreeting(): void
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/greeting.xml');
        self::assertIsString($xml);
        $greeting = GreetingResponse::fromXml($xml);
        $profile  = new EuridProfile();

        self::assertEqualsCanonicalizing($greeting->objURIs, $profile->objectUris());
        self::assertEqualsCanonicalizing($greeting->extURIs, $profile->extensionUris());
    }

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public static function answers(): iterable
    {
        // The answer of the tryout to a command on a connection without a session.
        yield 'not logged in' => [2201, 'Not logged in.', true];
        yield 'poll disabled' => [2201, 'EPP Poll is not enabled.', false];
        yield 'object of another registrar' => [2201, 'You are not the registrar of this object.', false];
        yield 'other code' => [2002, 'Not logged in.', false];
    }

    #[DataProvider('answers')]
    public function testOnlyACommandAnsweredWithoutASessionNeedsANewSession(
        int $code,
        string $reason,
        bool $notOpen,
    ): void {
        $parser = new XmlParser(sprintf(
            '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response><result code="%d"><msg>Authorization error</msg>'
            . '<extValue><value><undef/></value><reason>%s</reason></extValue></result>'
            . '<trID><svTRID>sv-1</svTRID></trID></response></epp>',
            $code,
            $reason,
        ));

        self::assertSame($notOpen, (new EuridProfile())->isSessionNotOpen($parser));
    }
}

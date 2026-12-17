<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Log;

use Eppresso\Log\Redactor;
use Eppresso\Model\It\ItWrongValue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RedactorTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    public function testPasswordsWithSpecialCharactersAreRedacted(): void
    {
        $xml = '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><command><login><clID>reg</clID>'
            . '<pw>p&amp;ss&lt;w&gt;"rd\'</pw><newPW>n&amp;w&lt;pw</newPW></login></command></epp>';

        $redacted = (new Redactor())->xml($xml);

        self::assertStringContainsString('<pw>[redacted]</pw><newPW>[redacted]</newPW>', $redacted);
        self::assertStringContainsString('<clID>reg</clID>', $redacted);
        foreach (['p&amp;ss', 'ss&lt;w', 'rd\'', 'n&amp;w'] as $fragment) {
            self::assertStringNotContainsString($fragment, $redacted);
        }
    }

    public function testLoginSecPasswordsAreRedacted(): void
    {
        $xml = '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><command><login><clID>reg</clID><pw>[LOGIN-SECURITY]</pw>'
            . '</login><extension><loginSec:loginSec xmlns:loginSec="urn:ietf:params:xml:ns:epp:loginSec-1.0">'
            . '<loginSec:userAgent><loginSec:app>eppresso</loginSec:app></loginSec:userAgent>'
            . '<loginSec:pw>api key with spaces &amp; more</loginSec:pw>'
            . '<loginSec:newPW>new api key</loginSec:newPW></loginSec:loginSec></extension></command></epp>';

        $redacted = (new Redactor())->xml($xml);

        self::assertStringContainsString('<loginSec:pw>[redacted]</loginSec:pw>', $redacted);
        self::assertStringContainsString('<loginSec:newPW>[redacted]</loginSec:newPW>', $redacted);
        self::assertStringContainsString('<loginSec:app>eppresso</loginSec:app>', $redacted);
        self::assertStringNotContainsString('api key', $redacted);
    }

    public function testAuthInfoIsRedactedWhateverItContains(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/domain-info-response.xml');

        $redacted = (new Redactor())->xml($xml);

        self::assertStringNotContainsString('2fooBAR', $redacted);
        self::assertStringContainsString('<domain:authInfo>[redacted]</domain:authInfo>', $redacted);
        self::assertStringContainsString('<domain:name>example.com</domain:name>', $redacted);
    }

    public function testEmptyPasswordElementsStayAsTheyAre(): void
    {
        $xml = '<epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><command><update>'
            . '<contact:update xmlns:contact="urn:ietf:params:xml:ns:contact-1.0"><contact:pw/>'
            . '<contact:id>visible</contact:id></contact:update></update></command></epp>';

        $redacted = (new Redactor())->xml($xml);

        self::assertStringContainsString('<contact:pw/><contact:id>visible</contact:id>', $redacted);
    }

    public function testPersonalDataIsKeptByDefault(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/contact-info-response.xml');

        $redacted = (new Redactor())->xml($xml);

        self::assertStringContainsString('John Doe', $redacted);
        self::assertStringNotContainsString('2fooBAR', $redacted);
    }

    /**
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function contactFixtures(): iterable
    {
        yield 'RFC' => [
            'rfc/contact-info-response.xml',
            ['John Doe', 'Example Inc.', '123 Example Dr.', 'Suite 100', 'Dulles', '20166-6503', '+1.7035555555',
                '+1.7035555556', 'jdoe@example.com', '2fooBAR'],
            ['sh8013', 'US'],
        ];
        yield 'Registro.it' => [
            'it/contact-info-registrant-response.xml',
            ['Mario Rossi', 'NIC-IT Inc.', 'via Moruzzi,1', 'Pisa', '56124', '+39.050315', 'mario.rossi@esempio.it',
                'RSSMRA64C14G702Q'],
            ['<extcon:entityType>'],
        ];
        yield 'EURid' => [
            'eurid/contact-info-registrant-response.xml',
            ['Jan De Smet', 'ACME bvba', 'Rue de la Loi 1', 'Brussel', '+32.22345678', 'jan@example.eu',
                'whois@example.eu'],
            ['<contact-ext:type>registrant</contact-ext:type>'],
        ];
    }

    /**
     * @param list<string> $personal
     * @param list<string> $kept
     */
    #[DataProvider('contactFixtures')]
    public function testPersonalDataIsMaskedOnRequest(string $fixture, array $personal, array $kept): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . $fixture);

        $redacted = (new Redactor(maskPersonalData: true))->xml($xml);

        foreach ($personal as $value) {
            self::assertStringNotContainsString($value, $redacted);
        }
        foreach ($kept as $value) {
            self::assertStringContainsString($value, $redacted);
        }
        self::assertStringContainsString('<contact:email>[masked]</contact:email>', $redacted);
    }

    public function testNamesOfOtherObjectsAreNotPersonalData(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/domain-info-response.xml');

        $redacted = (new Redactor(maskPersonalData: true))->xml($xml);

        self::assertStringContainsString('<domain:name>example.com</domain:name>', $redacted);
        self::assertStringContainsString('ns1.example.com', $redacted);
    }

    public function testUnparsableContentKeepsSecretsOut(): void
    {
        $truncated = '<epp><command><login><pw>s3cret&amp;</pw>'
            . '<domain:authInfo><domain:pw>x1</domain:pw></domain:authInfo>'
            . '<name>Mario Rossi</name>';

        $redacted = (new Redactor())->xml($truncated);
        self::assertStringNotContainsString('s3cret', $redacted);
        self::assertStringNotContainsString('x1', $redacted);
        self::assertStringContainsString('Mario Rossi', $redacted);

        $masked = (new Redactor(maskPersonalData: true))->xml($truncated);
        self::assertSame(sprintf('[%d bytes of unparsable content left out]', strlen($truncated)), $masked);
    }

    public function testHeadersAndUrls(): void
    {
        $redactor = new Redactor();

        self::assertSame(
            ['Cookie' => '[redacted]', 'Set-Cookie' => '[redacted]', 'Authorization' => '[redacted]', '123' => 'a, b'],
            $redactor->headers([
                'Cookie'        => ['A=1'],
                'Set-Cookie'    => ['B=2'],
                'Authorization' => 'Basic x',
                123             => ['a', 'b'],
            ]),
        );
        self::assertSame('https://epp.example/path', $redactor->url('https://user:secret@epp.example/path'));
        self::assertSame('https://epp.example', $redactor->url('https://epp.example'));
    }

    public function testWrongValue(): void
    {
        $regCode  = new ItWrongValue('regCode', 'http://www.nic.it/ITNIC-EPP/extcon-1.0', 'RSSMRA64C14G702Q');
        $password = new ItWrongValue('newPW', 'urn:ietf:params:xml:ns:epp-1.0', 'secret');

        self::assertSame(
            'regCode {http://www.nic.it/ITNIC-EPP/extcon-1.0} = RSSMRA64C14G702Q',
            (new Redactor())->wrongValue($regCode),
        );
        self::assertSame(
            'regCode {http://www.nic.it/ITNIC-EPP/extcon-1.0} = [masked]',
            (new Redactor(maskPersonalData: true))->wrongValue($regCode),
        );
        self::assertSame(
            'newPW {urn:ietf:params:xml:ns:epp-1.0} = [redacted]',
            (new Redactor())->wrongValue($password),
        );
    }
}

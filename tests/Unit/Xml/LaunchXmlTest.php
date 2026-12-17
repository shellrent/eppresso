<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use Eppresso\Command\Domain\Dto\DomainCreateData;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCreateData;
use Eppresso\Enum\Launch\LaunchCheckType;
use Eppresso\Enum\Launch\LaunchObjectType;
use Eppresso\Enum\Launch\LaunchPhaseName;
use Eppresso\Enum\Launch\LaunchStatus;
use Eppresso\Exception\EppParseException;
use Eppresso\Model\Launch\LaunchCheck;
use Eppresso\Model\Launch\LaunchCreate;
use Eppresso\Model\Launch\LaunchNotice;
use Eppresso\Model\Launch\LaunchPhase;
use Eppresso\Model\Nameserver;
use Eppresso\Model\Period;
use Eppresso\Response\ItCom\ItComDomainCheckResponse;
use Eppresso\Response\ItCom\ItComDomainCreateResponse;
use Eppresso\Response\ItCom\ItComDomainInfoResponse;
use Eppresso\Xml\LaunchXml;
use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The launch-1.0 extension (RFC 8334) and the .it.com launch phases (manual v1.9 §25).
 */
final class LaunchXmlTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../fixtures/xml/';

    public function testTheItComClaimsCheckHasNoAvailability(): void
    {
        $response = ItComDomainCheckResponse::fromXmlParser(
            $this->parser('it-com/domain-check-launch-claims-response.xml'),
        );

        self::assertSame([], $response->results);
        self::assertNotNull($response->launch);
        self::assertSame(LaunchPhaseName::Claims, $response->launch->phase?->phase);
        $result = $response->launch->resultFor('brand.it.com');
        self::assertNotNull($result);
        self::assertTrue($result->exists);
        self::assertSame('2026112400/1/a/b/abcdef0123456789', $result->claimKeys[0]->key);
        self::assertSame('tmch', $result->claimKeys[0]->validatorId);
    }

    public function testTheRfcClaimsCheckWithSeveralKeys(): void
    {
        $data = LaunchXml::parseCheck($this->parser('rfc/domain-check-launch-claims-response.xml'));

        self::assertNotNull($data);
        self::assertFalse($data->results[0]->exists);
        self::assertSame([], $data->results[0]->claimKeys);
        self::assertSame('2013041500/2/6/9/rJ1NrDO92vDsAzf7EQzgjX4R0000000001', $data->results[1]->claimKeys[0]->key);
        self::assertSame(['tmch', 'custom-tmch'], array_column($data->results[2]->claimKeys, 'validatorId'));
    }

    public function testTheSunriseCreateMakesAnApplication(): void
    {
        $response = ItComDomainCreateResponse::fromXmlParser(
            $this->parser('it-com/domain-create-launch-sunrise-response.xml'),
        );

        self::assertSame(1001, $response->resultCode);
        self::assertTrue($response->isApplication());
        self::assertNotNull($response->launch);
        self::assertSame(LaunchPhaseName::Sunrise, $response->launch->phase->phase);
        self::assertSame('3f1c2a9e-7b4d-4c1e-9a55-2d0b8f6e1a77', $response->launch->applicationId);
        self::assertNull($response->exDate);
    }

    public function testTheRfcCreateResponseWithAWrappedApplicationId(): void
    {
        $application = LaunchXml::parseCreate($this->parser('rfc/domain-create-launch-response.xml'));

        self::assertSame('2393-9323-E08C-03B1', $application?->applicationId);
    }

    public function testTheApplicationInfo(): void
    {
        $response = ItComDomainInfoResponse::fromXmlParser($this->parser('rfc/domain-info-launch-response.xml'));

        self::assertNotNull($response->launch);
        self::assertSame('abc123', $response->launch->applicationId);
        self::assertSame(LaunchStatus::PendingValidation, $response->launch->status);
        self::assertSame([], $response->launch->marks);
    }

    public function testTheMarkIsKeptAsXml(): void
    {
        $data = LaunchXml::parseInfo(new XmlParser($this->response(
            '<launch:infData xmlns:launch="' . RfcNamespaces::LAUNCH . '"><launch:phase name="tm">custom</launch:phase>'
            . '<launch:status s="custom" name="review">Under review</launch:status>'
            . '<mark:mark xmlns:mark="' . RfcNamespaces::MARK . '"><mark:trademark/></mark:mark></launch:infData>',
        )));

        self::assertNotNull($data);
        self::assertSame('tm', $data->phase->name);
        self::assertNull($data->applicationId);
        self::assertSame('review', $data->statusName);
        self::assertSame('Under review', $data->statusMessage);
        self::assertStringContainsString('<mark:trademark/>', $data->marks[0]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function invalidResponses(): iterable
    {
        yield 'unknown phase' => [
            '<launch:creData xmlns:launch="' . RfcNamespaces::LAUNCH . '"><launch:phase>early</launch:phase>'
            . '<launch:applicationID>1</launch:applicationID></launch:creData>',
            'launch:phase',
        ];
        yield 'custom phase without name' => [
            '<launch:creData xmlns:launch="' . RfcNamespaces::LAUNCH . '"><launch:phase>custom</launch:phase>'
            . '<launch:applicationID>1</launch:applicationID></launch:creData>',
            'needs a name',
        ];
        yield 'missing application ID' => [
            '<launch:creData xmlns:launch="' . RfcNamespaces::LAUNCH . '"><launch:phase>sunrise</launch:phase>'
            . '</launch:creData>',
            'launch:applicationID',
        ];
    }

    #[DataProvider('invalidResponses')]
    public function testInvalidResponsesAreParseErrors(string $extension, string $message): void
    {
        $this->expectException(EppParseException::class);
        $this->expectExceptionMessage($message);

        LaunchXml::parseCreate(new XmlParser($this->response($extension)));
    }

    public function testModelRules(): void
    {
        self::assertSame(LaunchCheckType::Claims, LaunchCheck::claims()->type);
        self::assertSame(LaunchObjectType::Application, LaunchCreate::sunrise(['smd'])->type);

        $failures = 0;
        $invalid  = [
            static fn () => new LaunchPhase(LaunchPhaseName::Custom),
            static fn () => LaunchPhase::custom(' '),
            static fn () => new LaunchCheck(LaunchCheckType::Avail),
            static fn () => LaunchCreate::sunrise([]),
            static fn () => LaunchCreate::claims([]),
            static fn () => new LaunchCreate(LaunchPhase::sunrise(), encodedSignedMarks: [' ']),
            static fn () => new LaunchNotice(' ', new \DateTimeImmutable(), new \DateTimeImmutable()),
        ];
        foreach ($invalid as $build) {
            try {
                $build();
            } catch (\InvalidArgumentException) {
                $failures++;
            }
        }

        self::assertSame(7, $failures);
    }

    /**
     * @return iterable<string, array{LaunchCreate, list<string|Nameserver>, string}>
     */
    public static function refusedItComCreates(): iterable
    {
        yield 'sunrise registration' => [
            LaunchCreate::sunrise(['smd'], LaunchObjectType::Registration),
            [],
            'not a registration',
        ];
        yield 'sunrise without SMD' => [new LaunchCreate(LaunchPhase::sunrise()), [], 'needs a signed mark'];
        yield 'sunrise with host attributes' => [
            LaunchCreate::sunrise(['smd']),
            [new Nameserver('ns1.brand.it.com', [])],
            'only as host objects',
        ];
        yield 'claims without notice' => [
            new LaunchCreate(LaunchPhase::claims()),
            [],
            'needs an accepted claims notice',
        ];
    }

    /**
     * @param list<string|Nameserver> $nameservers
     */
    #[DataProvider('refusedItComCreates')]
    public function testRefusedItComCreates(LaunchCreate $launch, array $nameservers, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        new ItComDomainCreateData(
            new DomainCreateData('brand.it.com', new Period(1), $nameservers, 'c123', authInfo: 'Xx-12345'),
            launch: $launch,
        );
    }

    public function testASunriseWithHostObjectsAndALandrushApplicationAreAccepted(): void
    {
        $sunrise = new ItComDomainCreateData(
            new DomainCreateData('brand.it.com', new Period(1), ['ns1.example.net'], 'c123', authInfo: 'Xx-12345'),
            launch: LaunchCreate::sunrise(['smd']),
        );
        $landrush = new ItComDomainCreateData(
            new DomainCreateData('brand.it.com', new Period(1), [], 'c123', authInfo: 'Xx-12345'),
            launch: new LaunchCreate(LaunchPhase::landrush(), LaunchObjectType::Application),
        );

        self::assertNotNull($sunrise->launch);
        self::assertSame(LaunchPhaseName::Landrush, $landrush->launch?->phase->phase);
    }

    private function parser(string $fixture): XmlParser
    {
        return new XmlParser((string) file_get_contents(self::FIXTURES . $fixture));
    }

    private function response(string $extension): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?><epp xmlns="urn:ietf:params:xml:ns:epp-1.0"><response>'
            . '<result code="1000"><msg>ok</msg></result><extension>' . $extension
            . '</extension><trID><svTRID>sv-1</svTRID></trID></response></epp>';
    }
}

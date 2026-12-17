<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Eurid;

use Eppresso\Enum\Eurid\EuridPollContext;
use Eppresso\Enum\Eurid\EuridPollObjectType;
use Eppresso\Exception\EppParseException;
use Eppresso\Response\Eurid\EuridPollResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * EURid poll messages: the official examples of the Registrar Extranet (Annex D.7), checked
 * against the contexts and codes of §9.7.1.
 */
final class EuridPollResponseTest extends TestCase
{
    /**
     * @return iterable<string, array{string, EuridPollContext, EuridPollObjectType, string, int, ?string}>
     */
    public static function officialMessages(): iterable
    {
        yield 'poll01: LEGAL SUSPENDED' => [
            'poll-legal-suspended-response.xml',
            EuridPollContext::Legal,
            EuridPollObjectType::Domain,
            'SUSPENDED',
            2110,
            'abcabc-104634915784.eu',
        ];
        yield 'poll03: DOMAIN QUARANTINED' => [
            'poll-domain-quarantined-response.xml',
            EuridPollContext::Domain,
            EuridPollObjectType::Domain,
            'QUARANTINED',
            1700,
            'abcabc-104794290386.eu',
        ];
        yield 'poll06: WATERMARK REACHED' => [
            'poll-watermark-response.xml',
            EuridPollContext::Watermark,
            EuridPollObjectType::Watermark,
            'REACHED',
            2600,
            null,
        ];
        yield 'poll07: REGISTRATION_LIMIT REACHED' => [
            'poll-registration-limit-response.xml',
            EuridPollContext::RegistrationLimit,
            EuridPollObjectType::Watermark,
            'REACHED',
            2620,
            null,
        ];
        yield 'poll08: REGISTRANT_VALIDATION SCHEDULED_FOR_SUSPENSION' => [
            'poll-scheduled-for-suspension-response.xml',
            EuridPollContext::RegistrantValidation,
            EuridPollObjectType::Domain,
            'SCHEDULED_FOR_SUSPENSION',
            2113,
            'abcabc-100065903528.eu',
        ];
        yield 'poll09: REGISTRANT_VALIDATION SCHEDULED_FOR_SUSPENSION_CLEARED' => [
            'poll-suspension-cleared-response.xml',
            EuridPollContext::RegistrantValidation,
            EuridPollObjectType::Domain,
            'SCHEDULED_FOR_SUSPENSION_CLEARED',
            2114,
            'abcabc-100068158346.eu',
        ];
    }

    #[DataProvider('officialMessages')]
    public function testOfficialMessagesAreParsed(
        string $fixture,
        EuridPollContext $context,
        EuridPollObjectType $objectType,
        string $action,
        int $code,
        ?string $domain,
    ): void {
        $response = EuridPollResponse::fromXmlParser($this->parser($fixture));

        self::assertSame(1301, $response->resultCode);
        self::assertNotNull($response->msgID);
        self::assertNotNull($response->pollData);
        self::assertSame($context, $response->pollData->context());
        self::assertSame($objectType, $response->pollData->objectType());
        self::assertSame($action, $response->pollData->action);
        self::assertSame($code, $response->pollData->code);
        self::assertSame($domain, $response->pollData->domainName());
    }

    public function testTheDetailAndTheQueueAreParsed(): void
    {
        $response = EuridPollResponse::fromXmlParser($this->parser('poll-legal-suspended-response.xml'));

        self::assertSame('15af34c7-aefd-4574-b02a-254d77d7d6e1', $response->msgID);
        self::assertSame(1, $response->msgCount);
        self::assertSame('Suspended domain name: abcabc-104634915784.eu', $response->msgText);
        self::assertSame('A really good reason for suspending', $response->pollData?->detail);
        self::assertNull($response->pollData->registrar);
    }

    public function testAWatermarkObjectIsTheAmount(): void
    {
        $data = EuridPollResponse::fromXmlParser($this->parser('poll-watermark-response.xml'))->pollData;

        self::assertSame('10000.00', $data?->object);
        self::assertNull($data->domainName());
    }

    public function testAnEmptyQueueHasNoPollData(): void
    {
        $response = EuridPollResponse::fromXmlParser($this->parser('poll-empty-response.xml'));

        self::assertSame(1300, $response->resultCode);
        self::assertNull($response->pollData);
    }

    public function testAnAckHasNoPollData(): void
    {
        $response = EuridPollResponse::fromXmlParser($this->parser('poll-ack-response.xml'));

        self::assertSame(1000, $response->resultCode);
        self::assertNull($response->pollData);
    }

    /**
     * §9.7.1, Table 137: a transfer away is TRANSFER/AWAY with code 2306 (2312 from quarantine);
     * 2101 is LEGAL/AWAY. An unknown context keeps its raw value.
     */
    public function testTransferAwayAndUnknownContexts(): void
    {
        $xml = $this->fixture('poll-domain-quarantined-response.xml');

        $away = EuridPollResponse::fromXmlParser(new XmlParser(str_replace(
            ['>DOMAIN</poll-1.2:context>', 'QUARANTINED', '>1700<'],
            ['>TRANSFER</poll-1.2:context>', 'AWAY', '>2306<'],
            $xml,
        )))->pollData;
        self::assertSame(EuridPollContext::Transfer, $away?->context());
        self::assertSame(2306, $away->code);

        $unknown = EuridPollResponse::fromXmlParser(new XmlParser(str_replace(
            '>DOMAIN</poll-1.2:context>',
            '>NEW_CONTEXT</poll-1.2:context>',
            $xml,
        )))->pollData;
        self::assertNotNull($unknown);
        self::assertNull($unknown->context());
        self::assertSame('NEW_CONTEXT', $unknown->context);
    }

    public function testANonNumericCodeIsAParseError(): void
    {
        $xml = $this->fixture('poll-domain-quarantined-response.xml');

        $this->expectException(EppParseException::class);

        EuridPollResponse::fromXmlParser(new XmlParser(str_replace('>1700<', '>x<', $xml)));
    }

    private function parser(string $name): XmlParser
    {
        return new XmlParser($this->fixture($name));
    }

    private function fixture(string $name): string
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/eurid/' . $name);
        self::assertIsString($xml);

        return $xml;
    }
}

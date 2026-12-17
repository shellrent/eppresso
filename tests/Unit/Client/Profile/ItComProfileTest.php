<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Client\Profile;

use Eppresso\Client\Profile\ItComProfile;
use Eppresso\Command\CommandInterface;
use Eppresso\Command\Contact\ContactCreate;
use Eppresso\Command\Contact\ContactUpdate;
use Eppresso\Command\Contact\Dto\ContactCreateData;
use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Domain\DomainCheck;
use Eppresso\Command\Domain\Dto\ItCom\ItComDomainCheckData;
use Eppresso\Command\Host\Dto\HostUpdateData;
use Eppresso\Command\Host\HostCheck;
use Eppresso\Command\Host\HostUpdate;
use Eppresso\Command\ItCom\ItComDomainCheck;
use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\HostStatus;
use Eppresso\Enum\PostalInfoType;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\Address;
use Eppresso\Model\PostalInfo;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Response\ResponseInterface;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The rules of the .it.com manual v1.9 that apply to every command, and the typed poll.
 */
final class ItComProfileTest extends TestCase
{
    private const string FIXTURES = __DIR__ . '/../../../fixtures/xml/';

    /**
     * @return iterable<string, array{\Closure(): CommandInterface<ResponseInterface>}>
     */
    public static function allowed(): iterable
    {
        yield 'contact with one int postalInfo' => [
            static fn () => new ContactCreate(self::contact(PostalInfoType::Int)),
        ];
        yield 'contact client statuses' => [static fn () => new ContactUpdate(new ContactUpdateData(
            'c1',
            addStatuses: [ContactStatus::ClientTransferProhibited],
            remStatuses: [ContactStatus::ClientDeleteProhibited, ContactStatus::ClientUpdateProhibited],
        ))];
        yield 'host client statuses' => [static fn () => new HostUpdate(new HostUpdateData(
            'ns1.example.net',
            addStatuses: [HostStatus::ClientDeleteProhibited, HostStatus::ClientUpdateProhibited],
        ))];
        yield '100 domains' => [static fn () => new DomainCheck(self::names(100))];
    }

    /**
     * @param \Closure(): CommandInterface<ResponseInterface> $command
     */
    #[DataProvider('allowed')]
    public function testAllowed(\Closure $command): void
    {
        (new ItComProfile())->assertCommandAllowed($command());
        $this->addToAssertionCount(1);
    }

    /**
     * @return iterable<string, array{\Closure(): CommandInterface<ResponseInterface>, string}>
     */
    public static function refused(): iterable
    {
        yield 'loc postalInfo' => [static fn () => new ContactCreate(self::contact(PostalInfoType::Loc)), 'type "int"'];
        yield 'two postalInfo' => [
            static fn () => new ContactCreate(new ContactCreateData(
                'c1',
                [self::postalInfo(PostalInfoType::Int), self::postalInfo(PostalInfoType::Int)],
                'a@b.it',
            )),
            'exactly one postalInfo',
        ];
        yield 'loc postalInfo in an update' => [
            static fn () => new ContactUpdate(
                new ContactUpdateData('c1', newPostalInfo: [self::postalInfo(PostalInfoType::Loc)]),
            ),
            'type "int"',
        ];
        yield 'server status on a contact' => [
            static fn () => new ContactUpdate(
                new ContactUpdateData('c1', addStatuses: [ContactStatus::ServerUpdateProhibited]),
            ),
            'not serverUpdateProhibited',
        ];
        yield 'transfer prohibition on a host' => [
            static fn () => new HostUpdate(
                new HostUpdateData('ns1.example.net', remStatuses: [HostStatus::ServerDeleteProhibited]),
            ),
            'not serverDeleteProhibited',
        ];
        yield '101 domains' => [static fn () => new DomainCheck(self::names(101)), 'at most 100 names'];
        yield '101 hosts' => [static fn () => new HostCheck(self::names(101)), 'at most 100 names'];
        yield '101 domains with fee' => [
            static fn () => new ItComDomainCheck(new ItComDomainCheckData(self::names(101))),
            'at most 100 names',
        ];
    }

    /**
     * @param \Closure(): CommandInterface<ResponseInterface> $command
     */
    #[DataProvider('refused')]
    public function testRefused(\Closure $command, string $message): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage($message);

        (new ItComProfile())->assertCommandAllowed($command());
    }

    public function testTheTransferPollMessage(): void
    {
        $xml      = (string) file_get_contents(self::FIXTURES . 'it-com/poll-req-transfer-response.xml');
        $response = PollResponse::fromXmlParser(new XmlParser($xml));

        self::assertSame('1', $response->msgID);
        self::assertSame('Transfer requested.', $response->msgText);
        self::assertNotNull($response->transfer);
        self::assertSame('test-transfer1.it.com', $response->transfer->id);
        self::assertSame('domain', $response->transfer->object);
        self::assertSame(TransferStatus::Pending, $response->transfer->trStatus);
        self::assertSame('epp-test@it.com', $response->transfer->reID);
        self::assertNull($response->transfer->acID);
        self::assertSame('2023-11-14', $response->transfer->exDate?->format('Y-m-d'));
    }

    public function testAnEmptyQueueHasNoTransfer(): void
    {
        $xml = (string) file_get_contents(self::FIXTURES . 'rfc/poll-req-response-empty.xml');

        self::assertNull(PollResponse::fromXmlParser(new XmlParser($xml))->transfer);
    }

    public function testACompleteRfcTransferMessage(): void
    {
        $xml      = (string) file_get_contents(self::FIXTURES . 'rfc/poll-req-response-message.xml');
        $transfer = PollResponse::fromXmlParser(new XmlParser($xml))->transfer;

        self::assertNotNull($transfer);
        self::assertNotNull($transfer->acID);
        self::assertNotNull($transfer->acDate);
    }

    private static function contact(PostalInfoType $type): ContactCreateData
    {
        return new ContactCreateData('c1', [self::postalInfo($type)], 'a@b.it');
    }

    private static function postalInfo(PostalInfoType $type): PostalInfo
    {
        return new PostalInfo($type, 'User', null, new Address(['Street'], 'City', null, null, 'GB'));
    }

    /**
     * @return list<string>
     */
    private static function names(int $count): array
    {
        return array_map(static fn (int $i): string => "n$i.it.com", range(1, $count));
    }
}

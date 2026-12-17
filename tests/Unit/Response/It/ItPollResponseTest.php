<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\It;

use Eppresso\Enum\ContactStatus;
use Eppresso\Enum\DomainStatus;
use Eppresso\Enum\HostAddressType;
use Eppresso\Enum\It\EntityType;
use Eppresso\Enum\It\ItDnsCheckStatus;
use Eppresso\Enum\It\ItPollMessageType;
use Eppresso\Enum\RgpStatus;
use Eppresso\Enum\TransferStatus;
use Eppresso\Model\It\Poll\ItBulkTransferRefundMessage;
use Eppresso\Model\It\Poll\ItContactUpdateMessage;
use Eppresso\Model\It\Poll\ItCreditMessage;
use Eppresso\Model\It\Poll\ItDebitOrRefundMessage;
use Eppresso\Model\It\Poll\ItDnsErrorMessage;
use Eppresso\Model\It\Poll\ItDnsWarningMessage;
use Eppresso\Model\It\Poll\ItLostDelegationMessage;
use Eppresso\Model\It\Poll\ItPasswordReminderMessage;
use Eppresso\Model\It\Poll\ItPollMessage;
use Eppresso\Model\It\Poll\ItRemappedIdnMessage;
use Eppresso\Model\It\Poll\ItSimpleMessage;
use Eppresso\Model\It\Poll\ItStatusChangeMessage;
use Eppresso\Model\It\Poll\ItTransferMessage;
use Eppresso\Model\It\Poll\ItUnknownMessage;
use Eppresso\Model\It\Poll\ItWrongNamespaceMessage;
use Eppresso\Response\It\ItPollResponse;
use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Registro.it poll messages, Technical Guidelines v4.0 §4.3.2 and §6.7.4.
 */
final class ItPollResponseTest extends TestCase
{
    private static function fixture(string $name): string
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/it/' . $name);
        self::assertIsString($xml, "Fixture not found: $name");

        return $xml;
    }

    private static function parse(string $fixture): ItPollResponse
    {
        return ItPollResponse::fromXmlParser(new XmlParser(self::fixture($fixture)));
    }

    /**
     * @template T of ItPollMessage
     * @param class-string<T> $class
     * @return T
     */
    private static function message(string $fixture, string $class): ItPollMessage
    {
        $message = self::parse($fixture)->message;
        self::assertInstanceOf($class, $message);

        return $message;
    }

    /**
     * Every example of §4.3.2, plus the hand-written payloads of §6.7.4 without an example.
     *
     * @return iterable<string, array{string, class-string<ItPollMessage>, ItPollMessageType}>
     */
    public static function messages(): iterable
    {
        yield 'example 1, password reminder' => [
            'poll-password-reminder-response.xml',
            ItPasswordReminderMessage::class,
            ItPollMessageType::PasswordReminder,
        ];
        yield 'example 2, wrong namespace' => [
            'poll-wrong-namespace-response.xml',
            ItWrongNamespaceMessage::class,
            ItPollMessageType::WrongNamespace,
        ];
        yield 'example 3, DNS error' => [
            'poll-dns-error-response.xml',
            ItDnsErrorMessage::class,
            ItPollMessageType::DnsError,
        ];
        yield 'example 4, domain deleted' => [
            'poll-domain-deleted-response.xml',
            ItSimpleMessage::class,
            ItPollMessageType::Simple,
        ];
        yield 'example 5, redemption period' => [
            'poll-redemption-period-response.xml',
            ItStatusChangeMessage::class,
            ItPollMessageType::StatusChange,
        ];
        yield 'example 6, lost delegation' => [
            'poll-lost-delegation-response.xml',
            ItLostDelegationMessage::class,
            ItPollMessageType::LostDelegation,
        ];
        foreach (['requested', 'cancelled', 'rejected', 'executed', 'expired'] as $n => $event) {
            yield 'example ' . ($n + 7) . ', transfer ' . $event => [
                'poll-transfer-' . $event . '-response.xml',
                ItTransferMessage::class,
                ItPollMessageType::Transfer,
            ];
        }
        yield 'example 12, remapped IDN' => [
            'poll-remapped-idn-response.xml',
            ItRemappedIdnMessage::class,
            ItPollMessageType::RemappedIdn,
        ];
        yield 'example 13, accuracy lock' => [
            'poll-accuracy-lock-response.xml',
            ItStatusChangeMessage::class,
            ItPollMessageType::StatusChange,
        ];
        yield 'example 14, contact updated' => [
            'poll-contact-accuracy-update-response.xml',
            ItContactUpdateMessage::class,
            ItPollMessageType::ContactUpdate,
        ];
        yield 'DNS warning' => [
            'poll-dns-warning-response.xml',
            ItDnsWarningMessage::class,
            ItPollMessageType::DnsWarning,
        ];
        yield 'credit' => ['poll-credit-response.xml', ItCreditMessage::class, ItPollMessageType::Credit];
        yield 'refund' => ['poll-refund-response.xml', ItDebitOrRefundMessage::class, ItPollMessageType::DebitOrRefund];
        yield 'debit' => ['poll-debit-response.xml', ItDebitOrRefundMessage::class, ItPollMessageType::DebitOrRefund];
        yield 'bulk transfer refund' => [
            'poll-bulk-transfer-refund-response.xml',
            ItBulkTransferRefundMessage::class,
            ItPollMessageType::BulkTransferRefund,
        ];
        yield 'transfer with trade' => [
            'poll-transfer-trade-response.xml',
            ItTransferMessage::class,
            ItPollMessageType::Transfer,
        ];
    }

    /**
     * @param class-string<ItPollMessage> $class
     */
    #[DataProvider('messages')]
    public function testEveryMessageHasItsTypedPayload(string $fixture, string $class, ItPollMessageType $type): void
    {
        $response = self::parse($fixture);

        self::assertInstanceOf(PollResponse::class, $response);
        self::assertSame(1301, $response->resultCode);
        self::assertNotNull($response->msgID);
        self::assertNotNull($response->msgText);
        self::assertInstanceOf($class, $response->message);
        self::assertSame($type, $response->message->type());
    }

    public function testEveryFixtureOfAPollMessageIsCovered(): void
    {
        $covered = array_map(static fn (array $case): string => $case[0], iterator_to_array(self::messages()));
        $files   = array_map('basename', glob(__DIR__ . '/../../../fixtures/xml/it/poll-*-response.xml') ?: []);

        self::assertEqualsCanonicalizing($files, array_values($covered));
    }

    public function testQueueData(): void
    {
        $response = self::parse('poll-dns-error-response.xml');

        self::assertSame('4', $response->msgID);
        self::assertSame(36, $response->msgCount);
        self::assertSame('DNS check ended unsuccessfully', $response->msgText);
        self::assertSame('2012-04-04 18:25:14', $response->qDate?->format('Y-m-d H:i:s'));
    }

    public function testPasswordReminder(): void
    {
        $message = self::message('poll-password-reminder-response.xml', ItPasswordReminderMessage::class);

        self::assertSame('2013-07-30T12:28:42+02:00', $message->exDate->format(DATE_ATOM));
    }

    public function testWrongNamespace(): void
    {
        $message = self::message('poll-wrong-namespace-response.xml', ItWrongNamespaceMessage::class);

        self::assertCount(2, $message->namespaces);
        self::assertSame('http://www.nic.it/ITNIC-EPP/extepp-1.0', $message->namespaces[0]->wrongNamespace);
        self::assertSame('http://www.nic.it/ITNIC-EPP/extepp-2.0', $message->namespaces[0]->rightNamespace);
        self::assertSame('http://www.nic.it/ITNIC-EPP/extdom-2.0', $message->namespaces[1]->rightNamespace);
    }

    public function testDnsError(): void
    {
        $validation = self::message('poll-dns-error-response.xml', ItDnsErrorMessage::class)->validation;

        self::assertSame('esempio.it', $validation->domain);
        self::assertSame(ItDnsCheckStatus::Failed, $validation->status);
        self::assertSame('e7edc45c-7e38-4d98-bf40-96c9f604dec8', $validation->validationId);
        self::assertSame('2.0', $validation->version);
        self::assertSame('ns1.esempio.it.', $validation->nameservers[0]->name);
        self::assertSame('192.12.192.23', $validation->nameservers[0]->addresses[0]->address);
        self::assertSame(HostAddressType::V4, $validation->nameservers[0]->addresses[0]->type);

        self::assertCount(12, $validation->tests);
        self::assertCount(7, $validation->testsWithStatus(ItDnsCheckStatus::Failed));

        $answer = $validation->tests[1];
        self::assertSame('NameserversAnswerTest', $answer->name);
        self::assertSame(ItDnsCheckStatus::Failed, $answer->status);
        self::assertSame('ns2.esempio.it.', $answer->nameservers[0]->name);
        self::assertSame(2, $answer->nameservers[0]->details[0]->queryId);
        self::assertSame(
            'Nameserver test skipped for error in query: java.net.SocketTimeoutException',
            $answer->nameservers[0]->details[0]->text,
        );

        $skipped = $validation->tests[11];
        self::assertSame('IPSoaTest', $skipped->name);
        self::assertTrue($skipped->skipped);
        self::assertNull($skipped->status);

        self::assertCount(4, $validation->queries);
        self::assertSame(2, $validation->queries[1]->id);
        self::assertSame('ANY', $validation->queries[1]->type);
        self::assertSame('java.net.SocketTimeoutException', $validation->queries[1]->result);

        self::assertNull(self::message('poll-dns-error-response.xml', ItDnsErrorMessage::class)->secDns);
    }

    public function testDnsWarningWithDnssec(): void
    {
        $message = self::message('poll-dns-warning-response.xml', ItDnsWarningMessage::class);

        self::assertSame('esempio.it', $message->name);
        self::assertSame('ok', $message->targetStatus->compound());
        self::assertSame(ItDnsCheckStatus::Warning, $message->validation->status);
        self::assertSame(HostAddressType::V6, $message->validation->nameservers[0]->addresses[1]->type);
        self::assertSame(
            ['MXRecordIsPresentTest'],
            array_map(static fn ($t) => $t->name, $message->validation->testsWithStatus(ItDnsCheckStatus::Warning)),
        );

        self::assertNotNull($message->secDns);
        self::assertSame(33138, $message->secDns->dsData[0]->keyTag);
        self::assertSame(8, $message->secDns->dsData[0]->alg);
        $failed = $message->secDns->testsWithStatus(ItDnsCheckStatus::Failed);
        self::assertSame('DSRecordValidationTest', $failed[0]->name);
        self::assertSame(ItDnsCheckStatus::Failed, $failed[0]->nameservers[0]->details[0]->status);
        self::assertStringContainsString(
            "Algorithm mismatch for Key-id '33138'",
            $failed[0]->nameservers[0]->details[0]->text,
        );
    }

    public function testStatusChange(): void
    {
        $redemption = self::message('poll-redemption-period-response.xml', ItStatusChangeMessage::class);
        self::assertSame('esempio.it', $redemption->name);
        self::assertSame('pendingDelete/redemptionPeriod', $redemption->targetStatus->compound());
        self::assertTrue($redemption->targetStatus->has(RgpStatus::RedemptionPeriod));

        $lock = self::message('poll-accuracy-lock-response.xml', ItStatusChangeMessage::class);
        self::assertSame(
            [
                DomainStatus::ServerUpdateProhibited,
                DomainStatus::ServerDeleteProhibited,
                DomainStatus::ServerTransferProhibited,
            ],
            $lock->targetStatus->statuses,
        );
    }

    public function testSimpleAndLostDelegation(): void
    {
        $deleted = self::message('poll-domain-deleted-response.xml', ItSimpleMessage::class);
        self::assertSame(['esempio.it'], $deleted->names);

        $lost = self::message('poll-lost-delegation-response.xml', ItLostDelegationMessage::class);
        self::assertSame(['dominio.it'], $lost->names);
        self::assertSame('ns1.esempio.it', $lost->nameserver);
    }

    public function testTransfer(): void
    {
        $requested = self::message('poll-transfer-requested-response.xml', ItTransferMessage::class)->transfer;
        self::assertSame('esempio.it', $requested->name);
        self::assertSame(TransferStatus::Pending, $requested->trStatus);
        self::assertSame('NEW-REGISTRAR', $requested->reID);
        self::assertSame('DEMO-REGISTRAR', $requested->acID);
        self::assertNull($requested->trade);

        self::assertSame(
            TransferStatus::ServerApproved,
            self::message('poll-transfer-expired-response.xml', ItTransferMessage::class)->transfer->trStatus,
        );

        $trade = self::message('poll-transfer-trade-response.xml', ItTransferMessage::class)->transfer->trade;
        self::assertNotNull($trade);
        self::assertSame('MM2-001', $trade->newRegistrant);
        self::assertSame('NEW2fooBAR', $trade->newAuthInfo);
    }

    public function testRemappedIdn(): void
    {
        $idn = self::message('poll-remapped-idn-response.xml', ItRemappedIdnMessage::class)->remappedIdn;

        self::assertSame('ἀιἀιἀιἀι.it', $idn->requested);
        self::assertSame('ᾀᾀᾀᾀ.it', $idn->created);
    }

    public function testContactUpdate(): void
    {
        $contact = self::message('poll-contact-accuracy-update-response.xml', ItContactUpdateMessage::class)->contact;

        self::assertSame('MR0001', $contact->base->id);
        self::assertSame([ContactStatus::Ok, ContactStatus::Linked], $contact->base->statuses);
        self::assertSame('2111', $contact->base->voice?->ext);
        self::assertTrue($contact->consentForPublishing);
        self::assertSame(EntityType::ItalianAndForeignNaturalPerson, $contact->registrant?->entityType);
    }

    public function testCreditAndRefunds(): void
    {
        $credit = self::message('poll-credit-response.xml', ItCreditMessage::class);
        self::assertSame('95.50', $credit->credit);
        self::assertSame('300.00', $credit->creditNeeded);
        self::assertSame('2026-12-15', $credit->untilDate?->format('Y-m-d'));

        $refund = self::message('poll-refund-response.xml', ItDebitOrRefundMessage::class);
        self::assertSame('esempio.it', $refund->name);
        self::assertSame('4.00', $refund->amount);
        self::assertNull($refund->debitDate);
        self::assertNotNull(self::message('poll-debit-response.xml', ItDebitOrRefundMessage::class)->debitDate);

        $bulk = self::message('poll-bulk-transfer-refund-response.xml', ItBulkTransferRefundMessage::class);
        self::assertSame(12, $bulk->domainsNum);
        self::assertSame('48.00', $bulk->amount);
        self::assertSame('BT-2026-0042', $bulk->bulkTransferId);
    }

    public function testUnknownPayloadKeepsTheXml(): void
    {
        $xml = str_replace(
            ['<extdom:simpleMsgData>', '</extdom:simpleMsgData>'],
            ['<extdom:futureMsgData>', '</extdom:futureMsgData>'],
            self::fixture('poll-domain-deleted-response.xml'),
        );

        $response = ItPollResponse::fromXmlParser(new XmlParser($xml));

        self::assertSame('24', $response->msgID);
        self::assertInstanceOf(ItUnknownMessage::class, $response->message);
        self::assertSame(ItPollMessageType::Unknown, $response->message->type());
        self::assertStringContainsString('<extdom:futureMsgData', $response->message->xml);
        self::assertStringContainsString('esempio.it', $response->message->xml);
        self::assertNull($response->message->parseError);
    }

    public function testInvalidKnownPayloadBecomesUnknownWithTheError(): void
    {
        $xml = str_replace(
            '<extdom:status>FAILED</extdom:status>',
            '<extdom:status>BROKEN</extdom:status>',
            self::fixture('poll-dns-error-response.xml'),
        );

        $response = ItPollResponse::fromXmlParser(new XmlParser($xml));

        self::assertSame('4', $response->msgID);
        self::assertInstanceOf(ItUnknownMessage::class, $response->message);
        self::assertStringContainsString('extdom:status', (string) $response->message->parseError);
        self::assertStringContainsString('<extdom:dnsErrorMsgData', $response->message->xml);
    }

    public function testEmptyQueueAndAckHaveNoMessage(): void
    {
        foreach (['rfc/poll-req-response-empty.xml', 'rfc/poll-ack-response.xml'] as $fixture) {
            $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/' . $fixture);
            self::assertIsString($xml);

            self::assertNull(ItPollResponse::fromXmlParser(new XmlParser($xml))->message, $fixture);
        }
    }
}

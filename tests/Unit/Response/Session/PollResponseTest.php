<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Response\Session;

use Eppresso\Response\Session\PollResponse;
use Eppresso\Xml\XmlParser;
use PHPUnit\Framework\TestCase;

final class PollResponseTest extends TestCase
{
    private function parse(string $filename): PollResponse
    {
        $xml = file_get_contents(__DIR__ . '/../../../fixtures/xml/rfc/' . $filename);
        self::assertNotFalse($xml, 'Fixture file must be readable');
        $parser = new XmlParser($xml);
        return PollResponse::fromXmlParser($parser);
    }

    // --- empty queue (1300) ---

    public function testEmptyQueueResultCode(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertSame(1300, $response->resultCode);
    }

    public function testEmptyQueueMsgCountIsZero(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertSame(0, $response->msgCount);
    }

    public function testEmptyQueueMsgIDIsNull(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertNull($response->msgID);
    }

    public function testEmptyQueueQDateIsNull(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertNull($response->qDate);
    }

    public function testEmptyQueueMsgTextIsNull(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertNull($response->msgText);
    }

    public function testEmptyQueueMsgDataIsNull(): void
    {
        $response = $this->parse('poll-req-response-empty.xml');
        self::assertNull($response->msgData);
    }

    // --- message present (1301) ---

    public function testMessagePresentResultCode(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertSame(1301, $response->resultCode);
    }

    public function testMessagePresentMsgCount(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertSame(5, $response->msgCount);
    }

    public function testMessagePresentMsgID(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertSame('12345', $response->msgID);
    }

    public function testMessagePresentQDate(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertNotNull($response->qDate);
        self::assertSame('2000-06-08', $response->qDate->format('Y-m-d'));
    }

    public function testMessagePresentMsgText(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertSame('Transfer requested.', $response->msgText);
    }

    public function testMessagePresentMsgData(): void
    {
        $response = $this->parse('poll-req-response-message.xml');
        self::assertInstanceOf(\DOMElement::class, $response->msgData);
        self::assertSame('trnData', $response->msgData->localName);
    }

    // --- ack response (1000) ---

    public function testAckResultCode(): void
    {
        $response = $this->parse('poll-ack-response.xml');
        self::assertSame(1000, $response->resultCode);
    }

    public function testAckMsgCount(): void
    {
        $response = $this->parse('poll-ack-response.xml');
        self::assertSame(4, $response->msgCount);
    }

    public function testAckClTRID(): void
    {
        $response = $this->parse('poll-ack-response.xml');
        self::assertSame('ABC-12349', $response->clTRID);
    }
}

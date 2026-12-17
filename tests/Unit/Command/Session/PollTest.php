<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Session;

use Eppresso\Command\Session\Poll;
use Eppresso\Enum\PollOp;
use Eppresso\Xml\Namespace\RfcNamespaces;
use PHPUnit\Framework\TestCase;

final class PollTest extends TestCase
{
    public function testXmlIsValidDomDocument(): void
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML((new Poll(PollOp::Req))->toXml()));
    }

    public function testPollReqHasOpReq(): void
    {
        $xml = (new Poll(PollOp::Req))->toXml();
        self::assertStringContainsString('op="req"', $xml);
    }

    public function testPollReqHasNoMsgID(): void
    {
        $xml = (new Poll(PollOp::Req))->toXml();
        self::assertStringNotContainsString('msgID', $xml);
    }

    public function testPollAckHasOpAckAndMsgID(): void
    {
        $xml = (new Poll(PollOp::Ack, '12345'))->toXml();
        self::assertStringContainsString('op="ack"', $xml);
        self::assertStringContainsString('msgID="12345"', $xml);
    }

    public function testPollAckWithoutMsgIDThrows(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new Poll(PollOp::Ack);
    }

    public function testXmlContainsClTRID(): void
    {
        $command = new Poll(PollOp::Req);
        self::assertStringContainsString($command->getClTRID(), $command->toXml());
    }

    public function testXmlStructure(): void
    {
        $command = new Poll(PollOp::Req);
        $dom     = new \DOMDocument();
        $dom->loadXML($command->toXml());
        $xpath = new \DOMXPath($dom);
        $xpath->registerNamespace('epp', RfcNamespaces::EPP);

        $pollNodes = $xpath->query('//epp:epp/epp:command/epp:poll');
        self::assertNotFalse($pollNodes);
        self::assertSame(1, $pollNodes->length);
    }
}

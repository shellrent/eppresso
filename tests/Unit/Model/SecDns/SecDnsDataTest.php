<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Model\SecDns;

use Eppresso\Model\SecDns\DsData;
use Eppresso\Model\SecDns\KeyData;
use Eppresso\Model\SecDns\SecDnsData;
use Eppresso\Model\SecDns\SecDnsUpdateData;
use PHPUnit\Framework\TestCase;

/**
 * RFC 5910 §4: a server supports one interface, so DS records and keys are never mixed.
 */
final class SecDnsDataTest extends TestCase
{
    private static function ds(): DsData
    {
        return new DsData(12345, 8, 2, str_repeat('AB', 32));
    }

    private static function key(): KeyData
    {
        return new KeyData(257, 3, 8, 'AwEAAQ==');
    }

    public function testEitherInterfaceIsAccepted(): void
    {
        self::assertCount(1, (new SecDnsData([self::ds()]))->dsData);
        self::assertCount(1, (new SecDnsData(keyData: [self::key()]))->keyData);
        self::assertTrue((new SecDnsUpdateData(remKeyData: [self::key()]))->hasKeyData());
        self::assertFalse((new SecDnsUpdateData(addDsData: [self::ds()]))->hasKeyData());
    }

    public function testCreateDataNeedsRecordsOrKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('at least one DS record or key');

        new SecDnsData();
    }

    public function testCreateDataCannotMixTheInterfaces(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be mixed');

        new SecDnsData([self::ds()], keyData: [self::key()]);
    }

    public function testUpdateDataCannotMixTheInterfaces(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('cannot be mixed');

        new SecDnsUpdateData(addDsData: [self::ds()], remKeyData: [self::key()]);
    }

    public function testUpdateDataCannotRemoveAllAndSpecificKeys(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('remove all and specific');

        new SecDnsUpdateData(removeAll: true, remKeyData: [self::key()]);
    }
}

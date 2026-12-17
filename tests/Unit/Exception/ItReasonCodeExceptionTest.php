<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Exception;

use Eppresso\Exception\EppCommandException;
use Eppresso\Exception\ItReasonCodeException;
use PHPUnit\Framework\TestCase;

final class ItReasonCodeExceptionTest extends TestCase
{
    public function testReasonCodeIsSet(): void
    {
        $exception = new ItReasonCodeException(
            resultCode: 2304,
            resultMsg: 'Object status prohibits operation',
            reasonCode: 9026,
            reason: 'Domain has status pendingUpdate',
            clTRID: 'CLI-001',
            svTRID: 'SRV-002',
        );

        self::assertSame(9026, $exception->reasonCode);
        self::assertSame(2304, $exception->resultCode);
        self::assertSame('Object status prohibits operation', $exception->resultMsg);
        self::assertSame('Domain has status pendingUpdate', $exception->reason);
        self::assertSame('CLI-001', $exception->clTRID);
        self::assertSame('SRV-002', $exception->svTRID);
    }

    public function testIsSubclassOfEppCommandException(): void
    {
        $exception = new ItReasonCodeException(
            resultCode: 2003,
            resultMsg: 'Required parameter missing',
            reasonCode: 8022,
        );

        self::assertInstanceOf(EppCommandException::class, $exception);
    }

    public function testOptionalPropertiesDefaultToNull(): void
    {
        $exception = new ItReasonCodeException(
            resultCode: 2003,
            resultMsg: 'Required parameter missing',
            reasonCode: 8022,
        );

        self::assertNull($exception->reason);
        self::assertNull($exception->clTRID);
        self::assertNull($exception->svTRID);
    }
}

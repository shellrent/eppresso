<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Exception;

use Eppresso\Exception\EppCommandException;
use PHPUnit\Framework\TestCase;

final class EppCommandExceptionTest extends TestCase
{
    public function testPropertiesAreSetCorrectly(): void
    {
        $exception = new EppCommandException(
            resultCode: 2303,
            resultMsg: 'Object does not exist',
            reason: 'Domain example.it not found',
            clTRID: 'ABC-12345',
            svTRID: 'srv-67890',
        );

        self::assertSame(2303, $exception->resultCode);
        self::assertSame('Object does not exist', $exception->resultMsg);
        self::assertSame('Domain example.it not found', $exception->reason);
        self::assertSame('ABC-12345', $exception->clTRID);
        self::assertSame('srv-67890', $exception->svTRID);
        self::assertSame(2303, $exception->getCode());
    }

    public function testMessageIncludesCodeAndMsg(): void
    {
        $exception = new EppCommandException(
            resultCode: 2303,
            resultMsg: 'Object does not exist',
        );

        self::assertStringContainsString('2303', $exception->getMessage());
        self::assertStringContainsString('Object does not exist', $exception->getMessage());
    }

    public function testMessageIncludesReasonWhenPresent(): void
    {
        $exception = new EppCommandException(
            resultCode: 2304,
            resultMsg: 'Object status prohibits operation',
            reason: 'Domain has status ok',
        );

        self::assertStringContainsString('Domain has status ok', $exception->getMessage());
    }

    public function testOptionalPropertiesDefaultToNull(): void
    {
        $exception = new EppCommandException(
            resultCode: 2001,
            resultMsg: 'Command syntax error',
        );

        self::assertNull($exception->reason);
        self::assertNull($exception->clTRID);
        self::assertNull($exception->svTRID);
    }
}

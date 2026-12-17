<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Model;

use Eppresso\Model\Phone;
use PHPUnit\Framework\TestCase;

final class PhoneTest extends TestCase
{
    public function testToStringWithoutExtension(): void
    {
        $phone = new Phone(number: '+39.0503152593');
        self::assertSame('+39.0503152593', (string) $phone);
    }

    public function testToStringWithExtension(): void
    {
        $phone = new Phone(number: '+39.050315', ext: '2111');
        self::assertSame('+39.050315x2111', (string) $phone);
    }

    public function testNullExtensionDefaultsToNull(): void
    {
        $phone = new Phone(number: '+1.5551234567');
        self::assertNull($phone->ext);
    }
}

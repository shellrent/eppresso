<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Model;

use Eppresso\Enum\PeriodUnit;
use Eppresso\Model\Period;
use PHPUnit\Framework\TestCase;

final class PeriodTest extends TestCase
{
    public function testToXmlValueReturnsStringOfValue(): void
    {
        $period = new Period(value: 2, unit: PeriodUnit::Year);
        self::assertSame('2', $period->toXmlValue());
    }

    public function testDefaultUnitIsYear(): void
    {
        $period = new Period(value: 1);
        self::assertSame(PeriodUnit::Year, $period->unit);
        self::assertSame('y', $period->unit->value);
    }

    public function testMonthUnit(): void
    {
        $period = new Period(value: 12, unit: PeriodUnit::Month);
        self::assertSame('12', $period->toXmlValue());
        self::assertSame('m', $period->unit->value);
    }
}

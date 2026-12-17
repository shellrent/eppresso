<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Command\Eurid;

use Eppresso\Command\Contact\Dto\ContactUpdateData;
use Eppresso\Command\Contact\Dto\Eurid\EuridContactUpdateData;
use Eppresso\Command\Eurid\EuridContactUpdate;
use Eppresso\Enum\Eurid\EuridContactType;
use PHPUnit\Framework\TestCase;

final class EuridContactUpdateTest extends TestCase
{
    public function testToXmlContainsContactUpdateWithChg(): void
    {
        $command = new EuridContactUpdate(new EuridContactUpdateData(
            base:    new ContactUpdateData(id: 'c4382948', newEmail: 'new@example.eu'),
            newLang: 'fr',
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('contact:update', $xml);
        self::assertStringContainsString('contact:chg', $xml);
        self::assertStringContainsString('new@example.eu', $xml);
        self::assertStringContainsString('contact-ext:update', $xml);
        self::assertStringContainsString('contact-ext:chg', $xml);
        self::assertStringContainsString('contact-ext:lang', $xml);
        self::assertStringContainsString('fr', $xml);
    }

    public function testToXmlWithEuridOnlyChangeHasNoContactChg(): void
    {
        $command = new EuridContactUpdate(new EuridContactUpdateData(
            base:             new ContactUpdateData(id: 'c4382948'),
            newNaturalPerson: true,
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('contact:update', $xml);
        self::assertStringNotContainsString('contact:chg', $xml);
        self::assertStringContainsString('contact-ext:naturalPerson', $xml);
        self::assertStringContainsString('true', $xml);
    }

    /**
     * As in the official EURid examples (contact-update01, 02): the extension is always sent.
     */
    public function testToXmlWithoutEuridChangesSendsAnEmptyChg(): void
    {
        $command = new EuridContactUpdate(new EuridContactUpdateData(
            base: new ContactUpdateData(id: 'c4382948', newEmail: 'other@example.eu'),
        ));
        $xml = $command->toXml();

        self::assertStringContainsString('<contact-ext:chg/>', $xml);
    }

    public function testThrowsWhenNoChanges(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new EuridContactUpdate(new EuridContactUpdateData(
            base: new ContactUpdateData(id: 'c4382948'),
        ));
    }
}

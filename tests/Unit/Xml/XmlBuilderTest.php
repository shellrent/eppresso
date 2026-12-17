<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use Eppresso\Xml\Namespace\RfcNamespaces;
use Eppresso\Xml\XmlBuilder;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class XmlBuilderTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function specialValues(): iterable
    {
        yield 'ampersand' => ['Rossi & Figli S.r.l.'];
        yield 'markup characters' => ['p&ss<w>rd"\'x'];
        yield 'entity-like text' => ['&amp; &lt; &#38; &unknown;'];
        yield 'accented letters' => ['Società Cooperativa Àèìòù'];
        yield 'IDN U-label' => ['münchen-città.example'];
        yield 'emoji' => ['Caffè ☕ 😀'];
        yield 'tab and new line' => ["line 1\n\tline 2\r\n"];
        yield 'empty' => [''];
    }

    #[DataProvider('specialValues')]
    public function testTextElementEscapesTheValue(string $value): void
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $builder->getCommandElement()->appendChild(XmlBuilder::textElement($dom, 'clTRID', $value));

        $element = $this->reparse($builder->toXml())->getElementsByTagName('clTRID')->item(0);

        self::assertSame($value, $element?->textContent);
    }

    #[DataProvider('specialValues')]
    public function testTextElementNsEscapesTheValue(string $value): void
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $builder->getCommandElement()->appendChild(
            XmlBuilder::textElementNS($dom, RfcNamespaces::CONTACT, 'contact:org', $value),
        );

        $element = $this->reparse($builder->toXml())->getElementsByTagNameNS(RfcNamespaces::CONTACT, 'org')->item(0);

        self::assertNotNull($element);
        self::assertSame('contact:org', $element->nodeName);
        self::assertSame($value, $element->textContent);
    }

    public function testTextElementSerializesEscapedMarkup(): void
    {
        $builder = new XmlBuilder();
        $dom     = $builder->getDocument();
        $builder->getCommandElement()->appendChild(XmlBuilder::textElement($dom, 'pw', 'a&b<c>d'));

        self::assertStringContainsString('<pw>a&amp;b&lt;c&gt;d</pw>', $builder->toXml());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function invalidValues(): iterable
    {
        yield 'invalid UTF-8' => ["caf\xE9"];
        yield 'truncated multibyte sequence' => ["\xF0\x9F\x98"];
        yield 'NUL' => ["a\x00b"];
        yield 'control character' => ["a\x01b"];
        yield 'escape character' => ["a\x1Bb"];
        yield 'non-character U+FFFE' => ["a\u{FFFE}b"];
    }

    #[DataProvider('invalidValues')]
    public function testTextElementRejectsValuesThatAreNotXmlText(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('<pw>');

        XmlBuilder::textElement(new \DOMDocument(), 'pw', $value);
    }

    #[DataProvider('invalidValues')]
    public function testTextElementNsRejectsValuesThatAreNotXmlText(string $value): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('<contact:pw>');

        XmlBuilder::textElementNS(new \DOMDocument(), RfcNamespaces::CONTACT, 'contact:pw', $value);
    }

    private function reparse(string $xml): \DOMDocument
    {
        $dom = new \DOMDocument();
        self::assertTrue($dom->loadXML($xml), 'The generated XML is not well-formed.');

        return $dom;
    }
}

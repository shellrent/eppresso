<?php

declare(strict_types=1);

namespace Eppresso\Tests\Unit\Xml;

use PHPUnit\Framework\TestCase;

/**
 * DOMDocument::createElement($name, $value) and createElementNS($ns, $name, $value) do not
 * escape "&": the element is silently created empty. Text must go through
 * XmlBuilder::textElement() or XmlBuilder::textElementNS().
 */
final class TextElementUsageTest extends TestCase
{
    /** Maximum number of arguments allowed for each DOM method: none of them may carry a value. */
    private const array MAX_ARGUMENTS = [
        'createelement'   => 1,
        'createelementns' => 2,
    ];

    public function testSourceDoesNotPassValuesToCreateElement(): void
    {
        $violations = [];

        foreach ($this->sourceFiles() as $file) {
            $code = file_get_contents($file);
            self::assertIsString($code);

            foreach ($this->createElementCalls($code) as [$method, $arguments, $line]) {
                if ($arguments > self::MAX_ARGUMENTS[strtolower($method)]) {
                    $violations[] = sprintf('%s:%d %s() with a value argument', $this->relative($file), $line, $method);
                }
            }
        }

        self::assertSame([], $violations, 'Use XmlBuilder::textElement() or XmlBuilder::textElementNS() instead.');
    }

    /**
     * Makes sure the scanner itself detects the calls it must forbid.
     */
    public function testScannerDetectsValueArguments(): void
    {
        $code = <<<'PHP'
            <?php
            $dom->createElement('a');
            $dom->createElement('b', $value);
            $dom->createElementNS($ns, 'c:d');
            $doc->createElementNS(
                $ns,
                'c:e',
                implode(',', [$x, $y]),
            );
            PHP;

        self::assertSame(
            [
                ['createElement', 1, 2],
                ['createElement', 2, 3],
                ['createElementNS', 2, 4],
                ['createElementNS', 3, 5],
            ],
            $this->createElementCalls($code),
        );
    }

    public function testHelperIsTheOnlyPlaceThatAddsTextNodes(): void
    {
        $offenders = [];
        foreach ($this->sourceFiles() as $file) {
            $code = file_get_contents($file);
            self::assertIsString($code);

            if (preg_match('/->createTextNode\(|->nodeValue\s*=|->textContent\s*=/', $code) === 1) {
                $offenders[] = $this->relative($file);
            }
        }

        self::assertSame(['src/Xml/XmlBuilder.php'], $offenders);
    }

    /**
     * @return list<array{string, int, int}> Method name, number of arguments and line of each call.
     */
    private function createElementCalls(string $code): array
    {
        $tokens = \PhpToken::tokenize($code);
        $count  = count($tokens);
        $calls  = [];

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];
            if (
                !$token->is([T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR])
                || !isset($tokens[$i + 1])
                || !$tokens[$i + 1]->is(T_STRING)
                || !isset(self::MAX_ARGUMENTS[strtolower($tokens[$i + 1]->text)])
            ) {
                continue;
            }

            $open = $i + 2;
            while (isset($tokens[$open]) && $tokens[$open]->isIgnorable()) {
                $open++;
            }
            if (!isset($tokens[$open]) || $tokens[$open]->text !== '(') {
                continue;
            }

            $calls[] = [$tokens[$i + 1]->text, $this->countArguments($tokens, $open), $tokens[$i + 1]->line];
        }

        return $calls;
    }

    /**
     * @param array<int, \PhpToken> $tokens
     */
    private function countArguments(array $tokens, int $open): int
    {
        $depth      = 0;
        $arguments  = 0;
        $hasContent = false;

        for ($i = $open + 1, $count = count($tokens); $i < $count; $i++) {
            $token = $tokens[$i];
            if ($token->isIgnorable()) {
                continue;
            }

            if (in_array($token->text, ['(', '[', '{', '${'], true)) {
                $depth++;
            } elseif (in_array($token->text, [')', ']', '}'], true)) {
                if ($depth === 0) {
                    break;
                }
                $depth--;
            } elseif ($token->text === ',' && $depth === 0) {
                // A trailing comma does not start a new argument.
                $arguments += $hasContent ? 1 : 0;
                $hasContent = false;
                continue;
            }

            $hasContent = true;
        }

        return $arguments + ($hasContent ? 1 : 0);
    }

    /**
     * @return list<string>
     */
    private function sourceFiles(): array
    {
        $root  = dirname(__DIR__, 3) . '/src';
        $files = [];

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS),
        );
        foreach ($iterator as $file) {
            if ($file instanceof \SplFileInfo && $file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }

        sort($files);
        self::assertNotEmpty($files);

        return $files;
    }

    private function relative(string $file): string
    {
        return substr($file, strlen(dirname(__DIR__, 3)) + 1);
    }
}

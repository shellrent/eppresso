<?php

/**
 * Extracts the ```php blocks of README.md and docs/*.md into PHP files that PHPStan can analyse
 * (composer docs-check). Each snippet becomes a function with a typed $client parameter, so that
 * every class, method and property used in the documentation is checked against the code.
 *
 * Usage: php tools/extract-doc-snippets.php <output-directory>
 */

declare(strict_types=1);

$root   = dirname(__DIR__);
$output = $argv[1] ?? $root . '/build/doc-snippets';

/** Client class used for $client in each document; EppClient otherwise. */
$clientByDocument = [
    'docs/06-registro-it.md' => 'RegistroItClient',
    'docs/07-eurid-eu.md'    => 'EuridClient',
    'docs/09-it-com.md'      => 'ItComClient',
];

if (!is_dir($output) && !mkdir($output, 0775, true) && !is_dir($output)) {
    fwrite(STDERR, "Cannot create {$output}\n");
    exit(1);
}
foreach (glob($output . '/*.php') ?: [] as $stale) {
    unlink($stale);
}

$documents = array_merge(['README.md'], array_map(
    static fn (string $path): string => substr($path, strlen($root) + 1),
    glob($root . '/docs/*.md') ?: [],
));

$count = 0;
foreach ($documents as $document) {
    $markdown = (string) file_get_contents($root . '/' . $document);
    preg_match_all('/```php\n(.*?)```/s', $markdown, $blocks, PREG_OFFSET_CAPTURE);

    foreach ($blocks[1] as [$snippet, $offset]) {
        $count++;
        $line  = substr_count(substr($markdown, 0, $offset), "\n") + 1;
        $lines = explode("\n", $snippet);
        $uses  = array_filter($lines, static fn (string $l): bool => preg_match('/^use [A-Z]/', $l) === 1);
        $code  = implode("\n", array_filter(
            $lines,
            static fn (string $l): bool => preg_match('/^use [A-Z]/', $l) !== 1 && !str_starts_with($l, '<?php'),
        ));
        $client = $clientByDocument[$document] ?? 'EppClient';

        $php = "<?php\n\ndeclare(strict_types=1);\n\n// {$document}:{$line}\n";
        $php .= sprintf("namespace Eppresso\\DocSnippets\\S%03d;\n\n", $count);
        $php .= implode("\n", array_unique($uses)) . "\n\n";
        // A snippet that declares a function (with or without a docblock) stays at file level;
        // the others are wrapped.
        $php .= preg_match('#^\s*(/\*\*.*?\*/\s*)?function #s', $code) === 1
            ? $code
            : "function snippet(\\Eppresso\\Client\\{$client} \$client): void\n{\n{$code}}\n";

        file_put_contents(sprintf('%s/%03d.php', $output, $count), $php);
    }
}

echo "{$count} snippets extracted to {$output}\n";

<?php
/**
 * Parse every PHP file under a directory with the tokenizer in parse mode.
 * This is the same check as `php -l`, but it runs in one process.
 *
 * Usage: php tools/syntaxcheck.php <root>
 */
$root = $argv[1] ?? 'src/Dolphin-v.7.4.2';
$root = rtrim($root, '/\\');

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$total = 0;
$bad = 0;
$results = [];

foreach ($it as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $total++;
    $path = $file->getPathname();
    try {
        token_get_all(file_get_contents($path), TOKEN_PARSE);
    } catch (ParseError $e) {
        $bad++;
        $results[] = sprintf(
            '%s:%d: %s',
            str_replace('\\', '/', substr($path, strlen($root) + 1)),
            $e->getLine(),
            $e->getMessage()
        );
    }
}

sort($results);
file_put_contents(__DIR__ . '/syntax-report.txt', implode("\n", $results) . "\n");
echo "checked=$total broken=$bad\n";
foreach ($results as $r) {
    echo $r, "\n";
}

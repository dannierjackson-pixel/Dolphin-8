<?php
/**
 * Finds Class::method() calls where method() is not static.
 * PHP 8 throws a fatal Error for these; PHP 7 only raised a deprecation.
 *
 * Usage: php tools/staticcheck.php <root>
 */
$root = rtrim($argv[1] ?? 'src/Dolphin-v.7.4.2', '/\\');

$classes = [];      // lower class => ['name'=>, 'parent'=>, 'methods'=>[lower=>['static'=>bool,'vis'=>,'file'=>,'line'=>]]]

function tok(string $file): array
{
    $out = [];
    $line = 1;
    foreach (token_get_all(file_get_contents($file)) as $t) {
        if (is_array($t)) {
            $out[] = ['id' => $t[0], 'text' => $t[1], 'line' => $t[2]];
            $line = $t[2] + substr_count($t[1], "\n");
        } else {
            $out[] = ['id' => null, 'text' => $t, 'line' => $line];
        }
    }
    return $out;
}

$currentClass = null;

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

$files = [];
foreach ($it as $f) {
    if ($f->isFile() && strtolower($f->getExtension()) === 'php') {
        $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
        $files[$rel] = tok($f->getPathname());
    }
}

// Pass 1: class and method declarations.
foreach ($files as $rel => $tokens) {
    $n = count($tokens);
    for ($i = 0; $i < $n; $i++) {
        if ($tokens[$i]['id'] !== T_CLASS) {
            continue;
        }
        if (($tokens[$i - 1]['id'] ?? null) === T_DOUBLE_COLON) {
            continue;
        }
        $j = $i + 1;
        while ($j < $n && in_array($tokens[$j]['id'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $j++;
        }
        if ($tokens[$j]['id'] !== T_STRING) {
            continue;
        }
        $name = $tokens[$j]['text'];
        $parent = null;
        for (; $j < $n && $tokens[$j]['text'] !== '{'; $j++) {
            if ($tokens[$j]['id'] === T_EXTENDS) {
                $k = $j + 1;
                while ($k < $n && $tokens[$k]['id'] === T_WHITESPACE) {
                    $k++;
                }
                $parent = $tokens[$k]['text'];
                break;
            }
        }
        if ($j >= $n) {
            continue;
        }
        $depth = 0;
        $methods = [];
        for ($k = $j; $k < $n; $k++) {
            $txt = $tokens[$k]['text'];
            if ($txt === '{') {
                $depth++;
                continue;
            }
            if ($txt === '}') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
                continue;
            }
            if ($tokens[$k]['id'] !== T_FUNCTION || $depth !== 1) {
                continue;
            }
            // modifiers
            $mods = [];
            for ($b = $k - 1; $b > 0; $b--) {
                $bt = $tokens[$b]['text'];
                if ($bt === ';' || $bt === '{' || $bt === '}' || $bt === ']') {
                    break;
                }
                if ($tokens[$b]['id'] === T_WHITESPACE || $tokens[$b]['id'] === T_COMMENT) {
                    continue;
                }
                $mods[] = strtolower($bt);
            }
            $mname = $tokens[$k + 1]['text'] ?? '';
            $p = $k + 1;
            while ($p < $n && $tokens[$p]['id'] === T_WHITESPACE) {
                $p++;
            }
            if (($tokens[$p]['text'] ?? '') === '&') {
                $p++;
                while ($p < $n && $tokens[$p]['id'] === T_WHITESPACE) {
                    $p++;
                }
            }
            $mname = $tokens[$p]['text'] ?? '';
            if ($mname === '') {
                continue;
            }
            $methods[strtolower($mname)] = [
                'static' => in_array('static', $mods, true),
                'line' => $tokens[$k]['line'],
            ];
        }
        $classes[strtolower($name)] = ['name' => $name, 'parent' => $parent, 'methods' => $methods, 'file' => $rel];
    }
}

function isStaticMethod(array $classes, string $class, string $method): ?bool
{
    $seen = [];
    while (isset($classes[strtolower($class)])) {
        $lc = strtolower($class);
        if (isset($seen[$lc])) {
            return null;
        }
        $seen[$lc] = true;
        $c = $classes[$lc];
        if (isset($c['methods'][strtolower($method)])) {
            return $c['methods'][strtolower($method)]['static'];
        }
        if ($c['parent'] === null) {
            return null;
        }
        $class = $c['parent'];
    }
    return null;
}

// Pass 2: find Class::method( calls.
$problems = [];
foreach ($files as $rel => $tokens) {
    $n = count($tokens);
    for ($i = 0; $i < $n - 3; $i++) {
        if ($tokens[$i]['id'] !== T_STRING || $tokens[$i + 1]['id'] !== T_DOUBLE_COLON) {
            continue;
        }
        $class = $tokens[$i]['text'];
        if (!isset($classes[strtolower($class)])) {
            continue;
        }
        $j = $i + 2;
        $method = $tokens[$j]['text'] ?? '';
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $method)) {
            continue;
        }
        $j++;
        while ($j < $n && ($tokens[$j]['id'] === T_WHITESPACE || $tokens[$j]['id'] === T_COMMENT)) {
            $j++;
        }
        if (($tokens[$j]['text'] ?? '') !== '(') {
            continue;
        }
        $static = isStaticMethod($classes, $class, $method);
        if ($static === false) {
            $problems[] = sprintf(
                '%s:%d  %s::%s() but %s::%s() is not static',
                $rel,
                $tokens[$i]['line'],
                $class,
                $method,
                $class,
                $method
            );
        }
    }
}

$problems = array_values(array_unique($problems));
sort($problems);
file_put_contents(__DIR__ . '/static-report.txt', implode("\n", $problems) . "\n");
echo 'found=' . count($problems) . "\n";
foreach ($problems as $p) {
    echo $p, "\n";
}

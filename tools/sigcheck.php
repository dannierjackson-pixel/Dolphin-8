<?php
/**
 * Finds inherited methods whose signature became incompatible with the parent.
 *
 * PHP 8 turns "Declaration of X::m() must be compatible with Y::m()" from a
 * warning into a fatal error, so every one of these stops the page.
 *
 * Usage: php tools/sigcheck.php <root>
 */
$root = rtrim($argv[1] ?? 'src/Dolphin-v.7.4.2', '/\\');

$classes = [];   // lower name => ['name','parent','file','methods'=>[lower=>info]]
$methods = [];   // lower class => [lower method => info]

function tokensOf(string $file): array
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

function sigOf(array $tokens, int $i, int $end): array
{
    // $i points at T_FUNCTION. Read name and parameter list.
    $j = $i + 1;
    while ($j < $end && in_array($tokens[$j]['id'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
        $j++;
    }
    if (($tokens[$j]['text'] ?? '') === '&') {
        $j++;
    }
    $name = $tokens[$j]['text'] ?? '';
    $j++;
    while ($j < $end && $tokens[$j]['text'] !== '(') {
        $j++;
    }
    $depth = 0;
    $params = [];
    $current = '';
    for (; $j < $end; $j++) {
        $txt = $tokens[$j]['text'];
        $id = $tokens[$j]['id'];
        if ($id === T_WHITESPACE || $id === T_COMMENT || $id === T_DOC_COMMENT) {
            $current .= ' ';
            continue;
        }
        if ($txt === '(' || $txt === '[' || $txt === '{') {
            $depth++;
            if ($depth === 1) {
                continue;
            }
        } elseif ($txt === ')' || $txt === ']' || $txt === '}') {
            $depth--;
            if ($depth === 0) {
                if (trim($current) !== '') {
                    $params[] = trim(preg_replace('/\s+/', ' ', $current));
                }
                break;
            }
        } elseif ($txt === ',' && $depth === 1) {
            $params[] = trim(preg_replace('/\s+/', ' ', $current));
            $current = '';
            continue;
        }
        $current .= $txt;
    }

    $required = 0;
    $byref = false;
    $types = [];
    foreach ($params as $k => $p) {
        if ($p === '') {
            continue;
        }
        $isVariadic = str_contains($p, '...');
        $hasDefault = preg_match('/^[^(=]*=[^=]/', $p) === 1;
        if ($isVariadic || $hasDefault) {
            continue;
        }
        $required++;
    }
    return [
        'name' => $name,
        'required' => $required,
        'total' => count($params),
        'params' => $params,
        'line' => $tokens[$i]['line'],
    ];
}

$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($it as $file) {
    if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
        continue;
    }
    $path = $file->getPathname();
    $tokens = tokensOf($path);
    $n = count($tokens);

    for ($i = 0; $i < $n; $i++) {
        $id = $tokens[$i]['id'];
        if ($id !== T_CLASS && $id !== T_INTERFACE && $id !== T_TRAIT) {
            continue;
        }
        // Skip "::class" and anonymous classes.
        if (($tokens[$i - 1]['id'] ?? null) === T_DOUBLE_COLON) {
            continue;
        }
        $j = $i + 1;
        while ($j < $n && in_array($tokens[$j]['id'], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
            $j++;
        }
        $className = $tokens[$j]['id'] === T_STRING ? $tokens[$j]['text'] : '';
        if ($className === '') {
            continue; // anonymous class
        }
        $parent = null;
        for (; $j < $n && $tokens[$j]['text'] !== '{'; $j++) {
            if ($tokens[$j]['id'] === T_EXTENDS) {
                $k = $j + 1;
                while ($k < $n && in_array($tokens[$k]['id'], [T_WHITESPACE, T_COMMENT], true)) {
                    $k++;
                }
                $parent = $tokens[$k]['text'];
                break;
            }
        }
        if ($j >= $n) {
            continue;
        }
        // Walk the class body.
        $depth = 0;
        $methodList = [];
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
            $sig = sigOf($tokens, $k, $n);
            if ($sig['name'] === '') {
                continue;
            }
            // Modifiers and visibility: look back to the previous ; or { or }.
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
            $vis = 'public';
            foreach (['private', 'protected', 'public'] as $v) {
                if (in_array($v, $mods, true)) {
                    $vis = $v;
                    break;
                }
            }
            $sig['static'] = in_array('static', $mods, true);
            $sig['vis'] = $vis;
            $sig['byref'] = false;
            $sig['file'] = str_replace('\\', '/', substr($path, strlen($root) + 1));
            $methodList[strtolower($sig['name'])] = $sig;
        }
        $classes[strtolower($className)] = [
            'name' => $className,
            'parent' => $parent,
            'file' => str_replace('\\', '/', substr($path, strlen($root) + 1)),
            'methods' => $methodList,
        ];
    }
}

$visRank = ['public' => 3, 'protected' => 2, 'private' => 1];
$problems = [];

foreach ($classes as $lc => $c) {
    $p = $c['parent'];
    $seen = [];
    foreach ($c['methods'] as $lm => $m) {
        // PHP does not check constructor or destructor signatures.
        if ($lm === '__construct' || $lm === '__destruct') {
            continue;
        }
        $p = $c['parent'];
        $seen = [];
        while ($p !== null) {
            $lp = strtolower($p);
            if (isset($seen[$lp]) || !isset($classes[$lp])) {
                break;
            }
            $seen[$lp] = true;
            $pc = $classes[$lp];
            if (!isset($pc['methods'][$lm])) {
                $p = $pc['parent'];
                continue;
            }
            $pm = $pc['methods'][$lm];
            // Private parent methods are not part of the inherited contract.
            if ($pm['vis'] === 'private') {
                break;
            }
            $why = [];
            if ($m['total'] < $pm['total']) {
                $why[] = "takes {$m['total']} params, parent takes {$pm['total']}";
            }
            if ($m['required'] > $pm['required']) {
                $why[] = "requires {$m['required']} params, parent requires {$pm['required']}";
            }
            if ($m['static'] !== $pm['static']) {
                $why[] = 'static mismatch';
            }
            if ($visRank[$m['vis']] < $visRank[$pm['vis']]) {
                $why[] = "visibility {$m['vis']} is narrower than {$pm['vis']}";
            }
            if ($why) {
                $problems[] = sprintf(
                    '%s:%d  %s::%s() vs %s::%s()  -- %s',
                    $m['file'],
                    $m['line'],
                    $c['name'],
                    $m['name'],
                    $pc['name'],
                    $pm['name'],
                    implode('; ', $why)
                );
            }
            break; // nearest ancestor wins
        }
    }
}

sort($problems);
file_put_contents(__DIR__ . '/sig-report.txt', implode("\n", $problems) . "\n");
echo 'classes=' . count($classes) . ' problems=' . count($problems) . "\n";
foreach ($problems as $p) {
    echo $p, "\n";
}

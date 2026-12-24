<?php
/**
 * Counts functions and language constructs that PHP 8 removed or made fatal.
 *
 * Usage: php tools/removed.php <root>
 */
$root = rtrim($argv[1] ?? 'src/Dolphin-v.7.4.2', '/\\');

$patterns = [
    'each()'                          => '/\beach\s*\(/',
    'create_function()'               => '/\bcreate_function\s*\(/',
    'ereg()/eregi()/ereg_replace()'   => '/\bereg(i|_replace)?\s*\(/',
    'split()/spliti()'                => '/(?<![a-z_>])spliti?\s*\(/i',
    'mysql_*()'                       => '/\bmysql_[a-z_]+\s*\(/',
    'mcrypt_*()'                      => '/\bmcrypt_[a-z_]+\s*\(/',
    'get_magic_quotes_gpc()'          => '/\bget_magic_quotes_gpc\s*\(/',
    'get_magic_quotes_runtime()'      => '/\bget_magic_quotes_runtime\s*\(/',
    'set_magic_quotes_runtime()'      => '/\bset_magic_quotes_runtime\s*\(/',
    'dl()'                            => '/(?<![a-z_>$])dl\s*\(/',
    'money_format()'                  => '/\bmoney_format\s*\(/',
    '$HTTP_RAW_POST_DATA'             => '/\$HTTP_RAW_POST_DATA/',
    '$HTTP_*_VARS'                    => '/\$HTTP_(POST|GET|SERVER|COOKIE|ENV|SESSION)_VARS/',
    'define() with case-insensitive'  => '/\bdefine\s*\([^;]*,\s*true\s*\)/',
    'assert() with a string'          => '/\bassert\s*\(\s*[\'"]/',
    'parse_str() with one argument'   => '/\bparse_str\s*\([^,()]*\)\s*;/',
    'fgetss()'                        => '/\bfgetss\s*\(/',
    'convert_cyr_string()'            => '/\bconvert_cyr_string\s*\(/',
    'hebrevc()'                       => '/\bhebrevc\s*\(/',
    'image2wbmp()'                    => '/\bimage2wbmp\s*\(/',
    'restore_include_path()'          => '/\brestore_include_path\s*\(/',
    'ldap_sort()'                     => '/\bldap_sort\s*\(/',
    'mbereg()/mbsplit()'              => '/\b(mbereg[a-z_]*|mbsplit|mbregex_encoding)\s*\(/',
    'call_user_method*()'             => '/\bcall_user_method(_array)?\s*\(/',
    'set_socket_blocking()'           => '/\bset_socket_blocking\s*\(/',
    'php_check_syntax()'              => '/\bphp_check_syntax\s*\(/',
    'define_syslog_variables()'       => '/\bdefine_syslog_variables\s*\(/',
    'sql_regcase()'                   => '/\bsql_regcase\s*\(/',
    'utf8_encode()/utf8_decode()'     => '/\butf8_(en|de)code\s*\(/',
    'libxml_disable_entity_loader()'  => '/\blibxml_disable_entity_loader\s*\(/',
    'strftime()'                      => '/(?<![a-z_>])strftime\s*\(/',
];

$hits = [];
$it = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);
foreach ($it as $f) {
    if (!$f->isFile() || strtolower($f->getExtension()) !== 'php') {
        continue;
    }
    $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
    $src = file_get_contents($f->getPathname());
    foreach ($patterns as $name => $re) {
        if (preg_match_all($re, $src, $m)) {
            foreach ($m[0] as $one) {
                $hits[$name][] = $rel;
            }
        }
    }
}

ksort($hits);
foreach ($hits as $name => $files) {
    $files = array_values(array_unique($files));
    printf("%-32s %4d hit(s) in %3d file(s)\n", $name, count($hits[$name]), count($files));
    foreach (array_slice($files, 0, 8) as $f) {
        echo "    $f\n";
    }
}
if (!$hits) {
    echo "nothing found\n";
}

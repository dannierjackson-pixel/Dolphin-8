<?php
// Dolphin 8 Firewall stable loader for the .user.ini auto_prepend_file setting.
// This file is shipped with Dolphin 8 and contains no host-specific paths.
// It loads the runtime guard only when the guard and firewall engine exist.
if (isset($_SERVER['SCRIPT_FILENAME']) && realpath((string) $_SERVER['SCRIPT_FILENAME']) === __FILE__) {
    http_response_code(404);
    exit;
}

$dolphin8_project = '';
if (is_file(__DIR__ . '/firewall/firewall.php')) {
    $dolphin8_project = __DIR__;
} elseif (is_file(__DIR__ . '/firewall.php')) {
    $dolphin8_project = dirname(__DIR__);
}
if ($dolphin8_project === '' || !is_file($dolphin8_project . '/firewall/firewall.php')) {
    return;
}

$dolphin8_project = str_replace('\\', '/', $dolphin8_project);
$dolphin8_roots = [];
if (!empty($_SERVER['DOCUMENT_ROOT'])) {
    $dolphin8_roots[] = rtrim(str_replace('\\', '/', (string) $_SERVER['DOCUMENT_ROOT']), '/');
}
$dolphin8_roots[] = $dolphin8_project;
$dolphin8_roots[] = dirname($dolphin8_project);

foreach (array_unique($dolphin8_roots) as $dolphin8_root) {
    $dolphin8_guard = $dolphin8_root . '/.dolphin8-firewall-loader.php';
    if (is_file($dolphin8_guard)) {
        require $dolphin8_guard;
        return;
    }
}
return;

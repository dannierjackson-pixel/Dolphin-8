<?php
/**
 * Dolphin 8 - Path honeypot trap entry point
 * Common probe paths are routed here by the root .htaccess file.
 */
declare(strict_types=1);

require_once __DIR__ . '/inc/path_honeypot.php';

PathHoneypot::handle();

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo "Not Found\n";

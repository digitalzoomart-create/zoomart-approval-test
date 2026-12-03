<?php
// Dev-only: emulates Apache .htaccess rules for `php -S`.
$root = '/home/claude/zooflow-php/public_html';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/app(/|$)#', $path) || preg_match('/\.(md|json|lock|log|sql|ini|txt)$/', $path)) { http_response_code(403); echo 'Forbidden'; return true; }
if ($path !== '/' && is_file($root . $path)) {
    if (substr($path, -4) === '.php') { chdir($root); $_SERVER['SCRIPT_NAME'] = $path; require $root . $path; return true; }
    return false;
}
chdir($root);
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $root . '/index.php';

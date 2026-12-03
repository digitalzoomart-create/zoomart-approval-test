<?php
/**
 * ZooFlow bootstrap: config, database, session, security helpers.
 * Works on PHP 7.2+ and MySQL 5.6+/MariaDB 10+.
 */

define('APP_DIR', __DIR__);
define('ROOT_DIR', dirname(__DIR__));
define('STORAGE_DIR', APP_DIR . '/storage');

require APP_DIR . '/lib/constants.php';

if (!defined('ZF_INSTALLER')) {
    if (!is_file(APP_DIR . '/config.php')) {
        header('Location: install.php');
        exit;
    }
    $GLOBALS['CONFIG'] = require APP_DIR . '/config.php';
}

function cfg($key, $default = null) {
    return isset($GLOBALS['CONFIG'][$key]) ? $GLOBALS['CONFIG'][$key] : $default;
}

date_default_timezone_set(cfg('timezone', 'Asia/Tbilisi'));
mb_internal_encoding('UTF-8');

if (cfg('debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
}
ini_set('log_errors', '1');
if (is_dir(STORAGE_DIR . '/logs') && is_writable(STORAGE_DIR . '/logs')) {
    ini_set('error_log', STORAGE_DIR . '/logs/php-errors.log');
}

foreach (glob(APP_DIR . '/lib/*.php') as $f) {
    require_once $f;
}

// ---- Database --------------------------------------------------------------
function db() {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . cfg('db_host', 'localhost') . ';dbname=' . cfg('db_name') . ';charset=utf8mb4';
        if (cfg('db_port')) {
            $dsn .= ';port=' . (int) cfg('db_port');
        }
        $pdo = new PDO($dsn, cfg('db_user'), cfg('db_pass'), array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ));
        $pdo->exec("SET time_zone = '" . date('P') . "'");
    }
    return $pdo;
}
function q($sql, $params = array()) {
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}
function q_all($sql, $params = array()) { return q($sql, $params)->fetchAll(); }
function q_one($sql, $params = array()) {
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}
function q_val($sql, $params = array()) {
    $r = q($sql, $params)->fetchColumn();
    return $r === false ? null : $r;
}
function now() { return date('Y-m-d H:i:s'); }

// ---- Output helpers ------------------------------------------------------------
function e($v) { return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); }

function base_path() {
    static $base = null;
    if ($base === null) {
        $dir = str_replace('\\', '/', dirname(isset($_SERVER['SCRIPT_NAME']) ? $_SERVER['SCRIPT_NAME'] : '/index.php'));
        $base = ($dir === '/' || $dir === '.') ? '' : rtrim($dir, '/');
    }
    return $base;
}
/** Build an in-app link. $path like '/requests/5/'. */
function url($path = '/', $query = array()) {
    $path = '/' . ltrim($path, '/');
    $u = cfg('pretty_urls', true) ? base_path() . $path : base_path() . '/index.php' . $path;
    if ($query) {
        $u .= '?' . http_build_query($query);
    }
    return $u;
}
function asset($path) { return base_path() . '/static/' . ltrim($path, '/'); }
function absolute_url($path) {
    $site = rtrim((string) cfg('site_url', ''), '/');
    $p = '/' . ltrim($path, '/');
    return $site . (cfg('pretty_urls', true) ? $p : '/index.php' . $p);
}
function redirect($path, $query = array()) {
    header('Location: ' . url($path, $query));
    exit;
}

function money($v) {
    if ($v === null || $v === '') {
        return '—';
    }
    return number_format((float) $v, 2, '.', ' ');
}
function money0($v) { return number_format((float) $v, 0, '.', ' '); }
function fmt_dt($v) { return $v ? date('d.m.Y H:i', strtotime($v)) : ''; }
function fmt_date($v) { return $v ? date('d.m.Y', strtotime($v)) : ''; }
function initials($first, $last, $username) {
    if ($first) {
        return mb_strtoupper(mb_substr($first, 0, 1) . mb_substr((string) $last, 0, 1));
    }
    return mb_strtoupper(mb_substr($username, 0, 2));
}
function truncate($s, $n) { return mb_strlen($s) > $n ? mb_substr($s, 0, $n - 1) . '…' : $s; }

/** Render a view inside the layout. */
function render($view, $vars = array(), $layout = 'layout') {
    extract($vars);
    ob_start();
    require APP_DIR . '/views/' . $view . '.php';
    $content = ob_get_clean();
    if ($layout) {
        require APP_DIR . '/views/' . $layout . '.php';
    } else {
        echo $content;
    }
    exit;
}

function not_found() {
    http_response_code(404);
    render('error', array('title' => 'გვერდი ვერ მოიძებნა', 'code' => 404,
        'message' => 'ასეთი გვერდი არ არსებობს, ან მისი ნახვის უფლება არ გაქვთ.'));
}

// ---- Session, flash messages, CSRF ---------------------------------------------
function start_session() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);
    $path = base_path() === '' ? '/' : base_path() . '/';
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params(array('lifetime' => 0, 'path' => $path, 'secure' => $secure, 'httponly' => true, 'samesite' => 'Lax'));
    } else {
        session_set_cookie_params(0, $path . '; samesite=Lax', null, $secure, true);
    }
    session_name('zooflow_sid');
    if (is_dir(STORAGE_DIR . '/sessions') && is_writable(STORAGE_DIR . '/sessions')) {
        session_save_path(STORAGE_DIR . '/sessions');
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.gc_maxlifetime', (string) (60 * 60 * 12));
    session_start();
}

function flash($type, $msg) { $_SESSION['_flash'][] = array('type' => $type, 'msg' => $msg); }
function take_flashes() {
    $f = isset($_SESSION['_flash']) ? $_SESSION['_flash'] : array();
    unset($_SESSION['_flash']);
    return $f;
}

function csrf_token() {
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}
function csrf_field() { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf() {
    $t = isset($_POST['_csrf']) ? $_POST['_csrf'] : '';
    if (!is_string($t) || !hash_equals(csrf_token(), $t)) {
        http_response_code(400);
        render('error', array('title' => 'სესია ამოიწურა', 'code' => 400,
            'message' => 'გვერდი ძალიან დიდხანს იყო ღია ან ფორმა არასწორად გაიგზავნა. განაახლეთ გვერდი და სცადეთ თავიდან.'));
    }
}

function post($key, $default = '') {
    return isset($_POST[$key]) && is_string($_POST[$key]) ? trim($_POST[$key]) : $default;
}
function get($key, $default = '') {
    return isset($_GET[$key]) && is_string($_GET[$key]) ? trim($_GET[$key]) : $default;
}
function is_post() { return isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST'; }

function app_log($file, $line) {
    $dir = STORAGE_DIR . '/logs';
    if (is_dir($dir) && is_writable($dir)) {
        @file_put_contents($dir . '/' . $file, '[' . now() . '] ' . $line . "\n", FILE_APPEND);
    }
}

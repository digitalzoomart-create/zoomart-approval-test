<?php
/**
 * Authentication, password hashing (incl. passwords carried over from the
 * old Django system) and role helpers.
 */

function current_user() {
    static $cache = false;
    if ($cache !== false) {
        return $cache;
    }
    $cache = null;
    if (!empty($_SESSION['uid'])) {
        $u = q_one('SELECT * FROM users WHERE id = ? AND is_active = 1', array((int) $_SESSION['uid']));
        if ($u) {
            $cache = $u;
        } else {
            unset($_SESSION['uid']);
        }
    }
    return $cache;
}
function require_login() {
    $u = current_user();
    if (!$u) {
        $next = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        redirect('/login/', array('next' => $next));
    }
    // Force a password change (temporary password set by an administrator).
    if (!empty($u['must_change_password']) && route_name() !== 'password_change' && route_name() !== 'logout') {
        flash('info', 'გთხოვთ, დააყენოთ ახალი, მხოლოდ თქვენთვის ცნობილი პაროლი.');
        redirect('/account/password/');
    }
    return $u;
}
function require_admin() {
    $u = require_login();
    if (!is_admin($u)) {
        not_found();
    }
    return $u;
}

// ---- Roles -----------------------------------------------------------------------
function has_role($u, $role) { return $u && $u['role'] === $role; }
function is_admin($u)       { return $u && ($u['role'] === ROLE_ADMIN || !empty($u['is_superuser'])); }
function is_manager($u)     { return has_role($u, ROLE_MANAGER); }
function is_finance($u)     { return has_role($u, ROLE_FINANCE); }
function is_senior($u)      { return has_role($u, ROLE_SENIOR); }
function is_procurement($u) { return has_role($u, ROLE_PROCUREMENT); }
function is_company_wide($u) { return is_admin($u) || is_senior($u) || is_finance($u) || is_procurement($u); }

function full_name($u) {
    if (!$u) {
        return '—';
    }
    $n = trim($u['first_name'] . ' ' . $u['last_name']);
    return $n !== '' ? $n : $u['username'];
}
function user_by_id($id) {
    static $cache = array();
    if (!$id) {
        return null;
    }
    if (!array_key_exists($id, $cache)) {
        $cache[$id] = q_one('SELECT * FROM users WHERE id = ?', array((int) $id));
    }
    return $cache[$id];
}
function name_of($userId) { return $userId ? full_name(user_by_id($userId)) : '—'; }

// ---- Passwords -------------------------------------------------------------------
function hash_password($plain) { return password_hash($plain, PASSWORD_DEFAULT); }

/**
 * Verifies a password against our own hashes and against the format used by
 * the old Django system (pbkdf2_sha256$iterations$salt$hash), so people keep
 * their existing passwords after the move. Returns true/false.
 */
function verify_password($plain, $stored) {
    if (!is_string($stored) || $stored === '') {
        return false;
    }
    if (strpos($stored, 'pbkdf2_sha256$') === 0) {
        $parts = explode('$', $stored, 4);
        if (count($parts) !== 4) {
            return false;
        }
        $iterations = (int) $parts[1];
        if ($iterations < 1 || $iterations > 5000000) {
            return false;
        }
        $calc = base64_encode(hash_pbkdf2('sha256', $plain, $parts[2], $iterations, 32, true));
        return hash_equals($parts[3], $calc);
    }
    if (strpos($stored, 'pbkdf2_sha1$') === 0) {
        $parts = explode('$', $stored, 4);
        if (count($parts) !== 4) {
            return false;
        }
        $calc = base64_encode(hash_pbkdf2('sha1', $plain, $parts[2], (int) $parts[1], 20, true));
        return hash_equals($parts[3], $calc);
    }
    if ($stored[0] === '!') {
        return false; // unusable password
    }
    return password_verify($plain, $stored);
}
function password_needs_upgrade($stored) {
    return strpos($stored, 'pbkdf2_') === 0 || password_needs_rehash($stored, PASSWORD_DEFAULT);
}
function generate_temp_password() {
    $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 10; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

// ---- Login throttling ------------------------------------------------------------
function client_ip() { return isset($_SERVER['REMOTE_ADDR']) ? substr($_SERVER['REMOTE_ADDR'], 0, 45) : ''; }

function login_blocked($username) {
    $since = date('Y-m-d H:i:s', time() - 15 * 60);
    $byUser = (int) q_val('SELECT COUNT(*) FROM login_attempts WHERE username = ? AND attempted_at > ?', array($username, $since));
    $byIp = (int) q_val('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?', array(client_ip(), $since));
    return $byUser >= 8 || $byIp >= 25;
}
function record_failed_login($username) {
    q('INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, ?)', array(mb_substr($username, 0, 150), client_ip(), now()));
    if (random_int(1, 50) === 1) {
        q('DELETE FROM login_attempts WHERE attempted_at < ?', array(date('Y-m-d H:i:s', time() - 86400)));
    }
}

/** Returns the user array on success, or an error string. */
function attempt_login($username, $password) {
    if ($username === '' || $password === '') {
        return 'არასწორი მომხმარებელი ან პაროლი.';
    }
    if (login_blocked($username)) {
        return 'ძალიან ბევრი წარუმატებელი მცდელობა. სცადეთ 15 წუთში.';
    }
    $u = q_one('SELECT * FROM users WHERE username = ?', array($username));
    if (!$u || !verify_password($password, $u['password']) || !(int) $u['is_active']) {
        record_failed_login($username);
        return 'არასწორი მომხმარებელი ან პაროლი.';
    }
    if (password_needs_upgrade($u['password'])) {
        q('UPDATE users SET password = ? WHERE id = ?', array(hash_password($password), $u['id']));
    }
    q('DELETE FROM login_attempts WHERE username = ?', array($username));
    q('UPDATE users SET last_login = ? WHERE id = ?', array(now(), $u['id']));
    session_regenerate_id(true);
    $_SESSION['uid'] = (int) $u['id'];
    unset($_SESSION['_csrf']);
    return $u;
}

function logout_user() {
    $_SESSION = array();
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

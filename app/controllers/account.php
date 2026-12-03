<?php
/** Login, logout, own password. */

function safe_next($next) {
    // Only same-site relative paths, never another host.
    if (!is_string($next) || $next === '' || $next[0] !== '/' || strpos($next, '//') === 0 || strpos($next, '/\\') === 0) {
        return null;
    }
    return $next;
}

function page_login() {
    if (current_user()) {
        redirect('/');
    }
    $error = null;
    $username = '';
    if (is_post()) {
        $username = post('username');
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        $res = attempt_login($username, $password);
        if (is_array($res)) {
            $next = safe_next(post('next'));
            if (!empty($res['must_change_password'])) {
                redirect('/account/password/');
            }
            if ($next) {
                header('Location: ' . $next);
                exit;
            }
            redirect('/');
        }
        $error = $res;
    }
    render('login', array('error' => $error, 'username' => $username, 'next' => safe_next(get('next', post('next')))), null);
}

function page_logout() {
    logout_user();
    redirect('/login/');
}

function page_password_change() {
    $u = require_login();
    $errors = array();
    $forced = !empty($u['must_change_password']);
    if (is_post()) {
        $current = isset($_POST['current_password']) ? (string) $_POST['current_password'] : '';
        $new = isset($_POST['new_password']) ? (string) $_POST['new_password'] : '';
        $confirm = isset($_POST['confirm_password']) ? (string) $_POST['confirm_password'] : '';
        if (!verify_password($current, $u['password'])) {
            $errors['current_password'] = 'მიმდინარე პაროლი არასწორია.';
        }
        if (mb_strlen($new) < 8) {
            $errors['new_password'] = 'ახალი პაროლი უნდა შეიცავდეს მინიმუმ 8 სიმბოლოს.';
        } elseif ($new === $current) {
            $errors['new_password'] = 'ახალი პაროლი ძველისგან უნდა განსხვავდებოდეს.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'პაროლები არ ემთხვევა.';
        }
        if (!$errors) {
            q('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?', array(hash_password($new), $u['id']));
            session_regenerate_id(true);
            flash('success', 'პაროლი შეიცვალა.');
            redirect('/');
        }
    }
    render('account/password', array('u' => $u, 'errors' => $errors, 'forced' => $forced));
}

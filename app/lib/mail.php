<?php
/**
 * Email notifications. A failing email is logged and never blocks the
 * action that triggered it.
 */

function send_email($to, $subject, $body) {
    $to = array_values(array_unique(array_filter((array) $to, function ($a) {
        return is_string($a) && filter_var($a, FILTER_VALIDATE_EMAIL);
    })));
    if (!$to || !cfg('mail_enabled', true)) {
        return false;
    }
    $from = cfg('mail_from', cfg('smtp_user', ''));
    $fromName = cfg('mail_from_name', 'ZooFlow');
    try {
        if (cfg('smtp_host')) {
            smtp_send($to, $subject, $body, $from, $fromName);
        } else {
            $headers = 'From: ' . encode_header($fromName) . " <$from>\r\n"
                . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n";
            foreach ($to as $addr) {
                if (!mail($addr, encode_header($subject), chunk_split(base64_encode($body)), $headers, '-f' . $from)) {
                    throw new Exception('mail() returned false');
                }
            }
        }
        app_log('mail.log', 'sent "' . $subject . '" to ' . implode(', ', $to));
        return true;
    } catch (Exception $ex) {
        app_log('mail.log', 'FAILED "' . $subject . '" to ' . implode(', ', $to) . ': ' . $ex->getMessage());
        return false;
    }
}

function encode_header($s) { return '=?UTF-8?B?' . base64_encode($s) . '?='; }

/** Minimal SMTP client: SSL (465) or STARTTLS (587), AUTH LOGIN. */
function smtp_send($to, $subject, $body, $from, $fromName) {
    $host = cfg('smtp_host');
    $port = (int) cfg('smtp_port', 587);
    $enc = cfg('smtp_encryption', 'tls'); // tls | ssl | none
    $verify = (bool) cfg('smtp_verify_peer', true);
    $ctx = stream_context_create(array('ssl' => array(
        'verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify,
    )));
    $remote = ($enc === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
    if (!$fp) {
        throw new Exception("connect $remote failed: $errstr");
    }
    stream_set_timeout($fp, 20);
    $read = function () use ($fp) {
        $data = '';
        while (($line = fgets($fp, 515)) !== false) {
            $data .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $cmd = function ($line, $expect) use ($fp, $read) {
        if ($line !== null) {
            fwrite($fp, $line . "\r\n");
        }
        $resp = $read();
        if ((int) substr($resp, 0, 3) !== $expect) {
            throw new Exception('SMTP: expected ' . $expect . ', got: ' . trim($resp));
        }
        return $resp;
    };
    $hostname = parse_url((string) cfg('site_url', 'http://localhost'), PHP_URL_HOST) ?: 'localhost';
    $cmd(null, 220);
    $cmd('EHLO ' . $hostname, 250);
    if ($enc === 'tls') {
        $cmd('STARTTLS', 220);
        $crypto = STREAM_CRYPTO_METHOD_TLS_CLIENT;
        if (defined('STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT')) {
            $crypto |= STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT;
        }
        if (!stream_socket_enable_crypto($fp, true, $crypto)) {
            throw new Exception('STARTTLS failed');
        }
        $cmd('EHLO ' . $hostname, 250);
    }
    if (cfg('smtp_user')) {
        $cmd('AUTH LOGIN', 334);
        $cmd(base64_encode(cfg('smtp_user')), 334);
        $cmd(base64_encode((string) cfg('smtp_pass')), 235);
    }
    $cmd('MAIL FROM:<' . $from . '>', 250);
    foreach ($to as $addr) {
        $cmd('RCPT TO:<' . $addr . '>', 250);
    }
    $cmd('DATA', 354);
    $msg = 'From: ' . encode_header($fromName) . ' <' . $from . ">\r\n"
        . 'To: ' . implode(', ', $to) . "\r\n"
        . 'Subject: ' . encode_header($subject) . "\r\n"
        . 'Date: ' . date('r') . "\r\n"
        . 'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . $hostname . ">\r\n"
        . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n"
        . chunk_split(base64_encode($body));
    $cmd($msg . "\r\n.", 250);
    fwrite($fp, "QUIT\r\n");
    fclose($fp);
}

function emails_of_role($role) {
    $rows = q_all("SELECT email FROM users WHERE role = ? AND is_active = 1 AND email <> ''", array($role));
    return array_map(function ($r) { return $r['email']; }, $rows);
}

function request_mail_body($intro, $r, $extra = '') {
    $dept = department_by_id($r['department_id']);
    return "გამარჯობა,\n\n" . $intro . "\n\n"
        . 'მომთხოვნელი: ' . name_of($r['requester_id']) . "\n"
        . 'დეპარტამენტი: ' . ($dept ? $dept['name'] : '—') . "\n"
        . 'თანხა: ' . money($r['estimated_cost']) . ' ' . $r['currency'] . "\n"
        . ($extra !== '' ? "\n" . $extra . "\n" : '')
        . "\nნახეთ აქ:\n" . absolute_url('/requests/' . $r['id'] . '/') . "\n\n"
        . "ეს არის ავტომატური შეტყობინება ZooFlow-დან — Zoomart-ის ხარჯებისა და მოთხოვნების სისტემა.\n";
}

/** Emails only the person/role whose turn it now is. */
function notify_step_activated($r, $step) {
    $to = array();
    if ($step['approver_role'] === STEP_DEPARTMENT_MANAGER && $step['assigned_to_id']) {
        $u = user_by_id($step['assigned_to_id']);
        $to = $u ? array($u['email']) : array();
    } elseif ($step['approver_role'] === STEP_PROCUREMENT_MANAGER) {
        $to = emails_of_role(ROLE_PROCUREMENT);
    } elseif ($step['approver_role'] === STEP_SENIOR_MANAGER) {
        $to = emails_of_role(ROLE_SENIOR);
    } elseif ($step['approver_role'] === STEP_FINANCE) {
        $to = emails_of_role(ROLE_FINANCE);
    }
    $requester = user_by_id($r['requester_id']);
    $to = array_diff($to, array($requester ? $requester['email'] : ''));
    send_email($to, 'მოთხოვნა ' . $r['request_number'] . ' ელოდება თქვენს დამტკიცებას — ZooFlow',
        request_mail_body('მოთხოვნა ' . $r['request_number'] . ' (' . $r['title'] . ') ახლა თქვენს დამტკიცებას ელოდება.', $r));
}

function notify_ready_for_finance($r) {
    send_email(emails_of_role(ROLE_FINANCE), 'მოთხოვნა ' . $r['request_number'] . ' დამტკიცებულია — შესყიდვა შესაძლებელია — ZooFlow',
        request_mail_body('მოთხოვნა ' . $r['request_number'] . ' (' . $r['title'] . ') სრულად დამტკიცდა და ახლა შესაძლებელია შესყიდვის პროცესის დაწყება.', $r));
}

function notify_requester($r, $kind, $comment = '', $actor = null) {
    $u = user_by_id($r['requester_id']);
    if (!$u || !$u['email']) {
        return;
    }
    $who = $actor ? full_name($actor) : '';
    if ($kind === 'more_info') {
        $subject = 'მოთხოვნა ' . $r['request_number'] . ' — საჭიროა დამატებითი ინფორმაცია — ZooFlow';
        $intro = $who . '-მ თქვენს მოთხოვნაზე ' . $r['request_number'] . ' (' . $r['title'] . ') დამატებითი ინფორმაცია მოითხოვა. გახსენით მოთხოვნა, დაამატეთ ინფორმაცია და ხელახლა გააგზავნეთ.';
        send_email($u['email'], $subject, request_mail_body($intro, $r, 'კომენტარი: ' . $comment));
    } elseif ($kind === 'rejected') {
        $subject = 'მოთხოვნა ' . $r['request_number'] . ' უარყოფილია — ZooFlow';
        $intro = 'თქვენი მოთხოვნა ' . $r['request_number'] . ' (' . $r['title'] . ') უარყო ' . $who . '-მ.';
        send_email($u['email'], $subject, request_mail_body($intro, $r, 'მიზეზი: ' . $comment));
    } elseif ($kind === 'approved') {
        $subject = 'მოთხოვნა ' . $r['request_number'] . ' დამტკიცებულია — ZooFlow';
        $intro = 'თქვენი მოთხოვნა ' . $r['request_number'] . ' (' . $r['title'] . ') სრულად დამტკიცდა. ფინანსები შესყიდვას იწყებს.';
        send_email($u['email'], $subject, request_mail_body($intro, $r));
    }
}

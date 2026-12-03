<?php
/**
 * Loads the JSON export produced by the old (Django/Render) ZooFlow into
 * this database, keeping every id, so links, numbers and history stay intact.
 */

function import_dt($v) {
    if ($v === null || $v === '') {
        return null;
    }
    try {
        $d = new DateTime($v);
        $d->setTimezone(new DateTimeZone(date_default_timezone_get()));
        return $d->format('Y-m-d H:i:s');
    } catch (Exception $ex) {
        return null;
    }
}
function import_date($v) {
    return ($v && preg_match('/^\d{4}-\d{2}-\d{2}/', $v)) ? substr($v, 0, 10) : null;
}
function import_role($user) {
    $groups = isset($user['groups']) ? (array) $user['groups'] : array();
    foreach (array(ROLE_ADMIN, ROLE_SENIOR, ROLE_PROCUREMENT, ROLE_FINANCE, ROLE_MANAGER, ROLE_EMPLOYEE) as $role) {
        if (in_array($role, $groups, true)) {
            return $role;
        }
    }
    return !empty($user['is_superuser']) ? ROLE_ADMIN : ROLE_EMPLOYEE;
}

function database_has_data() {
    return (int) q_val('SELECT COUNT(*) FROM users') > 0 || (int) q_val('SELECT COUNT(*) FROM requests') > 0;
}

function wipe_data() {
    foreach (array('payment_details', 'request_attachments', 'request_comments', 'request_approvals', 'requests', 'users', 'categories', 'departments', 'login_attempts') as $t) {
        q('DELETE FROM ' . $t);
    }
}

/** Returns a summary array. Throws on invalid input. */
function import_export_json($json, $uploadsDir) {
    $data = json_decode($json, true);
    if (!is_array($data) || !isset($data['format']) || $data['format'] !== 'zooflow-export') {
        throw new Exception('ეს ფაილი არ არის ZooFlow-ის ექსპორტი.');
    }
    $sum = array('departments' => 0, 'categories' => 0, 'users' => 0, 'requests' => 0, 'approvals' => 0,
                 'comments' => 0, 'attachments' => 0, 'files' => 0, 'payments' => 0);
    $pdo = db();
    $pdo->beginTransaction();
    try {
        foreach ($data['departments'] as $d) {
            q('INSERT INTO departments (id, name, manager_id, is_active, created_at) VALUES (?, ?, ?, ?, ?)',
              array((int) $d['id'], $d['name'], $d['manager_id'] ? (int) $d['manager_id'] : null, $d['is_active'] ? 1 : 0, import_dt($d['created_at']) ?: now()));
            $sum['departments']++;
        }
        foreach ($data['categories'] as $c) {
            q('INSERT INTO categories (id, name, description, is_active, sort_order) VALUES (?, ?, ?, ?, ?)',
              array((int) $c['id'], $c['name'], (string) $c['description'], $c['is_active'] ? 1 : 0, (int) $c['sort_order']));
            $sum['categories']++;
        }
        foreach ($data['users'] as $u) {
            $active = !empty($u['is_active']) && (!isset($u['is_active_employee']) || $u['is_active_employee']);
            q('INSERT INTO users (id, username, password, first_name, last_name, email, phone, role, department_id, is_active, is_superuser, must_change_password, last_login, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?)',
              array((int) $u['id'], $u['username'], (string) $u['password'], (string) $u['first_name'], (string) $u['last_name'], (string) $u['email'],
                    isset($u['phone']) ? (string) $u['phone'] : '', import_role($u), $u['department_id'] ? (int) $u['department_id'] : null,
                    $active ? 1 : 0, !empty($u['is_superuser']) ? 1 : 0, import_dt($u['last_login']), import_dt($u['date_joined']) ?: now()));
            $sum['users']++;
        }
        foreach ($data['requests'] as $r) {
            q('INSERT INTO requests (id, request_number, title, description, requester_id, department_id, category_id, request_type, priority, estimated_cost,
               actual_cost, currency, quantity, vendor_name, vendor_url, product_url, required_by_date, business_justification, notes, is_confidential, status,
               current_approver_id, current_approver_role, created_at, updated_at, submitted_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
              array((int) $r['id'], $r['request_number'], $r['title'], (string) $r['description'], (int) $r['requester_id'],
                    $r['department_id'] ? (int) $r['department_id'] : null, (int) $r['category_id'], $r['request_type'], $r['priority'],
                    $r['estimated_cost'], $r['actual_cost'], $r['currency'], (int) $r['quantity'], (string) $r['vendor_name'],
                    (string) $r['vendor_url'], (string) $r['product_url'], import_date($r['required_by_date']), (string) $r['business_justification'],
                    (string) $r['notes'], $r['is_confidential'] ? 1 : 0, $r['status'], $r['current_approver_id'] ? (int) $r['current_approver_id'] : null,
                    (string) $r['current_approver_role'], import_dt($r['created_at']), import_dt($r['updated_at']), import_dt($r['submitted_at'])));
            $sum['requests']++;
        }
        foreach ($data['approvals'] as $a) {
            q('INSERT INTO request_approvals (id, request_id, step_order, approver_role, assigned_to_id, decision, comment, decided_by_id, decided_at, created_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
              array((int) $a['id'], (int) $a['request_id'], (int) $a['step_order'], $a['approver_role'], $a['assigned_to_id'] ? (int) $a['assigned_to_id'] : null,
                    $a['decision'], (string) $a['comment'], $a['decided_by_id'] ? (int) $a['decided_by_id'] : null, import_dt($a['decided_at']),
                    import_dt($a['created_at']) ?: now()));
            $sum['approvals']++;
        }
        foreach ($data['comments'] as $c) {
            q('INSERT INTO request_comments (id, request_id, author_id, message, created_at) VALUES (?, ?, ?, ?, ?)',
              array((int) $c['id'], (int) $c['request_id'], (int) $c['author_id'], (string) $c['message'], import_dt($c['created_at']) ?: now()));
            $sum['comments']++;
        }
        foreach ($data['attachments'] as $a) {
            $stored = '';
            if (!empty($a['content_base64'])) {
                $bin = base64_decode($a['content_base64'], true);
                $ext = strtolower(pathinfo($a['original_filename'], PATHINFO_EXTENSION));
                if ($bin !== false && in_array($ext, allowed_attachment_extensions(), true)) {
                    $folder = preg_replace('/[^A-Za-z0-9-]/', '', isset($a['request_number']) ? $a['request_number'] : ('req' . (int) $a['request_id']));
                    if (!is_dir($uploadsDir . '/' . $folder)) {
                        @mkdir($uploadsDir . '/' . $folder, 0755, true);
                    }
                    $name = bin2hex(random_bytes(16)) . '.' . $ext;
                    if (@file_put_contents($uploadsDir . '/' . $folder . '/' . $name, $bin) !== false) {
                        $stored = $folder . '/' . $name;
                        $sum['files']++;
                    }
                }
            }
            q('INSERT INTO request_attachments (id, request_id, stored_name, original_filename, content_type, file_size, uploaded_by_id, uploaded_at)
               VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
              array((int) $a['id'], (int) $a['request_id'], $stored, mb_substr($a['original_filename'], 0, 255), mb_substr((string) $a['content_type'], 0, 100),
                    (int) $a['file_size'], (int) $a['uploaded_by_id'], import_dt($a['uploaded_at']) ?: now()));
            $sum['attachments']++;
        }
        foreach ($data['payments'] as $p) {
            q('INSERT INTO payment_details (id, request_id, actual_amount, invoice_number, payment_date, recorded_by_id, notes, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
              array((int) $p['id'], (int) $p['request_id'], $p['actual_amount'], (string) $p['invoice_number'], import_date($p['payment_date']),
                    (int) $p['recorded_by_id'], (string) $p['notes'], import_dt($p['updated_at']) ?: now()));
            $sum['payments']++;
        }
        $pdo->commit();
    } catch (Exception $ex) {
        $pdo->rollBack();
        throw $ex;
    }
    return $sum;
}

function default_categories() {
    return array('საოფისე მასალები', 'მაღაზიის მასალები', 'შეფუთვა', 'IT აღჭურვილობა', 'პროგრამული უზრუნველყოფა / გამოწერა',
        'მარკეტინგი', 'მოვლა-შენახვა', 'შეკეთება', 'ავეჯი', 'ლოგისტიკა', 'პროფესიული მომსახურება', 'აღჭურვილობა', 'სხვა');
}

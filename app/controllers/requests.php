<?php
/** Dashboard and everything about requests. */

function page_dashboard() {
    $u = require_login();
    $uid = (int) $u['id'];
    $approvedLike = "'" . implode("','", approved_like_statuses()) . "'";
    $open = "'" . implode("','", open_statuses()) . "'";
    $v = array('u' => $u);

    $v['my_draft'] = (int) q_val("SELECT COUNT(*) FROM requests WHERE requester_id = ? AND status = 'DRAFT'", array($uid));
    $v['my_pending'] = (int) q_val("SELECT COUNT(*) FROM requests WHERE requester_id = ? AND status IN ($open)", array($uid));
    $v['my_approved'] = (int) q_val("SELECT COUNT(*) FROM requests WHERE requester_id = ? AND status IN ($approvedLike)", array($uid));
    $v['my_rejected'] = (int) q_val("SELECT COUNT(*) FROM requests WHERE requester_id = ? AND status = 'REJECTED'", array($uid));
    $v['my_recent'] = q_all('SELECT * FROM requests WHERE requester_id = ? ORDER BY updated_at DESC LIMIT 6', array($uid));

    $v['approvals_waiting'] = null;
    if (is_manager($u) || is_admin($u) || is_senior($u) || is_procurement($u) || pending_approvals_count($u) > 0) {
        list($w, $p) = pending_for_user_sql($u);
        $v['approvals_waiting'] = (int) q_val('SELECT COUNT(*) FROM request_approvals ra JOIN requests r ON r.id = ra.request_id WHERE ' . $w, $p);
        $v['approvals_recent'] = q_all('SELECT r.*, ra.approver_role AS step_role FROM request_approvals ra JOIN requests r ON r.id = ra.request_id WHERE ' . $w . ' ORDER BY ra.created_at LIMIT 6', $p);
        $v['awaiting_reply'] = awaiting_reply_count($u);
    }

    $v['finance'] = null;
    if (is_finance($u) || is_admin($u)) {
        $v['finance'] = array(
            'awaiting' => (int) q_val("SELECT COUNT(*) FROM requests WHERE status = 'APPROVED'"),
            'in_progress' => (int) q_val("SELECT COUNT(*) FROM requests WHERE status = 'PURCHASE_IN_PROGRESS'"),
            'awaiting_payment' => (int) q_val("SELECT COUNT(*) FROM requests WHERE status = 'PURCHASED'"),
            'paid_month' => (float) q_val("SELECT COALESCE(SUM(COALESCE(actual_cost, estimated_cost)),0) FROM requests WHERE status IN ('PAID','COMPLETED') AND updated_at >= ?", array(date('Y-m-01 00:00:00'))),
        );
    }

    $v['mgmt'] = null;
    if (is_senior($u) || is_admin($u) || is_procurement($u) || is_finance($u)) {
        $v['mgmt'] = array(
            'total_requested' => (float) q_val("SELECT COALESCE(SUM(estimated_cost),0) FROM requests WHERE status <> 'DRAFT'"),
            'total_approved' => (float) q_val("SELECT COALESCE(SUM(estimated_cost),0) FROM requests WHERE status IN ($approvedLike)"),
            'total_paid' => (float) q_val("SELECT COALESCE(SUM(actual_cost),0) FROM requests WHERE status IN ('PAID','COMPLETED')"),
            'pending_amount' => (float) q_val("SELECT COALESCE(SUM(estimated_cost),0) FROM requests WHERE status IN ($open)"),
            'by_department' => q_all("SELECT d.name, SUM(r.estimated_cost) AS total FROM requests r LEFT JOIN departments d ON d.id = r.department_id WHERE r.status <> 'DRAFT' GROUP BY d.name ORDER BY total DESC LIMIT 8"),
            'by_category' => q_all("SELECT c.name, SUM(r.estimated_cost) AS total FROM requests r LEFT JOIN categories c ON c.id = r.category_id WHERE r.status <> 'DRAFT' GROUP BY c.name ORDER BY total DESC LIMIT 8"),
            'largest' => q_all("SELECT * FROM requests WHERE status <> 'DRAFT' ORDER BY estimated_cost DESC LIMIT 5"),
        );
    }

    // Overview figures for the approved dashboard — always scoped to what this user may see.
    list($vw, $vp) = visible_requests_sql($u);
    $v['visible_total'] = (int) q_val("SELECT COUNT(*) FROM requests r WHERE r.status <> 'DRAFT' AND $vw", $vp);
    $v['in_execution'] = (int) q_val("SELECT COUNT(*) FROM requests r WHERE r.status IN ('APPROVED','PURCHASE_IN_PROGRESS','PURCHASED') AND $vw", $vp);
    $v['paid_month_visible'] = (float) q_val(
        "SELECT COALESCE(SUM(COALESCE(r.actual_cost, r.estimated_cost)),0) FROM requests r WHERE r.status IN ('PAID','COMPLETED') AND r.currency = 'GEL' AND r.updated_at >= ? AND $vw",
        array_merge(array(date('Y-m-01 00:00:00')), $vp)
    );
    $v['my_open_list'] = q_all("SELECT * FROM requests WHERE requester_id = ? AND status IN ($open) ORDER BY updated_at DESC LIMIT 6", array($uid));

    $start = date('Y-m-01', strtotime('-11 months', strtotime(date('Y-m-01'))));
    $rows = q_all(
        "SELECT DATE_FORMAT(COALESCE(r.submitted_at, r.created_at), '%Y-%m') AS ym, SUM(r.estimated_cost) AS total
           FROM requests r
          WHERE r.status NOT IN ('DRAFT','CANCELLED') AND r.currency = 'GEL'
            AND COALESCE(r.submitted_at, r.created_at) >= ? AND $vw
          GROUP BY ym",
        array_merge(array($start . ' 00:00:00'), $vp)
    );
    $byMonth = array();
    foreach ($rows as $row) {
        $byMonth[$row['ym']] = (float) $row['total'];
    }
    $series = array();
    for ($i = 0; $i < 12; $i++) {
        $ts = strtotime("+$i months", strtotime($start));
        $ym = date('Y-m', $ts);
        $m = (int) date('n', $ts);
        $series[] = array('l' => ka_month($m, false) . ' ' . date('Y', $ts), 's' => ka_month($m), 'v' => isset($byMonth[$ym]) ? round($byMonth[$ym], 2) : 0);
    }
    $v['series'] = $series;
    render('dashboard', $v);
}

/** Shared by the list page and the Excel export so both always match. */
function scoped_requests($u) {
    $scope = get('scope', 'mine');
    $where = array();
    $params = array();
    $title = 'ჩემი მოთხოვნები';

    if ($scope === 'approvals') {
        list($w, $p) = pending_for_user_sql($u);
        $where[] = 'r.id IN (SELECT ra.request_id FROM request_approvals ra JOIN requests r ON r.id = ra.request_id WHERE ' . $w . ')';
        $params = array_merge($params, $p);
        $title = 'ჩემი დამტკიცების მოლოდინში';
    } elseif ($scope === 'awaiting_reply') {
        list($w, $p) = awaiting_reply_sql($u);
        $where[] = $w;
        $params = array_merge($params, $p);
        $title = 'ელოდება მომთხოვნელის პასუხს';
    } elseif ($scope === 'finance' && (is_finance($u) || is_admin($u))) {
        list($w, $p) = visible_requests_sql($u);
        $where[] = $w;
        $params = array_merge($params, $p);
        $where[] = "r.status IN ('" . implode("','", approved_like_statuses()) . "')";
        $title = 'ფინანსების რიგი — შესასრულებელი და შესრულებული';
    } elseif ($scope === 'all' && (is_admin($u) || is_senior($u) || is_procurement($u) || is_finance($u))) {
        list($w, $p) = visible_requests_sql($u);
        $where[] = $w;
        $params = array_merge($params, $p);
        $title = 'ყველა მოთხოვნა';
    } elseif ($scope === 'department' && is_manager($u) && $u['department_id']) {
        list($w, $p) = visible_requests_sql($u);
        $where[] = $w;
        $params = array_merge($params, $p);
        $dept = department_by_id($u['department_id']);
        $title = ($dept ? $dept['name'] : '') . ' — ჩემი დეპარტამენტის მოთხოვნები';
    } else {
        $scope = 'mine';
        $where[] = 'r.requester_id = ?';
        $params[] = (int) $u['id'];
    }

    $qv = get('q');
    if ($qv !== '') {
        $like = '%' . str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), $qv) . '%';
        $where[] = '(r.request_number LIKE ? OR r.title LIKE ? OR r.vendor_name LIKE ?)';
        array_push($params, $like, $like, $like);
    }
    if (get('status') !== '' && isset(status_labels()[get('status')])) {
        $where[] = 'r.status = ?';
        $params[] = get('status');
    }
    if (ctype_digit(get('department'))) {
        $where[] = 'r.department_id = ?';
        $params[] = (int) get('department');
    }
    if (ctype_digit(get('category'))) {
        $where[] = 'r.category_id = ?';
        $params[] = (int) get('category');
    }
    if (get('priority') !== '' && isset(priority_labels()[get('priority')])) {
        $where[] = 'r.priority = ?';
        $params[] = get('priority');
    }
    foreach (array('date_from' => '>=', 'date_to' => '<=') as $k => $op) {
        $d = get($k);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) {
            $where[] = 'DATE(r.created_at) ' . $op . ' ?';
            $params[] = $d;
        }
    }

    $sql = 'FROM requests r LEFT JOIN departments d ON d.id = r.department_id LEFT JOIN categories c ON c.id = r.category_id
            LEFT JOIN users u ON u.id = r.requester_id WHERE ' . implode(' AND ', $where);
    $canExport = is_manager($u) || is_finance($u) || is_admin($u) || is_senior($u) || is_procurement($u);
    return array($sql, $params, $title, $scope, $canExport);
}

function page_request_list() {
    $u = require_login();
    list($sql, $params, $title, $scope, $canExport) = scoped_requests($u);
    $total = (int) q_val('SELECT COUNT(*) ' . $sql, $params);
    $perPage = 20;
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($pages, max(1, (int) get('page', '1')));
    $rows = q_all('SELECT r.*, d.name AS department_name, u.first_name, u.last_name, u.username ' . $sql
        . ' ORDER BY r.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . (($page - 1) * $perPage), $params);

    $isApprover = shows_approvals_menu($u, pending_approvals_count($u));
    render('requests/list', array(
        'u' => $u, 'rows' => $rows, 'title' => $title, 'scope' => $scope, 'can_export' => $canExport,
        'page' => $page, 'pages' => $pages, 'total' => $total,
        'departments' => q_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY name'),
        'categories' => q_all('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name'),
        'show_department_filter' => is_company_wide($u),
        'approval_tabs' => ($scope === 'approvals' || $scope === 'awaiting_reply') && $isApprover,
        'pending_count' => pending_approvals_count($u),
        'awaiting_count' => awaiting_reply_count($u),
    ));
}

function page_request_export() {
    $u = require_login();
    list($sql, $params, $title, $scope, $canExport) = scoped_requests($u);
    if (!$canExport) {
        not_found();
    }
    $rows = q_all('SELECT r.*, d.name AS department_name, c.name AS category_name, u.first_name, u.last_name, u.username ' . $sql . ' ORDER BY r.created_at DESC', $params);
    $headers = array('მოთხოვნის №', 'სათაური', 'მომთხოვნელი', 'დეპარტამენტი', 'კატეგორია', 'სავარაუდო თანხა',
        'ფაქტობრივი თანხა', 'ვალუტა', 'პრიორიტეტი', 'სტატუსი', 'გაგზავნის თარიღი', 'განახლების თარიღი');
    $out = array();
    foreach ($rows as $r) {
        $out[] = array(
            $r['request_number'], $r['title'], full_name($r), (string) $r['department_name'], (string) $r['category_name'],
            (float) $r['estimated_cost'], $r['actual_cost'] === null ? null : (float) $r['actual_cost'], $r['currency'],
            label_of(priority_labels(), $r['priority']), label_of(status_labels(), $r['status']),
            $r['submitted_at'] ? date('Y-m-d', strtotime($r['submitted_at'])) : '', date('Y-m-d', strtotime($r['updated_at'])),
        );
    }
    send_spreadsheet('zoomart-' . $scope . '-' . date('Y-m-d'), 'მოთხოვნები', $headers, $out);
}

// ---- Create / edit -------------------------------------------------------------------
function request_form_data($u, $existing = null) {
    $f = array();
    foreach (array('title', 'description', 'request_type', 'priority', 'estimated_cost', 'currency', 'quantity',
                   'vendor_name', 'vendor_url', 'product_url', 'required_by_date', 'business_justification', 'category_id', 'department_id') as $k) {
        $f[$k] = post($k);
    }
    $errors = array();
    if ($f['title'] === '') { $errors['title'] = 'სავალდებულო ველი.'; }
    elseif (mb_strlen($f['title']) > 200) { $errors['title'] = 'მაქსიმუმ 200 სიმბოლო.'; }
    if ($f['description'] === '') { $errors['description'] = 'სავალდებულო ველი.'; }
    if ($f['business_justification'] === '') { $errors['business_justification'] = 'სავალდებულო ველი.'; }

    $cat = ctype_digit($f['category_id']) ? q_one('SELECT * FROM categories WHERE id = ? AND is_active = 1', array((int) $f['category_id'])) : null;
    if (!$cat && !($existing && (int) $f['category_id'] === (int) $existing['category_id'])) {
        $errors['category_id'] = 'აირჩიეთ კატეგორია.';
    }
    if (!isset(request_type_labels()[$f['request_type']])) { $f['request_type'] = 'PURCHASE'; }
    if (!isset(priority_labels()[$f['priority']])) { $f['priority'] = 'MEDIUM'; }
    if (!in_array($f['currency'], currency_choices(), true)) { $f['currency'] = 'GEL'; }

    $cost = str_replace(array(' ', ','), array('', '.'), $f['estimated_cost']);
    if (!is_numeric($cost) || (float) $cost <= 0) {
        $errors['estimated_cost'] = 'სავარაუდო ღირებულება უნდა იყოს ნულზე მეტი.';
    } elseif ((float) $cost >= 10000000000) {
        $errors['estimated_cost'] = 'თანხა ძალიან დიდია.';
    }
    $f['estimated_cost'] = $cost;
    $f['quantity'] = ctype_digit($f['quantity']) && (int) $f['quantity'] > 0 ? (int) $f['quantity'] : 1;
    foreach (array('vendor_url', 'product_url') as $k) {
        if ($f[$k] !== '' && (!filter_var($f[$k], FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $f[$k]))) {
            $errors[$k] = 'შეიყვანეთ სწორი ბმული (https://...).';
        }
    }
    if ($f['required_by_date'] !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f['required_by_date'])) {
        $errors['required_by_date'] = 'არასწორი თარიღი.';
    }
    $f['vendor_name'] = mb_substr($f['vendor_name'], 0, 200);

    // Department: employees and department directors are locked to their own.
    if (is_company_wide($u)) {
        $dept = ctype_digit($f['department_id']) ? q_one('SELECT * FROM departments WHERE id = ?', array((int) $f['department_id'])) : null;
        $f['department_id'] = $dept ? (int) $dept['id'] : null;
    } elseif ($existing) {
        $f['department_id'] = $existing['department_id'];
    } else {
        $f['department_id'] = $u['department_id'] ? (int) $u['department_id'] : null;
    }
    return array($f, $errors);
}

function save_request_fields($id, $f) {
    q('UPDATE requests SET title = ?, description = ?, department_id = ?, category_id = ?, request_type = ?, priority = ?, estimated_cost = ?,
       currency = ?, quantity = ?, vendor_name = ?, vendor_url = ?, product_url = ?, required_by_date = ?, business_justification = ?, updated_at = ? WHERE id = ?',
      array($f['title'], $f['description'], $f['department_id'], (int) $f['category_id'], $f['request_type'], $f['priority'], $f['estimated_cost'],
            $f['currency'], $f['quantity'], $f['vendor_name'], $f['vendor_url'], $f['product_url'],
            $f['required_by_date'] !== '' ? $f['required_by_date'] : null, $f['business_justification'], now(), $id));
}

function request_form_view($u, $f, $errors, $isNew, $obj = null) {
    $cats = q_all('SELECT * FROM categories WHERE is_active = 1 ORDER BY sort_order, name');
    if (is_company_wide($u)) {
        $depts = q_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY name');
    } else {
        $depts = $u['department_id'] ? q_all('SELECT * FROM departments WHERE id = ?', array((int) $u['department_id'])) : array();
    }
    render('requests/form', array('u' => $u, 'f' => $f, 'errors' => $errors, 'is_new' => $isNew, 'obj' => $obj,
        'categories' => $cats, 'departments' => $depts, 'department_locked' => !is_company_wide($u)));
}

function page_request_create() {
    $u = require_login();
    if (is_post()) {
        list($f, $errors) = request_form_data($u);
        if (!$errors) {
            $id = in_tx(function () use ($u, $f) {
                for ($attempt = 0; $attempt < 5; $attempt++) {
                    try {
                        q("INSERT INTO requests (request_number, title, description, requester_id, department_id, category_id, request_type, priority,
                           estimated_cost, currency, quantity, vendor_name, vendor_url, product_url, required_by_date, business_justification, notes,
                           status, current_approver_role, created_at, updated_at)
                           VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, '', 'DRAFT', '', ?, ?)",
                          array(next_request_number(), $f['title'], $f['description'], $u['id'], $f['department_id'], (int) $f['category_id'],
                                $f['request_type'], $f['priority'], $f['estimated_cost'], $f['currency'], $f['quantity'], $f['vendor_name'],
                                $f['vendor_url'], $f['product_url'], $f['required_by_date'] !== '' ? $f['required_by_date'] : null,
                                $f['business_justification'], now(), now()));
                        return (int) db()->lastInsertId();
                    } catch (PDOException $ex) {
                        if ($attempt === 4 || strpos($ex->getMessage(), 'uq_requests_number') === false) {
                            throw $ex;
                        }
                    }
                }
                return 0;
            });
            $r = get_request($id);
            flash('success', 'მონახაზი ' . $r['request_number'] . ' შეიქმნა.');
            redirect('/requests/' . $id . '/');
        }
        request_form_view($u, $f, $errors, true);
    }
    $f = array('title' => '', 'description' => '', 'request_type' => 'PURCHASE', 'priority' => 'MEDIUM', 'estimated_cost' => '',
        'currency' => 'GEL', 'quantity' => 1, 'vendor_name' => '', 'vendor_url' => '', 'product_url' => '', 'required_by_date' => '',
        'business_justification' => '', 'category_id' => '', 'department_id' => $u['department_id']);
    request_form_view($u, $f, array(), true);
}

function page_request_edit($id) {
    $u = require_login();
    $r = get_request($id);
    if (!$r || !can_view_request($u, $r) || !can_edit_request($u, $r)) {
        not_found();
    }
    if (is_post()) {
        list($f, $errors) = request_form_data($u, $r);
        if (!$errors) {
            save_request_fields($r['id'], $f);
            flash('success', 'მოთხოვნა განახლდა.');
            redirect('/requests/' . $r['id'] . '/');
        }
        request_form_view($u, $f, $errors, false, $r);
    }
    request_form_view($u, $r, array(), false, $r);
}

// ---- Detail ----------------------------------------------------------------------------
function page_request_detail($id) {
    $u = require_login();
    $r = get_request($id);
    if (!$r || !can_view_request($u, $r)) {
        not_found();
    }
    if (is_post()) {
        if (isset($_POST['post_comment'])) {
            $msg = post('message');
            if ($msg === '') {
                flash('error', 'კომენტარი ცარიელია.');
            } else {
                q('INSERT INTO request_comments (request_id, author_id, message, created_at) VALUES (?, ?, ?, ?)', array($r['id'], $u['id'], $msg, now()));
                q('UPDATE requests SET updated_at = ? WHERE id = ?', array(now(), $r['id']));
                flash('success', 'კომენტარი დაემატა.');
            }
        } elseif (isset($_POST['upload_attachment'])) {
            $err = handle_upload($r, $u);
            if ($err) {
                flash('error', $err);
            } else {
                flash('success', 'ფაილი აიტვირთა.');
            }
        }
        redirect('/requests/' . $r['id'] . '/');
    }

    $isRequester = (int) $r['requester_id'] === (int) $u['id'];
    $isFinanceUser = is_finance($u) || is_admin($u);
    render('requests/detail', array(
        'u' => $u, 'obj' => $r,
        'requester' => user_by_id($r['requester_id']),
        'department' => department_by_id($r['department_id']),
        'category' => q_one('SELECT * FROM categories WHERE id = ?', array($r['category_id'])),
        'comments' => q_all('SELECT c.*, u.first_name, u.last_name, u.username FROM request_comments c JOIN users u ON u.id = c.author_id WHERE c.request_id = ? ORDER BY c.created_at, c.id', array($r['id'])),
        'attachments' => q_all('SELECT * FROM request_attachments WHERE request_id = ? ORDER BY uploaded_at DESC', array($r['id'])),
        'timeline' => steps_of($r['id']),
        'payment' => q_one('SELECT * FROM payment_details WHERE request_id = ?', array($r['id'])),
        'can_edit' => can_edit_request($u, $r),
        'can_act' => can_act_as_approver($u, $r),
        'can_submit' => $isRequester && request_is_editable($r),
        'can_cancel' => ($isRequester || is_admin($u)) && ($r['status'] === ST_DRAFT || request_is_open($r)),
        'is_finance_user' => $isFinanceUser,
        'can_complete' => $r['status'] === ST_PAID && ($isRequester || $isFinanceUser),
    ));
}

function handle_upload($r, $u) {
    if (empty($_FILES['file']) || !is_array($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
        return 'აირჩიეთ ფაილი.';
    }
    $file = $_FILES['file'];
    if ($file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE) {
        return 'ფაილი ძალიან დიდია (მაქს. ' . MAX_ATTACHMENT_MB . ' მბ, ან სერვერის ლიმიტი).';
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return 'ფაილის ატვირთვა ვერ მოხერხდა.';
    }
    if ($file['size'] > MAX_ATTACHMENT_MB * 1024 * 1024) {
        return 'ფაილი ძალიან დიდია (მაქს. ' . MAX_ATTACHMENT_MB . ' მბ).';
    }
    $original = basename(str_replace('\\', '/', $file['name']));
    $ext = strtolower(pathinfo($original, PATHINFO_EXTENSION));
    if (!in_array($ext, allowed_attachment_extensions(), true)) {
        return "ფაილის ტიპი '." . $ext . "' დაუშვებელია. დასაშვებია: PDF, JPG, PNG, XLSX, DOCX.";
    }
    $dir = STORAGE_DIR . '/uploads/' . preg_replace('/[^A-Za-z0-9-]/', '', $r['request_number']);
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return 'სერვერზე ფაილის შესანახი საქაღალდე ვერ შეიქმნა.';
    }
    $stored = bin2hex(random_bytes(16)) . '.' . $ext;
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $stored)) {
        return 'ფაილის შენახვა ვერ მოხერხდა.';
    }
    $rel = basename($dir) . '/' . $stored;
    q('INSERT INTO request_attachments (request_id, stored_name, original_filename, content_type, file_size, uploaded_by_id, uploaded_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
      array($r['id'], $rel, mb_substr($original, 0, 255), mb_substr((string) $file['type'], 0, 100), (int) $file['size'], $u['id'], now()));
    q('UPDATE requests SET updated_at = ? WHERE id = ?', array(now(), $r['id']));
    return null;
}

function page_attachment_download($id, $attId) {
    $u = require_login();
    $r = get_request($id);
    if (!$r || !can_view_request($u, $r)) {
        not_found();
    }
    $a = q_one('SELECT * FROM request_attachments WHERE id = ? AND request_id = ?', array((int) $attId, $r['id']));
    $path = $a ? STORAGE_DIR . '/uploads/' . $a['stored_name'] : '';
    if (!$a || $a['stored_name'] === '' || strpos($a['stored_name'], '..') !== false || !is_file($path)) {
        not_found();
    }
    $name = $a['original_filename'];
    $ascii = preg_replace('/[^A-Za-z0-9._-]/', '_', $name);
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($name));
    header('Content-Length: ' . filesize($path));
    header('X-Content-Type-Options: nosniff');
    readfile($path);
    exit;
}

// ---- Actions -----------------------------------------------------------------------------
function page_request_action($id, $action) {
    $u = require_login();
    $r = get_request($id);
    if (!$r || !can_view_request($u, $r)) {
        not_found();
    }
    $comment = post('comment');
    try {
        switch ($action) {
            case 'submit':
                wf_submit($r['id'], $u);
                flash('success', $r['request_number'] . ' გაგზავნილია დასამტკიცებლად.');
                break;
            case 'cancel':
                wf_cancel($r['id'], $u);
                flash('success', $r['request_number'] . ' გაუქმდა.');
                break;
            case 'approve':
                wf_approve($r['id'], $u, $comment);
                flash('success', 'მოთხოვნა დამტკიცდა.');
                break;
            case 'reject':
                wf_reject($r['id'], $u, $comment);
                flash('success', 'მოთხოვნა უარყოფილია.');
                break;
            case 'request-info':
                wf_request_more_info($r['id'], $u, $comment);
                flash('success', 'დამატებითი ინფორმაცია მოთხოვნილია — მომთხოვნელს ეცნობება.');
                break;
            case 'complete':
                wf_complete($r['id'], $u);
                flash('success', 'მონიშნულია როგორც „დასრულებული“.');
                break;
        }
    } catch (ApprovalError $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/requests/' . $r['id'] . '/');
}

function page_finance_action($id, $action) {
    $u = require_login();
    $r = get_request($id);
    if (!$r || !can_view_request($u, $r)) {
        not_found();
    }
    try {
        if ($action === 'purchase-in-progress') {
            wf_purchase_in_progress($r['id'], $u);
            flash('success', 'მონიშნულია როგორც „შესყიდვა მიმდინარეობს“.');
        } elseif ($action === 'purchased') {
            wf_purchased($r['id'], $u);
            flash('success', 'მონიშნულია როგორც „შეძენილი“.');
        } else {
            $amount = str_replace(array(' ', ','), array('', '.'), post('actual_amount'));
            $date = post('payment_date');
            if ($amount !== '' && (!is_numeric($amount) || (float) $amount < 0)) {
                throw new ApprovalError('ფაქტობრივი თანხა არასწორია.');
            }
            if ($date !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
                throw new ApprovalError('გადახდის თარიღი არასწორია.');
            }
            wf_paid($r['id'], $u, $amount === '' ? null : $amount, mb_substr(post('invoice_number'), 0, 100), $date === '' ? null : $date, post('notes'));
            flash('success', 'მონიშნულია როგორც „გადახდილი“.');
        }
    } catch (ApprovalError $ex) {
        flash('error', $ex->getMessage());
    }
    redirect('/requests/' . $r['id'] . '/');
}

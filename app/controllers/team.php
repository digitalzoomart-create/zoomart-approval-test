<?php
/** Administrator pages: people, departments, categories. */

function page_team_list() {
    $u = require_admin();
    $departments = q_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY name');
    $members = array();
    foreach (q_all('SELECT * FROM users WHERE department_id IS NOT NULL ORDER BY is_active DESC, first_name, last_name') as $p) {
        $members[$p['department_id']][] = $p;
    }
    $companyWide = q_all("SELECT * FROM users WHERE role IN ('Finance','Senior Management','Procurement Manager','Administrator') OR is_superuser = 1
                          OR department_id IS NULL OR department_id NOT IN (SELECT id FROM departments WHERE is_active = 1)
                          ORDER BY is_active DESC, first_name, last_name");
    // Avoid listing a company-wide person twice when they also have a department.
    $shownInDepts = array();
    foreach ($departments as $d) {
        foreach (isset($members[$d['id']]) ? $members[$d['id']] : array() as $p) {
            $shownInDepts[$p['id']] = true;
        }
    }
    $companyWide = array_values(array_filter($companyWide, function ($p) use ($shownInDepts) { return !isset($shownInDepts[$p['id']]); }));
    $inactiveDepts = q_all('SELECT * FROM departments WHERE is_active = 0 ORDER BY name');
    $temp = isset($_SESSION['_temp_pw']) ? $_SESSION['_temp_pw'] : null;
    unset($_SESSION['_temp_pw']);
    render('team/list', array('u' => $u, 'departments' => $departments, 'members' => $members,
        'company_wide' => $companyWide, 'inactive_departments' => $inactiveDepts, 'temp_password' => $temp));
}

function page_person_form($id = null) {
    $admin = require_admin();
    $obj = $id ? q_one('SELECT * FROM users WHERE id = ?', array((int) $id)) : null;
    if ($id && !$obj) {
        not_found();
    }
    $isNew = !$obj;
    $errors = array();
    $f = $obj ? $obj : array('first_name' => '', 'last_name' => '', 'username' => '', 'email' => '', 'role' => ROLE_EMPLOYEE, 'department_id' => '');

    if (is_post()) {
        $f = array(
            'first_name' => mb_substr(post('first_name'), 0, 150),
            'last_name' => mb_substr(post('last_name'), 0, 150),
            'username' => $isNew ? post('username') : $obj['username'],
            'email' => post('email'),
            'role' => post('role'),
            'department_id' => post('department_id'),
        );
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
        if ($f['first_name'] === '') { $errors['first_name'] = 'სავალდებულო ველი.'; }
        if ($isNew) {
            if (!preg_match('/^[A-Za-z0-9.@+_-]{2,150}$/', $f['username'])) {
                $errors['username'] = 'მხოლოდ ლათინური ასოები, ციფრები და . _ - (მინ. 2 სიმბოლო).';
            } elseif (q_val('SELECT 1 FROM users WHERE username = ?', array($f['username']))) {
                $errors['username'] = 'ეს მომხმარებლის სახელი უკვე დაკავებულია.';
            }
            if (mb_strlen($password) < 8) { $errors['password'] = 'პაროლი უნდა შეიცავდეს მინიმუმ 8 სიმბოლოს.'; }
        } elseif ($password !== '' && mb_strlen($password) < 8) {
            $errors['password'] = 'პაროლი უნდა შეიცავდეს მინიმუმ 8 სიმბოლოს.';
        }
        if ($f['email'] !== '' && !filter_var($f['email'], FILTER_VALIDATE_EMAIL)) { $errors['email'] = 'არასწორი ელფოსტა.'; }
        if (!isset(role_labels()[$f['role']])) { $errors['role'] = 'აირჩიეთ როლი.'; }
        $dept = ctype_digit((string) $f['department_id']) ? department_by_id((int) $f['department_id']) : null;
        if (in_array($f['role'], department_required_roles(), true) && !$dept) {
            $errors['department_id'] = 'ამ როლისთვის დეპარტამენტის მითითება სავალდებულოა.';
        }
        if (!$isNew && (int) $obj['id'] === (int) $admin['id'] && $f['role'] !== ROLE_ADMIN && empty($obj['is_superuser'])) {
            $errors['role'] = 'საკუთარ თავს ადმინისტრატორის როლს ვერ მოუხსნით.';
        }

        if (!$errors) {
            in_tx(function () use ($isNew, $obj, $f, $dept, $password) {
                $deptId = $dept ? (int) $dept['id'] : null;
                if ($isNew) {
                    q('INSERT INTO users (username, password, first_name, last_name, email, role, department_id, is_active, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)',
                      array($f['username'], hash_password($password), $f['first_name'], $f['last_name'], $f['email'], $f['role'], $deptId, now()));
                    $uid = (int) db()->lastInsertId();
                } else {
                    $uid = (int) $obj['id'];
                    q('UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, department_id = ? WHERE id = ?',
                      array($f['first_name'], $f['last_name'], $f['email'], $f['role'], $deptId, $uid));
                    if ($password !== '') {
                        q('UPDATE users SET password = ?, must_change_password = 0 WHERE id = ?', array(hash_password($password), $uid));
                    }
                }
                // Whatever department this person used to direct, they no longer do — then re-assign if it applies.
                q('UPDATE departments SET manager_id = NULL WHERE manager_id = ?', array($uid));
                if ($f['role'] === ROLE_MANAGER && $deptId) {
                    q('UPDATE departments SET manager_id = ? WHERE id = ?', array($uid, $deptId));
                    // Re-route that department's requests already waiting on a (former) director.
                    q("UPDATE request_approvals ra JOIN requests r ON r.id = ra.request_id SET ra.assigned_to_id = ?
                       WHERE r.department_id = ? AND ra.approver_role = 'DEPARTMENT_MANAGER' AND ra.decision IN ('PENDING','NOT_STARTED') AND r.requester_id <> ?",
                      array($uid, $deptId, $uid));
                    q("UPDATE requests SET current_approver_id = ? WHERE department_id = ? AND status = 'PENDING_MANAGER_APPROVAL' AND requester_id <> ?",
                      array($uid, $deptId, $uid));
                }
            });
            flash('success', trim($f['first_name'] . ' ' . $f['last_name']) . ($isNew ? ' დაემატა.' : ' განახლდა.'));
            redirect('/management/team/');
        }
    }
    render('team/person_form', array('u' => $admin, 'f' => $f, 'errors' => $errors, 'is_new' => $isNew, 'obj' => $obj,
        'departments' => q_all('SELECT * FROM departments WHERE is_active = 1 ORDER BY name')));
}

function page_person_toggle($id) {
    $admin = require_admin();
    $p = q_one('SELECT * FROM users WHERE id = ?', array((int) $id));
    if (!$p) {
        not_found();
    }
    if ((int) $p['id'] === (int) $admin['id']) {
        flash('error', 'საკუთარი ანგარიშის დეაქტივაცია ვერ მოხერხდება.');
    } else {
        $active = (int) $p['is_active'] ? 0 : 1;
        q('UPDATE users SET is_active = ? WHERE id = ?', array($active, $p['id']));
        flash('success', full_name($p) . ' ' . ($active ? 'გააქტიურდა.' : 'დეაქტივირდა.'));
    }
    redirect('/management/team/');
}

function page_person_reset_password($id) {
    require_admin();
    $p = q_one('SELECT * FROM users WHERE id = ?', array((int) $id));
    if (!$p) {
        not_found();
    }
    $temp = generate_temp_password();
    q('UPDATE users SET password = ?, must_change_password = 1 WHERE id = ?', array(hash_password($temp), $p['id']));
    q('DELETE FROM login_attempts WHERE username = ?', array($p['username']));
    // Shown once on the next page, then forgotten.
    $_SESSION['_temp_pw'] = array('name' => full_name($p), 'username' => $p['username'], 'password' => $temp);
    redirect('/management/team/');
}

function page_department_form($id = null) {
    $u = require_admin();
    $obj = $id ? department_by_id((int) $id) : null;
    if ($id && !$obj) {
        not_found();
    }
    $errors = array();
    $f = $obj ? $obj : array('name' => '', 'is_active' => 1);
    if (is_post()) {
        $f = array('name' => mb_substr(post('name'), 0, 120), 'is_active' => isset($_POST['is_active']) ? 1 : 0);
        if ($f['name'] === '') {
            $errors['name'] = 'სავალდებულო ველი.';
        } elseif (q_val('SELECT 1 FROM departments WHERE name = ? AND id <> ?', array($f['name'], $obj ? $obj['id'] : 0))) {
            $errors['name'] = 'ასეთი დეპარტამენტი უკვე არსებობს.';
        }
        if (!$errors) {
            if ($obj) {
                q('UPDATE departments SET name = ?, is_active = ? WHERE id = ?', array($f['name'], $f['is_active'], $obj['id']));
                flash('success', 'დეპარტამენტი განახლდა.');
            } else {
                q('INSERT INTO departments (name, is_active, created_at) VALUES (?, ?, ?)', array($f['name'], $f['is_active'], now()));
                flash('success', 'დეპარტამენტი დაემატა.');
            }
            redirect('/management/team/');
        }
    }
    render('team/department_form', array('u' => $u, 'f' => $f, 'errors' => $errors, 'is_new' => !$obj, 'obj' => $obj));
}

function page_categories() {
    $u = require_admin();
    if (is_post()) {
        $action = post('action');
        $name = mb_substr(post('name'), 0, 120);
        if ($action === 'add') {
            if ($name === '') {
                flash('error', 'ჩაწერეთ კატეგორიის სახელი.');
            } elseif (q_val('SELECT 1 FROM categories WHERE name = ?', array($name))) {
                flash('error', 'ასეთი კატეგორია უკვე არსებობს.');
            } else {
                $max = (int) q_val('SELECT COALESCE(MAX(sort_order), 0) FROM categories');
                q('INSERT INTO categories (name, description, is_active, sort_order) VALUES (?, ?, 1, ?)', array($name, '', $max + 1));
                flash('success', 'კატეგორია დაემატა.');
            }
        } elseif ($action === 'rename' && ctype_digit(post('id'))) {
            if ($name === '' || q_val('SELECT 1 FROM categories WHERE name = ? AND id <> ?', array($name, (int) post('id')))) {
                flash('error', 'სახელი ცარიელია ან უკვე გამოყენებულია.');
            } else {
                q('UPDATE categories SET name = ? WHERE id = ?', array($name, (int) post('id')));
                flash('success', 'კატეგორია განახლდა.');
            }
        } elseif ($action === 'toggle' && ctype_digit(post('id'))) {
            q('UPDATE categories SET is_active = 1 - is_active WHERE id = ?', array((int) post('id')));
            flash('success', 'კატეგორიის სტატუსი შეიცვალა.');
        }
        redirect('/management/categories/');
    }
    render('team/categories', array('u' => $u, 'categories' => q_all('SELECT * FROM categories ORDER BY is_active DESC, sort_order, name')));
}

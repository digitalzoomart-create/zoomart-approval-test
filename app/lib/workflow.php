<?php
/**
 * Approval workflow — all business rules for moving a request through its
 * lifecycle. Every function validates the current status and the actor, so
 * nothing depends on which buttons happened to be shown on the page.
 */

class ApprovalError extends Exception {}

function steps_of($requestId) {
    return q_all('SELECT * FROM request_approvals WHERE request_id = ? ORDER BY step_order', array((int) $requestId));
}

function lock_request($id) {
    $r = q_one('SELECT * FROM requests WHERE id = ? FOR UPDATE', array((int) $id));
    if (!$r) {
        throw new ApprovalError('მოთხოვნა ვერ მოიძებნა.');
    }
    return $r;
}

function in_tx($fn) {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $result = $fn();
        $pdo->commit();
        return $result;
    } catch (Exception $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

function next_request_number() {
    $prefix = 'REQ-' . date('Ymd') . '-';
    $last = q_val('SELECT request_number FROM requests WHERE request_number LIKE ? ORDER BY request_number DESC LIMIT 1', array($prefix . '%'));
    $seq = 1;
    if ($last) {
        $n = (int) substr($last, strrpos($last, '-') + 1);
        $seq = $n + 1;
    }
    return $prefix . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
}

function department_by_id($id) {
    return $id ? q_one('SELECT * FROM departments WHERE id = ?', array((int) $id)) : null;
}

function build_steps($r) {
    q('DELETE FROM request_approvals WHERE request_id = ?', array($r['id']));
    $requester = user_by_id($r['requester_id']);
    $dept = department_by_id($r['department_id']);
    $requesterIsTop = is_senior($requester);
    $order = 0;
    foreach (approval_chain() as $role) {
        $order++;
        $assigned = null;
        if ($role === STEP_DEPARTMENT_MANAGER) {
            $assigned = $dept && $dept['manager_id'] ? (int) $dept['manager_id'] : null;
        }
        $decision = DEC_NOT_STARTED;
        $comment = '';
        $decidedAt = null;
        if ($requesterIsTop) {
            $comment = 'ავტომატურად გამოტოვებულია — მოთხოვნის ავტორი კომპანიის დირექტორია, დამტკიცების უმაღლესი რგოლი.';
        } elseif ($role === STEP_DEPARTMENT_MANAGER && !$r['department_id']) {
            $comment = 'ავტომატურად გამოტოვებულია — მოთხოვნას არ აქვს მიბმული დეპარტამენტი.';
        } elseif ($assigned !== null && $assigned === (int) $r['requester_id']) {
            $comment = 'ავტომატურად გამოტოვებულია — მოთხოვნის ავტორი თავად არის ამ საფეხურის დამტკიცებელი.';
        } elseif ($role === STEP_PROCUREMENT_MANAGER && is_procurement($requester)) {
            $comment = 'ავტომატურად გამოტოვებულია — მოთხოვნის ავტორი თავად არის შესყიდვების მენეჯერი.';
        }
        if ($comment !== '') {
            $decision = DEC_SKIPPED;
            $decidedAt = now();
        }
        q('INSERT INTO request_approvals (request_id, step_order, approver_role, assigned_to_id, decision, comment, decided_at, created_at)
           VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
          array($r['id'], $order, $role, $assigned, $decision, $comment, $decidedAt, now()));
    }
}

/** Points the request at its next step (activating it), or finalizes it as Approved. Returns events for notifications. */
function activate_next_step($requestId) {
    $events = array();
    $next = q_one("SELECT * FROM request_approvals WHERE request_id = ? AND decision IN ('NOT_STARTED','PENDING') ORDER BY step_order LIMIT 1", array($requestId));
    if ($next && $next['decision'] === DEC_NOT_STARTED) {
        q("UPDATE request_approvals SET decision = 'PENDING' WHERE id = ?", array($next['id']));
        $events[] = array('step_activated', $next);
    }
    if (!$next) {
        q("UPDATE requests SET status = 'APPROVED', current_approver_id = NULL, current_approver_role = '', updated_at = ? WHERE id = ?", array(now(), $requestId));
        $events[] = array('approved', null);
    } else {
        q('UPDATE requests SET status = ?, current_approver_id = ?, current_approver_role = ?, updated_at = ? WHERE id = ?',
          array(status_for_step_role($next['approver_role']), $next['assigned_to_id'], $next['approver_role'], now(), $requestId));
    }
    return $events;
}

function fire_events($requestId, $events) {
    $r = get_request($requestId);
    foreach ($events as $ev) {
        if ($ev[0] === 'step_activated') {
            notify_step_activated($r, $ev[1]);
        } elseif ($ev[0] === 'approved') {
            notify_ready_for_finance($r);
            notify_requester($r, 'approved');
        }
    }
}

function wf_submit($id, $actor) {
    $events = in_tx(function () use ($id, $actor) {
        $r = lock_request($id);
        if ((int) $r['requester_id'] !== (int) $actor['id'] && !is_admin($actor)) {
            throw new ApprovalError('მხოლოდ მომთხოვნელს (ან ადმინისტრატორს) შეუძლია ამ მოთხოვნის გაგზავნა.');
        }
        if (!request_is_editable($r)) {
            throw new ApprovalError("გაგზავნა შესაძლებელია მხოლოდ 'მონახაზი' ან 'საჭიროა დამატებითი ინფორმაცია' სტატუსში მყოფი მოთხოვნისთვის.");
        }
        $events = array();
        if ($r['status'] === ST_DRAFT) {
            $dept = department_by_id($r['department_id']);
            $requester = user_by_id($r['requester_id']);
            if ($dept && !$dept['manager_id'] && !is_senior($requester)) {
                throw new ApprovalError("დეპარტამენტს '" . $dept['name'] . "' ჯერ არ ჰყავს დანიშნული დირექტორი — სთხოვეთ ადმინისტრატორს, დანიშნოს, სანამ ეს მოთხოვნა გაიგზავნება.");
            }
            build_steps($r);
            q("UPDATE requests SET status = 'SUBMITTED', submitted_at = ?, updated_at = ? WHERE id = ?", array(now(), now(), $id));
        } else {
            // Returning from "More information required": reopen the step that asked for it
            // and tell that approver the answer is in.
            $step = q_one("SELECT * FROM request_approvals WHERE request_id = ? AND decision = 'INFO_REQUESTED' ORDER BY step_order LIMIT 1", array($id));
            if ($step) {
                q("UPDATE request_approvals SET decision = 'PENDING', decided_by_id = NULL, decided_at = NULL WHERE id = ?", array($step['id']));
                $events[] = array('step_activated', $step);
            }
            q("UPDATE requests SET status = 'SUBMITTED', updated_at = ? WHERE id = ?", array(now(), $id));
        }
        return array_merge($events, activate_next_step($id));
    });
    fire_events($id, $events);
}

function authorize_actor_for_step($r, $step, $actor) {
    if ((int) $r['requester_id'] === (int) $actor['id']) {
        throw new ApprovalError('თქვენ ვერ დაამტკიცებთ, ვერ უარყოფთ და ვერ იმოქმედებთ საკუთარ მოთხოვნაზე.');
    }
    if (is_admin($actor)) {
        return;
    }
    if ($step['assigned_to_id']) {
        if ((int) $actor['id'] !== (int) $step['assigned_to_id']) {
            throw new ApprovalError('თქვენ არ ხართ ამ საფეხურზე დანიშნული დამტკიცებელი.');
        }
        return;
    }
    $role = role_for_step($step['approver_role']);
    if ($role === null || !has_role($actor, $role)) {
        $labels = role_labels();
        throw new ApprovalError("ეს საფეხური მოითხოვს '" . label_of($labels, $role) . "' როლს.");
    }
}

function current_pending_step($id) {
    $step = q_one("SELECT * FROM request_approvals WHERE request_id = ? AND decision = 'PENDING' ORDER BY step_order LIMIT 1 FOR UPDATE", array($id));
    if (!$step) {
        throw new ApprovalError('ამ მოთხოვნას ამჟამად არ აქვს დასამტკიცებელი საფეხური (შესაძლოა უკვე გადაწყვეტილია).');
    }
    return $step;
}

function wf_approve($id, $actor, $comment = '') {
    $events = in_tx(function () use ($id, $actor, $comment) {
        $r = lock_request($id);
        if (!in_array($r['status'], approval_statuses(), true)) {
            throw new ApprovalError('ეს მოთხოვნა ამჟამად არ არის დამტკიცების მოლოდინში.');
        }
        $step = current_pending_step($id);
        authorize_actor_for_step($r, $step, $actor);
        q("UPDATE request_approvals SET decision = 'APPROVED', comment = ?, decided_by_id = ?, decided_at = ? WHERE id = ?",
          array($comment, $actor['id'], now(), $step['id']));
        return activate_next_step($id);
    });
    fire_events($id, $events);
}

function wf_reject($id, $actor, $comment) {
    if (trim($comment) === '') {
        throw new ApprovalError('მოთხოვნის უარსაყოფად კომენტარი სავალდებულოა.');
    }
    in_tx(function () use ($id, $actor, $comment) {
        $r = lock_request($id);
        if (!in_array($r['status'], approval_statuses(), true)) {
            throw new ApprovalError('ეს მოთხოვნა ამჟამად არ არის დამტკიცების მოლოდინში.');
        }
        $step = current_pending_step($id);
        authorize_actor_for_step($r, $step, $actor);
        q("UPDATE request_approvals SET decision = 'REJECTED', comment = ?, decided_by_id = ?, decided_at = ? WHERE id = ?",
          array($comment, $actor['id'], now(), $step['id']));
        q("UPDATE request_approvals SET decision = 'SKIPPED' WHERE request_id = ? AND decision IN ('PENDING','NOT_STARTED')", array($id));
        q("UPDATE requests SET status = 'REJECTED', current_approver_id = NULL, current_approver_role = '', updated_at = ? WHERE id = ?", array(now(), $id));
    });
    notify_requester(get_request($id), 'rejected', $comment, $actor);
}

function wf_request_more_info($id, $actor, $comment) {
    if (trim($comment) === '') {
        throw new ApprovalError('დამატებითი ინფორმაციის მოთხოვნისთვის კომენტარი სავალდებულოა.');
    }
    in_tx(function () use ($id, $actor, $comment) {
        $r = lock_request($id);
        if (!in_array($r['status'], approval_statuses(), true)) {
            throw new ApprovalError('ეს მოთხოვნა ამჟამად არ არის დამტკიცების მოლოდინში.');
        }
        $step = current_pending_step($id);
        authorize_actor_for_step($r, $step, $actor);
        q("UPDATE request_approvals SET decision = 'INFO_REQUESTED', comment = ?, decided_by_id = ?, decided_at = ? WHERE id = ?",
          array($comment, $actor['id'], now(), $step['id']));
        q("UPDATE requests SET status = 'MORE_INFO_REQUIRED', current_approver_id = requester_id, current_approver_role = 'EMPLOYEE', updated_at = ? WHERE id = ?",
          array(now(), $id));
    });
    notify_requester(get_request($id), 'more_info', $comment, $actor);
}

function wf_cancel($id, $actor) {
    in_tx(function () use ($id, $actor) {
        $r = lock_request($id);
        if ((int) $r['requester_id'] !== (int) $actor['id'] && !is_admin($actor)) {
            throw new ApprovalError('მხოლოდ მომთხოვნელს (ან ადმინისტრატორს) შეუძლია ამ მოთხოვნის გაუქმება.');
        }
        // Once fully approved, Finance may already be buying — no cancelling after that.
        if ($r['status'] !== ST_DRAFT && !request_is_open($r)) {
            throw new ApprovalError('გაუქმება შესაძლებელია მხოლოდ დამტკიცების დასრულებამდე.');
        }
        q("UPDATE request_approvals SET decision = 'SKIPPED' WHERE request_id = ? AND decision IN ('PENDING','NOT_STARTED')", array($id));
        q("UPDATE requests SET status = 'CANCELLED', current_approver_id = NULL, current_approver_role = '', updated_at = ? WHERE id = ?", array(now(), $id));
    });
}

// ---- Finance / purchasing (after approval) -------------------------------------
function require_finance_on($r, $actor) {
    if (!(is_finance($actor) || is_admin($actor))) {
        throw new ApprovalError('ამ მოქმედებას მხოლოდ ფინანსები ან ადმინისტრატორი ასრულებს.');
    }
    if (!can_view_request($actor, $r)) {
        throw new ApprovalError('ამ მოთხოვნაზე წვდომა არ გაქვთ.');
    }
}
function require_status($r, $status, $label) {
    if ($r['status'] !== $status) {
        throw new ApprovalError('ეს მოქმედება შესაძლებელია მხოლოდ სტატუსიდან „' . $label . '“.');
    }
}

function wf_purchase_in_progress($id, $actor) {
    in_tx(function () use ($id, $actor) {
        $r = lock_request($id);
        require_finance_on($r, $actor);
        require_status($r, ST_APPROVED, 'დამტკიცებული');
        q("UPDATE requests SET status = 'PURCHASE_IN_PROGRESS', updated_at = ? WHERE id = ?", array(now(), $id));
    });
}

function wf_purchased($id, $actor) {
    in_tx(function () use ($id, $actor) {
        $r = lock_request($id);
        require_finance_on($r, $actor);
        require_status($r, ST_PURCHASE_IN_PROGRESS, 'შესყიდვა მიმდინარეობს');
        q("UPDATE requests SET status = 'PURCHASED', updated_at = ? WHERE id = ?", array(now(), $id));
    });
}

function wf_paid($id, $actor, $amount, $invoice, $paymentDate, $notes) {
    in_tx(function () use ($id, $actor, $amount, $invoice, $paymentDate, $notes) {
        $r = lock_request($id);
        require_finance_on($r, $actor);
        require_status($r, ST_PURCHASED, 'შეძენილი');
        $existing = q_val('SELECT id FROM payment_details WHERE request_id = ?', array($id));
        if ($existing) {
            q('UPDATE payment_details SET actual_amount = ?, invoice_number = ?, payment_date = ?, notes = ?, recorded_by_id = ?, updated_at = ? WHERE id = ?',
              array($amount, $invoice, $paymentDate, $notes, $actor['id'], now(), $existing));
        } else {
            q('INSERT INTO payment_details (request_id, actual_amount, invoice_number, payment_date, notes, recorded_by_id, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
              array($id, $amount, $invoice, $paymentDate, $notes, $actor['id'], now()));
        }
        if ($amount !== null) {
            q('UPDATE requests SET actual_cost = ? WHERE id = ?', array($amount, $id));
        }
        q("UPDATE requests SET status = 'PAID', updated_at = ? WHERE id = ?", array(now(), $id));
    });
}

function wf_complete($id, $actor) {
    in_tx(function () use ($id, $actor) {
        $r = lock_request($id);
        $isRequester = (int) $r['requester_id'] === (int) $actor['id'];
        if (!$isRequester && !is_admin($actor) && !(is_finance($actor) && can_view_request($actor, $r))) {
            throw new ApprovalError('მხოლოდ მომთხოვნელს, ფინანსებს ან ადმინისტრატორს შეუძლია ამ მოთხოვნის დახურვა.');
        }
        require_status($r, ST_PAID, 'გადახდილი');
        q("UPDATE requests SET status = 'COMPLETED', updated_at = ? WHERE id = ?", array(now(), $id));
    });
}

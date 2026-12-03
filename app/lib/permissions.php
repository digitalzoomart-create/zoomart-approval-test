<?php
/**
 * "Who can see / do what" — one place, always enforced on the server.
 */

function get_request($id) {
    return q_one('SELECT * FROM requests WHERE id = ?', array((int) $id));
}

function request_is_editable($r) { return in_array($r['status'], array(ST_DRAFT, ST_MORE_INFO), true); }
function request_is_open($r)     { return in_array($r['status'], open_statuses(), true); }

function was_ever_approver($u, $r) {
    return (bool) q_val(
        'SELECT 1 FROM request_approvals WHERE request_id = ? AND (assigned_to_id = ? OR decided_by_id = ?) LIMIT 1',
        array($r['id'], $u['id'], $u['id'])
    );
}

function can_view_request($u, $r) {
    if (!$u || !$r) {
        return false;
    }
    if (is_admin($u) || is_senior($u) || is_procurement($u)) {
        return true;
    }
    if ((int) $r['requester_id'] === (int) $u['id']) {
        return true;
    }
    if ($r['current_approver_id'] && (int) $r['current_approver_id'] === (int) $u['id']) {
        return true;
    }
    if (was_ever_approver($u, $r)) {
        return true;
    }
    // Finance must be able to open every fully approved request — including
    // confidential ones — because they are the ones who execute the purchase.
    if (is_finance($u) && in_array($r['status'], approved_like_statuses(), true)) {
        return true;
    }
    if ((int) $r['is_confidential']) {
        return false;
    }
    if (is_finance($u)) {
        return true;
    }
    if (is_manager($u) && $u['department_id'] && (int) $u['department_id'] === (int) $r['department_id']) {
        return true;
    }
    return false;
}

/** Loose check used to decide whether to SHOW approve/reject buttons; real checks live in workflow.php. */
function can_act_as_approver($u, $r) {
    if (!$u || (int) $r['requester_id'] === (int) $u['id']) {
        return false;
    }
    if (!in_array($r['status'], approval_statuses(), true)) {
        return false;
    }
    if (is_admin($u)) {
        return true;
    }
    if ($r['current_approver_id']) {
        return (int) $r['current_approver_id'] === (int) $u['id'];
    }
    $role = role_for_step($r['current_approver_role']);
    return $role !== null && has_role($u, $role);
}

function can_edit_request($u, $r) {
    if (request_is_editable($r)) {
        return (int) $r['requester_id'] === (int) $u['id'] || is_admin($u);
    }
    // While it sits with the Procurement Manager they own its details
    // (vendor, pricing, quantities) before forwarding it on.
    if ($r['status'] === ST_PENDING_PROCUREMENT) {
        return can_act_as_approver($u, $r);
    }
    return false;
}

/**
 * SQL condition (+ params) limiting the `requests r` table to what $u may see.
 * Mirrors can_view_request().
 */
function visible_requests_sql($u) {
    if (is_admin($u) || is_senior($u) || is_procurement($u)) {
        return array('1=1', array());
    }
    $uid = (int) $u['id'];
    $parts = array(
        'r.requester_id = ?',
        'r.current_approver_id = ?',
        'EXISTS (SELECT 1 FROM request_approvals ra WHERE ra.request_id = r.id AND (ra.assigned_to_id = ? OR ra.decided_by_id = ?))',
    );
    $params = array($uid, $uid, $uid, $uid);
    if (is_finance($u)) {
        $parts[] = 'r.is_confidential = 0';
        $parts[] = "r.status IN ('" . implode("','", approved_like_statuses()) . "')";
    }
    if (is_manager($u) && $u['department_id']) {
        $parts[] = '(r.is_confidential = 0 AND r.department_id = ?)';
        $params[] = (int) $u['department_id'];
    }
    return array('(' . implode(' OR ', $parts) . ')', $params);
}

/** SQL condition on `request_approvals ra` for steps waiting on $u. */
function pending_for_user_sql($u) {
    $parts = array('ra.assigned_to_id = ?');
    $params = array((int) $u['id']);
    $map = array(STEP_FINANCE => ROLE_FINANCE, STEP_SENIOR_MANAGER => ROLE_SENIOR, STEP_PROCUREMENT_MANAGER => ROLE_PROCUREMENT);
    foreach ($map as $step => $role) {
        if (has_role($u, $role)) {
            $parts[] = '(ra.approver_role = ? AND ra.assigned_to_id IS NULL)';
            $params[] = $step;
        }
    }
    return array("ra.decision = 'PENDING' AND r.requester_id <> " . (int) $u['id'] . ' AND (' . implode(' OR ', $parts) . ')', $params);
}

function pending_approvals_count($u) {
    list($w, $p) = pending_for_user_sql($u);
    return (int) q_val('SELECT COUNT(*) FROM request_approvals ra JOIN requests r ON r.id = ra.request_id WHERE ' . $w, $p);
}

/** Requests where $u asked for more information and is waiting for the requester's reply. */
function awaiting_reply_sql($u) {
    return array(
        "r.status = 'MORE_INFO_REQUIRED' AND EXISTS (SELECT 1 FROM request_approvals ra WHERE ra.request_id = r.id AND ra.decision = 'INFO_REQUESTED' AND ra.decided_by_id = ?)",
        array((int) $u['id'])
    );
}
function awaiting_reply_count($u) {
    list($w, $p) = awaiting_reply_sql($u);
    return (int) q_val('SELECT COUNT(*) FROM requests r WHERE ' . $w, $p);
}

function shows_approvals_menu($u, $pendingCount) {
    return is_manager($u) || is_senior($u) || is_procurement($u) || is_admin($u) || $pendingCount > 0;
}

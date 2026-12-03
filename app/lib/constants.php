<?php
/**
 * ZooFlow — fixed labels and workflow configuration.
 * Everything a non-programmer might want to tweak lives here.
 */

// ---- Roles (one role per person) ---------------------------------------
const ROLE_EMPLOYEE    = 'Employee';
const ROLE_MANAGER     = 'Manager';
const ROLE_FINANCE     = 'Finance';
const ROLE_SENIOR      = 'Senior Management';
const ROLE_PROCUREMENT = 'Procurement Manager';
const ROLE_ADMIN       = 'Administrator';

function role_labels() {
    return array(
        ROLE_EMPLOYEE    => 'თანამშრომელი',
        ROLE_MANAGER     => 'დეპარტამენტის დირექტორი',
        ROLE_FINANCE     => 'ფინანსები',
        ROLE_SENIOR      => 'კომპანიის დირექტორი',
        ROLE_PROCUREMENT => 'შესყიდვების მენეჯერი',
        ROLE_ADMIN       => 'ადმინისტრატორი',
    );
}
function role_badge_colors() {
    return array(
        ROLE_EMPLOYEE => 'gray', ROLE_MANAGER => 'blue', ROLE_FINANCE => 'green',
        ROLE_SENIOR => 'orange', ROLE_PROCUREMENT => 'yellow', ROLE_ADMIN => 'red',
    );
}
// Roles that must belong to a department.
function department_required_roles() { return array(ROLE_EMPLOYEE, ROLE_MANAGER); }
// Company-wide roles (free choice of department on a request, see everything relevant).
function company_wide_roles() { return array(ROLE_FINANCE, ROLE_SENIOR, ROLE_PROCUREMENT, ROLE_ADMIN); }

// ---- Request statuses ------------------------------------------------------
const ST_DRAFT              = 'DRAFT';
const ST_SUBMITTED          = 'SUBMITTED';
const ST_PENDING_MANAGER    = 'PENDING_MANAGER_APPROVAL';
const ST_PENDING_PROCUREMENT= 'PENDING_PROCUREMENT_REVIEW';
const ST_MORE_INFO          = 'MORE_INFO_REQUIRED';
const ST_MANAGER_APPROVED   = 'MANAGER_APPROVED';
const ST_PENDING_FINANCE    = 'PENDING_FINANCE_REVIEW';
const ST_PENDING_SENIOR     = 'PENDING_SENIOR_APPROVAL';
const ST_APPROVED           = 'APPROVED';
const ST_REJECTED           = 'REJECTED';
const ST_PURCHASE_IN_PROGRESS = 'PURCHASE_IN_PROGRESS';
const ST_PURCHASED          = 'PURCHASED';
const ST_PAID               = 'PAID';
const ST_COMPLETED          = 'COMPLETED';
const ST_CANCELLED          = 'CANCELLED';

function status_labels() {
    return array(
        ST_DRAFT => 'მონახაზი',
        ST_SUBMITTED => 'გაგზავნილი',
        ST_PENDING_MANAGER => 'დეპარტამენტის დირექტორის დამტკიცების მოლოდინში',
        ST_PENDING_PROCUREMENT => 'შესყიდვების მენეჯერის დამუშავების მოლოდინში',
        ST_MORE_INFO => 'საჭიროა დამატებითი ინფორმაცია',
        ST_MANAGER_APPROVED => 'დეპარტამენტის დირექტორმა დაამტკიცა',
        ST_PENDING_FINANCE => 'ფინანსების განხილვის მოლოდინში',
        ST_PENDING_SENIOR => 'კომპანიის დირექტორის დამტკიცების მოლოდინში',
        ST_APPROVED => 'დამტკიცებული',
        ST_REJECTED => 'უარყოფილი',
        ST_PURCHASE_IN_PROGRESS => 'შესყიდვა მიმდინარეობს',
        ST_PURCHASED => 'შეძენილი',
        ST_PAID => 'გადახდილი',
        ST_COMPLETED => 'დასრულებული',
        ST_CANCELLED => 'გაუქმებული',
    );
}
function status_colors() {
    return array(
        ST_DRAFT => 'gray', ST_SUBMITTED => 'yellow', ST_PENDING_MANAGER => 'yellow',
        ST_PENDING_PROCUREMENT => 'yellow', ST_MORE_INFO => 'orange', ST_MANAGER_APPROVED => 'yellow',
        ST_PENDING_FINANCE => 'yellow', ST_PENDING_SENIOR => 'yellow', ST_APPROVED => 'green',
        ST_REJECTED => 'red', ST_PURCHASE_IN_PROGRESS => 'blue', ST_PURCHASED => 'blue',
        ST_PAID => 'blue', ST_COMPLETED => 'blue', ST_CANCELLED => 'gray',
    );
}
// Still moving through approval.
function open_statuses() {
    return array(ST_SUBMITTED, ST_PENDING_MANAGER, ST_PENDING_PROCUREMENT, ST_MORE_INFO,
                 ST_MANAGER_APPROVED, ST_PENDING_FINANCE, ST_PENDING_SENIOR);
}
// Fully approved and beyond (Finance executes these).
function approved_like_statuses() {
    return array(ST_APPROVED, ST_PURCHASE_IN_PROGRESS, ST_PURCHASED, ST_PAID, ST_COMPLETED);
}

// ---- Priority / type / currency -------------------------------------------
function priority_labels() {
    return array('LOW' => 'დაბალი', 'MEDIUM' => 'საშუალო', 'HIGH' => 'მაღალი', 'URGENT' => 'სასწრაფო');
}
function request_type_labels() {
    return array(
        'PURCHASE' => 'შესყიდვა',
        'SERVICE' => 'სერვისი',
        'SUBSCRIPTION' => 'გამოწერა / პროგრამული უზრუნველყოფა',
        'REPAIR_MAINTENANCE' => 'შეკეთება / ტექმომსახურება',
        'OTHER' => 'სხვა',
    );
}
function currency_choices() { return array('GEL', 'USD', 'EUR'); }

// ---- Approval chain --------------------------------------------------------
const STEP_DEPARTMENT_MANAGER  = 'DEPARTMENT_MANAGER';
const STEP_PROCUREMENT_MANAGER = 'PROCUREMENT_MANAGER';
const STEP_FINANCE             = 'FINANCE';
const STEP_SENIOR_MANAGER      = 'SENIOR_MANAGER';

/**
 * The approval chain every request goes through, in order.
 * (Same as the original system: department director → procurement
 * manager → company director. After that Finance executes the purchase.)
 */
function approval_chain() {
    return array(STEP_DEPARTMENT_MANAGER, STEP_PROCUREMENT_MANAGER, STEP_SENIOR_MANAGER);
}
function step_role_labels() {
    return array(
        STEP_DEPARTMENT_MANAGER => 'დეპარტამენტის დირექტორი',
        STEP_PROCUREMENT_MANAGER => 'შესყიდვების მენეჯერი',
        STEP_FINANCE => 'ფინანსები',
        STEP_SENIOR_MANAGER => 'კომპანიის დირექტორი',
        'SPECIFIC_USER' => 'კონკრეტული პირი',
    );
}
// Which request status a pending step puts the request into.
function status_for_step_role($role) {
    $map = array(
        STEP_DEPARTMENT_MANAGER => ST_PENDING_MANAGER,
        STEP_PROCUREMENT_MANAGER => ST_PENDING_PROCUREMENT,
        STEP_FINANCE => ST_PENDING_FINANCE,
        STEP_SENIOR_MANAGER => ST_PENDING_SENIOR,
    );
    return isset($map[$role]) ? $map[$role] : ST_PENDING_MANAGER;
}
// Statuses in which somebody is expected to approve.
function approval_statuses() {
    return array(ST_PENDING_MANAGER, ST_PENDING_PROCUREMENT, ST_PENDING_FINANCE, ST_PENDING_SENIOR);
}
// Which user role may act on an unassigned step.
function role_for_step($stepRole) {
    $map = array(
        STEP_FINANCE => ROLE_FINANCE,
        STEP_SENIOR_MANAGER => ROLE_SENIOR,
        STEP_PROCUREMENT_MANAGER => ROLE_PROCUREMENT,
    );
    return isset($map[$stepRole]) ? $map[$stepRole] : null;
}

const DEC_NOT_STARTED = 'NOT_STARTED';
const DEC_PENDING = 'PENDING';
const DEC_APPROVED = 'APPROVED';
const DEC_REJECTED = 'REJECTED';
const DEC_INFO_REQUESTED = 'INFO_REQUESTED';
const DEC_SKIPPED = 'SKIPPED';

function decision_labels() {
    return array(
        DEC_NOT_STARTED => 'არ დაწყებულა',
        DEC_PENDING => 'მოლოდინში',
        DEC_APPROVED => 'დამტკიცებული',
        DEC_REJECTED => 'უარყოფილი',
        DEC_INFO_REQUESTED => 'მოთხოვნილია დამატებითი ინფორმაცია',
        DEC_SKIPPED => 'გამოტოვებული',
    );
}

// ---- Attachments ----------------------------------------------------------------
function allowed_attachment_extensions() { return array('pdf', 'jpg', 'jpeg', 'png', 'xlsx', 'docx'); }
const MAX_ATTACHMENT_MB = 10;

function label_of($map, $key, $fallback = '—') {
    return isset($map[$key]) ? $map[$key] : ($key === null || $key === '' ? $fallback : $key);
}

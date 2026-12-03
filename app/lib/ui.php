<?php
/** Shared view helpers for the approved ZooFlow design. */

function icon($name, $label = null) {
    $paths = array(
        'home' => 'M3 11l9-8 9 8 M5 10v11h14V10 M9 21v-7h6v7',
        'new' => 'M12 4v16 M4 12h16',
        'mine' => 'M6 3h9l4 4v14H6z M9 12h7 M9 16h5',
        'approve' => 'M4 12l5 5L20 6',
        'reply' => 'M9 10H4l5-5 M4 10h9a7 7 0 017 7v2',
        'department' => 'M3 21h18 M5 21V7l7-4 7 4v14 M9 21v-5h6v5',
        'finance' => 'M3 7h18v13H3z M4 7l13-4 1 4 M16 12h5',
        'all' => 'M4 20V5 M4 20h17 M8 16v-4 M13 16V7 M18 16v-6',
        'team' => 'M4 20v-2a5 5 0 0110 0v2 M6 8a3 3 0 106 0 3 3 0 10-6 0 M16 5a3 3 0 010 6 M17 14a4 4 0 014 4',
        'categories' => 'M3 4h8v7H3z M14 4h7v7h-7z M3 14h8v7H3z M14 14h7v7h-7z',
        'password' => 'M5 10h14v11H5z M8 10V7a4 4 0 018 0v3',
        'search' => 'M16 16l5 5 M3 10a7 7 0 1014 0 7 7 0 10-14 0',
        'menu' => 'M3 6h18 M3 12h18 M3 18h18',
        'logout' => 'M15 17l5-5-5-5 M20 12H9 M12 21H5V3h7',
        'chevron' => 'M6 9l6 6 6-6',
        'back' => 'M15 6l-6 6 6 6',
        'arrow' => 'M4 12h16 M14 6l6 6-6 6',
        'download' => 'M12 4v11 M7 10l5 5 5-5 M5 20h14',
        'clip' => 'M15 7l-6.5 6.5a2 2 0 102.8 2.8L18 9.6a4 4 0 00-5.7-5.7L5.6 10.6a6 6 0 008.5 8.5L20.5 13',
        'more' => 'M5 12h.01 M12 12h.01 M19 12h.01',
        'check' => 'M5 12l4 4L19 7',
        'x' => 'M6 6l12 12 M18 6L6 18',
        'clock' => 'M12 7v5l3 3 M3 12a9 9 0 1018 0 9 9 0 10-18 0',
        'draft' => 'M4 20h4L19 9l-4-4L4 16z M13 7l4 4',
        'ask' => 'M9.5 9a2.5 2.5 0 015 .5c0 1.5-2.5 2-2.5 3.5 M12 17h.01 M3 12a9 9 0 1018 0 9 9 0 10-18 0',
        'cart' => 'M3 4h2l2.5 11h10L20 7H6.2 M9 20h.01 M17 20h.01',
        'paid' => 'M3 7h18v10H3z M12 10v4 M7 12h.01 M17 12h.01',
        'done' => 'M12 3l2.6 5.3 5.9.9-4.3 4.1 1 5.8L12 16.4 6.8 19.1l1-5.8L3.5 9.2l5.9-.9z',
        'stop' => 'M5 12h14',
        'user' => 'M5 20v-2a7 7 0 0114 0v2 M8 7a4 4 0 108 0 4 4 0 10-8 0',
        'lock' => 'M5 10h14v11H5z M8 10V7a4 4 0 018 0v3',
        'eye' => 'M2 12s4-7 10-7 10 7 10 7-4 7-10 7S2 12 2 12z M10 12a2 2 0 104 0 2 2 0 10-4 0',
        'info' => 'M12 8h.01 M11 12h1v5h1 M3 12a9 9 0 1018 0 9 9 0 10-18 0',
        'warn' => 'M12 9v4 M12 17h.01 M10.3 3.9L2 18a2 2 0 001.7 3h16.6a2 2 0 001.7-3L13.7 3.9a2 2 0 00-3.4 0z',
    );
    $d = isset($paths[$name]) ? $paths[$name] : $paths['info'];
    $aria = $label === null ? ' aria-hidden="true"' : ' role="img" aria-label="' . e($label) . '"';
    return '<svg class="i" viewBox="0 0 24 24"' . $aria . '><path d="' . $d . '"/></svg>';
}

/** Status shown as text + glyph; colour only reinforces it. */
function status_tag($status) {
    $map = array(
        ST_DRAFT => array('', 'draft'),
        ST_SUBMITTED => array('wait', 'clock'),
        ST_PENDING_MANAGER => array('wait', 'clock'),
        ST_PENDING_PROCUREMENT => array('wait', 'clock'),
        ST_PENDING_FINANCE => array('wait', 'clock'),
        ST_PENDING_SENIOR => array('wait', 'clock'),
        ST_MANAGER_APPROVED => array('wait', 'clock'),
        ST_MORE_INFO => array('ask', 'ask'),
        ST_APPROVED => array('ok', 'check'),
        ST_PURCHASE_IN_PROGRESS => array('ok', 'cart'),
        ST_PURCHASED => array('ok', 'cart'),
        ST_PAID => array('done', 'paid'),
        ST_COMPLETED => array('done', 'done'),
        ST_REJECTED => array('no', 'x'),
        ST_CANCELLED => array('soft', 'stop'),
    );
    $m = isset($map[$status]) ? $map[$status] : array('', 'info');
    return '<span class="tag ' . $m[0] . '">' . icon($m[1]) . e(label_of(status_labels(), $status)) . '</span>';
}

/** Short stage label for pending statuses (lists stay readable). */
function short_status($status) {
    $short = array(
        ST_PENDING_MANAGER => 'დეპ. დირექტორთან',
        ST_PENDING_PROCUREMENT => 'შესყიდვებთან',
        ST_PENDING_SENIOR => 'კომპანიის დირექტორთან',
        ST_PENDING_FINANCE => 'ფინანსებთან',
        ST_MORE_INFO => 'საჭიროა ინფორმაცია',
    );
    return isset($short[$status]) ? $short[$status] : label_of(status_labels(), $status);
}
function status_tag_short($status) {
    $html = status_tag($status);
    $full = label_of(status_labels(), $status);
    $short = short_status($status);
    if ($short === $full) {
        return $html;
    }
    return str_replace('>' . e($full) . '</span>', ' title="' . e($full) . '">' . e($short) . '</span>', $html);
}

function money_cur($v, $currency) {
    if ($v === null || $v === '') {
        return '—';
    }
    return number_format((float) $v, 2, '.', ' ') . ' ' . ($currency === 'GEL' ? '₾' : $currency);
}
function money_gel0($v) { return number_format((float) $v, 0, '.', ' ') . ' ₾'; }

function ka_month($n, $short = true) {
    $long = array(1 => 'იანვარი', 'თებერვალი', 'მარტი', 'აპრილი', 'მაისი', 'ივნისი', 'ივლისი', 'აგვისტო', 'სექტემბერი', 'ოქტომბერი', 'ნოემბერი', 'დეკემბერი');
    $abbr = array(1 => 'იან', 'თებ', 'მარ', 'აპრ', 'მაი', 'ივნ', 'ივლ', 'აგვ', 'სექ', 'ოქტ', 'ნოე', 'დეკ');
    return $short ? $abbr[(int) $n] : $long[(int) $n];
}

/** Field error helper used by every form. */
function field_error($errors, $k) {
    return isset($errors[$k]) ? '<p class="field-error" id="' . e($k) . '-error">' . e($errors[$k]) . '</p>' : '';
}
function invalid_attr($errors, $k) {
    return isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="' . e($k) . '-error"' : '';
}
function error_summary($errors, $labels) {
    if (!$errors) {
        return '';
    }
    $out = '<div class="error-summary" role="alert" tabindex="-1"><h2>შეასწორეთ მონიშნული ველები</h2><ul>';
    foreach ($errors as $k => $msg) {
        $out .= '<li><a href="#f-' . e($k) . '">' . e(isset($labels[$k]) ? $labels[$k] : $k) . '</a>: ' . e($msg) . '</li>';
    }
    return $out . '</ul></div>';
}

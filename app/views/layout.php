<?php
$__u = current_user();
$__route = route_name();
$__scope = get('scope', $__route === 'request_list' ? 'mine' : '');
$__pending = $__u ? pending_approvals_count($__u) : 0;
$__roles = role_labels();
$__title = isset($page_title) ? $page_title : 'ZooFlow';
if (!function_exists('nav_active')) {
    function nav_active($cond) { return $cond ? ' is-active' : ''; }
}
?><!doctype html>
<html lang="ka">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($__title) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/zoomart-icon.svg')) ?>">
  <link rel="preload" href="<?= e(asset('fonts/FiraGO-ExtraBold.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="preload" href="<?= e(asset('fonts/NotoSansGeorgian-400.ttf')) ?>" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('dist/output.css')) ?>?v=<?= @filemtime(ROOT_DIR . '/static/dist/output.css') ?>">
</head>
<body class="app-body min-h-screen font-sans">
<?php if ($__u): ?>
<div class="app-shell flex min-h-screen">
  <button type="button" class="sidebar-backdrop" data-sidebar-dismiss aria-label="მენიუს დახურვა" tabindex="-1" hidden></button>
  <aside id="app-sidebar" class="app-sidebar shrink-0 flex flex-col" aria-label="ნავიგაცია">
    <div class="sidebar-brand">
      <a href="<?= e(url('/')) ?>"><img src="<?= e(asset('img/zooflow.svg')) ?>" class="brand-wordmark" alt="ZooFlow"></a>
      <button type="button" class="sidebar-close" data-sidebar-dismiss aria-label="მენიუს დახურვა">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18" stroke-linecap="round"/></svg>
      </button>
    </div>
    <nav class="sidebar-nav flex-1 px-3 pb-4 space-y-1 text-sm overflow-y-auto">
      <a href="<?= e(url('/')) ?>" class="nav-link<?= nav_active($__route === 'dashboard') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        <span>დეშბორდი</span>
      </a>
      <a href="<?= e(url('/requests/new/')) ?>" class="nav-link<?= nav_active($__route === 'request_create') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <span>ახალი მოთხოვნა</span>
      </a>
      <a href="<?= e(url('/requests/', array('scope' => 'mine'))) ?>" class="nav-link<?= nav_active($__route === 'request_list' && $__scope === 'mine') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        <span>ჩემი მოთხოვნები</span>
      </a>
      <?php if (shows_approvals_menu($__u, $__pending)): ?>
      <a href="<?= e(url('/requests/', array('scope' => 'approvals'))) ?>" class="nav-link justify-between<?= nav_active($__route === 'request_list' && ($__scope === 'approvals' || $__scope === 'awaiting_reply')) ?>">
        <span class="flex items-center gap-2.5">
          <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75l1.5 1.5 4.5-4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
          <span>დასამტკიცებელი</span>
        </span>
        <?php if ($__pending): ?><span class="badge badge-yellow"><?= (int) $__pending ?></span><?php endif; ?>
      </a>
      <?php endif; ?>
      <?php if (is_manager($__u) && $__u['department_id']): ?>
      <a href="<?= e(url('/requests/', array('scope' => 'department'))) ?>" class="nav-link<?= nav_active($__route === 'request_list' && $__scope === 'department') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 9h1m-1 4h1m4-4h1m-1 4h1m-5 8v-4a1 1 0 011-1h2a1 1 0 011 1v4"/></svg>
        <span>ჩემი დეპარტამენტის მოთხოვნები</span>
      </a>
      <?php endif; ?>
      <?php if (is_finance($__u) || is_admin($__u)): ?>
      <a href="<?= e(url('/requests/', array('scope' => 'finance'))) ?>" class="nav-link<?= nav_active($__route === 'request_list' && $__scope === 'finance') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M3 6h18a1 1 0 011 1v10a1 1 0 01-1 1H3a1 1 0 01-1-1V7a1 1 0 011-1zm9 8a2 2 0 100-4 2 2 0 000 4z"/></svg>
        <span class="font-bold text-red-600">მოთხოვნები</span>
      </a>
      <?php endif; ?>
      <?php if (is_senior($__u) || is_admin($__u) || is_procurement($__u) || is_finance($__u)): ?>
      <a href="<?= e(url('/requests/', array('scope' => 'all'))) ?>" class="nav-link<?= nav_active($__route === 'request_list' && $__scope === 'all') ?>">
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17V9m6 8V5M5 21h14a1 1 0 001-1V4a1 1 0 00-1-1H5a1 1 0 00-1 1v16a1 1 0 001 1z"/></svg>
        <span>რეპორტები / ყველა მოთხოვნა</span>
      </a>
      <?php endif; ?>
      <?php if (is_admin($__u)): ?>
      <div class="pt-3 mt-3 border-t border-gray-100 space-y-0.5">
        <a href="<?= e(url('/management/team/')) ?>" class="nav-link<?= nav_active(in_array($__route, array('team_list', 'person_create', 'person_edit', 'department_create', 'department_edit'), true)) ?>">
          <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-1a4 4 0 00-4-4h-1m-5-4a4 4 0 100-8 4 4 0 000 8zm0 0v0c-3.31 0-6 1.79-6 4v1h9m-3-5a4 4 0 014-4"/></svg>
          <span>გუნდის მართვა</span>
        </a>
        <a href="<?= e(url('/management/categories/')) ?>" class="nav-link<?= nav_active($__route === 'categories') ?>">
          <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M7 7h.01M7 3h5a1.99 1.99 0 011.41.59l7 7a2 2 0 010 2.83l-7 7a2 2 0 01-2.83 0l-7-7A2 2 0 013 12V7a4 4 0 014-4z"/></svg>
          <span>კატეგორიები</span>
        </a>
      </div>
      <?php endif; ?>
    </nav>
    <div class="sidebar-motif" aria-hidden="true"><span>flow.</span><i></i></div>
    <div class="sidebar-profile px-4 py-4">
      <a href="<?= e(url('/account/password/')) ?>" class="flex items-center gap-3" title="პაროლის შეცვლა">
        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-brand-700 text-xs font-bold">
          <?= e(initials($__u['first_name'], $__u['last_name'], $__u['username'])) ?>
        </div>
        <div class="min-w-0 flex-1">
          <div class="text-sm font-medium text-gray-800 truncate"><?= e(full_name($__u)) ?></div>
          <div class="text-xs text-gray-400 truncate"><?= e(label_of($__roles, $__u['role'])) ?></div>
        </div>
      </a>
    </div>
  </aside>

  <div class="app-workspace flex-1 flex flex-col min-w-0">
    <header class="app-topbar sticky top-0 flex items-center justify-between gap-4">
      <button type="button" class="sidebar-toggle" aria-controls="app-sidebar" aria-expanded="false" aria-label="მენიუს გახსნა">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16" stroke-linecap="round"/></svg>
      </button>
      <form method="get" action="<?= e(url('/requests/')) ?>" class="topbar-search flex-1 max-w-md">
        <input type="hidden" name="scope" value="<?= e(is_company_wide($__u) ? 'all' : 'mine') ?>">
        <div class="relative">
          <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="M21 21l-4.35-4.35"/></svg>
          <input type="text" name="q" placeholder="ძებნა…" class="input topbar-search-input !pl-9" aria-label="ძებნა">
        </div>
      </form>
      <form method="post" action="<?= e(url('/logout/')) ?>">
        <?= csrf_field() ?>
        <button class="btn-ghost inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-sm">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m4 5v.5a2.5 2.5 0 01-2.5 2.5h-4A2.5 2.5 0 012 17.5v-11A2.5 2.5 0 014.5 4h4A2.5 2.5 0 0111 6.5V7"/></svg>
          <span>გასვლა</span>
        </button>
      </form>
    </header>

    <main id="main-content" class="app-main flex-1 w-full">
      <?php $__flashes = take_flashes(); if ($__flashes): ?>
        <div class="mb-5 space-y-2">
          <?php foreach ($__flashes as $__f): ?>
            <div class="rounded-xl px-4 py-3 text-sm border <?= $__f['type'] === 'error' ? 'bg-red-50 text-red-700 border-red-100' : ($__f['type'] === 'info' ? 'bg-blue-50 text-blue-800 border-blue-100' : 'bg-emerald-50 text-emerald-800 border-emerald-100') ?>" role="<?= $__f['type'] === 'error' ? 'alert' : 'status' ?>"><?= e($__f['msg']) ?></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <?= $content ?>
    </main>
  </div>
</div>
<script>
(function () {
  var sidebar = document.getElementById('app-sidebar');
  var toggle = document.querySelector('.sidebar-toggle');
  var backdrop = document.querySelector('.sidebar-backdrop');
  if (!sidebar || !toggle || !backdrop) return;
  var mobile = window.matchMedia('(max-width: 1023px)');
  var previousFocus = null;
  function setOpen(open) {
    var visible = mobile.matches && open;
    document.body.classList.toggle('nav-open', visible);
    toggle.setAttribute('aria-expanded', String(visible));
    sidebar.inert = mobile.matches && !visible;
    sidebar.setAttribute('aria-hidden', String(mobile.matches && !visible));
    backdrop.hidden = !visible;
    if (visible) {
      previousFocus = document.activeElement;
      var first = sidebar.querySelector('button, a[href]');
      if (first) first.focus();
    } else if (previousFocus) {
      previousFocus.focus();
      previousFocus = null;
    }
  }
  toggle.addEventListener('click', function () { setOpen(!document.body.classList.contains('nav-open')); });
  document.querySelectorAll('[data-sidebar-dismiss]').forEach(function (b) { b.addEventListener('click', function () { setOpen(false); }); });
  document.addEventListener('keydown', function (event) {
    if (!document.body.classList.contains('nav-open')) return;
    if (event.key === 'Escape') { event.preventDefault(); setOpen(false); return; }
    if (event.key !== 'Tab') return;
    var controls = Array.prototype.filter.call(sidebar.querySelectorAll('a[href], button:not([disabled])'), function (n) { return n.getClientRects().length; });
    var first = controls[0], last = controls[controls.length - 1];
    if (event.shiftKey && document.activeElement === first) { event.preventDefault(); if (last) last.focus(); }
    else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); if (first) first.focus(); }
  });
  if (mobile.addEventListener) { mobile.addEventListener('change', function () { setOpen(false); }); }
  setOpen(false);
})();
</script>
<?php else: ?>
<main class="min-h-screen flex items-center justify-center p-6">
  <div class="card p-8 max-w-lg w-full text-center"><?= $content ?></div>
</main>
<?php endif; ?>
</body>
</html>

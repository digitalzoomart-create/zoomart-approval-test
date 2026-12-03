<?php
$__u = current_user();
$__route = route_name();
$__scope = get('scope', $__route === 'request_list' ? 'mine' : '');
$__pending = $__u ? pending_approvals_count($__u) : 0;
$__title = isset($page_title) ? $page_title : 'ZooFlow';
$__css = ROOT_DIR . '/static/css/zooflow.css';
$__js = ROOT_DIR . '/static/js/zooflow.js';
if (!function_exists('nav_item')) {
    function nav_item($href, $iconName, $label, $active, $count = 0) {
        return '<a href="' . e($href) . '"' . ($active ? ' aria-current="page"' : '') . '>' . icon($iconName) . '<span>' . e($label) . '</span>'
            . ($count ? '<span class="count" aria-label="' . (int) $count . ' მოლოდინში">' . (int) $count . '</span>' : '') . '</a>';
    }
}
?><!doctype html>
<html lang="ka">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($__title) ?></title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/zoomart-icon.svg')) ?>">
  <link rel="preload" href="<?= e(asset('fonts/NotoSansGeorgian-400.ttf')) ?>" as="font" type="font/ttf" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/zooflow.css')) ?>?v=<?= @filemtime($__css) ?>">
  <script src="<?= e(asset('js/zooflow.js')) ?>?v=<?= @filemtime($__js) ?>" defer></script>
</head>
<body>
<?php if ($__u):
    $__companyWide = is_company_wide($__u);
    $__inList = $__route === 'request_list';
?>
<a class="skip" href="#main">მთავარ შიგთავსზე გადასვლა</a>
<button type="button" class="scrim" aria-label="მენიუს დახურვა" hidden></button>
<aside id="sidebar" class="sidebar" aria-label="ნავიგაცია">
  <a href="<?= e(url('/')) ?>" class="brand"><img src="<?= e(asset('img/zooflow-dark.svg')) ?>" alt="ZooFlow — მთავარი"></a>
  <nav class="nav" aria-label="ძირითადი მენიუ">
    <div class="nav-group">
      <span class="nav-label">სამუშაო სივრცე</span>
      <?= nav_item(url('/'), 'home', 'დეშბორდი', $__route === 'dashboard') ?>
      <?= nav_item(url('/requests/new/'), 'new', 'ახალი მოთხოვნა', $__route === 'request_create') ?>
      <?= nav_item(url('/requests/', array('scope' => 'mine')), 'mine', 'ჩემი მოთხოვნები', $__inList && $__scope === 'mine') ?>
      <?php if (shows_approvals_menu($__u, $__pending)): ?>
        <?= nav_item(url('/requests/', array('scope' => 'approvals')), 'approve', 'დასამტკიცებელი', $__inList && in_array($__scope, array('approvals', 'awaiting_reply'), true), $__pending) ?>
      <?php endif; ?>
      <?php if (is_manager($__u) && $__u['department_id']): ?>
        <?= nav_item(url('/requests/', array('scope' => 'department')), 'department', 'ჩემი დეპარტამენტი', $__inList && $__scope === 'department') ?>
      <?php endif; ?>
    </div>
    <?php if ($__companyWide): ?>
    <div class="nav-group">
      <span class="nav-label">ფინანსები</span>
      <?php if (is_finance($__u) || is_admin($__u)): ?>
        <?= nav_item(url('/requests/', array('scope' => 'finance')), 'finance', 'ფინანსების რიგი', $__inList && $__scope === 'finance') ?>
      <?php endif; ?>
      <?= nav_item(url('/requests/', array('scope' => 'all')), 'all', 'ყველა მოთხოვნა', $__inList && $__scope === 'all') ?>
    </div>
    <?php endif; ?>
    <?php if (is_admin($__u)): ?>
    <div class="nav-group">
      <span class="nav-label">ადმინისტრირება</span>
      <?= nav_item(url('/management/team/'), 'team', 'გუნდის მართვა', in_array($__route, array('team_list', 'person_create', 'person_edit', 'department_create', 'department_edit'), true)) ?>
      <?= nav_item(url('/management/categories/'), 'categories', 'კატეგორიები', $__route === 'categories') ?>
    </div>
    <?php endif; ?>
  </nav>
  <div class="sidebar-foot">Zoomart-ის შიდა სისტემა</div>
</aside>

<div class="workspace">
  <header class="topbar">
    <button type="button" class="menu-toggle" aria-controls="sidebar" aria-expanded="false" aria-label="მენიუს გახსნა"><?= icon('menu') ?></button>
    <form class="search" method="get" action="<?= e(url('/requests/')) ?>" role="search">
      <input type="hidden" name="scope" value="<?= e($__companyWide ? 'all' : 'mine') ?>">
      <label>
        <?= icon('search') ?>
        <span class="sr-only">ძებნა: <?= $__companyWide ? 'ყველა მოთხოვნაში' : 'ჩემს მოთხოვნებში' ?></span>
        <input type="search" name="q" placeholder="ნომერი, სათაური ან მომწოდებელი…" value="<?= $__inList ? e(get('q')) : '' ?>">
        <span class="scope" aria-hidden="true"><?= $__companyWide ? 'ყველა მოთხოვნა' : 'ჩემი მოთხოვნები' ?></span>
      </label>
    </form>
    <div class="account">
      <span class="clock" title="თბილისის დრო"><?= date('H:i') ?></span>
      <div class="menu">
        <button type="button" class="menu-button" data-menu aria-expanded="false" aria-controls="account-menu" aria-haspopup="true">
          <span class="avatar" aria-hidden="true"><?= e(initials($__u['first_name'], $__u['last_name'], $__u['username'])) ?></span>
          <span class="who"><b><?= e(full_name($__u)) ?></b><small><?= e(label_of(role_labels(), $__u['role'])) ?></small></span>
          <?= icon('chevron') ?><span class="sr-only">ანგარიშის მენიუ</span>
        </button>
        <div class="popover" id="account-menu" hidden>
          <a href="<?= e(url('/account/password/')) ?>"><?= icon('password') ?>პაროლის შეცვლა</a>
          <hr>
          <form method="post" action="<?= e(url('/logout/')) ?>">
            <?= csrf_field() ?>
            <button type="submit"><?= icon('logout') ?>გასვლა</button>
          </form>
        </div>
      </div>
    </div>
  </header>

  <main id="main" class="page" tabindex="-1">
    <?php $__flashes = take_flashes(); if ($__flashes): ?>
    <div class="notices">
      <?php foreach ($__flashes as $__f):
          $__cls = $__f['type'] === 'error' ? 'error' : ($__f['type'] === 'info' ? 'info' : 'ok'); ?>
      <div class="notice <?= $__cls ?>" role="<?= $__cls === 'error' ? 'alert' : 'status' ?>"><?= icon($__cls === 'error' ? 'warn' : ($__cls === 'ok' ? 'check' : 'info')) ?><span><?= e($__f['msg']) ?></span></div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= $content ?>
  </main>
</div>
<?php else: ?>
<main id="main" class="page" style="padding:24px 16px"><?= $content ?></main>
<?php endif; ?>
</body>
</html>

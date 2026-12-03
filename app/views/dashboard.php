<?php
$page_title = 'დეშბორდი — ZooFlow';
$S = status_labels();
$C = status_colors();
$STEP = step_role_labels();
$isSenior = is_senior($u);
?>
<div class="page-view page-dashboard">
<section class="dashboard-hero">
<div class="dashboard-hero-copy">
<h1 class="page-title text-2xl font-bold tracking-tight <?= $isSenior ? 'mb-8' : 'mb-1' ?>">კეთილი იყოს თქვენი მობრძანება, <?= e(full_name($u)) ?></h1>
<?php if (!$isSenior): ?>
<p class="text-sm text-gray-500 mb-8">აი, რა ხდება თქვენს მოთხოვნებთან დაკავშირებით დღეს.</p>
<?php endif; ?>
</div>
<div class="dashboard-hero-art" aria-hidden="true"><div class="hero-orbit"></div><div class="hero-brand-card"><div class="hero-brand-graphic"></div><span></span></div></div>
</section>

<?php if (!$isSenior): ?>
<section class="dashboard-section mb-8">
  <h2 class="section-label mb-3">ჩემი მოთხოვნები</h2>
  <div class="stat-grid grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <div class="stat-card">
      <div class="flex items-center justify-between mb-2">
        <div class="icon-chip bg-gray-100 text-gray-500">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
      </div>
      <div class="stat-value text-2xl font-bold tracking-tight"><?= (int) $my_draft ?></div>
      <div class="text-sm text-gray-500">მონახაზი</div>
    </div>
    <div class="stat-card stat-pending">
      <div class="flex items-center justify-between mb-2">
        <div class="icon-chip bg-amber-50 text-amber-600">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
      </div>
      <div class="stat-value text-2xl font-bold tracking-tight text-amber-600"><?= (int) $my_pending ?></div>
      <div class="text-sm text-gray-500">მოლოდინში</div>
    </div>
    <div class="stat-card">
      <div class="flex items-center justify-between mb-2">
        <div class="icon-chip bg-emerald-50 text-emerald-600">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75l1.5 1.5 4.5-4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
      </div>
      <div class="stat-value text-2xl font-bold tracking-tight text-emerald-600"><?= (int) $my_approved ?></div>
      <div class="text-sm text-gray-500">დამტკიცებული</div>
    </div>
    <div class="stat-card">
      <div class="flex items-center justify-between mb-2">
        <div class="icon-chip bg-red-50 text-red-600">
          <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </div>
      </div>
      <div class="stat-value text-2xl font-bold tracking-tight text-red-600"><?= (int) $my_rejected ?></div>
      <div class="text-sm text-gray-500">უარყოფილი</div>
    </div>
  </div>
  <div class="card request-feed mt-5 overflow-hidden">
    <?php foreach ($my_recent as $r): ?>
    <a href="<?= e(url('/requests/' . $r['id'] . '/')) ?>" class="request-feed-row flex items-center justify-between gap-4 transition-colors">
      <div class="min-w-0">
        <div class="text-sm font-medium truncate"><?= e($r['title']) ?></div>
        <div class="text-xs text-gray-400"><?= e($r['request_number']) ?> &middot; <?= e(money($r['estimated_cost'])) ?> <?= e($r['currency']) ?></div>
      </div>
      <span class="badge badge-<?= e(label_of($C, $r['status'], 'gray')) ?> shrink-0 ml-3"><?= e(label_of($S, $r['status'])) ?></span>
    </a>
    <?php endforeach; ?>
    <?php if (!$my_recent): ?>
    <div class="px-5 py-8 text-sm text-gray-500 text-center">ჯერ არ გაქვთ მოთხოვნები — <a href="<?= e(url('/requests/new/')) ?>" class="text-brand-600 font-medium hover:underline">შექმენით პირველი</a>.</div>
    <?php endif; ?>
  </div>
</section>
<?php endif; ?>

<?php if ($approvals_waiting !== null): ?>
<section class="dashboard-section mb-8">
  <h2 class="section-label mb-3">ჩემი დამტკიცების მოლოდინში (<?= (int) $approvals_waiting ?>)</h2>
  <div class="card request-feed approval-feed overflow-hidden">
    <?php foreach ($approvals_recent as $r): ?>
    <a href="<?= e(url('/requests/' . $r['id'] . '/')) ?>" class="request-feed-row flex items-center justify-between gap-4 transition-colors">
      <div class="min-w-0">
        <div class="text-sm font-medium truncate"><?= e($r['title']) ?></div>
        <div class="text-xs text-gray-400"><?= e($r['request_number']) ?> &middot; <?= e(name_of($r['requester_id'])) ?> &middot; <?= e(money($r['estimated_cost'])) ?> <?= e($r['currency']) ?></div>
      </div>
      <span class="badge badge-yellow shrink-0 ml-3"><?= e(label_of($STEP, $r['step_role'])) ?></span>
    </a>
    <?php endforeach; ?>
    <?php if (!$approvals_recent): ?>
    <div class="px-5 py-8 text-sm text-gray-500 text-center">თქვენი დამტკიცების მოლოდინში არაფერია.</div>
    <?php endif; ?>
  </div>
  <?php if (!empty($awaiting_reply)): ?>
  <a href="<?= e(url('/requests/', array('scope' => 'awaiting_reply'))) ?>" class="card mt-3 px-5 py-4 flex items-center justify-between gap-4 text-sm hover:text-brand-700">
    <span><span class="badge badge-orange mr-2"><?= (int) $awaiting_reply ?></span>მოთხოვნა ელოდება მომთხოვნელის პასუხს თქვენს შეკითხვაზე</span>
    <span aria-hidden="true">→</span>
  </a>
  <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($finance !== null): ?>
<section class="dashboard-section mb-8">
  <h2 class="section-label mb-3">ფინანსები</h2>
  <div class="stat-grid grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
    <a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => 'APPROVED'))) ?>" class="stat-card stat-pending"><div class="stat-value text-2xl font-bold tracking-tight"><?= (int) $finance['awaiting'] ?></div><div class="text-sm text-gray-500">ფინანსების მოლოდინში</div></a>
    <a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => 'PURCHASE_IN_PROGRESS'))) ?>" class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight"><?= (int) $finance['in_progress'] ?></div><div class="text-sm text-gray-500">შესყიდვა მიმდინარეობს</div></a>
    <a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => 'PURCHASED'))) ?>" class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight"><?= (int) $finance['awaiting_payment'] ?></div><div class="text-sm text-gray-500">გადახდის მოლოდინში</div></a>
    <div class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight"><?= e(money0($finance['paid_month'])) ?></div><div class="text-sm text-gray-500">გადახდილი ამ თვეში (GEL)</div></div>
  </div>
</section>
<?php endif; ?>

<?php if ($mgmt !== null): ?>
<section class="dashboard-section mb-8">
  <h2 class="section-label mb-3">ხარჯების ანალიტიკა</h2>
  <div class="stat-grid grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-4">
    <div class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight"><?= e(money0($mgmt['total_requested'])) ?></div><div class="text-sm text-gray-500">სულ მოთხოვნილი</div></div>
    <div class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight text-emerald-600"><?= e(money0($mgmt['total_approved'])) ?></div><div class="text-sm text-gray-500">სულ დამტკიცებული</div></div>
    <div class="stat-card"><div class="stat-value text-2xl font-bold tracking-tight text-blue-600"><?= e(money0($mgmt['total_paid'])) ?></div><div class="text-sm text-gray-500">სულ გადახდილი</div></div>
    <div class="stat-card stat-pending"><div class="stat-value text-2xl font-bold tracking-tight text-amber-600"><?= e(money0($mgmt['pending_amount'])) ?></div><div class="text-sm text-gray-500">დამტკიცების მოლოდინში (თანხა)</div></div>
  </div>
  <div class="grid md:grid-cols-3 gap-4">
    <div class="card analytics-card p-5">
      <div class="text-sm font-semibold mb-3">ხარჯები დეპარტამენტების მიხედვით</div>
      <?php foreach ($mgmt['by_department'] as $d): ?>
        <div class="flex justify-between text-sm py-1.5 border-b border-gray-50 last:border-0"><span class="text-gray-600"><?= e($d['name'] ?: '—') ?></span><span class="font-medium"><?= e(money0($d['total'])) ?></span></div>
      <?php endforeach; ?>
    </div>
    <div class="card analytics-card p-5">
      <div class="text-sm font-semibold mb-3">ხარჯები კატეგორიების მიხედვით</div>
      <?php foreach ($mgmt['by_category'] as $c): ?>
        <div class="flex justify-between text-sm py-1.5 border-b border-gray-50 last:border-0"><span class="text-gray-600"><?= e($c['name'] ?: '—') ?></span><span class="font-medium"><?= e(money0($c['total'])) ?></span></div>
      <?php endforeach; ?>
    </div>
    <div class="card analytics-card p-5">
      <div class="text-sm font-semibold mb-3">უმსხვილესი მოთხოვნები</div>
      <?php foreach ($mgmt['largest'] as $r): ?>
        <a href="<?= e(url('/requests/' . $r['id'] . '/')) ?>" class="flex justify-between text-sm py-1.5 border-b border-gray-50 last:border-0 hover:text-brand-700"><span class="text-gray-600"><?= e(truncate($r['title'], 22)) ?></span><span class="font-medium"><?= e(money($r['estimated_cost'])) ?></span></a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>
</div>

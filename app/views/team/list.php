<?php
$page_title = 'გუნდის მართვა — ZooFlow';
$R = role_labels();
$B = role_badge_colors();
$personRow = function ($person, $isDirector) use ($R, $B, $u) {
    $id = (int) $person['id'];
    $role = !empty($person['is_superuser']) && !$person['role'] ? ROLE_ADMIN : $person['role'];
    ob_start(); ?>
      <div class="team-person-row flex flex-wrap items-center justify-between gap-4 px-5 py-4<?= (int) $person['is_active'] ? '' : ' opacity-50' ?>">
        <div>
          <div class="text-sm font-medium"><?= e(full_name($person)) ?><?= $isDirector ? ' <span class="text-xs text-gray-400">(დირექტორი)</span>' : '' ?></div>
          <div class="text-xs text-gray-500"><?= e($person['username']) ?><?= $person['email'] ? ' &middot; ' . e($person['email']) : '' ?><?= !empty($person['must_change_password']) ? ' &middot; <span class="text-amber-600">დროებითი პაროლი</span>' : '' ?></div>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <span class="badge badge-<?= e(label_of($B, $role, 'gray')) ?>"><?= e(label_of($R, $role)) ?></span>
          <?php if (!(int) $person['is_active']): ?><span class="badge badge-gray">არააქტიური</span><?php endif; ?>
          <a href="<?= e(url('/management/team/' . $id . '/edit/')) ?>" class="text-sm text-brand-600 hover:underline">რედაქტირება</a>
          <form method="post" action="<?= e(url('/management/team/' . $id . '/reset-password/')) ?>" onsubmit="return confirm('შევუქმნათ <?= e(addslashes(full_name($person))) ?>-ს ახალი დროებითი პაროლი? ძველი პაროლი აღარ იმუშავებს.');">
            <?= csrf_field() ?>
            <button type="submit" class="text-sm text-gray-600 hover:underline">პაროლის აღდგენა</button>
          </form>
          <?php if ($id !== (int) $u['id']): ?>
          <form method="post" action="<?= e(url('/management/team/' . $id . '/toggle-active/')) ?>">
            <?= csrf_field() ?>
            <button type="submit" class="text-sm <?= (int) $person['is_active'] ? 'text-red-600' : 'text-emerald-600' ?> hover:underline"><?= (int) $person['is_active'] ? 'დეაქტივაცია' : 'გააქტიურება' ?></button>
          </form>
          <?php endif; ?>
        </div>
      </div>
    <?php return ob_get_clean();
};
?>
<div class="page-view page-team">
<div class="flex items-center justify-between mb-1">
  <h1 class="page-title text-2xl font-bold tracking-tight">გუნდის მართვა</h1>
</div>
<p class="text-sm text-gray-500 mb-6">აქ დაამატებთ თანამშრომლებს, დანიშნავთ დეპარტამენტის დირექტორებს, მართავთ როლებს და აღადგენთ დავიწყებულ პაროლებს.</p>

<?php if ($temp_password): ?>
<div class="card p-5 mb-6 !border-amber-100 bg-amber-50/60" role="status">
  <div class="text-sm font-semibold text-amber-900 mb-2">ახალი დროებითი პაროლი — <?= e($temp_password['name']) ?></div>
  <div class="text-sm">მომხმარებელი: <code class="font-medium"><?= e($temp_password['username']) ?></code></div>
  <div class="text-sm">დროებითი პაროლი: <code class="font-bold text-lg tracking-wider select-all"><?= e($temp_password['password']) ?></code></div>
  <p class="text-xs text-gray-600 mt-2">ეს პაროლი მხოლოდ ახლა ჩანს — გადაეცით პირადად. პირველივე შესვლისას სისტემა სთხოვს საკუთარი პაროლის დაყენებას.</p>
</div>
<?php endif; ?>

<div class="team-toolbar flex flex-wrap gap-2 mb-8">
  <a href="<?= e(url('/management/team/new/')) ?>" class="btn btn-primary">+ ახალი თანამშრომელი</a>
  <a href="<?= e(url('/management/departments/new/')) ?>" class="btn btn-secondary">+ ახალი დეპარტამენტი</a>
  <a href="<?= e(url('/management/categories/')) ?>" class="btn btn-secondary ml-auto">კატეგორიების მართვა</a>
</div>

<?php foreach ($departments as $dept): $list = isset($members[$dept['id']]) ? $members[$dept['id']] : array(); $mgr = $dept['manager_id'] ? user_by_id($dept['manager_id']) : null; ?>
<section class="mb-5">
  <div class="card overflow-hidden">
    <div class="team-department-heading flex flex-wrap items-start justify-between gap-4 px-5 py-5 bg-gray-50/60 border-b border-gray-50">
      <div>
        <h2 class="font-semibold"><?= e($dept['name']) ?></h2>
        <?php if ($mgr): ?>
          <p class="text-sm text-gray-500">დირექტორი: <span class="font-medium text-gray-700"><?= e(full_name($mgr)) ?></span></p>
        <?php else: ?>
          <p class="text-sm text-amber-600">დირექტორი ჯერ არ არის დანიშნული — ამ დეპარტამენტს ვერავინ დაუმტკიცებს მოთხოვნებს.</p>
        <?php endif; ?>
      </div>
      <a href="<?= e(url('/management/departments/' . $dept['id'] . '/edit/')) ?>" class="text-sm text-brand-600 font-medium hover:underline shrink-0">დეპარტამენტის რედაქტირება</a>
    </div>
    <div class="divide-y divide-gray-50">
      <?php foreach ($list as $person): ?>
        <?= $personRow($person, (int) $person['id'] === (int) $dept['manager_id']) ?>
      <?php endforeach; ?>
      <?php if (!$list): ?><div class="px-5 py-4 text-sm text-gray-500">ამ დეპარტამენტში ჯერ არავინაა დამატებული.</div><?php endif; ?>
    </div>
  </div>
</section>
<?php endforeach; ?>
<?php if (!$departments): ?><p class="text-sm text-gray-500 mb-6">ჯერ არცერთი დეპარტამენტი არ გაქვთ — დაამატეთ ზემოთ ღილაკით.</p><?php endif; ?>

<section class="mb-8">
  <h2 class="section-label mb-3">კომპანიის მასშტაბის როლები</h2>
  <p class="text-xs text-gray-500 mb-3">ფინანსები, კომპანიის დირექტორი, შესყიდვების მენეჯერი და ადმინისტრატორები — დეპარტამენტს არ საჭიროებენ.</p>
  <div class="card divide-y divide-gray-50">
    <?php foreach ($company_wide as $person): ?>
      <?= $personRow($person, false) ?>
    <?php endforeach; ?>
    <?php if (!$company_wide): ?><div class="px-5 py-4 text-sm text-gray-500">ჯერ არავინაა დამატებული.</div><?php endif; ?>
  </div>
</section>

<?php if ($inactive_departments): ?>
<section>
  <h2 class="section-label mb-3">არააქტიური დეპარტამენტები</h2>
  <div class="card divide-y divide-gray-50">
    <?php foreach ($inactive_departments as $d): ?>
    <div class="flex items-center justify-between px-5 py-3 text-sm"><span class="text-gray-500"><?= e($d['name']) ?></span><a class="text-brand-600 hover:underline" href="<?= e(url('/management/departments/' . $d['id'] . '/edit/')) ?>">რედაქტირება</a></div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>
</div>

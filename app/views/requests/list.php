<?php
$page_title = $title . ' — ZooFlow';
$S = status_labels();
$C = status_colors();
$P = priority_labels();
$filterKeys = array('q', 'status', 'department', 'category', 'priority', 'date_from', 'date_to');
$current = array('scope' => $scope);
$hasFilter = false;
foreach ($filterKeys as $k) {
    if (get($k) !== '') {
        $current[$k] = get($k);
        $hasFilter = true;
    }
}
?>
<div class="page-view page-requests">
<div class="page-heading flex flex-wrap items-start justify-between mb-6 gap-4">
  <h1 class="page-title text-2xl font-bold tracking-tight"><?= e($title) ?></h1>
  <div class="page-actions flex flex-wrap items-center gap-2">
    <?php if ($can_export): ?>
    <a href="<?= e(url('/requests/export/', $current)) ?>" class="btn btn-secondary">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
      <span>ექსელში გადმოწერა</span>
    </a>
    <?php endif; ?>
    <a href="<?= e(url('/requests/new/')) ?>" class="btn btn-primary">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
      <span>ახალი მოთხოვნა</span>
    </a>
  </div>
</div>

<?php if ($approval_tabs): ?>
<div class="flex flex-wrap gap-2 mb-5" role="tablist" aria-label="დასამტკიცებელი">
  <a role="tab" aria-selected="<?= $scope === 'approvals' ? 'true' : 'false' ?>" href="<?= e(url('/requests/', array('scope' => 'approvals'))) ?>" class="btn <?= $scope === 'approvals' ? 'btn-primary' : 'btn-secondary' ?>">ელოდება ჩემს გადაწყვეტილებას · <?= (int) $pending_count ?></a>
  <a role="tab" aria-selected="<?= $scope === 'awaiting_reply' ? 'true' : 'false' ?>" href="<?= e(url('/requests/', array('scope' => 'awaiting_reply'))) ?>" class="btn <?= $scope === 'awaiting_reply' ? 'btn-primary' : 'btn-secondary' ?>">ელოდება მომთხოვნელის პასუხს · <?= (int) $awaiting_count ?></a>
</div>
<?php if ($scope === 'awaiting_reply'): ?>
<p class="text-sm text-gray-500 mb-5">აქ ჩანს მოთხოვნები, რომლებზეც თქვენ მოითხოვეთ დამატებითი ინფორმაცია. მომთხოვნელის პასუხის შემდეგ ისინი ავტომატურად დაბრუნდება „ელოდება ჩემს გადაწყვეტილებას“ ჩანართში.</p>
<?php endif; ?>
<?php endif; ?>

<form method="get" action="<?= e(url('/requests/')) ?>" class="card request-filters p-5 mb-6 grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
  <input type="hidden" name="scope" value="<?= e($scope) ?>">
  <input type="text" name="q" value="<?= e(get('q')) ?>" placeholder="ძებნა…" class="input sm:col-span-2" aria-label="ძებნა">
  <select name="status" class="input" aria-label="სტატუსი">
    <option value="">ყველა სტატუსი</option>
    <?php foreach ($S as $value => $label): ?><option value="<?= e($value) ?>"<?= get('status') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <?php if ($show_department_filter): ?>
  <select name="department" class="input" aria-label="დეპარტამენტი">
    <option value="">ყველა დეპარტამენტი</option>
    <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= get('department') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
  </select>
  <?php endif; ?>
  <select name="category" class="input" aria-label="კატეგორია">
    <option value="">ყველა კატეგორია</option>
    <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= get('category') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
  </select>
  <select name="priority" class="input" aria-label="პრიორიტეტი">
    <option value="">ყველა პრიორიტეტი</option>
    <?php foreach ($P as $value => $label): ?><option value="<?= e($value) ?>"<?= get('priority') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
  </select>
  <div>
    <label class="text-xs text-gray-400 mb-1 block" for="f-date-from">თარიღიდან</label>
    <input id="f-date-from" type="date" name="date_from" value="<?= e(get('date_from')) ?>" class="input">
  </div>
  <div>
    <label class="text-xs text-gray-400 mb-1 block" for="f-date-to">თარიღამდე</label>
    <input id="f-date-to" type="date" name="date_to" value="<?= e(get('date_to')) ?>" class="input">
  </div>
  <div class="sm:col-span-2 xl:col-span-4 flex flex-wrap items-center gap-2 pt-2">
    <button class="btn btn-secondary">ფილტრის გამოყენება</button>
    <?php if ($hasFilter): ?>
    <a href="<?= e(url('/requests/', array('scope' => $scope))) ?>" class="btn-ghost text-sm px-3 py-2 rounded-lg">ფილტრის გასუფთავება</a>
    <?php endif; ?>
    <span class="text-xs text-gray-400 ml-auto">სულ: <?= (int) $total ?></span>
  </div>
</form>

<div class="card data-card overflow-hidden">
  <div class="overflow-x-auto">
  <table class="modern requests-table min-w-full">
    <thead>
      <tr>
        <th>მოთხოვნის №</th>
        <th>სათაური</th>
        <th>მომთხოვნელი</th>
        <th>დეპარტამენტი</th>
        <th>თანხა</th>
        <th>პრიორიტეტი</th>
        <th>სტატუსი</th>
        <th>განახლდა</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-gray-50">
      <?php foreach ($rows as $r): $link = url('/requests/' . $r['id'] . '/'); ?>
      <tr class="request-table-row cursor-pointer" tabindex="0" role="link" data-href="<?= e($link) ?>">
        <td data-label="მოთხოვნის №" class="font-medium text-gray-900"><a href="<?= e($link) ?>"><?= e($r['request_number']) ?></a></td>
        <td data-label="სათაური"><?= e($r['title']) ?></td>
        <td data-label="მომთხოვნელი"><?= e(full_name($r)) ?></td>
        <td data-label="დეპარტამენტი"><?= e($r['department_name'] ?: '—') ?></td>
        <td data-label="თანხა"><?= e(money($r['estimated_cost'])) ?> <?= e($r['currency']) ?></td>
        <td data-label="პრიორიტეტი"><?= e(label_of($P, $r['priority'])) ?></td>
        <td data-label="სტატუსი"><span class="badge badge-<?= e(label_of($C, $r['status'], 'gray')) ?>"><?= e(label_of($S, $r['status'])) ?></span></td>
        <td data-label="განახლდა" class="text-gray-400"><?= e(fmt_date($r['updated_at'])) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
      <tr><td colspan="8" class="px-4 py-16 text-center text-gray-500">
        <svg class="h-10 w-10 mx-auto mb-3 text-gray-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 13h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        მოთხოვნები ვერ მოიძებნა.
      </td></tr>
      <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php if ($pages > 1): ?>
<div class="pagination flex flex-wrap items-center gap-2 mt-5 text-sm">
  <?php if ($page > 1): ?><a class="btn btn-secondary" href="<?= e(url('/requests/', array_merge($current, array('page' => $page - 1)))) ?>">წინა</a><?php endif; ?>
  <span class="px-3 py-2 text-gray-500">გვერდი <?= (int) $page ?> / <?= (int) $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-secondary" href="<?= e(url('/requests/', array_merge($current, array('page' => $page + 1)))) ?>">შემდეგი</a><?php endif; ?>
</div>
<?php endif; ?>
</div>
<script>
document.querySelectorAll('tr[data-href]').forEach(function (row) {
  row.addEventListener('click', function (ev) { if (ev.target.closest('a')) return; window.location = row.getAttribute('data-href'); });
  row.addEventListener('keydown', function (ev) { if (ev.key === 'Enter' || ev.key === ' ') { ev.preventDefault(); window.location = row.getAttribute('data-href'); } });
});
</script>

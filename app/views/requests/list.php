<?php
$page_title = $title . ' — ZooFlow';
$S = status_labels();
$P = priority_labels();
$filterKeys = array('q', 'status', 'department', 'category', 'priority', 'date_from', 'date_to');
$moreKeys = array('department', 'category', 'priority', 'date_from', 'date_to');
$current = array('scope' => $scope);
$hasFilter = false;
$moreOpen = false;
foreach ($filterKeys as $k) {
    if (get($k) !== '') {
        $current[$k] = get($k);
        $hasFilter = true;
        if (in_array($k, $moreKeys, true)) {
            $moreOpen = true;
        }
    }
}
$searchLabels = array(
    'mine' => 'ჩემს მოთხოვნებში ძებნა',
    'approvals' => 'დასამტკიცებელში ძებნა',
    'awaiting_reply' => 'პასუხის მოლოდინში ძებნა',
    'department' => 'დეპარტამენტის მოთხოვნებში ძებნა',
    'finance' => 'ფინანსების რიგში ძებნა',
    'all' => 'ყველა მოთხოვნაში ძებნა',
);
$searchLabel = isset($searchLabels[$scope]) ? $searchLabels[$scope] : 'ძებნა';
?>
<div class="page-head">
  <div>
    <h1><?= e($title) ?></h1>
    <?php if ($scope === 'awaiting_reply'): ?>
      <p>მოთხოვნები, რომლებზეც დამატებითი ინფორმაცია მოითხოვეთ. პასუხის შემდეგ ისინი თავად დაბრუნდება თქვენს რიგში.</p>
    <?php elseif ($scope === 'approvals'): ?>
      <p>მოთხოვნები, რომლებიც თქვენს გადაწყვეტილებას ელოდება.</p>
    <?php endif; ?>
  </div>
  <div class="page-actions">
    <?php if ($can_export): ?>
    <a href="<?= e(url('/requests/export/', $current)) ?>" class="btn"><?= icon('download') ?>ექსელში გადმოწერა</a>
    <?php endif; ?>
    <a href="<?= e(url('/requests/new/')) ?>" class="btn btn-primary"><?= icon('new') ?>ახალი მოთხოვნა</a>
  </div>
</div>

<?php if ($approval_tabs): ?>
<nav class="tabs" aria-label="დასამტკიცებელი">
  <a href="<?= e(url('/requests/', array('scope' => 'approvals'))) ?>"<?= $scope === 'approvals' ? ' aria-current="page"' : '' ?>>ელოდება ჩემს გადაწყვეტილებას <span class="count"><?= (int) $pending_count ?></span></a>
  <a href="<?= e(url('/requests/', array('scope' => 'awaiting_reply'))) ?>"<?= $scope === 'awaiting_reply' ? ' aria-current="page"' : '' ?>>ელოდება მომთხოვნის პასუხს <span class="count"><?= (int) $awaiting_count ?></span></a>
</nav>
<?php endif; ?>

<section class="panel" aria-labelledby="results-title">
  <div class="panel-head">
    <h2 id="results-title">რეესტრი</h2>
    <span class="result-count" role="status"><?= $total === 1 ? '1 მოთხოვნა' : (int) $total . ' მოთხოვნა' ?></span>
  </div>

  <form method="get" action="<?= e(url('/requests/')) ?>">
    <input type="hidden" name="scope" value="<?= e($scope) ?>">
    <div class="toolbar">
      <label class="grow" for="list-q"><?= e($searchLabel) ?>
        <input id="list-q" type="search" name="q" value="<?= e(get('q')) ?>" placeholder="ნომერი, სათაური ან მომწოდებელი">
      </label>
      <label for="list-status">სტატუსი
        <select id="list-status" name="status">
          <option value="">ყველა სტატუსი</option>
          <?php foreach ($S as $value => $label): ?><option value="<?= e($value) ?>"<?= get('status') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
        </select>
      </label>
      <button type="submit" class="btn btn-ink">ძებნა</button>
      <?php if ($hasFilter): ?>
        <a class="btn btn-quiet" href="<?= e(url('/requests/', array('scope' => $scope))) ?>">გასუფთავება</a>
      <?php endif; ?>
    </div>
    <details class="filters"<?= $moreOpen ? ' open' : '' ?>>
      <summary>დამატებითი ფილტრები</summary>
      <div class="fields three">
        <?php if ($show_department_filter): ?>
        <label class="field" for="list-department"><span>დეპარტამენტი</span>
          <select id="list-department" name="department">
            <option value="">ყველა დეპარტამენტი</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= get('department') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <?php endif; ?>
        <label class="field" for="list-category"><span>კატეგორია</span>
          <select id="list-category" name="category">
            <option value="">ყველა კატეგორია</option>
            <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= get('category') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="field" for="list-priority"><span>პრიორიტეტი</span>
          <select id="list-priority" name="priority">
            <option value="">ყველა პრიორიტეტი</option>
            <?php foreach ($P as $value => $label): ?><option value="<?= e($value) ?>"<?= get('priority') === $value ? ' selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="field" for="list-from"><span>თარიღიდან</span>
          <input id="list-from" type="date" name="date_from" value="<?= e(get('date_from')) ?>">
        </label>
        <label class="field" for="list-to"><span>თარიღამდე</span>
          <input id="list-to" type="date" name="date_to" value="<?= e(get('date_to')) ?>">
        </label>
      </div>
      <button type="submit" class="btn btn-sm">ფილტრის გამოყენება</button>
    </details>
  </form>

  <?php if ($rows): ?>
  <div class="table-wrap">
    <table class="register">
      <caption class="sr-only"><?= e($title) ?>, გვერდი <?= (int) $page ?> / <?= (int) $pages ?></caption>
      <thead>
        <tr>
          <th scope="col">მოთხოვნა</th>
          <th scope="col" class="opt">მომთხოვნი</th>
          <th scope="col" class="opt">დეპარტამენტი</th>
          <th scope="col" class="opt">პრიორიტეტი</th>
          <th scope="col">სტატუსი</th>
          <th scope="col" class="num">თანხა</th>
          <th scope="col" class="opt">განახლდა</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $r): ?>
        <tr>
          <td><a href="<?= e(url('/requests/' . (int) $r['id'] . '/')) ?>"><?= e(truncate($r['title'], 70)) ?></a><small><?= e($r['request_number'] ?: 'მონახაზი') ?></small></td>
          <td class="opt"><?= e(full_name($r)) ?></td>
          <td class="opt"><?= e($r['department_name'] ?: '—') ?></td>
          <td class="opt"><?= e(label_of($P, $r['priority'])) ?></td>
          <td><?= status_tag_short($r['status']) ?></td>
          <td class="num"><?= e(money_cur($r['estimated_cost'], $r['currency'])) ?></td>
          <td class="opt"><small><?= e(fmt_date($r['updated_at'])) ?></small></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php elseif ($hasFilter): ?>
    <p class="empty">ამ ფილტრით მოთხოვნა ვერ მოიძებნა. <a href="<?= e(url('/requests/', array('scope' => $scope))) ?>">ფილტრების გასუფთავება</a></p>
  <?php elseif ($scope === 'mine'): ?>
    <p class="empty">ჯერ მოთხოვნა არ შეგიქმნიათ. <a href="<?= e(url('/requests/new/')) ?>">შექმენით პირველი</a></p>
  <?php elseif ($scope === 'approvals'): ?>
    <p class="empty">ახლა არაფერი ელოდება თქვენს გადაწყვეტილებას.</p>
  <?php else: ?>
    <p class="empty">აქ ჯერ მოთხოვნები არ არის.</p>
  <?php endif; ?>

  <?php if ($pages > 1): ?>
  <nav class="pager" aria-label="გვერდები">
    <span>გვერდი <?= (int) $page ?> / <?= (int) $pages ?></span>
    <span class="page-actions">
      <?php if ($page > 1): ?><a class="btn btn-sm" href="<?= e(url('/requests/', array_merge($current, array('page' => $page - 1)))) ?>" rel="prev"><?= icon('back') ?>წინა</a><?php endif; ?>
      <?php if ($page < $pages): ?><a class="btn btn-sm" href="<?= e(url('/requests/', array_merge($current, array('page' => $page + 1)))) ?>" rel="next">შემდეგი<?= icon('arrow') ?></a><?php endif; ?>
    </span>
  </nav>
  <?php endif; ?>
</section>

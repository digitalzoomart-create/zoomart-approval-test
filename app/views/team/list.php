<?php
$page_title = 'გუნდის მართვა — ZooFlow';
$R = role_labels();
$personRow = function ($person, $isDirector) use ($R, $u) {
    $id = (int) $person['id'];
    $active = (int) $person['is_active'];
    $role = !empty($person['is_superuser']) && !$person['role'] ? ROLE_ADMIN : $person['role'];
    $name = full_name($person);
    ob_start(); ?>
    <li class="person<?= $active ? '' : ' inactive' ?>">
      <span class="avatar" aria-hidden="true"><?= e(initials($person['first_name'], $person['last_name'], $person['username'])) ?></span>
      <div>
        <span class="name"><?= e($name) ?></span>
        <small><?= e($person['username']) ?><?= $person['email'] ? ' · ' . e($person['email']) : '' ?></small>
      </div>
      <div class="person-tags">
        <?php if ($isDirector): ?><span class="tag ok"><?= icon('department') ?>დირექტორი</span><?php endif; ?>
        <span class="tag"><?= e(label_of($R, $role)) ?></span>
        <?php if (!empty($person['must_change_password'])): ?><span class="tag ask"><?= icon('password') ?>დროებითი პაროლი</span><?php endif; ?>
        <?php if (!$active): ?><span class="tag soft"><?= icon('stop') ?>არააქტიური</span><?php endif; ?>
      </div>
      <div class="person-actions">
        <a class="btn btn-sm" href="<?= e(url('/management/team/' . $id . '/edit/')) ?>">რედაქტირება<span class="sr-only">: <?= e($name) ?></span></a>
        <details class="more">
          <summary aria-label="სხვა მოქმედებები: <?= e($name) ?>"><?= icon('more') ?></summary>
          <div class="popover">
            <form method="post" action="<?= e(url('/management/team/' . $id . '/reset-password/')) ?>">
              <?= csrf_field() ?>
              <button type="submit" data-confirm="<?= e('შევუქმნათ ' . $name . '-ს ახალი დროებითი პაროლი? ძველი პაროლი აღარ იმუშავებს.') ?>"><?= icon('password') ?>პაროლის აღდგენა</button>
            </form>
            <?php if ($id !== (int) $u['id']): ?>
            <form method="post" action="<?= e(url('/management/team/' . $id . '/toggle-active/')) ?>">
              <?= csrf_field() ?>
              <?php if ($active): ?>
                <button type="submit" class="link-danger" data-confirm="<?= e('დავადეაქტივოთ ' . $name . '? სისტემაში შესვლას ვეღარ შეძლებს.') ?>"><?= icon('stop') ?>დეაქტივაცია</button>
              <?php else: ?>
                <button type="submit"><?= icon('check') ?>გააქტიურება</button>
              <?php endif; ?>
            </form>
            <?php endif; ?>
          </div>
        </details>
      </div>
    </li>
    <?php return ob_get_clean();
};
?>
<div class="page-head">
  <div>
    <h1>გუნდის მართვა</h1>
    <p>თანამშრომლები, დეპარტამენტის დირექტორები, როლები და პაროლების აღდგენა.</p>
  </div>
  <div class="page-actions">
    <a href="<?= e(url('/management/categories/')) ?>" class="btn"><?= icon('categories') ?>კატეგორიები</a>
    <a href="<?= e(url('/management/departments/new/')) ?>" class="btn"><?= icon('department') ?>ახალი დეპარტამენტი</a>
    <a href="<?= e(url('/management/team/new/')) ?>" class="btn btn-primary"><?= icon('new') ?>ახალი თანამშრომელი</a>
  </div>
</div>

<?php if ($temp_password): ?>
<div class="notice ok" role="status" style="margin-bottom:var(--gap)">
  <?= icon('password') ?>
  <div>
    <b>ახალი დროებითი პაროლი — <?= e($temp_password['name']) ?></b>
    <p>მომხმარებელი: <b><?= e($temp_password['username']) ?></b></p>
    <span class="temp-pass" id="temp-pass"><?= e($temp_password['password']) ?></span>
    <p class="hint" style="margin-top:6px">პაროლი მხოლოდ ახლა ჩანს — გადაეცით პირადად. პირველივე შესვლისას სისტემა საკუთარი პაროლის დაყენებას მოსთხოვს.</p>
  </div>
</div>
<?php endif; ?>

<?php foreach ($departments as $dept):
    $list = isset($members[$dept['id']]) ? $members[$dept['id']] : array();
    $mgr = $dept['manager_id'] ? user_by_id($dept['manager_id']) : null; ?>
<section class="panel dept" aria-labelledby="dept-<?= (int) $dept['id'] ?>">
  <div class="dept-head">
    <div>
      <h2 id="dept-<?= (int) $dept['id'] ?>"><?= e($dept['name']) ?></h2>
      <?php if ($mgr): ?>
        <p>დირექტორი: <b><?= e(full_name($mgr)) ?></b> · <?= count($list) ?> თანამშრომელი</p>
      <?php else: ?>
        <p class="warn"><?= icon('warn') ?> დირექტორი არ არის დანიშნული — ამ დეპარტამენტის მოთხოვნებს ვერავინ დაამტკიცებს.</p>
      <?php endif; ?>
    </div>
    <a href="<?= e(url('/management/departments/' . (int) $dept['id'] . '/edit/')) ?>" class="btn btn-sm btn-quiet">დეპარტამენტის რედაქტირება</a>
  </div>
  <?php if ($list): ?>
  <ul>
    <?php foreach ($list as $person): ?><?= $personRow($person, (int) $person['id'] === (int) $dept['manager_id']) ?><?php endforeach; ?>
  </ul>
  <?php else: ?>
    <p class="empty" style="padding:14px 20px">ამ დეპარტამენტში ჯერ არავინაა.</p>
  <?php endif; ?>
</section>
<?php endforeach; ?>
<?php if (!$departments): ?><p class="empty">დეპარტამენტი ჯერ არ არის — დაამატეთ ზემოთ ღილაკით.</p><?php endif; ?>

<section class="panel dept" aria-labelledby="dept-company">
  <div class="dept-head">
    <div>
      <h2 id="dept-company">კომპანიის მასშტაბის როლები</h2>
      <p>ფინანსები, კომპანიის დირექტორი, შესყიდვები და ადმინისტრატორები — დეპარტამენტს არ საჭიროებენ.</p>
    </div>
  </div>
  <?php if ($company_wide): ?>
  <ul>
    <?php foreach ($company_wide as $person): ?><?= $personRow($person, false) ?><?php endforeach; ?>
  </ul>
  <?php else: ?>
    <p class="empty" style="padding:14px 20px">ჯერ არავინაა დამატებული.</p>
  <?php endif; ?>
</section>

<?php if ($inactive_departments): ?>
<section class="panel" aria-labelledby="dept-off">
  <h2 id="dept-off">არააქტიური დეპარტამენტები</h2>
  <ul class="entries">
    <?php foreach ($inactive_departments as $d): ?>
    <li class="entry"><span class="muted"><?= e($d['name']) ?></span><a class="link" href="<?= e(url('/management/departments/' . (int) $d['id'] . '/edit/')) ?>">რედაქტირება</a></li>
    <?php endforeach; ?>
  </ul>
</section>
<?php endif; ?>

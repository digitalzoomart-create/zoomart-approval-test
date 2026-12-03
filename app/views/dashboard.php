<?php
$page_title = 'დეშბორდი — ZooFlow';
$STEP = step_role_labels();
$isApprover = $approvals_waiting !== null;
$companyWide = is_company_wide($u);
$listScope = $companyWide ? 'all' : (is_manager($u) && $u['department_id'] ? 'department' : 'mine');
$listLabel = $companyWide ? 'ყველა მოთხოვნა' : ($listScope === 'department' ? 'ჩემი დეპარტამენტი' : 'ჩემი მოთხოვნები');
$execUrl = (is_finance($u) || is_admin($u)) ? url('/requests/', array('scope' => 'finance')) : url('/requests/', array('scope' => $listScope, 'status' => ST_APPROVED));
$hour = (int) date('G');
$greet = $hour < 12 ? 'დილა მშვიდობისა' : ($hour < 18 ? 'გამარჯობა' : 'საღამო მშვიდობისა');
?>
<div class="page-head">
  <div>
    <h1><?= e($greet) ?>, <?= e($u['first_name'] ?: full_name($u)) ?></h1>
    <p><?= e(date('j')) ?> <?= e(ka_month((int) date('n'), false)) ?> · <?= $isApprover && $approvals_waiting ? 'თქვენ გელოდებათ ' . (int) $approvals_waiting . ' გადაწყვეტილება' : 'აი, რა ხდება დღეს' ?></p>
  </div>
  <div class="page-actions">
    <a class="btn btn-primary" href="<?= e(url('/requests/new/')) ?>"><?= icon('new') ?>ახალი მოთხოვნა</a>
  </div>
</div>

<section class="kpis" aria-label="მთავარი მაჩვენებლები">
  <?php if ($isApprover): ?>
  <a class="kpi feature" href="<?= e(url('/requests/', array('scope' => 'approvals'))) ?>">
    <span class="kpi-top">დასამტკიცებელი<?= icon('approve') ?></span>
    <strong><?= (int) $approvals_waiting ?></strong>
    <small><?= $awaiting_reply ? (int) $awaiting_reply . ' ელოდება მომთხოვნის პასუხს' : 'გადაწყვეტილება თქვენზეა' ?></small>
  </a>
  <?php else: ?>
  <a class="kpi feature" href="<?= e(url('/requests/', array('scope' => 'mine'))) ?>">
    <span class="kpi-top">ჩემი ღია მოთხოვნები<?= icon('clock') ?></span>
    <strong><?= (int) $my_pending ?></strong>
    <small>განხილვის პროცესში</small>
  </a>
  <?php endif; ?>
  <a class="kpi" href="<?= e(url('/requests/', array('scope' => $listScope))) ?>">
    <span class="kpi-top">სულ მოთხოვნები<?= icon('mine') ?></span>
    <strong><?= (int) $visible_total ?></strong>
    <small><?= e($listLabel) ?> · მონახაზების გარეშე</small>
  </a>
  <a class="kpi" href="<?= e($execUrl) ?>">
    <span class="kpi-top">შესასრულებელი<?= icon('cart') ?></span>
    <strong><?= (int) $in_execution ?></strong>
    <small>დამტკიცებული, შესყიდვის ეტაპზე</small>
  </a>
  <div class="kpi">
    <span class="kpi-top">გადახდილი ამ თვეში<?= icon('paid') ?></span>
    <strong class="num"><?= e(money_gel0($paid_month_visible)) ?></strong>
    <small><?= e(ka_month((int) date('n'), false)) ?> · ლარში</small>
  </div>
</section>

<div class="split">
  <section class="panel" aria-labelledby="chart-title">
    <div class="panel-head">
      <div>
        <h2 id="chart-title">მოთხოვნილი თანხა</h2>
        <p>თვეების მიხედვით · ლარში, მონახაზებისა და გაუქმებულის გარეშე</p>
      </div>
      <label><span class="sr-only">პერიოდი</span>
        <select id="chart-period" class="select-sm">
          <option value="3">3 თვე</option>
          <option value="6" selected>6 თვე</option>
          <option value="12">12 თვე</option>
        </select>
      </label>
    </div>
    <div id="spend-chart" data-series="<?= e(json_encode($series, JSON_UNESCAPED_UNICODE)) ?>">
      <p class="chart-value" aria-live="polite"></p>
      <div class="bars" role="group" aria-label="თვიური ჯამები"></div>
      <div class="axis" aria-hidden="true"></div>
    </div>
    <noscript>
      <ul class="entries"><?php foreach (array_slice($series, -6) as $s): ?><li class="entry"><span><?= e($s['l']) ?></span><span class="num"><?= e(money_gel0($s['v'])) ?></span></li><?php endforeach; ?></ul>
    </noscript>
  </section>

  <section class="panel queue" aria-labelledby="queue-title">
    <?php if ($isApprover): ?>
      <div class="panel-head">
        <div><h2 id="queue-title">თქვენი რიგი</h2><p>უძველესი პირველია</p></div>
        <a class="link" href="<?= e(url('/requests/', array('scope' => 'approvals'))) ?>">ყველა</a>
      </div>
      <?php if ($approvals_recent): ?>
      <ul class="entries">
        <?php foreach ($approvals_recent as $r): ?>
        <li class="entry">
          <div>
            <a href="<?= e(url('/requests/' . (int) $r['id'] . '/')) ?>"><?= e(truncate($r['title'], 60)) ?></a>
            <small><?= e($r['request_number']) ?> · <?= e(label_of($STEP, $r['step_role'])) ?></small>
          </div>
          <div class="amount"><span class="num"><?= e(money_cur($r['estimated_cost'], $r['currency'])) ?></span><small><?= e(fmt_date($r['submitted_at'] ?: $r['created_at'])) ?></small></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
        <p class="empty">ახლა არაფერი გელოდებათ. ახალ მოთხოვნაზე ელფოსტით შეგატყობინებთ.</p>
      <?php endif; ?>
      <?php if ($awaiting_reply): ?>
        <p class="hint" style="margin-top:10px"><a class="link" href="<?= e(url('/requests/', array('scope' => 'awaiting_reply'))) ?>"><?= (int) $awaiting_reply ?> მოთხოვნა ელოდება მომთხოვნის პასუხს</a></p>
      <?php endif; ?>
    <?php else: ?>
      <div class="panel-head">
        <div><h2 id="queue-title">ჩემი ღია მოთხოვნები</h2><p>რომელ ეტაპზეა თითოეული</p></div>
        <a class="link" href="<?= e(url('/requests/', array('scope' => 'mine'))) ?>">ყველა</a>
      </div>
      <?php if ($my_open_list): ?>
      <ul class="entries">
        <?php foreach ($my_open_list as $r): ?>
        <li class="entry">
          <div>
            <a href="<?= e(url('/requests/' . (int) $r['id'] . '/')) ?>"><?= e(truncate($r['title'], 60)) ?></a>
            <small><?= e($r['request_number']) ?></small>
          </div>
          <div class="amount"><?= status_tag_short($r['status']) ?></div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
        <p class="empty">ღია მოთხოვნა არ გაქვთ. <a href="<?= e(url('/requests/new/')) ?>">შექმენით ახალი</a></p>
      <?php endif; ?>
    <?php endif; ?>
  </section>
</div>

<div class="split <?= $finance ? 'even' : '' ?>">
  <section class="panel" aria-labelledby="mine-title">
    <div class="panel-head">
      <div><h2 id="mine-title">ჩემი მოთხოვნები</h2><p>ბოლოს განახლებული</p></div>
      <a class="link" href="<?= e(url('/requests/', array('scope' => 'mine'))) ?>">ყველა</a>
    </div>
    <div class="mini-stats">
      <a href="<?= e(url('/requests/', array('scope' => 'mine', 'status' => ST_DRAFT))) ?>"><b><?= (int) $my_draft ?></b><span>მონახაზი</span></a>
      <div><b><?= (int) $my_pending ?></b><span>მოლოდინში</span></div>
      <div><b><?= (int) $my_approved ?></b><span>დამტკიცებული</span></div>
      <a href="<?= e(url('/requests/', array('scope' => 'mine', 'status' => ST_REJECTED))) ?>"><b><?= (int) $my_rejected ?></b><span>უარყოფილი</span></a>
    </div>
    <?php if ($my_recent): ?>
    <ul class="entries">
      <?php foreach ($my_recent as $r): ?>
      <li class="entry">
        <div>
          <a href="<?= e(url('/requests/' . (int) $r['id'] . '/')) ?>"><?= e(truncate($r['title'], 60)) ?></a>
          <small><?= e($r['request_number'] ?: 'მონახაზი') ?> · <?= e(fmt_date($r['updated_at'])) ?></small>
        </div>
        <div class="amount"><?= status_tag_short($r['status']) ?></div>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?>
      <p class="empty">ჯერ მოთხოვნა არ შეგიქმნიათ. <a href="<?= e(url('/requests/new/')) ?>">დაიწყეთ პირველით</a></p>
    <?php endif; ?>
  </section>

  <?php if ($finance): ?>
  <section class="panel" aria-labelledby="fin-title">
    <div class="panel-head">
      <div><h2 id="fin-title">ფინანსები</h2><p>დამტკიცებულის შესრულება</p></div>
      <a class="link" href="<?= e(url('/requests/', array('scope' => 'finance'))) ?>">რიგი</a>
    </div>
    <ul class="entries">
      <li class="entry"><div><a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => ST_APPROVED))) ?>">დამტკიცებული — შესასყიდი</a><small>შესყიდვის დაწყებას ელოდება</small></div><b class="num"><?= (int) $finance['awaiting'] ?></b></li>
      <li class="entry"><div><a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => ST_PURCHASE_IN_PROGRESS))) ?>">შესყიდვა მიმდინარეობს</a><small>მომწოდებელთან მუშაობა</small></div><b class="num"><?= (int) $finance['in_progress'] ?></b></li>
      <li class="entry"><div><a href="<?= e(url('/requests/', array('scope' => 'finance', 'status' => ST_PURCHASED))) ?>">შეძენილი — გადასახდელი</a><small>გადახდის აღრიცხვას ელოდება</small></div><b class="num"><?= (int) $finance['awaiting_payment'] ?></b></li>
      <li class="entry"><div><span>გადახდილი ამ თვეში</span><small>ყველა ვალუტა, ნომინალით</small></div><b class="num"><?= e(money0($finance['paid_month'])) ?></b></li>
    </ul>
  </section>
  <?php endif; ?>
</div>

<?php if ($mgmt):
    $maxDept = 0; foreach ($mgmt['by_department'] as $d) { $maxDept = max($maxDept, (float) $d['total']); }
    $maxCat = 0; foreach ($mgmt['by_category'] as $d) { $maxCat = max($maxCat, (float) $d['total']); }
?>
<h2 class="section-title">ანალიტიკა · მთელი კომპანია</h2>
<section class="kpis" aria-label="კომპანიის ჯამები">
  <div class="kpi"><span class="kpi-top">მოთხოვნილი</span><strong class="num"><?= e(money0($mgmt['total_requested'])) ?></strong><small>მონახაზების გარეშე</small></div>
  <div class="kpi"><span class="kpi-top">დამტკიცებული</span><strong class="num"><?= e(money0($mgmt['total_approved'])) ?></strong><small>შესრულების ჩათვლით</small></div>
  <div class="kpi"><span class="kpi-top">გადახდილი</span><strong class="num"><?= e(money0($mgmt['total_paid'])) ?></strong><small>ფაქტობრივი თანხა</small></div>
  <div class="kpi"><span class="kpi-top">განხილვაში</span><strong class="num"><?= e(money0($mgmt['pending_amount'])) ?></strong><small>ღია მოთხოვნები</small></div>
</section>
<div class="split three">
  <section class="panel" aria-labelledby="dept-title">
    <h2 id="dept-title">დეპარტამენტები</h2>
    <?php if ($mgmt['by_department']): ?>
    <div class="ranks">
      <?php foreach ($mgmt['by_department'] as $d): ?>
      <div class="rank-row">
        <div><span><?= e($d['name'] ?: '—') ?></span><span class="num"><?= e(money0($d['total'])) ?></span></div>
        <div class="rank-track"><div class="rank-fill" style="width:<?= $maxDept ? max(2, round((float) $d['total'] / $maxDept * 100)) : 0 ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="empty">მონაცემი ჯერ არ არის.</p><?php endif; ?>
  </section>
  <section class="panel" aria-labelledby="cat-title">
    <h2 id="cat-title">კატეგორიები</h2>
    <?php if ($mgmt['by_category']): ?>
    <div class="ranks">
      <?php foreach ($mgmt['by_category'] as $d): ?>
      <div class="rank-row">
        <div><span><?= e($d['name'] ?: 'კატეგორიის გარეშე') ?></span><span class="num"><?= e(money0($d['total'])) ?></span></div>
        <div class="rank-track"><div class="rank-fill" style="width:<?= $maxCat ? max(2, round((float) $d['total'] / $maxCat * 100)) : 0 ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php else: ?><p class="empty">მონაცემი ჯერ არ არის.</p><?php endif; ?>
  </section>
  <section class="panel" aria-labelledby="top-title">
    <h2 id="top-title">უდიდესი მოთხოვნები</h2>
    <?php if ($mgmt['largest']): ?>
    <ul class="entries">
      <?php foreach ($mgmt['largest'] as $r): ?>
      <li class="entry">
        <div><a href="<?= e(url('/requests/' . (int) $r['id'] . '/')) ?>"><?= e(truncate($r['title'], 44)) ?></a><small><?= e($r['request_number']) ?></small></div>
        <span class="amount num"><?= e(money_cur($r['estimated_cost'], $r['currency'])) ?></span>
      </li>
      <?php endforeach; ?>
    </ul>
    <?php else: ?><p class="empty">მონაცემი ჯერ არ არის.</p><?php endif; ?>
  </section>
</div>
<?php endif; ?>

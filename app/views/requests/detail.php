<?php
$page_title = ($obj['request_number'] ?: 'მოთხოვნა') . ' — ZooFlow';
$P = priority_labels();
$T = request_type_labels();
$STEP = step_role_labels();
$DEC = decision_labels();
$base = '/requests/' . (int) $obj['id'] . '/';
$st = $obj['status'];
$isRequester = (int) $obj['requester_id'] === (int) $u['id'];

// Back link: return to the exact list the user came from (same site only), else their own list.
$scopeNames = array('mine' => 'ჩემი მოთხოვნები', 'approvals' => 'დასამტკიცებელი', 'awaiting_reply' => 'პასუხის მოლოდინში',
    'department' => 'ჩემი დეპარტამენტი', 'finance' => 'ფინანსების რიგი', 'all' => 'ყველა მოთხოვნა');
$backQuery = array('scope' => 'mine');
$ref = isset($_SERVER['HTTP_REFERER']) ? parse_url($_SERVER['HTTP_REFERER']) : null;
$listPath = parse_url(url('/requests/'), PHP_URL_PATH);
if ($ref && isset($ref['host'], $ref['path']) && isset($_SERVER['HTTP_HOST'])
    && strtolower($ref['host']) === strtolower(preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'])) && $ref['path'] === $listPath) {
    parse_str(isset($ref['query']) ? $ref['query'] : '', $rq);
    $keep = array();
    foreach (array('scope', 'q', 'status', 'department', 'category', 'priority', 'date_from', 'date_to', 'page') as $k) {
        if (isset($rq[$k]) && is_string($rq[$k]) && $rq[$k] !== '') {
            $keep[$k] = $rq[$k];
        }
    }
    if (isset($keep['scope']) && isset($scopeNames[$keep['scope']])) {
        $backQuery = $keep;
    }
}
$backLabel = $scopeNames[$backQuery['scope']];

$current = null;
$asked = null;
foreach ($timeline as $s) {
    if ($s['decision'] === DEC_PENDING && !$current) { $current = $s; }
    if ($s['decision'] === DEC_INFO_REQUESTED) { $asked = $s; }
}
$dot = array(
    DEC_APPROVED => array('ok', 'check'), DEC_REJECTED => array('no', 'x'), DEC_INFO_REQUESTED => array('ask', 'ask'),
    DEC_PENDING => array('now', 'clock'), DEC_SKIPPED => array('', 'stop'), DEC_NOT_STARTED => array('', 'stop'),
);
$hasRailAction = $can_act || $can_submit || $can_complete || ($is_finance_user && in_array($st, array(ST_APPROVED, ST_PURCHASE_IN_PROGRESS, ST_PURCHASED), true));
?>
<a class="crumb" href="<?= e(url('/requests/', $backQuery)) ?>"><?= icon('back') ?><?= e($backLabel) ?></a>

<section class="panel detail-head" aria-labelledby="req-title">
  <div>
    <h1 id="req-title"><?= e($obj['title']) ?></h1>
    <div class="meta">
      <?= status_tag($st) ?>
      <span><?= e($obj['request_number'] ?: 'მონახაზი') ?></span>
      <span aria-hidden="true">·</span>
      <span>პრიორიტეტი: <?= e(label_of($P, $obj['priority'])) ?></span>
      <?php if ((int) $obj['is_confidential']): ?><span class="tag soft"><?= icon('lock') ?>კონფიდენციალური</span><?php endif; ?>
    </div>
  </div>
  <div class="detail-amount">
    <small>სავარაუდო ღირებულება</small>
    <strong><?= e(money_cur($obj['estimated_cost'], $obj['currency'])) ?></strong>
    <?php if ($obj['actual_cost'] !== null): ?><small>ფაქტობრივი: <span class="num"><?= e(money_cur($obj['actual_cost'], $obj['currency'])) ?></span></small><?php endif; ?>
  </div>
</section>

<div class="detail-grid">
  <div class="stack">
    <?php if ($st === ST_MORE_INFO && $isRequester): ?>
    <div class="callout" role="status">
      <b>თქვენგან დამატებით ინფორმაციას ელოდებიან</b>
      <?php if ($asked && $asked['comment']): ?><p>„<?= e($asked['comment']) ?>“ — <?= e(name_of($asked['decided_by_id'])) ?></p><?php endif; ?>
      <p class="hint" style="color:inherit;margin-top:6px">შეასწორეთ მოთხოვნა ან უპასუხეთ განხილვაში, შემდეგ დააჭირეთ „ხელახლა გაგზავნას“.</p>
    </div>
    <?php endif; ?>

    <section class="panel" aria-labelledby="about-title">
      <h2 id="about-title">მოთხოვნის შესახებ</h2>
      <div class="block" style="margin-top:12px">
        <h3>ბიზნეს დასაბუთება</h3>
        <p class="prose"><?= e($obj['business_justification']) ?></p>
      </div>
      <div class="block">
        <h3>აღწერა</h3>
        <p class="prose"><?= e($obj['description']) ?></p>
      </div>
      <?php if ($obj['notes']): ?>
      <div class="block">
        <h3>შენიშვნები</h3>
        <p class="prose"><?= e($obj['notes']) ?></p>
      </div>
      <?php endif; ?>
      <div class="block">
        <dl class="facts" style="margin-top:0">
          <div><dt>მომთხოვნი</dt><dd><?= e(full_name($requester)) ?></dd></div>
          <div><dt>დეპარტამენტი</dt><dd><?= e($department ? $department['name'] : '—') ?></dd></div>
          <div><dt>კატეგორია</dt><dd><?= e($category ? $category['name'] : '—') ?></dd></div>
          <div><dt>ტიპი</dt><dd><?= e(label_of($T, $obj['request_type'])) ?></dd></div>
          <div><dt>რაოდენობა</dt><dd class="num"><?= (int) $obj['quantity'] ?></dd></div>
          <div><dt>საჭიროა თარიღამდე</dt><dd><?= e($obj['required_by_date'] ? fmt_date($obj['required_by_date']) : '—') ?></dd></div>
          <div><dt>მომწოდებელი</dt><dd><?php if ($obj['vendor_url']): ?><a class="link" href="<?= e($obj['vendor_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($obj['vendor_name'] ?: $obj['vendor_url']) ?></a><?php else: ?><?= e($obj['vendor_name'] ?: '—') ?><?php endif; ?></dd></div>
          <div><dt>პროდუქტის / სერვისის ბმული</dt><dd><?php if ($obj['product_url']): ?><a class="link" href="<?= e($obj['product_url']) ?>" target="_blank" rel="noopener noreferrer">ბმულის გახსნა</a><?php else: ?>—<?php endif; ?></dd></div>
          <?php if ($payment): ?>
          <div><dt>ინვოისის №</dt><dd><?= e($payment['invoice_number'] ?: '—') ?></dd></div>
          <div><dt>გადახდის თარიღი</dt><dd><?= e($payment['payment_date'] ? fmt_date($payment['payment_date']) : '—') ?></dd></div>
          <?php endif; ?>
        </dl>
      </div>
    </section>

    <section class="panel" aria-labelledby="files-title">
      <h2 id="files-title">დანართები</h2>
      <?php if ($attachments): ?>
      <ul style="margin-top:10px">
        <?php foreach ($attachments as $a): ?>
        <li class="file-row">
          <?php if ($a['stored_name'] !== '' && is_file(STORAGE_DIR . '/uploads/' . $a['stored_name'])): ?>
            <a href="<?= e(url($base . 'attachments/' . (int) $a['id'] . '/download/')) ?>"><?= icon('clip') ?><span><?= e($a['original_filename']) ?></span></a>
          <?php else: ?>
            <span><span class="gone"><?= e($a['original_filename']) ?></span> <small>(ფაილი მიუწვდომელია)</small></span>
          <?php endif; ?>
          <small><?= e(name_of($a['uploaded_by_id'])) ?> · <?= e(fmt_dt($a['uploaded_at'])) ?></small>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
        <p class="empty">ჯერ დანართი არ არის.</p>
      <?php endif; ?>
      <form method="post" enctype="multipart/form-data" class="upload">
        <?= csrf_field() ?>
        <label for="att-file" class="sr-only">ასატვირთი ფაილი</label>
        <input id="att-file" type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx" required aria-describedby="att-hint">
        <button type="submit" name="upload_attachment" value="1" class="btn"><?= icon('clip') ?>ატვირთვა</button>
      </form>
      <p class="hint" id="att-hint" style="margin-top:6px">PDF, JPG, PNG, XLSX, DOCX — მაქსიმუმ <?= (int) MAX_ATTACHMENT_MB ?> მბ.</p>
    </section>

    <section class="panel" aria-labelledby="talk-title">
      <h2 id="talk-title">განხილვა</h2>
      <?php if ($comments): ?>
      <ul style="margin-top:10px">
        <?php foreach ($comments as $c): ?>
        <li class="comment">
          <span class="avatar" aria-hidden="true"><?= e(initials($c['first_name'], $c['last_name'], $c['username'])) ?></span>
          <div>
            <b><?= e(full_name($c)) ?></b> <small><?= e(fmt_dt($c['created_at'])) ?></small>
            <p class="prose"><?= e($c['message']) ?></p>
          </div>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php else: ?>
        <p class="empty">ჯერ კომენტარი არ არის.</p>
      <?php endif; ?>
      <form method="post" class="composer">
        <?= csrf_field() ?>
        <label for="comment-message" class="sr-only">კომენტარი</label>
        <textarea id="comment-message" name="message" rows="2" placeholder="დაწერეთ კომენტარი…" required></textarea>
        <button type="submit" name="post_comment" value="1" class="btn btn-ink">გაგზავნა</button>
      </form>
    </section>
  </div>

  <aside class="rail" aria-label="მოქმედებები და ისტორია">
    <?php if ($hasRailAction || $can_edit || $can_cancel): ?>
    <section class="panel rail-act" aria-labelledby="act-title">
      <h2 id="act-title"><?= $can_act ? 'თქვენი გადაწყვეტილება' : 'შემდეგი ნაბიჯი' ?></h2>
      <?php if ($current): ?>
      <div class="step-now">
        <small>მიმდინარე ეტაპი</small>
        <b><?= e(label_of($STEP, $current['approver_role'])) ?><?= $current['assigned_to_id'] ? ' — ' . e(name_of($current['assigned_to_id'])) : '' ?></b>
      </div>
      <?php endif; ?>

      <?php if ($can_act): ?>
      <form method="post" class="action-form" id="decision-form">
        <?= csrf_field() ?>
        <label class="field" for="decision-comment"><span>კომენტარი</span>
          <textarea id="decision-comment" name="comment" rows="3" aria-describedby="decision-comment-hint"></textarea>
          <small class="hint" id="decision-comment-hint">სავალდებულოა უარყოფისა და დამატებითი ინფორმაციის მოთხოვნისას.</small>
          <p class="field-error" id="decision-comment-error" role="alert" hidden>ამ მოქმედებისთვის კომენტარი სავალდებულოა.</p>
        </label>
        <button type="submit" formaction="<?= e(url($base . 'approve/')) ?>" class="btn btn-primary"><?= icon('check') ?>დამტკიცება</button>
        <div class="action-row">
          <button type="submit" formaction="<?= e(url($base . 'request-info/')) ?>" class="btn" data-needs-comment="decision-comment"><?= icon('ask') ?>ინფორმაციის მოთხოვნა</button>
          <button type="submit" formaction="<?= e(url($base . 'reject/')) ?>" class="btn btn-danger" data-needs-comment="decision-comment" data-confirm="უარვყოთ ეს მოთხოვნა? მომთხოვნი შეტყობინებას მიიღებს."><?= icon('x') ?>უარყოფა</button>
        </div>
        <span class="busy-status hint" role="status"></span>
      </form>
      <?php endif; ?>

      <?php if ($is_finance_user && $st === ST_APPROVED): ?>
      <p class="hint" style="margin-top:8px">დამტკიცებულია — მზადაა შესასყიდად.</p>
      <form method="post" class="action-form" action="<?= e(url($base . 'finance/purchase-in-progress/')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= icon('cart') ?>შესყიდვის დაწყება</button></form>
      <?php endif; ?>
      <?php if ($is_finance_user && $st === ST_PURCHASE_IN_PROGRESS): ?>
      <p class="hint" style="margin-top:8px">შესყიდვა მიმდინარეობს.</p>
      <form method="post" class="action-form" action="<?= e(url($base . 'finance/purchased/')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= icon('cart') ?>მონიშვნა შეძენილად</button></form>
      <?php endif; ?>
      <?php if ($is_finance_user && $st === ST_PURCHASED): ?>
      <form method="post" class="action-form" action="<?= e(url($base . 'finance/paid/')) ?>">
        <?= csrf_field() ?>
        <label class="field" for="p-amount"><span>ფაქტობრივი თანხა (<?= e($obj['currency']) ?>)</span>
          <input id="p-amount" type="number" step="0.01" min="0" inputmode="decimal" name="actual_amount" value="<?= e($payment ? $payment['actual_amount'] : $obj['estimated_cost']) ?>">
        </label>
        <label class="field" for="p-invoice"><span>ინვოისის №</span>
          <input id="p-invoice" type="text" maxlength="100" name="invoice_number" value="<?= e($payment ? $payment['invoice_number'] : '') ?>">
        </label>
        <label class="field" for="p-date"><span>გადახდის თარიღი</span>
          <input id="p-date" type="date" name="payment_date" value="<?= e($payment && $payment['payment_date'] ? $payment['payment_date'] : date('Y-m-d')) ?>">
        </label>
        <button type="submit" class="btn btn-primary"><?= icon('paid') ?>მონიშვნა გადახდილად</button>
      </form>
      <?php endif; ?>

      <?php if ($can_complete): ?>
      <p class="hint" style="margin-top:8px">გადახდილია. როცა ყველაფერი მიღებულია, დახურეთ მოთხოვნა.</p>
      <form method="post" class="action-form" action="<?= e(url($base . 'complete/')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= icon('done') ?>დასრულება</button></form>
      <?php endif; ?>

      <?php if ($can_submit): ?>
      <form method="post" class="action-form" action="<?= e(url($base . 'submit/')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-primary"><?= icon('arrow') ?><?= $st === ST_MORE_INFO ? 'ხელახლა გაგზავნა' : 'გაგზავნა დასამტკიცებლად' ?></button></form>
      <?php endif; ?>

      <?php if ($can_edit || $can_cancel): ?>
      <div class="action-row" style="margin-top:12px">
        <?php if ($can_edit): ?><a href="<?= e(url($base . 'edit/')) ?>" class="btn"><?= icon('draft') ?>რედაქტირება</a><?php endif; ?>
        <?php if ($can_cancel): ?>
        <form method="post" action="<?= e(url($base . 'cancel/')) ?>"><?= csrf_field() ?><button type="submit" class="btn btn-quiet link-danger" data-confirm="გავაუქმოთ ეს მოთხოვნა? ამის დაბრუნება შეუძლებელია."><?= icon('stop') ?>მოთხოვნის გაუქმება</button></form>
        <?php endif; ?>
      </div>
      <?php endif; ?>
    </section>
    <?php endif; ?>

    <section class="panel rail-hist" aria-labelledby="hist-title">
      <h2 id="hist-title">დამტკიცების ისტორია</h2>
      <ol class="timeline">
        <li><span class="dot" aria-hidden="true"><?= icon('draft') ?></span><div><b>შექმნა — <?= e(full_name($requester)) ?></b><small><?= e(fmt_dt($obj['created_at'])) ?></small></div></li>
        <?php if ($obj['submitted_at']): ?>
        <li><span class="dot" aria-hidden="true"><?= icon('arrow') ?></span><div><b>გაგზავნილია დასამტკიცებლად</b><small><?= e(fmt_dt($obj['submitted_at'])) ?></small></div></li>
        <?php endif; ?>
        <?php foreach ($timeline as $step): $d = isset($dot[$step['decision']]) ? $dot[$step['decision']] : array('', 'stop'); ?>
        <li>
          <span class="dot <?= $d[0] ?>" aria-hidden="true"><?= icon($d[1]) ?></span>
          <div>
            <b><?= e(label_of($STEP, $step['approver_role'])) ?><?= $step['assigned_to_id'] ? ' — ' . e(name_of($step['assigned_to_id'])) : '' ?></b>
            <small><?= e(label_of($DEC, $step['decision'])) ?><?= $step['decided_by_id'] ? ' · ' . e(name_of($step['decided_by_id'])) : '' ?><?= $step['decided_at'] ? ' · ' . e(fmt_dt($step['decided_at'])) : '' ?></small>
            <?php if ($step['comment']): ?><q><?= e($step['comment']) ?></q><?php endif; ?>
          </div>
        </li>
        <?php endforeach; ?>
        <?php if (in_array($st, approved_like_statuses(), true)): ?>
        <li><span class="dot ok" aria-hidden="true"><?= icon('done') ?></span><div><b><?= e(label_of(status_labels(), $st)) ?></b><small>მიმდინარე სტატუსი</small></div></li>
        <?php endif; ?>
      </ol>
    </section>
  </aside>
</div>

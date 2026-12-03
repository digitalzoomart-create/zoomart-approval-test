<?php
$page_title = $obj['request_number'] . ' — ZooFlow';
$S = status_labels();
$C = status_colors();
$P = priority_labels();
$T = request_type_labels();
$STEP = step_role_labels();
$DEC = decision_labels();
$base = '/requests/' . $obj['id'] . '/';
$st = $obj['status'];
$dotClass = array(
    DEC_APPROVED => 'bg-emerald-500', DEC_REJECTED => 'bg-red-500', DEC_INFO_REQUESTED => 'bg-orange-500',
    DEC_SKIPPED => 'bg-gray-300', DEC_PENDING => 'bg-amber-400', DEC_NOT_STARTED => 'bg-gray-200',
);
?>
<div class="page-view page-detail">
<div class="detail-container">

  <div class="detail-heading flex flex-wrap items-start justify-between mb-6 gap-4">
    <div>
      <div class="flex items-center flex-wrap gap-3">
        <h1 class="page-title text-2xl font-bold tracking-tight"><?= e($obj['title']) ?></h1>
        <span class="badge badge-<?= e(label_of($C, $st, 'gray')) ?>"><?= e(label_of($S, $st)) ?></span>
        <?php if ((int) $obj['is_confidential']): ?><span class="badge badge-gray">კონფიდენციალური</span><?php endif; ?>
      </div>
      <div class="text-sm text-gray-500 mt-1.5"><?= e($obj['request_number']) ?> &middot; პრიორიტეტი: <?= e(label_of($P, $obj['priority'])) ?> &middot; <?= e(money($obj['estimated_cost'])) ?> <?= e($obj['currency']) ?></div>
    </div>
    <div class="page-actions flex flex-wrap gap-2">
      <?php if ($can_edit): ?><a href="<?= e(url($base . 'edit/')) ?>" class="btn btn-secondary">რედაქტირება</a><?php endif; ?>
      <?php if ($can_submit): ?>
      <form method="post" action="<?= e(url($base . 'submit/')) ?>"><?= csrf_field() ?><button class="btn btn-primary"><?= $st === ST_MORE_INFO ? 'ხელახლა გაგზავნა' : 'გაგზავნა დასამტკიცებლად' ?></button></form>
      <?php endif; ?>
      <?php if ($can_cancel): ?>
      <form method="post" action="<?= e(url($base . 'cancel/')) ?>" onsubmit="return confirm('გავაუქმოთ ეს მოთხოვნა?');"><?= csrf_field() ?><button class="btn btn-secondary">გაუქმება</button></form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($st === ST_MORE_INFO && (int) $obj['requester_id'] === (int) $u['id']):
      $asked = null;
      foreach ($timeline as $s) { if ($s['decision'] === DEC_INFO_REQUESTED) { $asked = $s; break; } } ?>
  <div class="card p-5 mb-6 !border-orange-100 bg-orange-50/60">
    <div class="text-sm font-semibold text-orange-900 mb-1">თქვენგან ელოდებიან დამატებით ინფორმაციას</div>
    <?php if ($asked): ?><p class="text-sm text-orange-900">„<?= e($asked['comment']) ?>“ — <?= e(name_of($asked['decided_by_id'])) ?></p><?php endif; ?>
    <p class="text-xs text-gray-600 mt-2">შეასწორეთ მოთხოვნა ან დაწერეთ პასუხი კომენტარში, შემდეგ დააჭირეთ „ხელახლა გაგზავნა“-ს.</p>
  </div>
  <?php endif; ?>

  <?php if ($can_act): ?>
  <div class="card decision-card p-5 mb-6 !border-amber-100 bg-amber-50/60">
    <div class="font-semibold text-sm mb-3 text-amber-900">საჭიროა თქვენი გადაწყვეტილება ამ მოთხოვნაზე</div>
    <form method="post" class="space-y-3" id="decision-form">
      <?= csrf_field() ?>
      <label for="decision-comment" class="sr-only">კომენტარი</label>
      <textarea id="decision-comment" name="comment" rows="2" class="input" placeholder="კომენტარი (სავალდებულოა უარყოფისას / დამატებითი ინფოს მოთხოვნისას)"></textarea>
      <div class="flex flex-wrap gap-2">
        <button formaction="<?= e(url($base . 'approve/')) ?>" class="btn btn-primary">დამტკიცება</button>
        <button formaction="<?= e(url($base . 'reject/')) ?>" class="btn btn-danger" data-needs-comment="უარყოფისთვის" data-confirm="უარვყოთ ეს მოთხოვნა?">უარყოფა</button>
        <button formaction="<?= e(url($base . 'request-info/')) ?>" class="btn btn-warn" data-needs-comment="დამატებითი ინფოს მოსათხოვად">დამატებითი ინფოს მოთხოვნა</button>
      </div>
      <p class="text-xs text-gray-500">კომენტარი სავალდებულოა უარყოფისა და დამატებითი ინფოს მოთხოვნისთვის.</p>
    </form>
  </div>
  <?php endif; ?>

  <?php if ($is_finance_user && $st === ST_APPROVED): ?>
  <div class="card p-5 mb-6 !border-blue-100 bg-blue-50/60 flex items-center justify-between gap-4 flex-wrap">
    <div class="text-sm font-medium text-blue-900">დამტკიცებულია — მზადაა შესაძენად.</div>
    <form method="post" action="<?= e(url($base . 'finance/purchase-in-progress/')) ?>"><?= csrf_field() ?><button class="btn btn-primary">მონიშვნა „შესყიდვა მიმდინარეობს“-ად</button></form>
  </div>
  <?php endif; ?>
  <?php if ($is_finance_user && $st === ST_PURCHASE_IN_PROGRESS): ?>
  <div class="card p-5 mb-6 !border-blue-100 bg-blue-50/60 flex items-center justify-between gap-4 flex-wrap">
    <div class="text-sm font-medium text-blue-900">შესყიდვა მიმდინარეობს.</div>
    <form method="post" action="<?= e(url($base . 'finance/purchased/')) ?>"><?= csrf_field() ?><button class="btn btn-primary">მონიშვნა „შეძენილად“</button></form>
  </div>
  <?php endif; ?>
  <?php if ($is_finance_user && $st === ST_PURCHASED): ?>
  <div class="card p-5 mb-6 !border-blue-100 bg-blue-50/60">
    <div class="text-sm font-semibold mb-3 text-blue-900">გადახდის დეტალების ჩაწერა</div>
    <form method="post" action="<?= e(url($base . 'finance/paid/')) ?>" class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 items-end">
      <?= csrf_field() ?>
      <div><label class="field-label" for="p-amount">ფაქტობრივი თანხა</label><input id="p-amount" type="number" step="0.01" min="0" name="actual_amount" value="<?= e($payment ? $payment['actual_amount'] : $obj['estimated_cost']) ?>" class="input"></div>
      <div><label class="field-label" for="p-invoice">ინვოისის №</label><input id="p-invoice" type="text" maxlength="100" name="invoice_number" value="<?= e($payment ? $payment['invoice_number'] : '') ?>" class="input"></div>
      <div><label class="field-label" for="p-date">გადახდის თარიღი</label><input id="p-date" type="date" name="payment_date" value="<?= e($payment && $payment['payment_date'] ? $payment['payment_date'] : date('Y-m-d')) ?>" class="input"></div>
      <button class="btn btn-primary">მონიშვნა „გადახდილად“</button>
    </form>
  </div>
  <?php endif; ?>
  <?php if ($can_complete): ?>
  <div class="card p-5 mb-6 !border-emerald-100 bg-emerald-50/60 flex items-center justify-between gap-4 flex-wrap">
    <div class="text-sm font-medium text-emerald-900">გადახდილია. როცა ყველაფერი მიღებული/დასრულებულია, დახურეთ მოთხოვნა.</div>
    <form method="post" action="<?= e(url($base . 'complete/')) ?>"><?= csrf_field() ?><button class="btn btn-primary">მონიშვნა დასრულებულად</button></form>
  </div>
  <?php endif; ?>

  <div class="detail-grid grid xl:grid-cols-3 gap-6">
    <div class="xl:col-span-2 space-y-6">

      <div class="card p-5">
        <h2 class="section-label mb-4">მოთხოვნის ინფორმაცია</h2>
        <dl class="request-facts grid grid-cols-1 sm:grid-cols-2 gap-x-5 gap-y-5 text-sm">
          <div><dt class="text-gray-400 mb-0.5">მომთხოვნელი</dt><dd class="font-medium"><?= e(full_name($requester)) ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">დეპარტამენტი</dt><dd class="font-medium"><?= e($department ? $department['name'] : '—') ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">კატეგორია</dt><dd class="font-medium"><?= e($category ? $category['name'] : '—') ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">ტიპი</dt><dd class="font-medium"><?= e(label_of($T, $obj['request_type'])) ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">რაოდენობა</dt><dd class="font-medium"><?= (int) $obj['quantity'] ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">საჭიროა თარიღამდე</dt><dd class="font-medium"><?= e($obj['required_by_date'] ? fmt_date($obj['required_by_date']) : '—') ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">სავარაუდო ღირებულება</dt><dd class="font-medium"><?= e(money($obj['estimated_cost'])) ?> <?= e($obj['currency']) ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">ფაქტობრივი ღირებულება</dt><dd class="font-medium"><?= e(money($obj['actual_cost'])) ?><?= $obj['actual_cost'] !== null ? ' ' . e($obj['currency']) : '' ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">მომწოდებელი</dt><dd class="font-medium"><?php if ($obj['vendor_url']): ?><a class="text-brand-600 hover:underline" href="<?= e($obj['vendor_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e($obj['vendor_name'] ?: $obj['vendor_url']) ?></a><?php else: ?><?= e($obj['vendor_name'] ?: '—') ?><?php endif; ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">პროდუქტის / სერვისის ბმული</dt><dd class="font-medium"><?php if ($obj['product_url']): ?><a class="text-brand-600 hover:underline" href="<?= e($obj['product_url']) ?>" target="_blank" rel="noopener noreferrer">ბმულის გახსნა</a><?php else: ?>—<?php endif; ?></dd></div>
          <?php if ($payment): ?>
          <div><dt class="text-gray-400 mb-0.5">ინვოისის №</dt><dd class="font-medium"><?= e($payment['invoice_number'] ?: '—') ?></dd></div>
          <div><dt class="text-gray-400 mb-0.5">გადახდის თარიღი</dt><dd class="font-medium"><?= e($payment['payment_date'] ? fmt_date($payment['payment_date']) : '—') ?></dd></div>
          <?php endif; ?>
        </dl>
        <div class="mt-5 pt-5 border-t border-gray-50">
          <div class="text-gray-400 text-sm mb-1">აღწერა</div>
          <p class="text-sm whitespace-pre-line"><?= e($obj['description']) ?></p>
        </div>
        <div class="mt-4">
          <div class="text-gray-400 text-sm mb-1">ბიზნეს დასაბუთება</div>
          <p class="text-sm whitespace-pre-line"><?= e($obj['business_justification']) ?></p>
        </div>
        <?php if ($obj['notes']): ?>
        <div class="mt-4">
          <div class="text-gray-400 text-sm mb-1">შენიშვნები</div>
          <p class="text-sm whitespace-pre-line"><?= e($obj['notes']) ?></p>
        </div>
        <?php endif; ?>
      </div>

      <div class="card p-5">
        <h2 class="section-label mb-4">დანართები</h2>
        <ul class="divide-y divide-gray-50 mb-4">
          <?php foreach ($attachments as $a): ?>
          <li class="attachment-row py-3 flex flex-wrap items-center justify-between text-sm gap-3">
            <?php if ($a['stored_name'] !== '' && is_file(STORAGE_DIR . '/uploads/' . $a['stored_name'])): ?>
            <a href="<?= e(url($base . 'attachments/' . $a['id'] . '/download/')) ?>" class="text-brand-600 hover:underline flex items-center gap-2 min-w-0">
              <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
              <span class="truncate"><?= e($a['original_filename']) ?></span>
            </a>
            <?php else: ?>
            <span class="text-gray-400 flex items-center gap-2 min-w-0" title="ფაილი ძველ სერვერზე დაიკარგა და აღარ არის ხელმისაწვდომი"><span class="truncate line-through"><?= e($a['original_filename']) ?></span><span class="text-xs">(ფაილი მიუწვდომელია)</span></span>
            <?php endif; ?>
            <span class="text-gray-400 text-xs shrink-0"><?= e(name_of($a['uploaded_by_id'])) ?> &middot; <?= e(fmt_dt($a['uploaded_at'])) ?></span>
          </li>
          <?php endforeach; ?>
          <?php if (!$attachments): ?><li class="py-2.5 text-sm text-gray-500">ჯერ დანართები არ არის.</li><?php endif; ?>
        </ul>
        <form method="post" enctype="multipart/form-data" class="attachment-form flex flex-wrap items-center gap-3">
          <?= csrf_field() ?>
          <label for="att-file" class="sr-only">ფაილი</label>
          <input id="att-file" type="file" name="file" class="input" accept=".pdf,.jpg,.jpeg,.png,.xlsx,.docx" required>
          <button type="submit" name="upload_attachment" value="1" class="btn btn-secondary shrink-0">ატვირთვა</button>
        </form>
        <p class="text-xs text-gray-400 mt-2">PDF, JPG, PNG, XLSX, DOCX — მაქსიმუმ <?= MAX_ATTACHMENT_MB ?> მბ.</p>
      </div>

      <div class="card p-5">
        <h2 class="section-label mb-4">განხილვა</h2>
        <div class="space-y-4 mb-5">
          <?php foreach ($comments as $c): ?>
          <div class="text-sm flex gap-3">
            <div class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-100 text-gray-500 text-xs font-bold mt-0.5"><?= e(mb_strtoupper(mb_substr($c['first_name'] ?: $c['username'], 0, 1))) ?></div>
            <div>
              <span class="font-medium"><?= e(full_name($c)) ?></span>
              <span class="text-gray-400 text-xs"><?= e(fmt_dt($c['created_at'])) ?></span>
              <p class="whitespace-pre-line text-gray-700"><?= e($c['message']) ?></p>
            </div>
          </div>
          <?php endforeach; ?>
          <?php if (!$comments): ?><p class="text-sm text-gray-500">ჯერ კომენტარები არ არის.</p><?php endif; ?>
        </div>
        <form method="post" class="comment-form flex flex-col sm:flex-row gap-3">
          <?= csrf_field() ?>
          <label for="comment-message" class="sr-only">კომენტარი</label>
          <textarea id="comment-message" name="message" rows="2" placeholder="დაწერეთ კომენტარი…" class="input" required></textarea>
          <button type="submit" name="post_comment" value="1" class="btn btn-secondary shrink-0">გაგზავნა</button>
        </form>
      </div>
    </div>

    <div class="space-y-6">
      <div class="card p-5">
        <h2 class="section-label mb-4">დამტკიცების ვადები</h2>
        <ol class="approval-timeline">
          <li class="flex gap-3 pb-5">
            <span class="flex flex-col items-center">
              <span class="h-2.5 w-2.5 rounded-full bg-gray-300 shrink-0 ring-4 ring-gray-50"></span>
              <span class="w-px flex-1 bg-gray-100"></span>
            </span>
            <span class="pb-1">
              <div class="text-sm font-medium">შექმნილია — <?= e(full_name($requester)) ?></div>
              <div class="text-xs text-gray-400"><?= e(fmt_dt($obj['created_at'])) ?></div>
            </span>
          </li>
          <?php if ($obj['submitted_at']): ?>
          <li class="flex gap-3 pb-5">
            <span class="flex flex-col items-center">
              <span class="h-2.5 w-2.5 rounded-full bg-gray-300 shrink-0 ring-4 ring-gray-50"></span>
              <span class="w-px flex-1 bg-gray-100"></span>
            </span>
            <span class="pb-1">
              <div class="text-sm font-medium">გაგზავნილია</div>
              <div class="text-xs text-gray-400"><?= e(fmt_dt($obj['submitted_at'])) ?></div>
            </span>
          </li>
          <?php endif; ?>
          <?php foreach ($timeline as $step): ?>
          <li class="flex gap-3 pb-5">
            <span class="flex flex-col items-center">
              <span class="h-2.5 w-2.5 rounded-full shrink-0 ring-4 ring-gray-50 <?= e(label_of($dotClass, $step['decision'], 'bg-gray-200')) ?>"></span>
              <span class="w-px flex-1 bg-gray-100"></span>
            </span>
            <span class="pb-1">
              <div class="text-sm font-medium"><?= e(label_of($STEP, $step['approver_role'])) ?><?= $step['assigned_to_id'] ? ' — ' . e(name_of($step['assigned_to_id'])) : '' ?></div>
              <div class="text-xs text-gray-500"><?= e(label_of($DEC, $step['decision'])) ?><?= $step['decided_by_id'] ? ' — ' . e(name_of($step['decided_by_id'])) : '' ?></div>
              <?php if ($step['decided_at']): ?><div class="text-xs text-gray-400"><?= e(fmt_dt($step['decided_at'])) ?></div><?php endif; ?>
              <?php if ($step['comment']): ?><div class="text-xs text-gray-600 mt-1 italic">“<?= e($step['comment']) ?>”</div><?php endif; ?>
            </span>
          </li>
          <?php endforeach; ?>
          <?php if (in_array($st, approved_like_statuses(), true)): ?>
          <li class="flex gap-3">
            <span class="h-2.5 w-2.5 rounded-full bg-blue-500 shrink-0 mt-0.5 ring-4 ring-gray-50"></span>
            <div class="text-sm font-medium"><?= e(label_of($S, $st)) ?></div>
          </li>
          <?php endif; ?>
        </ol>
      </div>
    </div>
  </div>
</div>
</div>
<script>
(function () {
  var form = document.getElementById('decision-form');
  if (!form) return;
  form.querySelectorAll('button[data-needs-comment]').forEach(function (btn) {
    btn.addEventListener('click', function (ev) {
      var box = document.getElementById('decision-comment');
      if (!box.value.trim()) {
        ev.preventDefault();
        alert(btn.getAttribute('data-needs-comment') + ' კომენტარი სავალდებულოა.');
        box.focus();
        return;
      }
      var msg = btn.getAttribute('data-confirm');
      if (msg && !confirm(msg)) { ev.preventDefault(); }
    });
  });
})();
</script>

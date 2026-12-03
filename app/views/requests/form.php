<?php
$page_title = ($is_new ? 'ახალი მოთხოვნა' : 'მოთხოვნის რედაქტირება') . ' — ZooFlow';
$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<p class="text-xs text-red-600 mt-1">' . e($errors[$k]) . '</p>' : '';
};
$val = function ($k) use ($f) { return isset($f[$k]) && $f[$k] !== null ? $f[$k] : ''; };
?>
<div class="page-view page-request-form">
<div class="form-container">
  <h1 class="page-title text-2xl font-bold tracking-tight mb-1"><?= $is_new ? 'ახალი მოთხოვნა' : 'რედაქტირება ' . e($obj['request_number']) ?></h1>
  <p class="text-sm text-gray-500 mb-6"><?php if ($is_new): ?>ჯერ შეინახება მონახაზად — მოგვიანებით შეძლებთ დამტკიცებისთვის გაგზავნას.<?php elseif ($obj['status'] === ST_PENDING_PROCUREMENT): ?>როგორც შესყიდვების მენეჯერი, შეგიძლიათ დააზუსტოთ მომწოდებელი, ფასი და რაოდენობა, სანამ მოთხოვნას შემდეგ საფეხურზე გადააგზავნით.<?php else: ?>ამ მოთხოვნის რედაქტირება შესაძლებელია, სანამ ის არის 'მონახაზი' ან 'საჭიროა დამატებითი ინფორმაცია' სტატუსში.<?php endif; ?></p>

  <?php if ($errors): ?>
    <div class="mb-4 rounded-xl bg-red-50 text-red-700 border border-red-100 px-4 py-3 text-sm" role="alert">გთხოვთ, შეასწოროთ მონიშნული ველები.</div>
  <?php endif; ?>

  <form method="post" class="card form-card p-5 sm:p-7 space-y-6" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="field-label" for="f-title">სათაური *</label>
      <input id="f-title" type="text" name="title" maxlength="200" value="<?= e($val('title')) ?>" class="input" required>
      <?= $err('title') ?>
    </div>
    <div>
      <label class="field-label" for="f-description">აღწერა *</label>
      <textarea id="f-description" name="description" rows="3" class="input" required><?= e($val('description')) ?></textarea>
      <?= $err('description') ?>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label class="field-label" for="f-department">დეპარტამენტი</label>
        <?php if ($department_locked): ?>
          <select id="f-department" class="input" disabled>
            <?php foreach ($departments as $d): ?><option><?= e($d['name']) ?></option><?php endforeach; ?>
            <?php if (!$departments): ?><option>—</option><?php endif; ?>
          </select>
        <?php else: ?>
          <select id="f-department" name="department_id" class="input">
            <option value="">— დეპარტამენტის გარეშე —</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $val('department_id') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </div>
      <div>
        <label class="field-label" for="f-category">კატეგორია *</label>
        <select id="f-category" name="category_id" class="input" required>
          <option value="">— აირჩიეთ —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $val('category_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?= $err('category_id') ?>
      </div>
      <div>
        <label class="field-label" for="f-type">მოთხოვნის ტიპი</label>
        <select id="f-type" name="request_type" class="input">
          <?php foreach (request_type_labels() as $k => $l): ?><option value="<?= e($k) ?>"<?= $val('request_type') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label" for="f-priority">პრიორიტეტი</label>
        <select id="f-priority" name="priority" class="input">
          <?php foreach (priority_labels() as $k => $l): ?><option value="<?= e($k) ?>"<?= $val('priority') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
      <div>
        <label class="field-label" for="f-cost">სავარაუდო ღირებულება *</label>
        <input id="f-cost" type="number" name="estimated_cost" step="0.01" min="0.01" value="<?= e($val('estimated_cost')) ?>" class="input" required>
        <?= $err('estimated_cost') ?>
      </div>
      <div>
        <label class="field-label" for="f-currency">ვალუტა</label>
        <select id="f-currency" name="currency" class="input">
          <?php foreach (currency_choices() as $c): ?><option value="<?= e($c) ?>"<?= $val('currency') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="field-label" for="f-qty">რაოდენობა</label>
        <input id="f-qty" type="number" name="quantity" min="1" step="1" value="<?= e($val('quantity') ?: 1) ?>" class="input">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label class="field-label" for="f-vendor">მომწოდებლის სახელი</label>
        <input id="f-vendor" type="text" name="vendor_name" maxlength="200" value="<?= e($val('vendor_name')) ?>" class="input">
      </div>
      <div>
        <label class="field-label" for="f-date">საჭიროა თარიღამდე</label>
        <input id="f-date" type="date" name="required_by_date" value="<?= e($val('required_by_date')) ?>" class="input">
        <?= $err('required_by_date') ?>
      </div>
      <div>
        <label class="field-label" for="f-vurl">მომწოდებლის URL</label>
        <input id="f-vurl" type="url" name="vendor_url" value="<?= e($val('vendor_url')) ?>" class="input" placeholder="https://">
        <?= $err('vendor_url') ?>
      </div>
      <div>
        <label class="field-label" for="f-purl">პროდუქტის / სერვისის URL</label>
        <input id="f-purl" type="url" name="product_url" value="<?= e($val('product_url')) ?>" class="input" placeholder="https://">
        <?= $err('product_url') ?>
      </div>
    </div>

    <div>
      <label class="field-label" for="f-just">ბიზნეს დასაბუთება *</label>
      <textarea id="f-just" name="business_justification" rows="3" class="input" required><?= e($val('business_justification')) ?></textarea>
      <?= $err('business_justification') ?>
      <p class="text-xs text-gray-500 mt-1">ახსენით, რატომ არის ეს საჭირო — დამტკიცებლები ამას ნახავენ.</p>
    </div>

    <div class="form-actions flex flex-wrap gap-3 pt-5">
      <button type="submit" class="btn btn-primary">შენახვა<?= $is_new ? ' მონახაზად' : '' ?></button>
      <a href="<?= e($obj ? url('/requests/' . $obj['id'] . '/') : url('/requests/')) ?>" class="btn btn-secondary">გაუქმება</a>
    </div>
  </form>
</div>
</div>

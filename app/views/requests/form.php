<?php
$page_title = ($is_new ? 'ახალი მოთხოვნა' : 'მოთხოვნის რედაქტირება') . ' — ZooFlow';
$val = function ($k) use ($f) { return isset($f[$k]) && $f[$k] !== null ? $f[$k] : ''; };
$labels = array(
    'title' => 'სათაური', 'description' => 'აღწერა', 'category_id' => 'კატეგორია',
    'estimated_cost' => 'სავარაუდო ღირებულება', 'required_by_date' => 'საჭიროა თარიღამდე',
    'vendor_url' => 'მომწოდებლის ბმული', 'product_url' => 'პროდუქტის ბმული',
    'business_justification' => 'ბიზნეს დასაბუთება', 'department_id' => 'დეპარტამენტი',
);
$cls = function ($k) use ($errors) { return isset($errors[$k]) ? 'field invalid' : 'field'; };
$back = $obj ? url('/requests/' . (int) $obj['id'] . '/') : url('/requests/', array('scope' => 'mine'));
?>
<a class="crumb" href="<?= e($back) ?>"><?= icon('back') ?><?= $obj ? e($obj['request_number'] ?: 'მოთხოვნა') : 'ჩემი მოთხოვნები' ?></a>
<div class="page-head">
  <div>
    <h1><?= $is_new ? 'ახალი მოთხოვნა' : 'რედაქტირება' ?></h1>
    <p><?php if ($is_new): ?>ჯერ შეინახება მონახაზად — დამტკიცებისთვის გაგზავნას შემდეგ ეკრანზე შეძლებთ.<?php elseif ($obj['status'] === ST_PENDING_PROCUREMENT): ?>როგორც შესყიდვების მენეჯერს, შეგიძლიათ დააზუსტოთ მომწოდებელი, ფასი და რაოდენობა, სანამ მოთხოვნას შემდეგ ეტაპზე გადააგზავნით.<?php else: ?>რედაქტირება შესაძლებელია, სანამ მოთხოვნა მონახაზია ან დამატებით ინფორმაციას ელოდება.<?php endif; ?></p>
  </div>
</div>

<form method="post" class="narrow-form" novalidate style="max-width:980px">
  <?= error_summary($errors, $labels) ?>
  <?= csrf_field() ?>

  <fieldset class="panel">
    <legend>რა გჭირდებათ</legend>
    <div class="fields">
      <label class="<?= $cls('title') ?> wide" for="f-title"><span>სათაური <b class="req" aria-hidden="true">*</b></span>
        <input id="f-title" type="text" name="title" maxlength="200" value="<?= e($val('title')) ?>" required<?= invalid_attr($errors, 'title') ?>>
        <?= field_error($errors, 'title') ?>
      </label>
      <label class="<?= $cls('description') ?> wide" for="f-description"><span>აღწერა <b class="req" aria-hidden="true">*</b></span>
        <textarea id="f-description" name="description" rows="3" required<?= invalid_attr($errors, 'description') ?>><?= e($val('description')) ?></textarea>
        <?= field_error($errors, 'description') ?>
      </label>
      <label class="field" for="f-department_id"><span>დეპარტამენტი</span>
        <?php if ($department_locked): ?>
          <select id="f-department_id" disabled>
            <?php foreach ($departments as $d): ?><option><?= e($d['name']) ?></option><?php endforeach; ?>
            <?php if (!$departments): ?><option>—</option><?php endif; ?>
          </select>
          <small class="hint">დეპარტამენტი თქვენი ანგარიშიდან ავტომატურად ივსება.</small>
        <?php else: ?>
          <select id="f-department_id" name="department_id">
            <option value="">— დეპარტამენტის გარეშე —</option>
            <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $val('department_id') === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
          </select>
        <?php endif; ?>
      </label>
      <label class="<?= $cls('category_id') ?>" for="f-category_id"><span>კატეგორია <b class="req" aria-hidden="true">*</b></span>
        <select id="f-category_id" name="category_id" required<?= invalid_attr($errors, 'category_id') ?>>
          <option value="">— აირჩიეთ —</option>
          <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (string) $val('category_id') === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'category_id') ?>
      </label>
      <label class="field" for="f-request_type"><span>მოთხოვნის ტიპი</span>
        <select id="f-request_type" name="request_type">
          <?php foreach (request_type_labels() as $k => $l): ?><option value="<?= e($k) ?>"<?= $val('request_type') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="field" for="f-priority"><span>პრიორიტეტი</span>
        <select id="f-priority" name="priority">
          <?php foreach (priority_labels() as $k => $l): ?><option value="<?= e($k) ?>"<?= $val('priority') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>ღირებულება და მომწოდებელი</legend>
    <div class="fields three">
      <label class="<?= $cls('estimated_cost') ?>" for="f-estimated_cost"><span>სავარაუდო ღირებულება <b class="req" aria-hidden="true">*</b></span>
        <input id="f-estimated_cost" type="number" name="estimated_cost" step="0.01" min="0.01" inputmode="decimal" value="<?= e($val('estimated_cost')) ?>" required<?= invalid_attr($errors, 'estimated_cost') ?>>
        <?= field_error($errors, 'estimated_cost') ?>
      </label>
      <label class="field" for="f-currency"><span>ვალუტა</span>
        <select id="f-currency" name="currency">
          <?php foreach (currency_choices() as $c): ?><option value="<?= e($c) ?>"<?= $val('currency') === $c ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="field" for="f-quantity"><span>რაოდენობა</span>
        <input id="f-quantity" type="number" name="quantity" min="1" step="1" inputmode="numeric" value="<?= e($val('quantity') ?: 1) ?>">
      </label>
    </div>
    <div class="fields" style="margin-top:14px">
      <label class="field" for="f-vendor_name"><span>მომწოდებელი</span>
        <input id="f-vendor_name" type="text" name="vendor_name" maxlength="200" value="<?= e($val('vendor_name')) ?>">
      </label>
      <label class="<?= $cls('required_by_date') ?>" for="f-required_by_date"><span>საჭიროა თარიღამდე</span>
        <input id="f-required_by_date" type="date" name="required_by_date" value="<?= e($val('required_by_date')) ?>"<?= invalid_attr($errors, 'required_by_date') ?>>
        <?= field_error($errors, 'required_by_date') ?>
      </label>
      <label class="<?= $cls('vendor_url') ?>" for="f-vendor_url"><span>მომწოდებლის ბმული</span>
        <input id="f-vendor_url" type="url" name="vendor_url" value="<?= e($val('vendor_url')) ?>" placeholder="https://"<?= invalid_attr($errors, 'vendor_url') ?>>
        <?= field_error($errors, 'vendor_url') ?>
      </label>
      <label class="<?= $cls('product_url') ?>" for="f-product_url"><span>პროდუქტის / სერვისის ბმული</span>
        <input id="f-product_url" type="url" name="product_url" value="<?= e($val('product_url')) ?>" placeholder="https://"<?= invalid_attr($errors, 'product_url') ?>>
        <?= field_error($errors, 'product_url') ?>
      </label>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>რატომ არის საჭირო</legend>
    <label class="<?= $cls('business_justification') ?>" for="f-business_justification"><span>ბიზნეს დასაბუთება <b class="req" aria-hidden="true">*</b></span>
      <textarea id="f-business_justification" name="business_justification" rows="4" required aria-describedby="just-hint<?= isset($errors['business_justification']) ? ' business_justification-error' : '' ?>"<?= isset($errors['business_justification']) ? ' aria-invalid="true"' : '' ?>><?= e($val('business_justification')) ?></textarea>
      <small class="hint" id="just-hint">დამტკიცებლები ამას პირველს ნახავენ — დაწერეთ მოკლედ და კონკრეტულად.</small>
      <?= field_error($errors, 'business_justification') ?>
    </label>
  </fieldset>

  <div class="form-foot">
    <button type="submit" class="btn btn-primary"><?= icon('check') ?><?= $is_new ? 'შენახვა მონახაზად' : 'შენახვა' ?></button>
    <a href="<?= e($back) ?>" class="btn btn-quiet">გაუქმება</a>
    <span class="busy-status hint" role="status"></span>
  </div>
</form>

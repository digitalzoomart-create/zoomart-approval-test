<?php
$page_title = 'პაროლის შეცვლა — ZooFlow';
$labels = array('current_password' => $forced ? 'დროებითი პაროლი' : 'ამჟამინდელი პაროლი', 'new_password' => 'ახალი პაროლი', 'confirm_password' => 'გაიმეორეთ ახალი პაროლი');
$cls = function ($k) use ($errors) { return isset($errors[$k]) ? 'field invalid' : 'field'; };
?>
<div class="page-head">
  <div>
    <h1>პაროლის შეცვლა</h1>
    <p><?= $forced ? 'თქვენ დროებითი პაროლით შეხვედით. გასაგრძელებლად დააყენეთ ახალი, მხოლოდ თქვენთვის ცნობილი პაროლი.' : 'შეიყვანეთ ამჟამინდელი პაროლი და აირჩიეთ ახალი.' ?></p>
  </div>
</div>
<form method="post" class="panel narrower" novalidate>
  <?= error_summary($errors, $labels) ?>
  <?= csrf_field() ?>
  <div class="fields" style="grid-template-columns:minmax(0,1fr)">
    <label class="<?= $cls('current_password') ?>" for="f-current_password"><span><?= e($labels['current_password']) ?> <b class="req" aria-hidden="true">*</b></span>
      <input id="f-current_password" type="password" name="current_password" autocomplete="current-password" required<?= invalid_attr($errors, 'current_password') ?>>
      <?= field_error($errors, 'current_password') ?>
    </label>
    <label class="<?= $cls('new_password') ?>" for="f-new_password"><span>ახალი პაროლი <b class="req" aria-hidden="true">*</b></span>
      <input id="f-new_password" type="password" name="new_password" autocomplete="new-password" minlength="8" required aria-describedby="new-hint<?= isset($errors['new_password']) ? ' new_password-error' : '' ?>"<?= isset($errors['new_password']) ? ' aria-invalid="true"' : '' ?>>
      <small class="hint" id="new-hint">მინიმუმ 8 სიმბოლო.</small>
      <?= field_error($errors, 'new_password') ?>
    </label>
    <label class="<?= $cls('confirm_password') ?>" for="f-confirm_password"><span>გაიმეორეთ ახალი პაროლი <b class="req" aria-hidden="true">*</b></span>
      <input id="f-confirm_password" type="password" name="confirm_password" autocomplete="new-password" required<?= invalid_attr($errors, 'confirm_password') ?>>
      <?= field_error($errors, 'confirm_password') ?>
    </label>
  </div>
  <div class="form-foot">
    <button type="submit" class="btn btn-primary"><?= icon('lock') ?>პაროლის შეცვლა</button>
    <?php if (!$forced): ?><a href="<?= e(url('/')) ?>" class="btn btn-quiet">გაუქმება</a><?php endif; ?>
  </div>
</form>

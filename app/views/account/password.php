<?php
$page_title = 'პაროლის შეცვლა — ZooFlow';
$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<p class="text-xs text-red-600 mt-1">' . e($errors[$k]) . '</p>' : '';
};
?>
<div class="page-view page-team-form">
<div class="form-container">
  <h1 class="page-title text-2xl font-bold tracking-tight mb-1">პაროლის შეცვლა</h1>
  <p class="text-sm text-gray-500 mb-6"><?= $forced ? 'თქვენ შეხვედით დროებითი პაროლით. გასაგრძელებლად დააყენეთ ახალი, მხოლოდ თქვენთვის ცნობილი პაროლი.' : 'შეიყვანეთ ამჟამინდელი პაროლი და აირჩიეთ ახალი.' ?></p>
  <form method="post" class="card form-card p-5 sm:p-7 space-y-6" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="field-label" for="pw-current"><?= $forced ? 'დროებითი პაროლი' : 'ამჟამინდელი პაროლი' ?> *</label>
      <input id="pw-current" type="password" name="current_password" class="input" autocomplete="current-password" required>
      <?= $err('current_password') ?>
    </div>
    <div>
      <label class="field-label" for="pw-new">ახალი პაროლი *</label>
      <input id="pw-new" type="password" name="new_password" class="input" autocomplete="new-password" minlength="8" required>
      <p class="text-xs text-gray-500 mt-1">მინიმუმ 8 სიმბოლო.</p>
      <?= $err('new_password') ?>
    </div>
    <div>
      <label class="field-label" for="pw-confirm">გაიმეორეთ ახალი პაროლი *</label>
      <input id="pw-confirm" type="password" name="confirm_password" class="input" autocomplete="new-password" required>
      <?= $err('confirm_password') ?>
    </div>
    <div class="form-actions flex flex-wrap gap-3 pt-5">
      <button type="submit" class="btn btn-primary">პაროლის შეცვლა</button>
      <?php if (!$forced): ?><a href="<?= e(url('/')) ?>" class="btn btn-secondary">გაუქმება</a><?php endif; ?>
    </div>
  </form>
</div>
</div>

<?php $page_title = ($is_new ? 'ახალი დეპარტამენტი' : 'დეპარტამენტის რედაქტირება') . ' — ZooFlow'; ?>
<a class="crumb" href="<?= e(url('/management/team/')) ?>"><?= icon('back') ?>გუნდის მართვა</a>
<div class="page-head">
  <div>
    <h1><?= $is_new ? 'ახალი დეპარტამენტი' : e($obj['name']) ?></h1>
    <p>დირექტორს ნიშნავთ თანამშრომლის ბარათიდან — <a class="link" href="<?= e(url('/management/team/')) ?>">გუნდის მართვა</a>.</p>
  </div>
</div>
<form method="post" class="panel narrow" novalidate>
  <?= error_summary($errors, array('name' => 'დასახელება')) ?>
  <?= csrf_field() ?>
  <div class="fields" style="grid-template-columns:minmax(0,1fr)">
    <label class="field<?= isset($errors['name']) ? ' invalid' : '' ?>" for="f-name"><span>დასახელება <b class="req" aria-hidden="true">*</b></span>
      <input id="f-name" type="text" name="name" maxlength="120" value="<?= e($f['name']) ?>" required<?= invalid_attr($errors, 'name') ?>>
      <?= field_error($errors, 'name') ?>
    </label>
    <label class="check" for="f-is_active">
      <input id="f-is_active" type="checkbox" name="is_active" value="1"<?= (int) $f['is_active'] ? ' checked' : '' ?>>
      <span>აქტიურია<br><small>გამორთული დეპარტამენტი ახალი მოთხოვნის ფორმაში აღარ გამოჩნდება.</small></span>
    </label>
  </div>
  <div class="form-foot">
    <button type="submit" class="btn btn-primary"><?= icon('check') ?>შენახვა</button>
    <a href="<?= e(url('/management/team/')) ?>" class="btn btn-quiet">გაუქმება</a>
  </div>
</form>

<?php
$page_title = ($is_new ? 'ახალი თანამშრომელი' : 'თანამშრომლის რედაქტირება') . ' — ZooFlow';
$order = array(ROLE_EMPLOYEE, ROLE_MANAGER, ROLE_FINANCE, ROLE_SENIOR, ROLE_PROCUREMENT, ROLE_ADMIN);
$R = role_labels();
$labels = array('first_name' => 'სახელი', 'username' => 'მომხმარებლის სახელი', 'password' => 'პაროლი',
    'email' => 'ელფოსტა', 'role' => 'როლი', 'department_id' => 'დეპარტამენტი');
$cls = function ($k) use ($errors) { return isset($errors[$k]) ? 'field invalid' : 'field'; };
$desc = function ($k, $hint) use ($errors) {
    $ids = trim($hint . (isset($errors[$k]) ? ' ' . $k . '-error' : ''));
    return ($ids !== '' ? ' aria-describedby="' . e($ids) . '"' : '') . (isset($errors[$k]) ? ' aria-invalid="true"' : '');
};
?>
<a class="crumb" href="<?= e(url('/management/team/')) ?>"><?= icon('back') ?>გუნდის მართვა</a>
<div class="page-head">
  <div>
    <h1><?= $is_new ? 'ახალი თანამშრომელი' : e(full_name($obj)) ?></h1>
    <p>როლი განსაზღვრავს, რას ხედავს და რას აკეთებს ეს ადამიანი სისტემაში.</p>
  </div>
</div>

<form method="post" autocomplete="off" novalidate style="max-width:860px">
  <?= error_summary($errors, $labels) ?>
  <?= csrf_field() ?>
  <fieldset class="panel">
    <legend>პირადი მონაცემები</legend>
    <div class="fields">
      <label class="<?= $cls('first_name') ?>" for="f-first_name"><span>სახელი <b class="req" aria-hidden="true">*</b></span>
        <input id="f-first_name" type="text" name="first_name" maxlength="150" value="<?= e($f['first_name']) ?>" required<?= $desc('first_name', '') ?>>
        <?= field_error($errors, 'first_name') ?>
      </label>
      <label class="field" for="f-last_name"><span>გვარი</span>
        <input id="f-last_name" type="text" name="last_name" maxlength="150" value="<?= e($f['last_name']) ?>">
      </label>
      <label class="<?= $cls('email') ?> wide" for="f-email"><span>ელფოსტა</span>
        <input id="f-email" type="email" name="email" maxlength="254" value="<?= e($f['email']) ?>"<?= $desc('email', 'email-hint') ?>>
        <small class="hint" id="email-hint">აქ მოვა შეტყობინებები: დასამტკიცებელი მოთხოვნები, ინფორმაციის მოთხოვნა, დამტკიცება და უარყოფა.</small>
        <?= field_error($errors, 'email') ?>
      </label>
    </div>
  </fieldset>

  <fieldset class="panel">
    <legend>წვდომა</legend>
    <div class="fields">
      <label class="<?= $cls('username') ?>" for="f-username"><span>მომხმარებლის სახელი<?= $is_new ? ' <b class="req" aria-hidden="true">*</b>' : '' ?></span>
        <input id="f-username" type="text" name="username" maxlength="150" value="<?= e($f['username']) ?>" autocapitalize="none" spellcheck="false"<?= $is_new ? ' required' : ' disabled' ?><?= $desc('username', 'username-hint') ?>>
        <small class="hint" id="username-hint"><?= $is_new ? 'ამით შედის სისტემაში — ლათინური ასოებით, გამოტოვების გარეშე.' : 'მომხმარებლის სახელის შეცვლა შეუძლებელია.' ?></small>
        <?= field_error($errors, 'username') ?>
      </label>
      <label class="<?= $cls('password') ?>" for="f-password"><span>პაროლი<?= $is_new ? ' <b class="req" aria-hidden="true">*</b>' : '' ?></span>
        <input id="f-password" type="password" name="password" autocomplete="new-password"<?= $is_new ? ' required minlength="8"' : '' ?><?= $desc('password', 'password-hint') ?>>
        <small class="hint" id="password-hint"><?= $is_new ? 'მინიმუმ 8 სიმბოლო — გადაეცით პირველი შესვლისთვის.' : 'შეავსეთ მხოლოდ შესაცვლელად. ან გამოიყენეთ „პაროლის აღდგენა“ გუნდის გვერდზე.' ?></small>
        <?= field_error($errors, 'password') ?>
      </label>
      <label class="<?= $cls('role') ?>" for="f-role"><span>როლი <b class="req" aria-hidden="true">*</b></span>
        <select id="f-role" name="role"<?= $desc('role', '') ?>>
          <?php foreach ($order as $k): ?><option value="<?= e($k) ?>"<?= $f['role'] === $k ? ' selected' : '' ?>><?= e($R[$k]) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'role') ?>
      </label>
      <label class="<?= $cls('department_id') ?>" for="f-department_id"><span>დეპარტამენტი</span>
        <select id="f-department_id" name="department_id"<?= $desc('department_id', 'dept-hint') ?>>
          <option value="">— არცერთი (კომპანიის მასშტაბის როლი) —</option>
          <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $f['department_id'] === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
        </select>
        <?= field_error($errors, 'department_id') ?>
      </label>
      <p class="hint wide" id="dept-hint">„დეპარტამენტის დირექტორის“ როლით ადამიანი ავტომატურად დაინიშნება არჩეული დეპარტამენტის დირექტორად (წინანდელს ჩაანაცვლებს) და მის მოლოდინში მყოფ მოთხოვნებს მიიღებს.</p>
    </div>
  </fieldset>

  <div class="form-foot">
    <button type="submit" class="btn btn-primary"><?= icon('check') ?>შენახვა</button>
    <a href="<?= e(url('/management/team/')) ?>" class="btn btn-quiet">გაუქმება</a>
    <span class="busy-status hint" role="status"></span>
  </div>
</form>

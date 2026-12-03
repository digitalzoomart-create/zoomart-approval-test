<?php
$page_title = ($is_new ? 'ახალი თანამშრომელი' : 'თანამშრომლის რედაქტირება') . ' — ZooFlow';
$err = function ($k) use ($errors) {
    return isset($errors[$k]) ? '<p class="text-xs text-red-600 mt-1">' . e($errors[$k]) . '</p>' : '';
};
$order = array(ROLE_EMPLOYEE, ROLE_MANAGER, ROLE_FINANCE, ROLE_SENIOR, ROLE_PROCUREMENT, ROLE_ADMIN);
$R = role_labels();
?>
<div class="page-view page-team-form">
<div class="form-container">
  <h1 class="page-title text-2xl font-bold tracking-tight mb-1"><?= $is_new ? 'ახალი თანამშრომელი' : 'რედაქტირება — ' . e(full_name($obj)) ?></h1>
  <p class="text-sm text-gray-500 mb-6">შეავსეთ ძირითადი მონაცემები და აირჩიეთ ერთი როლი — ეს განსაზღვრავს რისი ნახვა/გაკეთება შეუძლია ამ ადამიანს.</p>

  <?php if ($errors): ?>
    <div class="mb-4 rounded-xl bg-red-50 text-red-700 border border-red-100 px-4 py-3 text-sm" role="alert">გთხოვთ, შეასწოროთ მონიშნული ველები.</div>
  <?php endif; ?>

  <form method="post" class="card form-card p-5 sm:p-7 space-y-6" autocomplete="off" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
      <div>
        <label class="field-label" for="p-first">სახელი *</label>
        <input id="p-first" type="text" name="first_name" maxlength="150" value="<?= e($f['first_name']) ?>" class="input" required>
        <?= $err('first_name') ?>
      </div>
      <div>
        <label class="field-label" for="p-last">გვარი</label>
        <input id="p-last" type="text" name="last_name" maxlength="150" value="<?= e($f['last_name']) ?>" class="input">
      </div>
    </div>

    <div>
      <label class="field-label" for="p-username">მომხმარებლის სახელი *</label>
      <input id="p-username" type="text" name="username" maxlength="150" value="<?= e($f['username']) ?>" class="input"<?= $is_new ? ' required' : ' disabled' ?>>
      <p class="text-xs text-gray-500 mt-1">ამით შედის სისტემაში — ლათინური ასოებით, გამოტოვებების გარეშე.</p>
      <?= $err('username') ?>
    </div>

    <div>
      <label class="field-label" for="p-password">პაროლი<?= $is_new ? ' *' : '' ?></label>
      <input id="p-password" type="password" name="password" class="input" autocomplete="new-password"<?= $is_new ? ' required minlength="8"' : '' ?>>
      <p class="text-xs text-gray-500 mt-1"><?= $is_new ? 'მინიმუმ 8 სიმბოლო — გადაეცით ამ ადამიანს პირველი შესვლისთვის.' : 'შეავსეთ მხოლოდ თუ გსურთ პაროლის შეცვლა — სხვა შემთხვევაში დატოვეთ ცარიელი. (ან გამოიყენეთ „პაროლის აღდგენა“ გუნდის გვერდზე.)' ?></p>
      <?= $err('password') ?>
    </div>

    <div>
      <label class="field-label" for="p-email">ელფოსტა</label>
      <input id="p-email" type="email" name="email" maxlength="254" value="<?= e($f['email']) ?>" class="input">
      <p class="text-xs text-gray-500 mt-1">აქ მოვა შეტყობინებები: დასამტკიცებელი მოთხოვნები, დამატებითი ინფოს მოთხოვნა, დამტკიცება/უარყოფა.</p>
      <?= $err('email') ?>
    </div>

    <div>
      <label class="field-label" for="p-role">როლი *</label>
      <select id="p-role" name="role" class="input">
        <?php foreach ($order as $k): ?><option value="<?= e($k) ?>"<?= $f['role'] === $k ? ' selected' : '' ?>><?= e($R[$k]) ?></option><?php endforeach; ?>
      </select>
      <p class="text-xs text-gray-500 mt-1">განსაზღვრავს, რისი გაკეთება შეუძლია ამ ადამიანს სისტემაში.</p>
      <?= $err('role') ?>
    </div>

    <div>
      <label class="field-label" for="p-dept">დეპარტამენტი</label>
      <select id="p-dept" name="department_id" class="input">
        <option value="">— არცერთი (კომპანიის მასშტაბის როლისთვის) —</option>
        <?php foreach ($departments as $d): ?><option value="<?= (int) $d['id'] ?>"<?= (string) $f['department_id'] === (string) $d['id'] ? ' selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
      </select>
      <?= $err('department_id') ?>
      <p class="text-xs text-gray-500 mt-1">თუ როლად აირჩევთ „დეპარტამენტის დირექტორს“, ეს ადამიანი ავტომატურად დაინიშნება ამ დეპარტამენტის დირექტორად (ჩაანაცვლებს წინანდელს, თუ ჰყავდა) და მის მოლოდინში მყოფ მოთხოვნებს მიიღებს.</p>
    </div>

    <div class="form-actions flex flex-wrap gap-3 pt-5">
      <button type="submit" class="btn btn-primary">შენახვა</button>
      <a href="<?= e(url('/management/team/')) ?>" class="btn btn-secondary">გაუქმება</a>
    </div>
  </form>
</div>
</div>

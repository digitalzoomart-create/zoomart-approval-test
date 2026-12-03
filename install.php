<?php
/**
 * ZooFlow installer — run once after uploading the files.
 * Creates the tables, loads the data exported from the old system (or
 * creates a first administrator), and writes app/config.php.
 * Locks itself afterwards.
 */

define('ZF_INSTALLER', true);
$GLOBALS['CONFIG'] = array('timezone' => 'Asia/Tbilisi', 'debug' => false);
require __DIR__ . '/app/bootstrap.php';

header('X-Frame-Options: DENY');
$lock = STORAGE_DIR . '/installed.lock';
$configFile = APP_DIR . '/config.php';
$importFile = STORAGE_DIR . '/import/zooflow-export.json';

function inst_post($k, $d = '') { return isset($_POST[$k]) && is_string($_POST[$k]) ? trim($_POST[$k]) : $d; }
function export_php($v) { return var_export($v, true); }

$checks = array(
    array('PHP 7.2 ან უფრო ახალი (ახლა: ' . PHP_VERSION . ')', PHP_VERSION_ID >= 70200, true),
    array('PDO MySQL', extension_loaded('pdo_mysql'), true),
    array('mbstring', extension_loaded('mbstring'), true),
    array('OpenSSL (მეილის დაშიფვრა)', extension_loaded('openssl'), false),
    array('ZipArchive (Excel ექსპორტი; სხვა შემთხვევაში CSV)', class_exists('ZipArchive'), false),
    array('app/storage — ჩაწერის უფლება', is_writable(STORAGE_DIR), true),
    array('app/ — ჩაწერის უფლება (config.php-ისთვის)', is_writable(APP_DIR) || (is_file($configFile) && is_writable($configFile)), true),
);
$blocking = false;
foreach ($checks as $c) {
    if ($c[2] && !$c[1]) {
        $blocking = true;
    }
}

$done = null;
$errors = array();
$locked = is_file($lock);

if (!$locked && $_SERVER['REQUEST_METHOD'] === 'POST' && !$blocking) {
    $cfg = array(
        'db_host' => inst_post('db_host', 'localhost'),
        'db_name' => inst_post('db_name'),
        'db_user' => inst_post('db_user'),
        'db_pass' => isset($_POST['db_pass']) ? (string) $_POST['db_pass'] : '',
        'site_url' => rtrim(inst_post('site_url'), '/'),
        'timezone' => 'Asia/Tbilisi',
        'pretty_urls' => true,
        'debug' => false,
        'mail_enabled' => true,
        'mail_from' => inst_post('mail_from'),
        'mail_from_name' => 'ZooFlow',
        'smtp_host' => inst_post('smtp_host'),
        'smtp_port' => (int) inst_post('smtp_port', '587'),
        'smtp_encryption' => in_array(inst_post('smtp_encryption'), array('tls', 'ssl', 'none'), true) ? inst_post('smtp_encryption') : 'tls',
        'smtp_user' => inst_post('smtp_user'),
        'smtp_pass' => isset($_POST['smtp_pass']) ? (string) $_POST['smtp_pass'] : '',
        'smtp_verify_peer' => !isset($_POST['smtp_no_verify']),
    );
    if ($cfg['db_name'] === '' || $cfg['db_user'] === '') {
        $errors[] = 'შეავსეთ ბაზის სახელი და მომხმარებელი.';
    }
    if (!preg_match('#^https?://#', $cfg['site_url'])) {
        $errors[] = 'საიტის მისამართი უნდა იწყებოდეს https://-ით (მაგ. https://flow.zoomart.ge).';
    }
    if ($cfg['mail_from'] === '') {
        $cfg['mail_from'] = $cfg['smtp_user'];
    }

    $mode = inst_post('mode', 'import');
    $json = null;
    if ($mode === 'import') {
        if (!empty($_FILES['export']) && $_FILES['export']['error'] === UPLOAD_ERR_OK && is_uploaded_file($_FILES['export']['tmp_name'])) {
            $json = file_get_contents($_FILES['export']['tmp_name']);
        } elseif (is_file($importFile)) {
            $json = file_get_contents($importFile);
        } else {
            $errors[] = 'ექსპორტის ფაილი ვერ მოიძებნა. ატვირთეთ ის ფორმაში, ან File Manager-ით ჩადეთ app/storage/import/zooflow-export.json-ად.';
        }
    } else {
        if (!preg_match('/^[A-Za-z0-9.@+_-]{2,150}$/', inst_post('admin_username'))) {
            $errors[] = 'ადმინის მომხმარებლის სახელი: მხოლოდ ლათინური ასოები და ციფრები.';
        }
        if (mb_strlen(isset($_POST['admin_password']) ? $_POST['admin_password'] : '') < 8) {
            $errors[] = 'ადმინის პაროლი მინიმუმ 8 სიმბოლო.';
        }
    }

    if (!$errors) {
        $GLOBALS['CONFIG'] = $cfg;
        try {
            db();
        } catch (Exception $ex) {
            $errors[] = 'ბაზასთან დაკავშირება ვერ მოხერხდა: ' . $ex->getMessage();
        }
    }
    if (!$errors) {
        try {
            foreach (require APP_DIR . '/schema.php' as $sql) {
                db()->exec($sql);
            }
            if (database_has_data()) {
                if (!isset($_POST['overwrite'])) {
                    throw new Exception('ბაზაში უკვე არის მონაცემები. თუ გსურთ მათი წაშლა და თავიდან ჩატვირთვა, მონიშნეთ „არსებული მონაცემების წაშლა“.');
                }
                wipe_data();
            }
            if ($mode === 'import') {
                $summary = import_export_json($json, STORAGE_DIR . '/uploads');
            } else {
                foreach (default_categories() as $i => $name) {
                    q('INSERT INTO categories (name, description, is_active, sort_order) VALUES (?, ?, 1, ?)', array($name, '', $i));
                }
                q('INSERT INTO users (username, password, first_name, last_name, email, role, is_active, is_superuser, created_at) VALUES (?, ?, ?, ?, ?, ?, 1, 1, ?)',
                  array(inst_post('admin_username'), hash_password($_POST['admin_password']), 'ადმინისტრატორი', '', '', ROLE_ADMIN, now()));
                $summary = array('users' => 1, 'categories' => count(default_categories()));
            }
            $php = "<?php\n// ZooFlow settings — written by install.php on " . date('Y-m-d H:i') . ".\nreturn " . export_php($cfg) . ";\n";
            if (file_put_contents($configFile, $php) === false) {
                throw new Exception('app/config.php ვერ ჩაიწერა — შეამოწმეთ app საქაღალდის უფლებები (755).');
            }
            @chmod($configFile, 0640);
            file_put_contents($lock, date('c'));
            if (is_file($importFile)) {
                @unlink($importFile);
            }
            $done = $summary;
        } catch (Exception $ex) {
            $errors[] = $ex->getMessage();
        }
    }
}
$v = function ($k, $d = '') { return e(inst_post($k, $d)); };
?><!doctype html>
<html lang="ka">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>ZooFlow — ინსტალაცია</title>
<link rel="stylesheet" href="static/dist/output.css">
</head>
<body class="app-body min-h-screen font-sans">
<main class="max-w-2xl mx-auto p-6 space-y-6">
  <img src="static/img/zooflow.svg" alt="ZooFlow" style="height:44px">
  <h1 class="page-title text-2xl font-bold tracking-tight">ZooFlow — ინსტალაცია</h1>

<?php if ($locked && !$done): ?>
  <div class="card p-6">
    <p class="text-sm">ZooFlow უკვე დაინსტალირებულია. უსაფრთხოებისთვის <b>წაშალეთ install.php</b> სერვერიდან.</p>
    <p class="text-sm mt-3"><a class="btn btn-primary" href="./">საიტზე გადასვლა</a></p>
  </div>
<?php elseif ($done): ?>
  <div class="card p-6 !border-emerald-100 bg-emerald-50/60">
    <h2 class="font-semibold mb-2">✓ ინსტალაცია დასრულდა</h2>
    <ul class="text-sm list-disc pl-5 space-y-1">
      <?php foreach ($done as $k => $n): ?><li><?= e($k) ?>: <?= (int) $n ?></li><?php endforeach; ?>
    </ul>
    <p class="text-sm mt-4"><b>ახლავე წაშალეთ install.php</b> File Manager-იდან. შემდეგ შედით საიტზე იმავე ლოგინით და პაროლით, რაც ძველ სისტემაში გქონდათ.</p>
    <p class="text-sm mt-3"><a class="btn btn-primary" href="./">საიტზე გადასვლა</a></p>
  </div>
<?php else: ?>
  <div class="card p-5">
    <h2 class="section-label mb-3">სერვერის შემოწმება</h2>
    <ul class="text-sm space-y-1">
      <?php foreach ($checks as $c): ?>
        <li><?= $c[1] ? '✅' : ($c[2] ? '❌' : '⚠️') ?> <?= e($c[0]) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($blocking): ?><p class="text-sm text-red-600 mt-3">❌-ით მონიშნული პუნქტები გამოსწორებას საჭიროებს. მიმართეთ ჰოსტინგს (Proservice) ან შეცვალეთ PHP ვერსია.</p><?php endif; ?>
  </div>

  <?php if ($errors): ?>
  <div class="rounded-xl bg-red-50 text-red-700 border border-red-100 px-4 py-3 text-sm" role="alert">
    <?php foreach ($errors as $er): ?><div><?= e($er) ?></div><?php endforeach; ?>
  </div>
  <?php endif; ?>

  <?php if (!$blocking): ?>
  <form method="post" enctype="multipart/form-data" class="space-y-6">
    <div class="card p-5 space-y-4">
      <h2 class="section-label">1. MySQL ბაზა <span class="text-xs text-gray-400">(DirectAdmin → MySQL Management)</span></h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="field-label" for="i-host">ჰოსტი</label><input id="i-host" class="input" name="db_host" value="<?= $v('db_host', 'localhost') ?>"></div>
        <div><label class="field-label" for="i-name">ბაზის სახელი *</label><input id="i-name" class="input" name="db_name" value="<?= $v('db_name', 'zoomartg_flow') ?>" required></div>
        <div><label class="field-label" for="i-user">მომხმარებელი *</label><input id="i-user" class="input" name="db_user" value="<?= $v('db_user', 'zoomartg_flow') ?>" required></div>
        <div><label class="field-label" for="i-pass">პაროლი</label><input id="i-pass" class="input" type="password" name="db_pass" autocomplete="new-password"></div>
      </div>
    </div>

    <div class="card p-5 space-y-4">
      <h2 class="section-label">2. საიტის მისამართი</h2>
      <div><label class="field-label" for="i-url">მისამართი *</label><input id="i-url" class="input" name="site_url" value="<?= $v('site_url', 'https://flow.zoomart.ge') ?>" required>
        <p class="text-xs text-gray-500 mt-1">გამოიყენება მეილებში გაგზავნილ ბმულებში.</p></div>
    </div>

    <div class="card p-5 space-y-4">
      <h2 class="section-label">3. შეტყობინებების მეილი</h2>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="field-label" for="i-smtp">SMTP სერვერი</label><input id="i-smtp" class="input" name="smtp_host" value="<?= $v('smtp_host', 'mail.zoomart.ge') ?>"></div>
        <div><label class="field-label" for="i-port">პორტი</label><input id="i-port" class="input" name="smtp_port" value="<?= $v('smtp_port', '587') ?>"></div>
        <div><label class="field-label" for="i-enc">დაშიფვრა</label>
          <select id="i-enc" class="input" name="smtp_encryption">
            <?php foreach (array('tls' => 'STARTTLS (587)', 'ssl' => 'SSL (465)', 'none' => 'არცერთი') as $k => $l): ?>
              <option value="<?= $k ?>"<?= inst_post('smtp_encryption', 'tls') === $k ? ' selected' : '' ?>><?= $l ?></option>
            <?php endforeach; ?>
          </select></div>
        <div><label class="field-label" for="i-from">გამგზავნი მისამართი</label><input id="i-from" class="input" name="mail_from" value="<?= $v('mail_from', 'flow@zoomart.ge') ?>"></div>
        <div><label class="field-label" for="i-su">მეილის მომხმარებელი</label><input id="i-su" class="input" name="smtp_user" value="<?= $v('smtp_user', 'flow@zoomart.ge') ?>"></div>
        <div><label class="field-label" for="i-sp">მეილის პაროლი</label><input id="i-sp" class="input" type="password" name="smtp_pass" autocomplete="new-password"></div>
      </div>
      <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="smtp_no_verify" class="h-4 w-4 rounded border-gray-300"<?= isset($_POST['smtp_no_verify']) ? ' checked' : '' ?>> SSL სერტიფიკატის შემოწმების გამორთვა (მხოლოდ თუ მეილი არ იგზავნება)</label>
      <p class="text-xs text-gray-500">თუ SMTP ველს ცარიელს დატოვებთ, გამოიყენება სერვერის ჩაშენებული mail() ფუნქცია.</p>
    </div>

    <div class="card p-5 space-y-4">
      <h2 class="section-label">4. მონაცემები</h2>
      <label class="flex items-start gap-2 text-sm"><input type="radio" name="mode" value="import"<?= inst_post('mode', 'import') === 'import' ? ' checked' : '' ?>> <span><b>ძველი სისტემიდან გადმოტანა</b> — ატვირთეთ <code>zooflow-export.json</code> (თანამშრომლები, პაროლები, მოთხოვნები, ისტორია).</span></label>
      <input type="file" name="export" accept=".json,application/json" class="input">
      <p class="text-xs text-gray-500">თუ ფაილი დიდია და აქედან არ იტვირთება, File Manager-ით ჩადეთ <code>app/storage/import/zooflow-export.json</code> სახელით და ეს ველი ცარიელი დატოვეთ.</p>
      <label class="flex items-start gap-2 text-sm pt-2"><input type="radio" name="mode" value="fresh"<?= inst_post('mode') === 'fresh' ? ' checked' : '' ?>> <span><b>ცარიელიდან დაწყება</b> — შეიქმნება მხოლოდ ადმინისტრატორი და სტანდარტული კატეგორიები.</span></label>
      <div class="grid sm:grid-cols-2 gap-4">
        <div><label class="field-label" for="i-au">ადმინის მომხმარებელი</label><input id="i-au" class="input" name="admin_username" value="<?= $v('admin_username', 'admin') ?>"></div>
        <div><label class="field-label" for="i-ap">ადმინის პაროლი</label><input id="i-ap" class="input" type="password" name="admin_password" autocomplete="new-password"></div>
      </div>
      <label class="flex items-center gap-2 text-sm text-red-700"><input type="checkbox" name="overwrite" class="h-4 w-4 rounded border-gray-300"> არსებული მონაცემების წაშლა (თუ ინსტალაციას მეორედ უშვებთ)</label>
    </div>

    <button class="btn btn-primary">ინსტალაცია</button>
  </form>
  <?php endif; ?>
<?php endif; ?>
</main>
</body>
</html>

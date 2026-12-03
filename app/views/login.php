<!doctype html>
<html lang="ka">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>შესვლა — ZooFlow</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/zoomart-icon.svg')) ?>">
  <link rel="preload" href="<?= e(asset('fonts/FiraGO-ExtraBold.woff2')) ?>" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="<?= e(asset('css/zooflow.css')) ?>?v=<?= @filemtime(ROOT_DIR . '/static/css/zooflow.css') ?>">
  <script src="<?= e(asset('js/zooflow.js')) ?>?v=<?= @filemtime(ROOT_DIR . '/static/js/zooflow.js') ?>" defer></script>
</head>
<body>
<div class="login">
  <section class="login-brand" aria-label="ZooFlow">
    <div class="login-logo"><img src="<?= e(asset('img/zooflow.svg')) ?>" alt="ZooFlow"></div>
    <h2>ხარჯები.<span>მოთხოვნები.</span><span>ერთ სივრცეში.</span></h2>
    <div class="ribbons" aria-hidden="true"></div>
  </section>
  <main class="login-panel">
    <form class="authform" method="post" action="<?= e(url('/login/')) ?>" novalidate>
      <h1>შესვლა</h1>
      <p>შედით თქვენი სამუშაო ანგარიშით.</p>
      <?php if ($error): ?>
        <div class="auth-error" role="alert"><?= e($error) ?></div>
      <?php endif; ?>
      <?= csrf_field() ?>
      <?php if ($next): ?><input type="hidden" name="next" value="<?= e($next) ?>"><?php endif; ?>
      <label for="login-username">მომხმარებლის სახელი</label>
      <div class="auth-field">
        <?= icon('user') ?>
        <input id="login-username" type="text" name="username" value="<?= e($username) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required<?= $username ? '' : ' autofocus' ?>>
      </div>
      <label for="login-password">პაროლი</label>
      <div class="auth-field">
        <?= icon('lock') ?>
        <input id="login-password" type="password" name="password" autocomplete="current-password" required<?= $username ? ' autofocus' : '' ?>>
        <button type="button" id="reveal" aria-controls="login-password" aria-pressed="false" aria-label="პაროლის ჩვენება" hidden><?= icon('eye') ?></button>
      </div>
      <p id="caps" class="auth-caps" role="status" hidden>Caps Lock ჩართულია</p>
      <button type="submit" class="btn btn-primary submit">შესვლა<?= icon('arrow') ?></button>
      <p class="login-note">Zoomart-ის შიდა სისტემა · პაროლის აღსადგენად მიმართეთ ადმინისტრატორს</p>
    </form>
  </main>
</div>
</body>
</html>

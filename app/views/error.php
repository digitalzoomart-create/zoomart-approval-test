<?php $page_title = $title . ' — ZooFlow'; ?>
<section class="panel narrow" style="margin:6vh auto 0;text-align:center;padding:36px 24px">
  <p class="muted" style="font-size:44px;font-weight:700;letter-spacing:-.03em;line-height:1"><?= (int) $code ?></p>
  <h1 style="margin:10px 0 6px"><?= e($title) ?></h1>
  <p class="muted" style="margin-bottom:22px"><?= e($message) ?></p>
  <a href="<?= e(url('/')) ?>" class="btn btn-primary"><?= icon('home') ?>მთავარ გვერდზე</a>
</section>

<?php $page_title = $title . ' — ZooFlow'; ?>
<div class="page-view">
  <div class="card p-8 text-center max-w-xl mx-auto">
    <div class="text-5xl font-bold text-gray-300 mb-3"><?= (int) $code ?></div>
    <h1 class="page-title text-2xl font-bold tracking-tight mb-2"><?= e($title) ?></h1>
    <p class="text-sm text-gray-500 mb-6"><?= e($message) ?></p>
    <a href="<?= e(url('/')) ?>" class="btn btn-primary">მთავარ გვერდზე დაბრუნება</a>
  </div>
</div>

<?php $page_title = 'კატეგორიები — ZooFlow'; ?>
<div class="page-view page-team">
<h1 class="page-title text-2xl font-bold tracking-tight mb-1">მოთხოვნის კატეგორიები</h1>
<p class="text-sm text-gray-500 mb-6">კატეგორიები ჩანს ახალი მოთხოვნის ფორმაში. გამორთული კატეგორია აღარ გამოჩნდება ახალ მოთხოვნებში, მაგრამ ძველები შეინარჩუნებენ მას.</p>

<form method="post" class="card p-5 mb-6 flex flex-wrap items-end gap-3">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="add">
  <div class="flex-1 min-w-[220px]">
    <label class="field-label" for="c-new">ახალი კატეგორია</label>
    <input id="c-new" type="text" name="name" maxlength="120" class="input" required>
  </div>
  <button class="btn btn-primary">დამატება</button>
</form>

<div class="card divide-y divide-gray-50">
  <?php foreach ($categories as $c): ?>
  <div class="team-person-row flex flex-wrap items-center justify-between gap-3 px-5 py-3<?= (int) $c['is_active'] ? '' : ' opacity-50' ?>">
    <form method="post" class="flex flex-1 flex-wrap items-center gap-2 min-w-[240px]">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="rename">
      <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
      <label class="sr-only" for="c-<?= (int) $c['id'] ?>">სახელი</label>
      <input id="c-<?= (int) $c['id'] ?>" type="text" name="name" maxlength="120" value="<?= e($c['name']) ?>" class="input flex-1">
      <button class="btn btn-secondary">შენახვა</button>
    </form>
    <div class="flex items-center gap-3">
      <?php if (!(int) $c['is_active']): ?><span class="badge badge-gray">გამორთული</span><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="toggle">
        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
        <button class="text-sm <?= (int) $c['is_active'] ? 'text-red-600' : 'text-emerald-600' ?> hover:underline"><?= (int) $c['is_active'] ? 'გამორთვა' : 'ჩართვა' ?></button>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
  <?php if (!$categories): ?><div class="px-5 py-4 text-sm text-gray-500">კატეგორიები ჯერ არ არის.</div><?php endif; ?>
</div>
</div>

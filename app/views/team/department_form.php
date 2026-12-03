<?php $page_title = ($is_new ? 'ახალი დეპარტამენტი' : 'დეპარტამენტის რედაქტირება') . ' — ZooFlow'; ?>
<div class="page-view page-department-form">
<div class="form-container">
  <h1 class="page-title text-2xl font-bold tracking-tight mb-1"><?= $is_new ? 'ახალი დეპარტამენტი' : 'რედაქტირება — ' . e($obj['name']) ?></h1>
  <p class="text-sm text-gray-500 mb-6">დეპარტამენტის დირექტორის დანიშვნა ხდება იმ ადამიანის ბარათიდან — <a href="<?= e(url('/management/team/')) ?>" class="text-brand-600 font-medium hover:underline">გუნდის მართვა</a>.</p>

  <form method="post" class="card form-card p-5 sm:p-7 space-y-6" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="field-label" for="d-name">დეპარტამენტის დასახელება *</label>
      <input id="d-name" type="text" name="name" maxlength="120" value="<?= e($f['name']) ?>" class="input" required>
      <?php if (isset($errors['name'])): ?><p class="text-xs text-red-600 mt-1"><?= e($errors['name']) ?></p><?php endif; ?>
    </div>
    <label class="flex items-center gap-2 text-sm">
      <input type="checkbox" name="is_active" value="1" class="h-4 w-4 rounded border-gray-300 text-brand-600 focus:ring-brand-500"<?= (int) $f['is_active'] ? ' checked' : '' ?>> აქტიურია (გამორთვისას აღარ გამოჩნდება ახალი მოთხოვნის შექმნისას)
    </label>
    <div class="form-actions flex flex-wrap gap-3 pt-5">
      <button type="submit" class="btn btn-primary">შენახვა</button>
      <a href="<?= e(url('/management/team/')) ?>" class="btn btn-secondary">გაუქმება</a>
    </div>
  </form>
</div>
</div>

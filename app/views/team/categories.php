<?php $page_title = 'კატეგორიები — ZooFlow'; ?>
<div class="page-head">
  <div>
    <h1>მოთხოვნის კატეგორიები</h1>
    <p>გამორთული კატეგორია ახალ მოთხოვნებში აღარ ჩანს, ძველი მოთხოვნები კი ინარჩუნებენ მას.</p>
  </div>
</div>

<section class="panel narrow" aria-labelledby="cat-add" style="max-width:760px">
  <h2 id="cat-add">ახალი კატეგორია</h2>
  <form method="post" class="inline-edit" style="margin-top:12px">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="add">
    <label class="sr-only" for="c-new">კატეგორიის სახელი</label>
    <input id="c-new" type="text" name="name" maxlength="120" placeholder="მაგ.: საოფისე ტექნიკა" required>
    <button type="submit" class="btn btn-primary"><?= icon('new') ?>დამატება</button>
  </form>
</section>

<section class="panel" aria-labelledby="cat-list" style="max-width:760px">
  <div class="panel-head"><h2 id="cat-list">ყველა კატეგორია</h2><span class="result-count"><?= count($categories) ?></span></div>
  <?php if ($categories): ?>
  <ul>
    <?php foreach ($categories as $c): $cid = (int) $c['id']; $on = (int) $c['is_active']; ?>
    <li class="cat-row<?= $on ? '' : ' off' ?>">
      <span class="cat-name"><?= e($c['name']) ?></span>
      <span class="person-actions">
        <?php if (!$on): ?><span class="tag soft"><?= icon('stop') ?>გამორთული</span><?php endif; ?>
        <form method="post">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="toggle">
          <input type="hidden" name="id" value="<?= $cid ?>">
          <button type="submit" class="btn btn-sm btn-quiet<?= $on ? ' link-danger' : '' ?>"><?= $on ? 'გამორთვა' : 'ჩართვა' ?><span class="sr-only">: <?= e($c['name']) ?></span></button>
        </form>
      </span>
      <details id="cat-edit-<?= $cid ?>">
        <summary class="btn btn-sm">სახელის შეცვლა<span class="sr-only">: <?= e($c['name']) ?></span></summary>
        <form method="post" class="inline-edit" style="margin-top:8px">
          <?= csrf_field() ?>
          <input type="hidden" name="action" value="rename">
          <input type="hidden" name="id" value="<?= $cid ?>">
          <label class="sr-only" for="c-<?= $cid ?>">ახალი სახელი</label>
          <input id="c-<?= $cid ?>" type="text" name="name" maxlength="120" value="<?= e($c['name']) ?>" required>
          <button type="submit" class="btn btn-ink">შენახვა</button>
          <button type="button" class="btn btn-quiet" data-edit-cancel="cat-edit-<?= $cid ?>">გაუქმება</button>
        </form>
      </details>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php else: ?>
    <p class="empty">კატეგორია ჯერ არ არის — დაამატეთ ზემოთ.</p>
  <?php endif; ?>
</section>

<?php $specials = featured_specialties(8); ?>
<section class="quick-find" data-reveal>
  <div class="container">
    <form class="quick-find__form" action="<?= e(url('doctors.php')) ?>" method="get" role="search">
      <div class="suggest-wrap grow">
        <?= icon('search', 20) ?>
        <input type="search" name="q" placeholder="<?= e(t('search_placeholder')) ?>" autocomplete="off" data-suggest aria-label="Search doctors">
        <div class="suggest" hidden></div>
      </div>
      <button class="btn btn-primary" type="submit"><?= e(t('search_btn')) ?></button>
    </form>
    <?php if ($specials): ?>
    <ul class="spec-chips">
      <?php foreach ($specials as $x): ?><li><a href="<?= e(url('doctors.php?spec[]=' . $x['id'])) ?>"><?= e($x['name']) ?></a></li><?php endforeach; ?>
    </ul>
    <?php endif; ?>
  </div>
</section>

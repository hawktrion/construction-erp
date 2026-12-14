<?php

use CodeIgniter\Pager\PagerRenderer;

/** @var PagerRenderer $pager */
?>
<?php if ($pager->hasPrevious() || $pager->hasNext()): ?>
  <nav aria-label="<?= esc(lang('Pager.pageNavigation')) ?>">
    <ul class="pagination mb-0">
      <?php if ($pager->hasPrevious()): ?>
        <li class="page-item"><a class="page-link" href="<?= esc($pager->getPrevious()) ?>" aria-label="<?= esc(lang('Pager.previous')) ?>">&laquo;</a></li>
      <?php else: ?>
        <li class="page-item disabled"><span class="page-link" aria-hidden="true">&laquo;</span></li>
      <?php endif ?>
      <?php foreach ($pager->links() as $link): ?>
        <li class="page-item<?= $link['active'] ? ' active' : '' ?>">
          <?php if ($link['active']): ?>
            <span class="page-link" aria-current="page"><?= esc($link['title']) ?></span>
          <?php else: ?>
            <a class="page-link" href="<?= esc($link['uri']) ?>"><?= esc($link['title']) ?></a>
          <?php endif ?>
        </li>
      <?php endforeach ?>
      <?php if ($pager->hasNext()): ?>
        <li class="page-item"><a class="page-link" href="<?= esc($pager->getNext()) ?>" aria-label="<?= esc(lang('Pager.next')) ?>">&raquo;</a></li>
      <?php else: ?>
        <li class="page-item disabled"><span class="page-link" aria-hidden="true">&raquo;</span></li>
      <?php endif ?>
    </ul>
  </nav>
<?php endif ?>

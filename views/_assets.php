<?php /** Domains & hosting on a company page. Needs $assets, $id */ ?>
<div class="card" id="websites"><div class="cardhead"><h2>Domains &amp; hosting</h2><?php if (is_role('admin', 'sales')): ?><a href="/renewals/new?company_id=<?= $id ?>">+ Add</a><?php endif; ?></div>
  <?php if (!$assets): ?><div class="empty" style="padding:6px 0">Nothing added yet.</div><?php else: ?>
  <ul class="list"><?php foreach ($assets as $a): ?><li><div class="grow"><?php if (is_role('admin', 'sales')): ?><a href="/renewals/<?= (int)$a['id'] ?>/edit"><?= h($a['name']) ?></a><?php else: ?><b><?= h($a['name']) ?></b><?php endif; ?>
    <span class="meta"><?= h(ASSET_KINDS[$a['kind']]) ?> · <?= $a['active'] ? 'renews ' . h(fdate($a['renews_on'])) : 'stopped' ?> · <?= $a['charge_client'] ? 'client is invoiced' : 'client pays directly' ?></span></div></li><?php endforeach; ?></ul><?php endif; ?>
</div>

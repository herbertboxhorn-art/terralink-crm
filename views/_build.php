<?php /** Website build on a deal page. Needs $build (web_projects row), $d */ $b = web_billing((int)$d['id']); $sales = is_role('admin', 'sales'); ?>
<div class="card" id="build" style="margin-bottom:18px">
  <div class="cardhead"><h2>Website build</h2><a href="/websites">All websites →</a></div>
  <form method="post" action="/deals/<?= (int)$d['id'] ?>/build" class="stagebar"><?= csrf_field() ?>
    <?php foreach (WEB_STAGES as $k => $l): ?><button type="submit" name="stage" value="<?= $k ?>"<?= $build['stage'] === $k ? ' class="on"' : '' ?>><?= h($l) ?></button><?php endforeach; ?>
  </form>
  <div class="buildrow">
    <form method="post" action="/deals/<?= (int)$d['id'] ?>/build" class="buildate"><?= csrf_field() ?><label for="b_t"><?= $build['launched_at'] ? 'Went live ' . h(fdate($build['launched_at'])) . ' · planned' : 'Planned launch' ?></label>
      <input id="b_t" type="date" name="target_on" value="<?= h($build['target_on']) ?>"><button class="btn sm" type="submit">Save</button></form>
    <?php if ($sales): ?><div class="buildbill">
      <?php if (!$b['quote'] && !$b['invoices']): ?><span class="muted">No accepted quote on this deal, so nothing is invoiced automatically.</span><?php else: ?>
      <span><b><?= h(money($b['done'])) ?></b> of <?= h(money($b['sum'])) ?> invoiced <span class="muted">before tax</span></span>
      <?php foreach ($b['invoices'] as $i): ?><a href="/invoices/<?= (int)$i['id'] ?>"><?= $i['bill_part'] === 'deposit' ? 'Deposit' : 'Final' ?>: <?= h($i['number'] ?: 'draft') ?><?= $i['number'] ? ' (' . h(strtolower(INVOICE_STATUS[$i['status']])) . ')' : ' to review' ?></a><?php endforeach; ?>
      <?php if ($b['left'] > 0 && ($b['done'] <= 0 || $build['launched_at'])): ?><form method="post" action="/deals/<?= (int)$d['id'] ?>/bill"><?= csrf_field() ?><input type="hidden" name="part" value="<?= $build['launched_at'] ? 'balance' : 'deposit' ?>"><button class="btn sm" type="submit">Make <?= $build['launched_at'] ? 'final' : 'deposit' ?> invoice</button></form>
      <?php elseif ($b['left'] > 0): ?><span class="muted">The rest is invoiced when you press Live.</span><?php endif; ?>
      <?php endif; ?></div><?php endif; ?>
  </div>
  <?php if ($build['launched_at'] && $sales && $d['company_id']): ?><p class="muted" style="margin:12px 0 0;font-size:14px">After launch: <a href="/plans/new?company_id=<?= (int)$d['company_id'] ?>&amp;division=web">add a care plan</a> · <a href="/renewals/new?company_id=<?= (int)$d['company_id'] ?>">add the domain</a></p><?php endif; ?>
</div>

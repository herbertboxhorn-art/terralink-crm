<?php $sales = is_role('admin', 'sales'); $all = array_merge(...array_values($cols)); ?>
<div class="pagehead"><div><h1>Websites</h1><div class="sub">Sites being built after the deal is won, and what renews when. Live shows the last 90 days.</div></div>
  <div class="actions"><?php if ($sales): ?><a class="btn primary" href="/renewals/new"><svg class="i"><use href="/assets/icons.svg?v=<?= APP_VERSION ?>#plus"/></svg>Domain or hosting</a><?php endif; ?></div></div>
<?php if (!$all): ?><div class="card" style="margin-bottom:18px"><div class="empty">No website builds yet. One starts by itself when a Web deal is won.</div></div><?php else: ?>
<div class="board four" data-post="build">
<?php foreach (WEB_STAGES as $key => $label): ?>
  <div class="col <?= $key === 'live' ? 'won' : '' ?>" data-stage="<?= $key ?>">
    <h3><?= h($label) ?> <small><?= count($cols[$key]) ?></small></h3>
    <div class="cards"><?php foreach ($cols[$key] as $p): $late = $p['target_on'] && $key !== 'live' && $p['target_on'] < date('Y-m-d'); ?>
      <a class="dcard" href="/deals/<?= (int)$p['deal_id'] ?>#build" draggable="true" data-id="<?= (int)$p['deal_id'] ?>">
        <b><?= h($p['title']) ?></b>
        <div class="meta"><span><?= h($p['company']) ?></span><span><?= avatar($p['owner'], $p['owner_id']) ?></span></div>
        <div class="meta"><span<?= $late ? ' style="color:var(--bad);font-weight:600"' : '' ?>><?= $key === 'live' ? 'Live since ' . h(fdate($p['launched_at'], 'M j')) : ($p['target_on'] ? 'Launch ' . h(fdate($p['target_on'], 'M j')) : 'No launch date') ?></span>
          <?php if ($sales): $b = web_billing((int)$p['deal_id']); ?><span><?= !$b['quote'] ? 'No quote' : ($b['left'] <= 0 ? 'All invoiced' : h(money0($b['left'])) . ' to invoice') ?></span><?php endif; ?></div>
      </a><?php endforeach; ?></div>
  </div>
<?php endforeach; ?>
</div><?php endif; ?>
<div class="card" style="margin-top:18px">
  <h2>Renewals</h2>
  <?php if (!$assets): ?><div class="empty">Nothing here yet. Add each client's domain and hosting so a renewal is never missed.</div><?php else: ?>
  <div class="tablewrap"><table class="t cards"><thead><tr><th>What</th><th>Client</th><th>Renews</th><th>Who pays</th><?php if ($sales): ?><th class="num">Price</th><th></th><?php endif; ?></tr></thead><tbody>
  <?php foreach ($assets as $a): $days = (int)floor((strtotime($a['renews_on']) - strtotime('today')) / 86400); ?>
    <tr<?= $a['active'] ? '' : ' class="muted"' ?>><td><?php if ($sales): ?><a class="row" href="/renewals/<?= (int)$a['id'] ?>/edit"><?= h($a['name']) ?></a><?php else: ?><b><?= h($a['name']) ?></b><?php endif; ?><br><small class="muted"><?= h(ASSET_KINDS[$a['kind']]) ?><?= $a['provider'] ? ' · ' . h($a['provider']) : '' ?></small></td>
      <td><a href="/companies/<?= (int)$a['company_id'] ?>"><?= h($a['company']) ?></a></td>
      <td data-l="Renews"><b><?= h(fdate($a['renews_on'])) ?></b><?php if ($a['active']): ?> <span class="sla <?= $days < 0 ? 'sla-over' : ($days <= RENEWAL_REMIND_DAYS ? 'sla-soon' : 'sla-ok') ?>"><?= $days < 0 ? 'overdue' : ($days === 0 ? 'today' : "in $days d") ?></span><?php else: ?> <span class="pill">Stopped</span><?php endif; ?></td>
      <td data-l="Who pays"><?= $a['charge_client'] ? 'We renew, client is invoiced' : 'Client pays directly' ?></td>
      <?php if ($sales): ?><td class="num" data-l="Price"><?= $a['charge_client'] ? h(money($a['price'])) : '—' ?></td>
      <td><?php if ($a['active']): ?><form method="post" action="/renewals/<?= (int)$a['id'] ?>/renewed" data-confirm="Mark <?= h($a['name']) ?> as renewed for the next term?"><?= csrf_field() ?><input type="hidden" name="renews_on" value="<?= h($a['renews_on']) ?>"><button class="btn sm" type="submit">Renewed</button></form><?php endif; ?></td><?php endif; ?></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>

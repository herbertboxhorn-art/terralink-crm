<?php $id = (int)$c['id']; ?>
<div class="pagehead"><div><a class="crumb" href="/companies/<?= $id ?>">← <?= h($c['name']) ?></a><h1>Merge into existing customer</h1>
  <div class="sub">Moves everything from <b><?= h($c['name']) ?></b> to the customer you pick, then removes the empty record.</div></div></div>
<div class="stack" style="max-width:860px">
<?php if ($into && !$why): ?>
  <div class="card">
    <h2><?= h($c['name']) ?> → <?= h($into['name']) ?></h2>
    <ul class="list">
      <?php foreach ($counts as $t => $n): $l = MERGE_LABELS[$t]; ?><li><div class="grow"><b><?= $n ?></b> <?= h($n === 1 ? $l : ($l === 'timeline entry' ? 'timeline entries' : $l . 's')) ?> will move
        <?php if ($t === 'contacts' && $same): ?><span class="meta"><?= $same ?> of them already exist<?= $same === 1 ? 's' : '' ?> at <?= h($into['name']) ?> and will be combined</span><?php endif; ?>
        <?php if ($t === 'portal_users'): ?><span class="meta">Switched off until you check them, because they would see <?= h($into['name']) ?>'s records</span><?php endif; ?></div></li><?php endforeach; ?>
    </ul>
    <p class="muted" style="margin:12px 0"><?= h($into['name']) ?>'s own phone, email and address stay as they are. The details from <?= h($c['name']) ?> are saved in a note on its timeline.</p>
    <form method="post" class="actions" data-confirm="Merge <?= h($c['name']) ?> into <?= h($into['name']) ?>? This can't be undone."><?= csrf_field() ?>
      <input type="hidden" name="into" value="<?= (int)$into['id'] ?>">
      <button class="btn primary" type="submit">Merge now</button><a class="btn" href="/companies/<?= $id ?>/merge">Pick another</a></form>
  </div>
<?php else: ?>
  <?php if ($why): ?><div class="flash bad" style="margin:0"><?= h($why) ?></div><?php endif; ?>
  <div class="card"><h2>Looks like the same customer</h2>
    <?php if (!$matches): ?><div class="empty">No company with the same email, phone, website or name.</div><?php else: ?>
    <ul class="list"><?php foreach ($matches as $m): ?>
      <li><div class="grow"><a href="/companies/<?= $m['id'] ?>"><?= h($m['name']) ?></a><span class="meta"><?= h(implode(' · ', array_filter([$m['town'], ucfirst(implode(', ', $m['why']))]))) ?></span></div>
        <a class="btn sm" href="?into=<?= $m['id'] ?>">Choose</a></li><?php endforeach; ?></ul><?php endif; ?>
  </div>
  <div class="card"><h2>Or pick any customer</h2>
    <form method="get" class="inline"><div class="row"><select name="into" required aria-label="Customer"><?php foreach (company_opts() as $k => $l): if ($k == $id) continue; ?><option value="<?= h($k) ?>"><?= h($l) ?></option><?php endforeach; ?></select>
      <button class="btn" type="submit">Next</button></div></form></div>
<?php endif; ?>
</div>

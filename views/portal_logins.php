<div class="pagehead">
  <div><h1>Portal logins</h1><div class="sub">Clients who can sign in at <a href="<?= h(portal_url()) ?>" target="_blank" rel="noopener"><?= h(preg_replace('#^https?://#', '', portal_url())) ?></a></div></div>
  <div class="actions"><a class="btn primary" href="/portal-logins/new"><svg class="i"><use href="/assets/icons.svg?v=<?= APP_VERSION ?>#plus"/></svg>Give someone access</a></div>
</div>
<form class="filters" method="get"><input type="search" name="q" value="<?= h($term) ?>" placeholder="Name, email or company…" aria-label="Search portal logins"><button class="btn" type="submit">Search</button><?php if ($term !== ''): ?><a class="btn ghost" href="/portal-logins">Clear</a><?php endif; ?></form>
<?php if (!$n): ?><div class="card"><div class="empty"><?= $term !== '' ? 'No login matches "' . h($term) . '".' : 'No client can sign in yet. Press "Give someone access" to add the first one.' ?></div></div><?php endif; ?>
<?php $back = 'list'; $showCompany = true; foreach ($groups as $label => $rows): if (!$rows) continue; ?>
<div class="card" style="margin-bottom:16px"><div class="cardhead"><h2><?= h($label) ?> (<?= count($rows) ?>)</h2></div>
  <ul class="list"><?php foreach ($rows as $p) require __DIR__ . '/_portal_row.php'; ?></ul></div>
<?php endforeach; ?>

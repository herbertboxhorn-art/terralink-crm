<?php /** Needs $matchCompany (id): shown while a website lead looks like an existing customer */
if (is_role('admin', 'sales') && $matchCompany && str_starts_with((string)val('SELECT notes FROM companies WHERE id = ?', [$matchCompany]), 'Created from website form') && ($mm = company_matches((int)$matchCompany))): $m0 = reset($mm); ?>
<div class="notice">This lead may be an existing customer: <a href="/companies/<?= $m0['id'] ?>"><b><?= h($m0['name']) ?></b></a> (<?= h(implode(', ', $m0['why'])) ?>). Web forms aren't verified, so check first.
  <a href="/companies/<?= (int)$matchCompany ?>/merge?into=<?= $m0['id'] ?>">Merge into <?= h($m0['name']) ?> →</a></div>
<?php endif; ?>

<?php
/** One portal login in a list. Needs $p (portal_users row), $back (list|company); optional $showCompany */
[$cls, $lab, $txt, $next] = portal_login_status($p); $lvl = portal_preset_of($p); $canEdit = is_role('admin', 'sales'); ?>
<li class="plogin"><?= avatar($p['name'], $p['id']) ?>
  <div class="grow"><?php if ($canEdit): ?><a href="/portal-users/<?= (int)$p['id'] ?>/edit"><?= h($p['name']) ?></a><?php else: ?><b><?= h($p['name']) ?></b><?php endif; ?> <span class="pill <?= $cls ?>"><?= h($lab) ?></span>
    <span class="meta"><?php if (!empty($showCompany)): ?><a href="/companies/<?= (int)$p['company_id'] ?>#portal"><?= h($p['company']) ?></a> · <?php endif; ?><?= h($p['email']) ?></span>
    <span class="meta"><?= $lvl !== '' ? h(PORTAL_PRESETS[$lvl]['label']) : 'Own choice: ' . h(portal_perm_summary($p)) ?> · <?= h($txt) ?></span></div>
  <?php if ($canEdit): ?><div class="acts">
    <?php if ($next === 'send'): ?><form method="post" action="/portal-users/<?= (int)$p['id'] ?>/invite"><?= csrf_field() ?><input type="hidden" name="back" value="<?= $back ?>"><button class="btn sm<?= $lab === 'Waiting for them' ? '' : ' primary' ?>" type="submit"><?= $p['invited_at'] ? 'Send again' : 'Send link' ?></button></form><?php endif; ?>
    <?php if ($next === 'unblock'): ?><form method="post" action="/portal-users/<?= (int)$p['id'] ?>/active"><?= csrf_field() ?><input type="hidden" name="back" value="<?= $back ?>"><input type="hidden" name="active" value="1"><button class="btn sm" type="submit">Unblock</button></form><?php endif; ?>
    <a class="btn sm" href="/portal-users/<?= (int)$p['id'] ?>/edit">Change</a></div><?php endif; ?>
</li>

<?php $e = fn($k) => isset($errors[$k]) ? '<div class="err">' . h($errors[$k]) . '</div>' : ''; $pid = (int)$pu['id']; [$cls, $lab, $txt] = portal_login_status($pu); ?>
<div class="pagehead"><div><a class="crumb" href="/portal-logins">← Portal logins</a><h1><?= h($pu['name']) ?></h1>
  <div class="sub"><a href="/companies/<?= (int)$pu['company_id'] ?>#portal"><?= h($pu['company']) ?></a> · <span class="pill <?= $cls ?>"><?= h($lab) ?></span> <?= h($txt) ?></div></div></div>
<div class="card" style="max-width:760px;margin-bottom:16px">
  <h2>Signing in</h2>
  <div class="fixes">
    <?php if ($pu['active']): ?>
    <div><div><b>Forgot the password, or never got the email</b><small>Emails a new link to <?= h($pu['email']) ?>. Older links stop working.</small></div>
      <form method="post" action="/portal-users/<?= $pid ?>/invite"><?= csrf_field() ?><input type="hidden" name="back" value="edit"><button class="btn<?= $pu['last_login_at'] ? '' : ' primary' ?>" type="submit">Send link</button></form></div>
    <?php if (twofa_enabled($pu)): ?>
    <div><div><b>New or lost phone</b><small>Turns off the 6-digit code. <?= portal_twofa_required($pu) ? 'They set it up again when they sign in.' : 'They can set it up again later.' ?></small></div>
      <form method="post" action="/portal-users/<?= $pid ?>/2fa-reset" data-confirm="Reset the 6-digit code for <?= h($pu['name']) ?>? Only do this if you're sure it's really them asking."><?= csrf_field() ?><button class="btn" type="submit">Reset the code</button></form></div>
    <?php endif; ?>
    <div><div><b>Shouldn't have access any more</b><small>Signs them out right away. You can undo it.</small></div>
      <form method="post" action="/portal-users/<?= $pid ?>/active"><?= csrf_field() ?><input type="hidden" name="back" value="edit"><input type="hidden" name="active" value="0"><button class="btn" type="submit">Block</button></form></div>
    <?php else: ?>
    <div><div><b>This login is blocked</b><small>Unblock it and the old password works again.</small></div>
      <form method="post" action="/portal-users/<?= $pid ?>/active"><?= csrf_field() ?><input type="hidden" name="back" value="edit"><input type="hidden" name="active" value="1"><button class="btn primary" type="submit">Unblock</button></form></div>
    <?php endif; ?>
  </div>
</div>
<div class="card" style="max-width:760px">
  <h2>Name and access</h2>
  <form method="post" class="form" autocomplete="off"><?= csrf_field() ?>
    <div class="field"><label for="n">Name</label><input id="n" name="name" value="<?= h($pu['name']) ?>" required><?= $e('name') ?></div>
    <div class="field"><label for="m">Email (they sign in with it)</label><input id="m" type="email" name="email" value="<?= h($pu['email']) ?>" required><small class="muted">If you change it, they get a new link at the new address.</small><?= $e('email') ?></div>
    <div class="wide" style="grid-column:1/-1"><?php require __DIR__ . '/_portal_access.php'; ?></div>
    <div class="field wide"><label for="lc">Same person as this contact</label><select id="lc" name="contact_id"><?php foreach ($contacts as $k => $l): ?><option value="<?= h($k) ?>"<?= (string)$k === (string)($pu['contact_id'] ?? '') ? ' selected' : '' ?>><?= h($l) ?></option><?php endforeach; ?></select>
      <small class="muted">So they also see tickets you open for them.</small></div>
    <div class="formbar" style="grid-column:1/-1"><button class="btn primary" type="submit">Save</button><a class="btn" href="/portal-logins">Cancel</a></div>
  </form>
</div>
<p class="muted" style="max-width:760px;font-size:13px;margin-top:14px"><?= twofa_enabled($pu) ? 'Signs in with a 6-digit code from their phone since ' . h(fdate($pu['totp_enabled_at'])) . '.' : (portal_twofa_required($pu) ? 'At the next sign-in they\'re asked to set up a 6-digit code on their phone, because they can see invoices or manage users.' : 'No 6-digit code needed for this login.') ?></p>
<form method="post" action="/portal-users/<?= $pid ?>/delete" data-confirm="Delete this login for good? Their tickets and messages stay. To stop access for a while, use Block instead."><?= csrf_field() ?><button class="btn ghost" type="submit" style="color:var(--bad)">Delete login</button></form>

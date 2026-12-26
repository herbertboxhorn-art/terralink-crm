<?php $e = fn($k) => isset($errors[$k]) ? '<div class="err">' . h($errors[$k]) . '</div>' : ''; ?>
<div class="pagehead"><div><a class="crumb" href="<?= $co ? '/companies/' . (int)$co['id'] . '#portal' : '/portal-logins' ?>">← <?= $co ? h($co['name']) : 'Portal logins' ?></a><h1>Give portal access</h1>
  <?php if ($co): ?><div class="sub">At <b><?= h($co['name']) ?></b> · <a href="/portal-logins/new">other company</a></div><?php endif; ?></div></div>
<div class="card" style="max-width:680px">
<?php if (!$co): ?>
  <form method="get" class="form" style="grid-template-columns:1fr">
    <div class="field"><label for="co">Which company?</label><select id="co" name="company" required><option value="">Choose…</option><?php foreach ($companies as $c): ?><option value="<?= (int)$c['id'] ?>"><?= h($c['name']) ?></option><?php endforeach; ?></select></div>
    <div class="formbar"><button class="btn primary" type="submit">Next</button><a class="btn" href="/portal-logins">Cancel</a></div>
  </form>
<?php elseif (!$someone): ?>
  <h2>Who?</h2>
  <ul class="list"><?php foreach ($contacts as $x): ?>
    <li><?= avatar(contact_name($x), $x['id']) ?><div class="grow"><b><?= h(contact_name($x)) ?></b><span class="meta"><?= h(implode(' · ', array_filter([$x['title'], $x['email'] ?: 'no email yet']))) ?></span></div>
      <a class="btn sm primary" href="/portal-logins/new?company=<?= (int)$co['id'] ?>&amp;contact=<?= (int)$x['id'] ?>">Choose</a></li><?php endforeach; ?>
    <li><div class="grow"><b>Someone else</b><span class="meta">Type a name and email</span></div><a class="btn sm" href="/portal-logins/new?company=<?= (int)$co['id'] ?>&amp;someone=1">Choose</a></li>
  </ul>
<?php else: ?>
  <form method="post" class="form" autocomplete="off"><?= csrf_field() ?>
    <div class="field"><label for="n">Name</label><input id="n" name="name" value="<?= h($pu['name']) ?>" required><?= $e('name') ?></div>
    <div class="field"><label for="m">Email (they sign in with it)</label><input id="m" type="email" name="email" value="<?= h($pu['email']) ?>" required><?= $e('email') ?></div>
    <div class="wide" style="grid-column:1/-1"><?php require __DIR__ . '/_portal_access.php'; ?></div>
    <div class="formbar" style="grid-column:1/-1"><button class="btn primary" type="submit" name="send" value="1">Add and email the link</button><button class="btn" type="submit">Add without email</button></div>
  </form>
  <p class="muted" style="font-size:13px;margin:12px 0 0">The email has a link to choose their own password. You never need to know or send one.</p>
<?php endif; ?>
</div>

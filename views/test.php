<div class="pagehead">
  <div><h1>Test copy</h1><div class="sub">Try anything here. It has its own database and never touches the live CRM.</div></div>
  <div class="actions"><a class="btn" href="<?= h(portal_url()) ?>" target="_blank" rel="noopener">Open test portal ↗</a>
  <?php if ($demo): ?><form method="post" action="/test/reset" data-confirm="Delete everything in this test copy and load fresh demo data?"><?= csrf_field() ?><button class="btn primary" type="submit">Load fresh demo data</button></form><?php endif; ?></div>
</div>
<div class="card" style="margin-bottom:18px"><h2>Signing in to the test portal</h2>
  <p style="margin:6px 0 0">Open a company, go to <b>Client portal</b>, press <b>Edit</b> on a login, then <b>Email a login link</b>. The email shows up below; open it and use the link to set a password.</p></div>
<div class="card"><h2>Test inbox</h2>
  <p class="muted" style="margin:6px 0 12px">Emails the CRM would have sent. None of them left this site. The newest <?= TEST_INBOX_MAX ?> are kept.</p>
  <?php if (!$mails): ?><div class="empty">No emails yet.</div><?php else: ?>
  <div class="tablewrap"><table class="t cards"><thead><tr><th>When</th><th>To</th><th>Subject</th><th>Attachment</th></tr></thead><tbody>
  <?php foreach ($mails as $m): ?><tr><td data-l="When"><?= h(ago($m['at'])) ?></td><td data-l="To"><?= h($m['to']) ?></td><td data-l="Subject"><a href="/test/mail/<?= h($m['id']) ?>"><?= h($m['subject']) ?></a></td>
    <td data-l="Attachment"><?= !empty($m['attachment_b64']) ? '<a href="/test/mail/' . h($m['id']) . '/file" target="_blank" rel="noopener">' . h($m['attachment_name']) . '</a>' : '—' ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>

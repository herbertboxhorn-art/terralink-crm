<div class="pagehead"><div><h1><?= h($m['subject']) ?></h1><div class="sub"><a href="/test">← Test inbox</a></div></div></div>
<div class="card">
  <dl class="kv"><dt>To</dt><dd><?= h($m['to']) ?></dd><dt>Reply to</dt><dd><?= h($m['reply_to'] ?? '') ?></dd><dt>Time</dt><dd><?= h(fdate($m['at'], 'M j, Y g:i a')) ?></dd>
  <?php if (!empty($m['attachment_b64'])): ?><dt>Attachment</dt><dd><a href="/test/mail/<?= h($m['id']) ?>/file" target="_blank" rel="noopener"><?= h($m['attachment_name']) ?></a></dd><?php endif; ?></dl>
  <iframe title="Email" sandbox="allow-popups allow-popups-to-escape-sandbox" style="width:100%;height:620px;border:1px solid var(--line);border-radius:8px;background:#fff;margin-top:14px" srcdoc="<?= h('<base target="_blank">' . $m['html']) ?>"></iframe>
</div>

<?php
/** Step "What may they see?": three ready-made levels or your own ticks. Needs $pu (preset, ticks, site_ids), $siteList, $errors */
$preset = (string)($pu['preset'] ?? '');
$pp = $pu; $grantable = null; $siteLimit = null; $allSites = $siteList; ?>
<fieldset class="levels"><legend>What may they see?</legend>
  <?php foreach (PORTAL_PRESETS as $k => $p): ?>
  <label class="perm level"><input type="radio" name="preset" value="<?= $k ?>"<?= $preset === $k ? ' checked' : '' ?>><span><b><?= h($p['label']) ?></b><small><?= h($p['hint']) ?></small></span></label>
  <?php endforeach; ?>
  <label class="perm level"><input type="radio" name="preset" value=""<?= $preset === '' ? ' checked' : '' ?>><span><b>Choose myself</b><small>Tick exactly what they may see.</small></span></label>
  <div class="ownticks"><?php $siteList = []; require __DIR__ . '/_portal_perms.php'; $siteList = $allSites; ?></div>
  <?php if (isset($errors['access'])): ?><div class="err"><?= h($errors['access']) ?></div><?php endif; ?>
</fieldset>
<?php if (count($siteList) > 1): $chosen = array_map('intval', (array)($pu['site_ids'] ?? [])); ?>
<details class="sitelimit"<?= $chosen ? ' open' : '' ?>><summary>Only for certain sites<?= $chosen ? '' : ' (optional)' ?></summary>
  <p class="muted">Nothing ticked means all sites.</p>
  <?php foreach ($siteList as $st): ?><label><input type="checkbox" name="site_ids[]" value="<?= (int)$st['id'] ?>"<?= in_array((int)$st['id'], $chosen, true) ? ' checked' : '' ?>> <?= h($st['name']) ?></label><?php endforeach; ?>
</details>
<?php elseif ($siteList && in_array((int)$siteList[0]['id'], array_map('intval', (array)($pu['site_ids'] ?? [])), true)): ?><input type="hidden" name="site_ids[]" value="<?= (int)$siteList[0]['id'] ?>"><?php endif; ?>

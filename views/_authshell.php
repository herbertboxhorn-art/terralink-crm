<?php /** Shared shell for login / forgot / reset / setup pages. Expects $inner (HTML) */ ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="#0F1A24"><meta name="robots" content="noindex"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-status-bar-style" content="black"><meta name="apple-mobile-web-app-title" content="TerraLink">
<title><?= h($title ?? 'Sign in') ?> · TerraLink CRM</title>
<script>addEventListener('beforeinstallprompt',function(e){e.preventDefault();window.tlInstall=e})</script>
<script>try{var t=localStorage.getItem('tl-theme')||'auto';if(t==='dark'||(t==='auto'&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.dataset.theme='dark'}catch(e){}</script>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml"><link rel="apple-touch-icon" href="/assets/apple-touch-icon.png"><link rel="manifest" href="/manifest.webmanifest">
<link rel="stylesheet" href="/assets/fonts.css?v=<?= APP_VERSION ?>"><link rel="stylesheet" href="/assets/app.css?v=<?= APP_VERSION ?>">
</head>
<body>
<div class="login2">
  <aside class="brandside">
    <div><div class="lg"><img src="/assets/favicon.svg" alt="" width="44" height="44"><div><?= h(setting('company_name', 'TerraLink Systems')) ?><small>Customer &amp; field CRM</small></div></div>
    <?php require __DIR__ . '/_divisions.php'; ?></div>
    <div><h2>Every client, site and <em>serial number</em> in one place.</h2><p>Leads from the website, installed gear in the bush, tickets and quotes. Built for Northern BC.</p></div>
    <div class="ft">Houston, BC · <?= h(setting('company_phone', '778-648-2400')) ?></div>
  </aside>
  <main class="formside"><div class="box"><?= $inner ?>
  <button type="button" class="btn installbtn" data-install hidden><svg class="i" aria-hidden="true"><use href="/assets/icons.svg?v=<?= APP_VERSION ?>#download"/></svg>Install the CRM app</button>
  </div></main>
</div>
<script src="/assets/app.js?v=<?= APP_VERSION ?>" defer></script>
</body>
</html>

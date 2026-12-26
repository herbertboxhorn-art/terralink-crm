<?php
declare(strict_types=1);
/**
 * Test copy (v1.20): crm-test.terralinksystems.com and portal-test.terralinksystems.com.
 * Switched on only by 'TEST_SITE' => '1' in that site's own crm-config.php. The live CRM never sets it, so there
 * every function here is a no-op.
 *  - every page gets a TEST bar and a "TEST ·" title, and search engines are told to stay away
 *  - no email ever leaves: mail_send() puts it in the test inbox (/test) instead
 *  - the database name must contain "test", so a wrong config can't point at the live data
 */
function is_test_site(): bool { return env('TEST_SITE') === '1'; }

/** Stops a test site that is set up with a non-test database */
function test_site_check_db(): void {
    if (is_test_site() && !str_contains((string)env('DB_NAME', ''), 'test')) throw new RuntimeException('TEST_SITE is on, but DB_NAME is not a test database. Refusing to connect.');
}

/** Called once per web request, before any output */
function test_site_start(): void {
    if (!is_test_site()) return;
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    ob_start('test_site_mark');
}

/** Output filter: marks full HTML pages, leaves everything else (PDF, CSV, JSON, images) alone */
function test_site_mark(string $out): string {
    if (stripos(substr(ltrim($out), 0, 20), '<!doctype html') !== 0) return $out;
    $staff = !is_portal_request() && !empty($_SESSION['uid']);
    $tools = !$staff || !is_role('admin') ? '' : '<a href="/test">Test inbox</a>'
        . (is_file(APP_ROOT . '/src/demo_data.php') ? '<form method="post" action="/test/reset" data-confirm="Delete everything in this test copy and load fresh demo data?">' . csrf_field() . '<button type="submit">Load fresh demo data</button></form>' : '');
    $bar = '<style>.testbar{position:fixed;inset:0 0 auto 0;height:26px;z-index:60;display:flex;align-items:center;justify-content:center;gap:12px;'
        . 'background:#B3261E;color:#fff;font:700 13px/26px Arial,sans-serif;white-space:nowrap;overflow:hidden}.testbar a,.testbar button{color:#fff;font:inherit;text-decoration:underline;background:none;border:0;padding:0;margin:0;cursor:pointer}.testbar form{display:inline;margin:0}'
        . 'body{padding-top:26px!important}.topbar{top:26px!important}.sidenav{top:calc(var(--top) + 26px)!important}'
        . '@media(max-width:820px){.sidenav{top:26px!important}.testbar{font-size:12px;gap:10px}.testbar i{display:none}}@media print{.testbar{position:static}}</style>'
        . '<div class="testbar" role="note"><span>TEST COPY<i style="font-style:normal"> · made-up data, no emails sent</i></span>' . $tools . '</div>';
    $out = preg_replace('/<title>/i', '<title>TEST · ', $out, 1) ?? $out;
    $out = preg_replace('/<link rel="manifest"[^>]*>/i', '', $out) ?? $out;   // don't offer to install the test copy as an app
    $new = preg_replace_callback('/<body[^>]*>/i', fn($m) => $m[0] . $bar, $out, 1, $n) ?? $out;
    return $n ? $new : $out . $bar;
}

// ---------- test inbox ----------
const TEST_INBOX_MAX = 50;
function test_inbox_file(): string { return (defined('CONFIG_DIR') ? CONFIG_DIR : sys_get_temp_dir()) . '/crm-test-inbox.json'; }

/** Runs $fn on the message list under a lock and saves what it returns (null = leave as is) */
function test_inbox(?callable $fn = null): array {
    $f = @fopen(test_inbox_file(), 'c+');
    if (!$f) throw new RuntimeException('Test inbox file is not writable.');
    flock($f, $fn ? LOCK_EX : LOCK_SH);
    $list = json_decode((string)stream_get_contents($f), true) ?: [];
    if ($fn) {
        $list = $fn($list);
        rewind($f); ftruncate($f, 0); fwrite($f, (string)json_encode($list, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)); fflush($f);
    }
    flock($f, LOCK_UN); fclose($f);
    return $list;
}

/** @param array $messages payload messages as they would have gone to n8n */
function test_inbox_add(array $messages): void {
    test_inbox(function (array $list) use ($messages) {
        foreach ($messages as $m) array_unshift($list, ['id' => bin2hex(random_bytes(8)), 'at' => date('Y-m-d H:i:s')] + $m);
        return array_slice($list, 0, TEST_INBOX_MAX);
    });
}

function test_inbox_find(string $id): array {
    foreach (test_inbox() as $m) if (hash_equals($m['id'], $id)) return $m;
    not_found();
}

// ---------- pages (admin only, test site only) ----------
function test_site_guard(): void { if (!is_test_site()) not_found(); require_role('admin'); }

function h_test(): void {
    test_site_guard();
    view('test', ['title' => 'Test copy', 'mails' => test_inbox(), 'demo' => is_file(APP_ROOT . '/src/demo_data.php')]);
}
function h_test_mail(string|int $id): void {
    test_site_guard();
    view('test_mail', ['title' => 'Test email', 'm' => test_inbox_find((string)$id)]);
}
function h_test_attachment(string|int $id): void {
    test_site_guard();
    $m = test_inbox_find((string)$id);
    if (empty($m['attachment_b64'])) not_found();
    header('Content-Type: ' . (($m['attachment_mime'] ?? '') === 'application/pdf' ? 'application/pdf' : 'application/octet-stream'));
    header('Content-Disposition: inline; filename="' . preg_replace('/[^\w. -]/', '_', (string)$m['attachment_name']) . '"');
    echo base64_decode($m['attachment_b64']);
    exit;
}
function h_test_reset(): void {
    test_site_guard();
    if (!is_file(APP_ROOT . '/src/demo_data.php')) not_found();
    require_once APP_ROOT . '/src/demo_data.php';
    demo_data_load((int)uid());
    test_inbox(fn() => []);
    flash('Demo data loaded. Everything you added before is gone; staff logins stayed.');
    redirect('/');
}

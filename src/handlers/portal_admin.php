<?php
// Staff side of the client portal: who can sign in, for all companies (/portal-logins) and per company (Client portal tab).

function portal_admin_guard(): void { require_role('admin', 'sales'); }

/** After a button on a list, go back to the page it was pressed on */
function portal_admin_back(array $pu): never {
    $b = (string)post('back');
    redirect($b === 'list' ? '/portal-logins' : ($b === 'edit' ? "/portal-users/{$pu['id']}/edit" : "/companies/{$pu['company_id']}#portal"));
}

/** Form input with the ready-made access level turned into permission ticks */
function portal_access_input(array $in): array {
    if ($p = PORTAL_PRESETS[(string)($in['preset'] ?? '')] ?? null) foreach (PORTAL_ALL_PERMS as $k) $in[$k] = in_array($k, $p['perms'], true) ? 1 : 0;
    return $in;
}

/** Contacts of a company who have no portal login yet (matched by link or by email) */
function portal_contacts_without_login(int $companyId): array {
    return all('SELECT ct.* FROM contacts ct WHERE ct.company_id = ? AND NOT EXISTS (SELECT 1 FROM portal_users pu WHERE pu.contact_id = ct.id)
        AND (ct.email IS NULL OR ct.email = \'\' OR NOT EXISTS (SELECT 1 FROM portal_users p2 WHERE p2.email COLLATE utf8mb4_unicode_ci = LOWER(ct.email) COLLATE utf8mb4_unicode_ci)) ORDER BY ct.is_primary DESC, ct.first_name', [$companyId]);
}

/** GET /portal-logins — every login of every company, the ones that need something first */
function h_portal_logins(): void {
    portal_admin_guard();
    $term = trim((string)($_GET['q'] ?? ''));
    $like = '%' . addcslashes($term, '%_\\') . '%';
    $rows = all('SELECT pu.*, c.name company FROM portal_users pu JOIN companies c ON c.id = pu.company_id' . ($term !== '' ? ' WHERE pu.name LIKE ? OR pu.email LIKE ? OR c.name LIKE ?' : '') . ' ORDER BY c.name, pu.name',
        $term !== '' ? [$like, $like, $like] : []);
    $todo = $ok = $off = [];
    foreach ($rows as $r) { $s = portal_login_status($r)[1]; if ($s === 'Blocked') $off[] = $r; elseif ($s === 'Works') $ok[] = $r; else $todo[] = $r; }
    view('portal_logins', ['title' => 'Portal logins', 'term' => $term, 'groups' => ['Not signed in yet' => $todo, 'Can sign in' => $ok, 'Blocked' => $off], 'n' => count($rows)]);
}

/** GET|POST /portal-logins/new — 1. company, 2. person, 3. what they may see */
function h_portal_login_new(): void {
    portal_admin_guard();
    $cid = (int)($_GET['company'] ?? 0);
    $co = $cid ? one('SELECT id, name FROM companies WHERE id = ?', [$cid]) : null;
    if ($cid && !$co) not_found();
    $ct = null;
    if ($co && ($x = (int)($_GET['contact'] ?? 0)) && !($ct = one('SELECT * FROM contacts WHERE id = ? AND company_id = ?', [$x, $cid]))) not_found();
    $errors = [];
    $pu = ['name' => $ct ? contact_name($ct) : '', 'email' => $ct ? (string)$ct['email'] : '', 'preset' => 'tickets', 'perm_tickets' => 1, 'site_ids' => []];
    if ($co && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = portal_access_input($_POST);
        $in['active'] = 1;
        $in['contact_id'] = $ct['id'] ?? null;
        if (!array_filter(array_keys(PORTAL_PERMS), fn($p) => !empty($in[$p]))) $errors['access'] = 'Tick at least one thing they may see.';
        else [$id, $errors] = portal_save_user($cid, $in, null, null, false, user()['name']);
        if (!$errors) {
            $new = one('SELECT * FROM portal_users WHERE id = ?', [$id]);
            if (!post('send')) flash("{$new['name']} is added. No email was sent: press \"Send link\" when you're ready.");
            elseif (portal_send_invite($new, user()['name'])) flash("Done. {$new['name']} got an email at {$new['email']} with a link to choose a password.");
            else flash("{$new['name']} is added, but the email could not be sent. Check Settings → Recent emails, then press \"Send link\".", 'warn');
            redirect("/companies/$cid#portal");
        }
        $pu = array_merge($pu, $in, ['preset' => (string)post('preset', '')]);
    }
    view('portal_login_new', ['title' => 'Give portal access', 'co' => $co, 'ct' => $ct, 'pu' => $pu, 'errors' => $errors,
        'someone' => isset($_GET['someone']) || $ct || $_SERVER['REQUEST_METHOD'] === 'POST',
        'companies' => $co ? [] : all('SELECT id, name FROM companies ORDER BY name'),
        'contacts' => $co ? portal_contacts_without_login($cid) : [],
        'siteList' => $co ? all('SELECT id, name FROM sites WHERE company_id = ? ORDER BY name', [$cid]) : []]);
}

function h_portal_user_edit(int $id): void {
    portal_admin_guard();
    $pu = one('SELECT pu.*, c.name company FROM portal_users pu JOIN companies c ON c.id = pu.company_id WHERE pu.id = ?', [$id]);
    if (!$pu) not_found();
    $errors = [];
    $pu['preset'] = portal_preset_of($pu);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = portal_access_input($_POST);
        unset($in['active']);   // blocking has its own button
        if (!array_filter(array_keys(PORTAL_PERMS), fn($p) => !empty($in[$p]))) $errors['access'] = 'Tick at least one thing they may see, or block the login.';
        else [, $errors] = portal_save_user((int)$pu['company_id'], $in, $pu, null, false, user()['name']);
        if (!$errors) {
            $new = one('SELECT * FROM portal_users WHERE id = ?', [$id]);
            log_activity('system', 'company', (int)$pu['company_id'], "Portal access for {$new['name']}: " . portal_perm_summary($new), (int)$pu['company_id']);
            // A new address resets the password, so they need a new link straight away
            if ($new['email'] !== strtolower((string)$pu['email']) && $new['active']) {
                if (portal_send_invite($new, user()['name'])) flash("Saved. The email changed, so {$new['name']} got a new link at {$new['email']} to choose a password.");
                else flash('Saved, but the new link could not be emailed. Check Settings → Recent emails, then press "Send link".', 'warn');
            } else flash('Saved.');
            redirect("/portal-users/$id/edit");
        }
        $pu = array_merge($pu, array_intersect_key($_POST, array_flip(['name', 'email', 'contact_id', 'preset'])));
        foreach (PORTAL_ALL_PERMS as $p) $pu[$p] = !empty($in[$p]) ? 1 : 0;
        $pu['site_ids'] = array_map('intval', (array)($_POST['site_ids'] ?? []));
    }
    $pu['site_ids'] ??= portal_site_ids($pu) ?? [];
    view('portal_user_form', ['title' => 'Portal login — ' . $pu['name'], 'pu' => $pu, 'errors' => $errors,
        'siteList' => all('SELECT id, name FROM sites WHERE company_id = ? ORDER BY name', [(int)$pu['company_id']]),
        'contacts' => contact_opts((int)$pu['company_id'])]);
}

function h_portal_user_invite(int $id): void {
    portal_admin_guard();
    $pu = one('SELECT * FROM portal_users WHERE id = ? AND active = 1', [$id]);
    if (!$pu) not_found();
    if (portal_send_invite($pu, user()['name'])) flash("Link emailed to {$pu['name']} at {$pu['email']}. It works for 7 days.");
    else flash('The email could not be sent. Check Settings → Recent emails.', 'warn');
    portal_admin_back($pu);
}

/** POST /portal-users/{id}/active — block or unblock a login. Blocking signs them out everywhere. */
function h_portal_user_active(int $id): void {
    portal_admin_guard();
    $pu = one('SELECT * FROM portal_users WHERE id = ?', [$id]);
    if (!$pu) not_found();
    $on = post('active') === '1';
    q('UPDATE portal_users SET active = ?, session_ver = session_ver + 1 WHERE id = ?', [$on ? 1 : 0, $id]);
    log_activity('system', 'company', (int)$pu['company_id'], "Portal login for {$pu['name']} " . ($on ? 'unblocked' : 'blocked'), (int)$pu['company_id']);
    flash($on ? "{$pu['name']} can sign in again with the same password." : "{$pu['name']} is blocked and signed out.");
    portal_admin_back($pu);
}

function h_portal_user_delete(int $id): void {
    portal_admin_guard();
    $pu = one('SELECT * FROM portal_users WHERE id = ?', [$id]);
    if (!$pu) not_found();
    q('DELETE FROM portal_users WHERE id = ?', [$id]);
    log_activity('system', 'company', (int)$pu['company_id'], "Portal login removed: {$pu['name']} ({$pu['email']})", (int)$pu['company_id']);
    flash("Portal login for {$pu['name']} removed. Their tickets and messages stay on record.");
    redirect("/companies/{$pu['company_id']}#portal");
}

/** POST /portal-users/{id}/2fa-reset — client lost their phone (v1.17) */
function h_portal_user_2fa_reset(int $id): void {
    portal_admin_guard();
    $pu = one('SELECT * FROM portal_users WHERE id = ?', [$id]);
    if (!$pu) not_found();
    q('UPDATE portal_users SET totp_secret = NULL, totp_enabled_at = NULL, totp_last_step = NULL, totp_recovery = NULL, session_ver = session_ver + 1 WHERE id = ?', [$id]);
    twofa_forget_devices($id, 'portal');
    twofa_notice($pu, 'Two-step sign-in was reset by ' . setting('company_name', 'TerraLink'), 'client portal');
    log_activity('system', 'company', (int)$pu['company_id'], "Portal two-step sign-in reset for {$pu['name']}", (int)$pu['company_id']);
    flash("Two-step sign-in reset for {$pu['name']}." . (portal_twofa_required($pu) ? ' They\'ll set it up again at their next sign-in.' : ''));
    redirect("/portal-users/$id/edit");
}

<?php
declare(strict_types=1);
/**
 * "Merge into existing customer" (v1.21). Website leads always arrive as a new company, because a public form must never
 * write into real records. When a person has checked that it's an existing customer, this moves everything across.
 */

/** Every table with a company_id. All of them move; tests compare this with the database. */
const MERGE_TABLES = ['contacts', 'deals', 'sites', 'quotes', 'tickets', 'tasks', 'service_plans', 'invoices', 'portal_users', 'web_projects', 'web_assets', 'activities'];
/** Every table with a contact_id, for contacts that exist on both sides */
const MERGE_CONTACT_TABLES = ['deals', 'quotes', 'tickets', 'portal_users'];
const MERGE_LABELS = ['contacts' => 'contact', 'deals' => 'deal', 'sites' => 'site', 'quotes' => 'quote', 'tickets' => 'ticket', 'tasks' => 'task',
    'service_plans' => 'service plan', 'invoices' => 'draft invoice', 'portal_users' => 'portal login', 'web_projects' => 'website build', 'web_assets' => 'domain or hosting record', 'activities' => 'timeline entry'];

function phone_key(?string $p): string { $d = preg_replace('/\D/', '', (string)$p); return strlen($d) >= 7 ? substr($d, -10) : ''; }

/** Other companies that look like the same customer: [id => ['id', 'name', 'town', 'why' => [...]]] */
function company_matches(int $id): array {
    $c = one('SELECT * FROM companies WHERE id = ?', [$id]);
    if (!$c) return [];
    $own = all('SELECT email, phone, mobile FROM contacts WHERE company_id = ?', [$id]);
    $emails = array_filter(array_unique(array_map('strtolower', array_merge([(string)$c['email']], array_map('strval', array_column($own, 'email'))))));
    $phones = array_filter(array_unique(array_map('phone_key', array_merge([$c['phone']], array_column($own, 'phone'), array_column($own, 'mobile')))));
    $host = web_host($c['website']) ?? web_host($c['name']);
    $out = [];
    $hit = function (array $o, string $why) use (&$out) {
        $out[$o['id']] ??= ['id' => (int)$o['id'], 'name' => $o['name'], 'town' => $o['town'], 'why' => []];
        if (!in_array($why, $out[$o['id']]['why'], true)) $out[$o['id']]['why'][] = $why;
    };
    foreach (all('SELECT c.id, c.name, c.town, c.website, c.email, c.phone, ct.email ct_email, ct.phone ct_phone, ct.mobile ct_mobile
                  FROM companies c LEFT JOIN contacts ct ON ct.company_id = c.id WHERE c.id <> ?', [$id]) as $o) {
        foreach (['email', 'ct_email'] as $k) if ($o[$k] && in_array(strtolower($o[$k]), $emails, true)) $hit($o, 'same email');
        foreach (['phone', 'ct_phone', 'ct_mobile'] as $k) if (($p = phone_key($o[$k])) !== '' && in_array($p, $phones, true)) $hit($o, 'same phone');
        if ($host && (web_host($o['website']) ?? web_host($o['name'])) === $host) $hit($o, 'same website');
        if (mb_strtolower(trim($o['name'])) === mb_strtolower(trim($c['name']))) $hit($o, 'same name');
    }
    uasort($out, fn($a, $b) => count($b['why']) <=> count($a['why']));
    return $out;
}

/** Same person on both sides: same first name plus the same email or phone. [from contact id => into contact id] */
function merge_contact_pairs(int $from, int $into): array {
    $pairs = [];
    $theirs = all('SELECT * FROM contacts WHERE company_id = ? ORDER BY is_primary DESC, id', [$into]);
    foreach (all('SELECT * FROM contacts WHERE company_id = ?', [$from]) as $a) foreach ($theirs as $b) {
        if (mb_strtolower(trim($a['first_name'])) !== mb_strtolower(trim($b['first_name']))) continue;
        $email = $a['email'] && strtolower($a['email']) === strtolower((string)$b['email']);
        $phone = array_intersect(array_filter([phone_key($a['phone']), phone_key($a['mobile'])]), array_filter([phone_key($b['phone']), phone_key($b['mobile'])]));
        if ($email || $phone) { $pairs[(int)$a['id']] = (int)$b['id']; break; }
    }
    return $pairs;
}

/** Why this merge can't go ahead, or null */
function merge_blocked(int $from, int $into): ?string {
    if ($from === $into) return 'Pick a different company.';
    if ((int)val("SELECT COUNT(*) FROM invoices WHERE company_id = ? AND status <> 'draft'", [$from])) return 'This company has invoices that were already issued, so it has to stay. Open the other company and merge it into this one instead.';
    return null;
}

function company_merge(int $from, int $into): string {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $rows = array_column(all('SELECT * FROM companies WHERE id IN (?, ?) ORDER BY id FOR UPDATE', [$from, $into]), null, 'id');
        if (!isset($rows[$from], $rows[$into])) throw new RuntimeException('Company not found.');
        if ($why = merge_blocked($from, $into)) throw new RuntimeException($why);
        $a = $rows[$from]; $b = $rows[$into];

        // What the old record said, kept as a note. Nothing on the real customer is overwritten.
        $old = array_filter(['Phone' => $a['phone'], 'Email' => $a['email'], 'Website' => $a['website'], 'Address' => trim(implode(', ', array_filter([$a['address'], $a['town']]))), 'Notes' => $a['notes']]);
        foreach (merge_contact_pairs($from, $into) as $cf => $ci) {
            $ct = one('SELECT * FROM contacts WHERE id = ?', [$cf]);
            $old['Contact ' . contact_name($ct)] = implode(' · ', array_filter([$ct['title'], $ct['phone'], $ct['mobile'], $ct['email'], $ct['notes']]));
            foreach (MERGE_CONTACT_TABLES as $t) q("UPDATE `$t` SET contact_id = ? WHERE contact_id = ?", [$ci, $cf]);
            q("UPDATE activities SET entity_id = ? WHERE entity_type = 'contact' AND entity_id = ?", [$ci, $cf]);
            q('DELETE FROM contacts WHERE id = ?', [$cf]);
        }
        if (val('SELECT id FROM contacts WHERE company_id = ? AND is_primary = 1 LIMIT 1', [$into])) q('UPDATE contacts SET is_primary = 0 WHERE company_id = ?', [$from]);
        // These logins would suddenly see the other company's records, so they're switched off until someone checks them
        $logins = q('UPDATE portal_users SET active = 0, session_ver = session_ver + 1 WHERE company_id = ? AND active = 1', [$from])->rowCount();

        q("UPDATE activities SET entity_id = ? WHERE entity_type = 'company' AND entity_id = ?", [$into, $from]);
        q("UPDATE files SET entity_id = ? WHERE entity_type = 'company' AND entity_id = ?", [$into, $from]);
        foreach (MERGE_TABLES as $t) q("UPDATE `$t` SET company_id = ? WHERE company_id = ?", [$into, $from]);
        q('DELETE FROM companies WHERE id = ?', [$from]);

        $body = "Merged in: {$a['name']} (was #$from)";
        foreach ($old as $k => $v) if ((string)$v !== '') $body .= "\n$k: $v";
        log_activity('system', 'company', $into, $body, $into);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return "{$a['name']} is now part of {$b['name']}." . ($logins ? " $logins portal login" . ($logins === 1 ? ' was' : 's were') . ' switched off. Check who they are under Client portal before switching them on.' : '');
}

/** GET: pick the customer, then a preview. POST: do it. */
function h_company_merge(int $id): void {
    require_role('admin', 'sales');
    $c = one('SELECT * FROM companies WHERE id = ?', [$id]);
    if (!$c) not_found();
    $intoId = (int)($_POST['into'] ?? get('into', 0));
    $into = $intoId ? one('SELECT * FROM companies WHERE id = ?', [$intoId]) : null;
    $why = $into ? merge_blocked($id, $intoId) : null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!$into || $why) { flash($why ?? 'Pick the customer to merge into.', 'bad'); redirect("/companies/$id/merge"); }
        flash(company_merge($id, $intoId));
        redirect("/companies/$intoId");
    }
    $counts = [];
    if ($into) foreach (MERGE_TABLES as $t) if ($n = (int)val("SELECT COUNT(*) FROM `$t` WHERE company_id = ?", [$id])) $counts[$t] = $n;
    view('merge', ['title' => 'Merge ' . $c['name'], 'c' => $c, 'into' => $into, 'why' => $why, 'counts' => $counts,
        'matches' => company_matches($id), 'same' => $into ? count(merge_contact_pairs($id, $intoId)) : 0]);
}

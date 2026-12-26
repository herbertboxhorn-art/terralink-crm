<?php
declare(strict_types=1);
/**
 * TerraLink Web extras (v1.23): build tracker after Won, 50/50 billing, domain & hosting renewals.
 * IT deals and quotes never get here: everything starts with division = 'web'.
 */
const WEB_STAGES = ['design' => 'Design', 'build' => 'Build', 'review' => 'Review', 'live' => 'Live'];
const WEB_DEPOSIT = 0.5;
const ASSET_KINDS = ['domain' => 'Domain', 'hosting' => 'Hosting', 'other' => 'Other'];
const ASSET_EVERY = [1 => 'Every month', 12 => 'Every year', 24 => 'Every 2 years', 36 => 'Every 3 years', 60 => 'Every 5 years'];
const RENEWAL_REMIND_DAYS = 30;

// ---------- build tracker ----------
function web_project(int $dealId): ?array { return one('SELECT * FROM web_projects WHERE deal_id = ? AND active = 1', [$dealId]); }

/**
 * Keeps the build in step with its deal. A Web deal that is Won has an active build; any other deal has none.
 * A new build, or a newly accepted quote, also gets its deposit draft. Returns a sentence for the user, or ''.
 */
function web_deal_sync(int $dealId, bool $accepted = false): string {
    $d = one('SELECT * FROM deals WHERE id = ?', [$dealId]);
    if (!$d) return '';
    $p = one('SELECT * FROM web_projects WHERE deal_id = ?', [$dealId]);
    if ($d['division'] === 'web' && $d['stage'] === 'won' && $d['company_id']) {
        $fresh = !$p || !$p['active'];
        if (!$p) q('INSERT INTO web_projects (deal_id, company_id) VALUES (?,?)', [$dealId, $d['company_id']]);
        else q('UPDATE web_projects SET active = 1, company_id = ? WHERE id = ?', [$d['company_id'], $p['id']]);
        if ($fresh) log_activity('system', 'deal', $dealId, 'Website build ' . ($p ? 'reopened' : 'started: Design'), (int)$d['company_id']);
        return $fresh || $accepted ? web_bill($dealId, 'deposit') : '';
    }
    if (!$p || !$p['active']) return '';
    q('UPDATE web_projects SET active = 0 WHERE id = ?', [$p['id']]);
    $gone = web_unbill_drafts($dealId);
    log_activity('system', 'deal', $dealId, 'Website build closed because the deal is no longer won' . ($gone ? '; its draft invoice was removed' : ''), $d['company_id'] ? (int)$d['company_id'] : null);
    return $gone ? 'The draft invoice for this website was removed.' : '';
}

/** Moves a build to another stage. Live also makes the final invoice draft. */
function web_stage_set(array $p, string $stage): string {
    if ($stage === $p['stage']) return '';
    q('UPDATE web_projects SET stage = ?, stage_changed_at = NOW(), launched_at = ' . ($stage === 'live' ? 'COALESCE(launched_at, NOW())' : 'launched_at') . ' WHERE id = ?', [$stage, $p['id']]);
    log_activity('stage', 'deal', (int)$p['deal_id'], 'Website build: ' . WEB_STAGES[$p['stage']] . ' → ' . WEB_STAGES[$stage], (int)$p['company_id']);
    return trim('Moved to ' . WEB_STAGES[$stage] . '. ' . ($stage === 'live' ? web_bill((int)$p['deal_id'], 'balance') : ''));
}

// ---------- 50% deposit, 50% at launch ----------
/** What the accepted quote comes to and what has been invoiced, before tax and split by PST (void invoices don't count) */
function web_billing(int $dealId): array {
    $qt = one("SELECT * FROM quotes WHERE deal_id = ? AND status = 'accepted' ORDER BY id DESC LIMIT 1", [$dealId]);
    $sum = fn(array $rows) => array_map('floatval', array_column($rows, 's', 'pst_applies')) + [0 => 0.0, 1 => 0.0];
    $total = $qt ? $sum(all('SELECT pst_applies, SUM(ROUND(qty * unit_price, 2)) s FROM quote_items WHERE quote_id = ? GROUP BY pst_applies', [$qt['id']])) : [0 => 0.0, 1 => 0.0];
    $billed = $sum(all("SELECT ii.pst_applies, SUM(ROUND(ii.qty * ii.unit_price, 2)) s FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id
                        WHERE ii.deal_id = ? AND i.status <> 'void' GROUP BY ii.pst_applies", [$dealId]));
    return ['quote' => $qt, 'total' => $total, 'billed' => $billed, 'sum' => round(array_sum($total), 2), 'done' => round(array_sum($billed), 2),
        'left' => round(array_sum($total) - array_sum($billed), 2),
        'invoices' => all("SELECT DISTINCT i.id, i.number, i.status, i.total, i.due_on, ii.bill_part FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE ii.deal_id = ? AND i.status <> 'void' ORDER BY i.id", [$dealId])];
}

/**
 * Makes a draft invoice of its own (never emailed until approved) for the deposit or for everything still open.
 * It compares with what's already invoiced for the deal, so running it twice, or accepting a revised quote, never bills double.
 */
function web_bill(int $dealId, string $part): string {
    require_once __DIR__ . '/handlers/quotes.php';
    require_once __DIR__ . '/handlers/charges.php';
    require_once __DIR__ . '/handlers/invoices.php';
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $p = one('SELECT * FROM web_projects WHERE deal_id = ? FOR UPDATE', [$dealId]);
        $b = web_billing($dealId);
        $lines = [];
        if ($p && $b['quote']) foreach ([0, 1] as $pst) {
            $target = $part === 'deposit' ? round($b['total'][$pst] * WEB_DEPOSIT, 2) : $b['total'][$pst];
            $amt = round($target - $b['billed'][$pst], 2);
            if (abs($amt) >= 0.01) $lines[$pst] = $amt;
        }
        if (!$p || !$b['quote'] || array_sum($lines) <= 0) {
            $pdo->commit();
            return $p && !$b['quote'] ? 'There is no accepted quote on this deal, so no invoice was made.' : '';
        }
        $co = one('SELECT * FROM companies WHERE id = ?', [$p['company_id']]);
        q('INSERT INTO invoices (company_id, status, period, terms_days, bill_to_email, gst_rate, pst_rate, created_by) VALUES (?,?,NULL,?,?,?,?,?)', [$co['id'], 'draft',
            $co['payment_terms_days'] !== null ? (int)$co['payment_terms_days'] : inv_terms_default(), str_or_null(inv_bill_to($co)), $b['quote']['gst_rate'], $b['quote']['pst_rate'], uid()]);
        $inv = (int)$pdo->lastInsertId();
        $what = $part === 'deposit' ? '50% deposit' : ($b['done'] > 0 ? 'final payment at launch' : 'full amount at launch');
        $n = 0;
        foreach ($lines as $pst => $amt) q("INSERT INTO invoice_items (invoice_id, position, kind, description, qty, unit, unit_price, pst_applies, division, deal_id, bill_part) VALUES (?,?,'other',?,1,NULL,?,?,'web',?,?)",
            [$inv, ++$n, mb_substr("{$b['quote']['title']} — $what (quote {$b['quote']['number']})", 0, 255), $amt, $pst, $dealId, $part]);
        invoice_recalc($inv);
        inv_log($inv, (int)$co['id'], "Draft made for {$b['quote']['number']}: $what");
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
    return ($part === 'deposit' ? 'The 50% deposit invoice (' : 'The final invoice (') . money(array_sum($lines)) . ' + tax) is ready as a draft under Invoices.';
}

/** The deal isn't won any more: take its lines off drafts. Approved and sent invoices stay. */
function web_unbill_drafts(int $dealId): int {
    require_once __DIR__ . '/handlers/quotes.php';
    require_once __DIR__ . '/handlers/charges.php';
    require_once __DIR__ . '/handlers/invoices.php';
    $n = 0;
    foreach (all("SELECT DISTINCT i.id FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE ii.deal_id = ? AND i.status = 'draft'", [$dealId]) as $r) {
        q('DELETE FROM invoice_items WHERE invoice_id = ? AND deal_id = ?', [$r['id'], $dealId]);
        if (val('SELECT 1 FROM invoice_items WHERE invoice_id = ? LIMIT 1', [$r['id']])) invoice_recalc((int)$r['id']);
        else { q("DELETE FROM activities WHERE entity_type = 'invoice' AND entity_id = ?", [$r['id']]); q('DELETE FROM invoices WHERE id = ?', [$r['id']]); }
        $n++;
    }
    return $n;
}

/** The payment line on web quotes (PDF, portal, CRM). Null for IT quotes. */
function web_payment_terms(array $qt, array $tot): ?string {
    if (($qt['division'] ?? 'it') !== 'web') return null;
    $dep = round(($tot['subtotal'] - $tot['pst_base']) * WEB_DEPOSIT, 2) + round($tot['pst_base'] * WEB_DEPOSIT, 2);   // rounded per tax group, like the invoice
    return 'Payment: 50% deposit (' . money($dep) . ' plus tax) when you accept, and 50% (' . money($tot['subtotal'] - $dep) . ' plus tax) when the website goes live.';
}

// ---------- domains, hosting and other renewals ----------
function asset_billed(int $id, string $date): bool {
    return (bool)val("SELECT 1 FROM invoice_items ii JOIN invoices i ON i.id = ii.invoice_id WHERE ii.asset_id = ? AND ii.renewal_on = ? AND i.status <> 'void' LIMIT 1", [$id, $date]);
}

/** Adds one renewal to a draft invoice. Safe to call again: each renewal date is billed once. */
function asset_bill(array $a, int $invId): bool {
    if (!$a['charge_client'] || (float)$a['price'] <= 0 || asset_billed((int)$a['id'], $a['renews_on'])) return false;
    $until = plan_add_months($a['renews_on'], (int)$a['every_months'], (int)date('j', strtotime($a['renews_on'])));
    $pos = (int)val('SELECT COALESCE(MAX(position), 0) FROM invoice_items WHERE invoice_id = ?', [$invId]);
    q("INSERT INTO invoice_items (invoice_id, position, kind, description, qty, unit, unit_price, pst_applies, division, asset_id, renewal_on) VALUES (?,?,'other',?,1,NULL,?,?,'web',?,?)",
      [$invId, $pos + 1, mb_substr(ASSET_KINDS[$a['kind']] . " renewal: {$a['name']} — " . fdate($a['renews_on']) . ' to ' . fdate($until), 0, 255), $a['price'], (int)$a['pst_applies'], $a['id'], $a['renews_on']]);
    return true;
}

/** Renewals that fall due by the end of a month and still have to be invoiced */
function assets_to_bill(string $period, ?int $companyId = null): array {
    $rows = all('SELECT * FROM web_assets WHERE active = 1 AND charge_client = 1 AND price > 0 AND renews_on <= ?' . ($companyId ? ' AND company_id = ' . $companyId : '') . ' ORDER BY renews_on, id', [date('Y-m-t', strtotime("$period-01"))]);
    return array_values(array_filter($rows, fn($a) => !asset_billed((int)$a['id'], $a['renews_on'])));
}

/** Daily job: a task 30 days before each renewal, once per renewal date */
function asset_reminders(): int {
    $n = 0;
    foreach (all('SELECT a.*, c.owner_id FROM web_assets a JOIN companies c ON c.id = a.company_id WHERE a.active = 1 AND a.renews_on <= CURDATE() + INTERVAL ' . RENEWAL_REMIND_DAYS . ' DAY
                  AND (a.reminded_for IS NULL OR a.reminded_for <> a.renews_on)') as $a) {
        $who = val('SELECT id FROM users WHERE id = ? AND active = 1', [$a['owner_id']]) ?: val("SELECT id FROM users WHERE role = 'admin' AND active = 1 ORDER BY id LIMIT 1");
        $title = ($a['charge_client'] ? 'Renew ' : 'Remind client to renew ') . strtolower(ASSET_KINDS[$a['kind']]) . " {$a['name']} by " . fdate($a['renews_on']) . ($a['provider'] ? " ({$a['provider']})" : '');
        q("INSERT INTO tasks (title, due_date, assigned_to, company_id, division) VALUES (?,?,?,?,'web')", [mb_substr($title, 0, 190), max(date('Y-m-d'), date('Y-m-d', strtotime($a['renews_on'] . ' -7 days'))), $who, $a['company_id']]);
        q('UPDATE web_assets SET reminded_for = renews_on, task_id = ? WHERE id = ?', [(int)db()->lastInsertId(), $a['id']]);
        $n++;
    }
    return $n;
}

/** Company card / Websites page */
function assets_for(?int $companyId = null): array {
    return all('SELECT a.*, c.name company FROM web_assets a JOIN companies c ON c.id = a.company_id' . ($companyId ? ' WHERE a.company_id = ' . $companyId : '') . ' ORDER BY a.active DESC, a.renews_on, a.id');
}

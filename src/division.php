<?php
declare(strict_types=1);
/**
 * IT and Web in one CRM (v1.21). The label sits on the work (deals, quotes, tickets, tasks, service plans, invoice lines),
 * never on companies, contacts, sites, notes or portal logins: those are shared.
 */
const DIVISIONS = ['it' => 'IT', 'web' => 'Web'];
const DIVISION_OPTS = ['it' => 'IT (TerraLink Systems)', 'web' => 'Web (TerraLink Web)'];
const WEB_SERVICE = 'Websites';
const WEB_LEAD_PAGES = ['https://terralinkweb.ca/', 'https://www.terralinkweb.ca/'];

function division_key(mixed $v, string $default = 'it'): string { return is_string($v) && isset(DIVISIONS[$v]) ? $v : $default; }

/** Small IT / Web tag for lists and page headers */
function division_tag(array $row): string {
    $d = division_key($row['division'] ?? null);
    return '<span class="divtag ' . $d . '" title="' . h(DIVISION_OPTS[$d]) . '">' . h(DIVISIONS[$d]) . '</span>';
}

/** Which kinds of work a company has, e.g. ['it', 'web'] */
function company_divisions(int $companyId): array {
    // One query per table: the older tables have another collation, so a UNION of the labels fails
    $have = [];
    foreach (['deals', 'quotes', 'tickets', 'service_plans'] as $t) foreach (all("SELECT DISTINCT division FROM `$t` WHERE company_id = ?", [$companyId]) as $r) $have[$r['division']] = true;
    return array_values(array_filter(array_keys(DIVISIONS), fn($d) => isset($have[$d])));
}

// ---------- All / IT / Web switch (v1.22) ----------
const DIVISION_VIEWS = ['all' => 'All', 'it' => 'IT', 'web' => 'Web'];
/** Pages the switch filters. My day, customer pages, invoices and search always show both. */
const DIVISION_PAGES = ['/' => 'Dashboard', '/pipeline' => 'Pipeline', '/quotes' => 'Quotes', '/tickets' => 'Tickets', '/tasks' => 'Tasks', '/plans' => 'Service plans'];

/** The signed-in user's choice: all | it | web. Always "all" outside a staff session (portal, daily job). */
function division_view(): string {
    if (is_portal_request() || PHP_SAPI === 'cli') return 'all';
    $v = user()['division_view'] ?? 'all';
    return isset(DIVISION_VIEWS[$v]) ? $v : 'all';
}

/** SQL to add to a WHERE: '' for All, else " AND t.division = 'web'". Values come from a fixed list. */
function division_and(string $alias = ''): string {
    $v = division_view();
    return $v === 'all' ? '' : ' AND ' . ($alias === '' ? '' : "$alias.") . "division = '$v'";
}

/** POST /view: remember the choice */
function h_division_view(): void {
    $v = (string)post('view', '');
    if (isset(DIVISION_VIEWS[$v])) q('UPDATE users SET division_view = ? WHERE id = ?', [$v, uid()]);
    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') json_out(['ok' => true]);
    redirect(back('/'));
}

/** Price-list line for web work outside a package or care plan. Change the price in the CRM's price list, not here. */
const WEB_LABOUR_ITEM = ['LAB-WEB', 'Website work', 'Website work (design, changes, content)', 'labour', 'h', 95.00];

/** Pre-selected label for new work: the view you're in; under All, Web only when the company has web work and nothing else */
function company_default_division(?int $companyId): string {
    if (division_view() !== 'all') return division_view();
    return $companyId && company_divisions($companyId) === ['web'] ? 'web' : 'it';
}

/** Keeps a deal's service and label in step: "Websites" is always Web, the IT services never are */
function division_check_deal(array &$vals, array &$errors): void {
    if (($vals['service'] ?? '') === WEB_SERVICE) $vals['division'] = 'web';
    elseif (($vals['division'] ?? '') === 'web' && !in_array($vals['service'] ?? '', ['', 'Other'], true)) $errors['service'] = 'That is an IT service. For Web, pick Websites or Other.';
}

/** After a deal's or ticket's label changed: its quotes, tasks and lines on draft invoices follow. Sent invoices never change. */
function division_follow(string $type, int $id, string $division): void {
    if ($type === 'deal') {
        q('UPDATE quotes SET division = ? WHERE deal_id = ?', [$division, $id]);
        q('UPDATE tasks SET division = ? WHERE deal_id = ?', [$division, $id]);
        return;
    }
    if ($type === 'ticket') q('UPDATE tasks SET division = ? WHERE ticket_id = ?', [$division, $id]);
    $col = $type === 'ticket' ? 'ticket_id' : 'plan_id';
    q("UPDATE invoice_items ii JOIN invoices i ON i.id = ii.invoice_id SET ii.division = ? WHERE ii.$col = ? AND i.status = 'draft'", [$division, $id]);
}

/** Web when the lead came from the TerraLink Web site, whatever words are in the message */
function division_from_page(string $page): string {
    foreach (WEB_LEAD_PAGES as $p) if (stripos($page, $p) === 0) return 'web';
    return 'it';
}

/** Company name for a lead that only gave a person and a web address: "Ann Lee (annsbakery.ca)" */
function web_lead_company(string $person, string $host): string { return mb_substr($person !== '' ? "$person ($host)" : $host, 0, 190); }

/** "https://www.Example.ca/shop" → "example.ca"; null when it isn't a web address */
function web_host(?string $url): ?string {
    $u = strtolower(trim((string)$url));
    if ($u === '' || preg_match('/[\s@]/', $u)) return null;
    $host = parse_url(preg_match('#^https?://#', $u) ? $u : "http://$u", PHP_URL_HOST);
    if (!is_string($host) || !preg_match('/^([a-z0-9-]+\.)+[a-z]{2,}$/', $host)) return null;
    return preg_replace('/^www\./', '', $host);
}

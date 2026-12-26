<?php
declare(strict_types=1);
// Websites page: builds in progress and renewals (v1.23)

function h_websites(): void {
    $rows = all("SELECT p.*, d.title, d.value, d.owner_id, c.name company, u.name owner FROM web_projects p JOIN deals d ON d.id = p.deal_id JOIN companies c ON c.id = p.company_id
                 LEFT JOIN users u ON u.id = d.owner_id WHERE p.active = 1 AND (p.stage <> 'live' OR p.stage_changed_at > NOW() - INTERVAL 90 DAY) ORDER BY p.target_on IS NULL, p.target_on, p.stage_changed_at");
    $cols = array_fill_keys(array_keys(WEB_STAGES), []);
    foreach ($rows as $r) $cols[$r['stage']][] = $r;
    view('websites', ['title' => 'Websites', 'cols' => $cols, 'assets' => assets_for()]);
}

function web_project_or_404(int $dealId): array { return web_project($dealId) ?? not_found(); }

/** POST /deals/{id}/build — stage and/or launch date */
function h_web_build(int $dealId): void {
    $p = web_project_or_404($dealId);
    $msg = '';
    $stage = (string)post('stage', '');
    if (isset(WEB_STAGES[$stage])) $msg = web_stage_set($p, $stage);
    if (isset($_POST['target_on'])) {
        $t = str_or_null(post('target_on'));
        if ($t && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) $t = null;
        q('UPDATE web_projects SET target_on = ? WHERE id = ?', [$t, $p['id']]);
        $msg = $msg ?: 'Launch date saved.';
    }
    if ($msg) flash($msg);
    if (($_SERVER['HTTP_ACCEPT'] ?? '') === 'application/json') json_out(['ok' => true]);
    redirect(post('back') === 'websites' ? '/websites' : "/deals/$dealId#build");
}

/** POST /deals/{id}/bill — makes the missing deposit or final draft by hand */
function h_web_bill(int $dealId): void {
    require_role('admin', 'sales');
    $p = web_project_or_404($dealId);
    $msg = web_bill($dealId, post('part') === 'balance' ? 'balance' : 'deposit');
    flash($msg ?: 'Nothing left to invoice for that part.', $msg ? 'ok' : 'warn');
    redirect("/deals/$dealId#build");
}

function h_asset_form(int $id = 0): void {
    require_role('admin', 'sales');
    $row = $id ? one('SELECT * FROM web_assets WHERE id = ?', [$id]) : ['company_id' => int_or_null(get('company_id')), 'kind' => 'domain', 'every_months' => 12, 'charge_client' => 1, 'active' => 1];
    if ($id && !$row) not_found();
    if (!$id && $row['company_id']) $row['name'] = web_host((string)val('SELECT website FROM companies WHERE id = ?', [$row['company_id']])) ?? '';
    $def = entity_def('web_asset');
    $errors = [];
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        [$vals, $errors] = collect_fields($def);
        if ($vals['charge_client'] && (float)$vals['price'] <= 0) $errors['price'] = 'Enter what the client pays, or untick "We renew it"';
        if (!isset($errors['renews_on']) && $vals['renews_on'] < date('Y-m-d') && $vals['renews_on'] !== ($row['renews_on'] ?? null)) $errors['renews_on'] = 'Enter the next renewal, not a past one';
        if (!$errors) {
            if ($id && $row['renews_on'] !== $vals['renews_on']) { asset_task_done($row, true); $vals['reminded_for'] = null; $vals['task_id'] = null; }
            if ($id && !$vals['active']) asset_task_done($row, true);
            save_entity($def, $vals, $id ?: null);
            log_activity('system', 'company', (int)$vals['company_id'], ASSET_KINDS[$vals['kind']] . ' ' . ($id ? 'updated' : 'added') . ": {$vals['name']}, renews " . fdate($vals['renews_on']), (int)$vals['company_id']);
            flash('Saved. You get a task ' . RENEWAL_REMIND_DAYS . ' days before it renews' . ($vals['charge_client'] ? ', and it goes on the client\'s invoice draft that month.' : '.'));
            redirect("/companies/{$vals['company_id']}#websites");
        }
        $row = array_merge($row, $vals);
    }
    view('form', ['title' => $id ? 'Edit ' . $row['name'] : 'New domain or hosting', 'def' => $def, 'row' => $row, 'errors' => $errors, 'subtitle' => 'Domains, hosting and anything else that renews for a website client',
        'cancel' => $row['company_id'] ? "/companies/{$row['company_id']}#websites" : '/websites', 'deleteUrl' => $id ? "/renewals/$id/delete" : null]);
}

/** Closes (or removes) the open reminder task */
function asset_task_done(array $a, bool $remove = false): void {
    if ($a['task_id']) q($remove ? 'DELETE FROM tasks WHERE id = ? AND done_at IS NULL' : 'UPDATE tasks SET done_at = NOW() WHERE id = ? AND done_at IS NULL', [$a['task_id']]);
}

/** POST /renewals/{id}/renewed — invoices this renewal (if the month end hasn't yet) and moves the date on */
function h_asset_renewed(int $id): void {
    require_role('admin', 'sales');
    $a = one('SELECT * FROM web_assets WHERE id = ?', [$id]);
    if (!$a) not_found();
    // the form carries the date it was about, so a double click can't renew two years
    if (post('renews_on') === $a['renews_on']) {
        $pdo = db(); $pdo->beginTransaction();
        $billed = false;
        if ($a['charge_client'] && !asset_billed($id, $a['renews_on'])) {
            $inv = inv_draft_for(one('SELECT * FROM companies WHERE id = ?', [$a['company_id']]), date('Y-m'));
            $billed = asset_bill($a, $inv);
            invoice_recalc($inv);
        }
        $next = plan_add_months($a['renews_on'], (int)$a['every_months'], (int)date('j', strtotime($a['renews_on'])));
        q('UPDATE web_assets SET renews_on = ?, reminded_for = NULL, task_id = NULL WHERE id = ?', [$next, $id]);
        asset_task_done($a);
        log_activity('system', 'company', (int)$a['company_id'], ASSET_KINDS[$a['kind']] . " renewed: {$a['name']}, now until " . fdate($next), (int)$a['company_id']);
        $pdo->commit();
        flash("{$a['name']} renewed until " . fdate($next) . '.' . ($billed ? ' ' . money($a['price']) . ' was added to the client\'s invoice draft.' : ($a['charge_client'] ? ' It was already on an invoice.' : '')));
    }
    redirect(back('/websites'));
}

function h_asset_delete(int $id): void {
    require_role('admin', 'sales');
    $a = one('SELECT * FROM web_assets WHERE id = ?', [$id]);
    if (!$a) not_found();
    asset_task_done($a, true);
    q('DELETE FROM web_assets WHERE id = ?', [$id]);
    log_activity('system', 'company', (int)$a['company_id'], ASSET_KINDS[$a['kind']] . " removed: {$a['name']}", (int)$a['company_id']);
    flash('Removed. Invoices already made for it stay.');
    redirect("/companies/{$a['company_id']}#websites");
}

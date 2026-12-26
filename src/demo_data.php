<?php
declare(strict_types=1);
/**
 * Made-up demo records for local development and the test copy. This file is NOT put on the live site (hosting branch).
 * It empties the business tables first, so it refuses to run anywhere else.
 * $admin = staff user who owns the records (staff logins are kept); null = local dev, which resets the users too.
 */
require_once __DIR__ . '/handlers/inventory.php';
function demo_data_load(?int $admin = null): void {
    if (!is_test_site() && !IS_DEV) throw new RuntimeException('Demo data only loads on the test copy or in development.');
    $pdo = db();
    $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
    foreach (['web_projects', 'web_assets', 'app_errors', 'portal_user_sites', 'invoice_items', 'invoices', 'ticket_charges', 'portal_resets', 'portal_users', 'consumable_reservations', 'catalog_items', 'service_plans', 'files', 'mail_log', 'password_resets', 'consumable_moves', 'consumables', 'quote_items', 'quotes', 'tasks', 'tickets', 'equipment', 'sites', 'activities', 'deals', 'contacts', 'companies', 'login_attempts'] as $t) $pdo->exec("TRUNCATE $t");
    if ($admin === null) foreach (['trusted_devices', 'users'] as $t) $pdo->exec("TRUNCATE $t");
    $pdo->exec('UPDATE counters SET value = 0');
    $pdo->exec("DELETE FROM settings WHERE k IN ('cron_daily_last', 'invoice_last_month')");
    $pdo->exec('SET FOREIGN_KEY_CHECKS=1');

    // The repo is public, so on the test site nobody gets a password that can be read there: use login links.
    $pw = password_hash($admin === null ? 'demo-password-123' : bin2hex(random_bytes(24)), PASSWORD_DEFAULT);
    $staff = function (string $name, string $email, string $role) use ($pw, $pdo): int {
        $id = val('SELECT id FROM users WHERE email = ?', [$email]);
        if ($id) return (int)$id;
        q('INSERT INTO users (name, email, password_hash, role, daily_email) VALUES (?,?,?,?,0)', [$name, $email, $pw, $role]);
        return (int)$pdo->lastInsertId();
    };
    $admin ??= $staff('Herb Boxhorn', 'herb@terralinksystems.com', 'admin');
    $tech = $staff('Demo Tech', 'tech@example.test', 'tech');
    $staff('Demo Sales', 'sales@example.test', 'sales');

    $companies = [
      ['Ridgeback Timber Co.', 'Logging & Forestry', 'Houston', '250-555-0101', 'office@ridgeback.example'],
      ['Morice Valley Excavating', 'Construction & Excavation', 'Houston', '250-555-0102', 'info@morice.example'],
      ['Village of Pine Hollow', 'Municipalities', 'Burns Lake', '250-555-0103', 'admin@pinehollow.example'],
      ['Telkwa Creek Law Group', 'Law Firms', 'Smithers', '250-555-0104', 'reception@telkwalaw.example'],
      ['Stellako Nation Band Office', 'First Nations & Band Offices', 'Fraser Lake', '250-555-0105', 'office@stellako.example'],
      ['Northern Lakes Camp & Lodge', 'Camps & Lodges', 'Fort St. James', '250-555-0106', 'bookings@nllodge.example'],
      ['Bulkley Family Clinic', 'Clinics & Health Offices', 'Smithers', '250-555-0107', 'frontdesk@bfclinic.example'],
    ];
    $cids = [];
    foreach ($companies as [$n, $i, $t, $p, $e]) {
      q('INSERT INTO companies (name, industry, town, phone, email, owner_id) VALUES (?,?,?,?,?,?)', [$n, $i, $t, $p, $e, $admin]);
      $cids[] = (int)$pdo->lastInsertId();
    }
    $people = [[0,'Dale','Kowalski','Operations Manager'],[1,'Sandra','Reyes','Owner'],[2,'Mark','Lindqvist','CAO'],[3,'Priya','Nair','Office Manager'],[4,'Joseph','Michell','Band Administrator'],[5,'Katie','Brennan','Lodge Manager'],[6,'Dr. Alan','Cho','Physician / Owner']];
    $ctids = [];
    foreach ($people as [$ci, $f, $l, $ti]) {
      q('INSERT INTO contacts (company_id, first_name, last_name, title, mobile, email, is_primary) VALUES (?,?,?,?,?,?,1)',
        [$cids[$ci], $f, $l, $ti, '250-555-02' . str_pad((string)$ci, 2, '0', STR_PAD_LEFT), strtolower($f[0] . $l) . '@' . explode('@', $companies[$ci][4])[1]]);
      $ctids[] = (int)$pdo->lastInsertId();
    }

    $deals = [
      [0,'Starlink + mesh Wi-Fi for 3 cutblock camps','Starlink & Remote Sites','audit_booked',18500,'referral'],
      [1,'Yard office network & cameras','Hardware & Networks','quoted',9200,'website'],
      [2,'Council chambers phone system','Business Phones','new',0,'website'],
      [3,'Managed IT + backups','Business IT','won',14400,'referral'],
      [4,'AI intake assistant for band office','AI Automation','new',6000,'event'],
      [5,'Guest Wi-Fi + Starlink failover','Starlink & Remote Sites','quoted',11800,'cold'],
      [6,'Clinic workstation refresh','Hardware & Networks','lost',7600,'cold'],
    ];
    foreach ($deals as [$ci, $t, $s, $st, $v, $src]) {
      q('INSERT INTO deals (company_id, contact_id, title, service, stage, value, source, owner_id) VALUES (?,?,?,?,?,?,?,?)', [$cids[$ci], $ctids[$ci], $t, $s, $st, $v, $src, $admin]);
      log_activity('system', 'deal', (int)$pdo->lastInsertId(), "Deal created: $t", $cids[$ci]);
    }

    // Sites & equipment
    q("INSERT INTO sites (company_id, name, address, town, latitude, longitude, connectivity, access_notes) VALUES (?,?,?,?,?,?,?,?)",
      [$cids[0], 'Main office', '1200 Example Rd', 'Houston', 54.398, -126.648, 'Fibre', null]);
    $s1 = (int)$pdo->lastInsertId();
    q("INSERT INTO sites (company_id, name, address, town, latitude, longitude, connectivity, access_notes) VALUES (?,?,?,?,?,?,?,?)",
      [$cids[0], 'Camp 3 — Nadina FSR km 42', 'Nadina FSR km 42', 'Houston', 54.012, -127.101, 'Starlink', "Radio-assisted road, call ch. RR3.\nGate code with Dale."]);
    $s2 = (int)$pdo->lastInsertId();
    q("INSERT INTO sites (company_id, name, town, connectivity) VALUES (?,?,?,?)", [$cids[5], 'Main lodge', 'Fort St. James', 'Starlink']);
    $s3 = (int)$pdo->lastInsertId();
    $eq = [
      [$s1,'UniFi','Ubiquiti','Dream Machine Pro','UDMP-DEMO-0001','74:AC:B9:00:00:01','192.168.1.1',null,'-400 days','+330 days'],
      [$s1,'UniFi','Ubiquiti','U6 Pro AP','U6P-DEMO-0002','74:AC:B9:00:00:02','192.168.1.20',null,'-400 days','+40 days'],
      [$s1,'Phone line','Telus','Business line',null,null,null,'250-555-0101','-900 days',null],
      [$s2,'Starlink kit','Starlink','Standard Actuated','SL-DEMO-0003',null,null,null,'-120 days','+245 days'],
      [$s2,'UniFi','Ubiquiti','UniFi Express','UX-DEMO-0004','74:AC:B9:00:00:04','192.168.10.1',null,'-120 days','+25 days'],
      [$s3,'Starlink kit','Starlink','Flat High Performance','SL-DEMO-0005',null,null,null,'-60 days','+305 days'],
    ];
    foreach ($eq as [$s, $c, $mk, $md, $sn, $mac, $ip, $ph, $ins, $war]) {
      q('INSERT INTO equipment (site_id, category, make, model, serial, mac, ip_address, phone_number, installed_at, warranty_until) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$s, $c, $mk, $md, $sn, $mac, $ip, $ph, date('Y-m-d', strtotime($ins)), $war ? date('Y-m-d', strtotime($war)) : null]);
    }

    // Tickets
    foreach ([[0,$s2,'Starlink obstructed after snowfall — camp offline','urgent','open',0],
              [3,null,'New hire laptop setup','normal','in_progress',45],
              [5,$s3,'Guest Wi-Fi slow in east cabins','high','waiting',90]] as [$ci, $site, $sub, $pr, $st, $min]) {
      $num = next_number('ticket');
      q('INSERT INTO tickets (number, company_id, site_id, contact_id, subject, priority, status, assigned_to, minutes_spent, created_by) VALUES (?,?,?,?,?,?,?,?,?,?)',
        [$num, $cids[$ci], $site, $ctids[$ci], $sub, $pr, $st, $tech, $min, $admin]);
      log_activity('system', 'ticket', (int)$pdo->lastInsertId(), "Ticket $num opened: $sub", $cids[$ci]);
    }

    // Tasks
    q('INSERT INTO tasks (title, due_date, assigned_to, company_id, deal_id) VALUES (?,?,?,?,?),(?,?,?,?,?),(?,?,?,?,NULL)', [
      'Call Mark re: phone system needs', date('Y-m-d'), $admin, $cids[2], 3,
      'Follow up on yard office quote', date('Y-m-d', strtotime('-1 day')), $admin, $cids[1], 2,
      'Book camp 3 dish re-aim trip', date('Y-m-d', strtotime('+2 days')), $tech, $cids[0]]);

    // One quote with items (demo prices only)
    $qn = next_number('quote');
    q("INSERT INTO quotes (number, company_id, contact_id, deal_id, title, status, issued_on, valid_until, created_by) VALUES (?,?,?,?,?,'sent',CURDATE(),CURDATE() + INTERVAL 30 DAY,?)",
      [$qn, $cids[1], $ctids[1], 2, 'Yard office network & cameras', $admin]);
    $qid = (int)$pdo->lastInsertId();
    foreach ([['hardware','UniFi Cloud Gateway (demo)',1,'ea',100,1],['hardware','PoE camera (demo)',4,'ea',100,1],['labour','Install & configure',8,'h',100,0],['travel','Travel — 60 km round trip',60,'km',1,0]] as $p => [$k, $d, $qty, $u, $pr, $pst]) {
      q('INSERT INTO quote_items (quote_id, position, kind, description, qty, unit, unit_price, pst_applies) VALUES (?,?,?,?,?,?,?,?)', [$qid, $p, $k, $d, $qty, $u, $pr, $pst]);
    }
    // Stock + consumables (demo)
    q("UPDATE settings SET v = ? WHERE k = 'stock_locations'", ["Shop\nTruck 1\nTruck 2"]);
    foreach ([['UniFi','Ubiquiti','U6 Pro AP','U6P-STK-01',189],['UniFi','Ubiquiti','U6 Pro AP','U6P-STK-02',189],['UniFi','Ubiquiti','UniFi Express','UX-STK-01',159],['Starlink kit','Starlink','Standard Kit','SL-STK-01',499],['VoIP handset','Yealink','T54W','YL-STK-01',229]] as [$cat, $mk, $md, $sn, $cost]) {
      q("INSERT INTO equipment (site_id, category, make, model, serial, status, stock_location, supplier, purchased_at, cost) VALUES (NULL,?,?,?,?, 'in_stock', 'Shop', 'Demo Supplier', CURDATE(), ?)", [$cat, $mk, $md, $sn, $cost]);
    }
    foreach ([['Cat6 outdoor cable (demo)','Cable','ft',1000,250,0.45],['RJ45 shielded connectors (demo)','Connectors','ea',40,50,0.6],['J-mount pole brackets (demo)','Mounting','ea',3,2,24]] as [$n, $cat, $u, $qty, $re, $cost]) {
      q('INSERT INTO consumables (name, category, unit, reorder_level, unit_cost, location) VALUES (?,?,?,?,?,?)', [$n, $cat, $u, $re, $cost, 'Shop']);
      consumable_move((int)$pdo->lastInsertId(), $qty, 'received', null, null, 'Opening stock');
    }
    // Price list (demo)
    foreach ([
      ['UNI-U6PRO', 'UniFi U6 Pro access point', 'hardware', 'ea', 289, 215, 1, 'equipment', 'UniFi', 'Ubiquiti', 'U6 Pro AP', null],
      ['STL-STD', 'Starlink Standard Kit', 'hardware', 'ea', 499, 449, 1, 'equipment', 'Starlink kit', 'Starlink', 'Standard Kit', null],
      ['CAT6-OUT', 'Cat6 outdoor cable', 'hardware', 'ft', 1.10, 0.45, 1, 'consumable', null, null, null, 'Cat6 outdoor cable (demo)'],
      ['LAB-STD', 'Labour — technician', 'labour', 'h', 115, null, 0, 'none', null, null, null, null],
      [WEB_LABOUR_ITEM[0], WEB_LABOUR_ITEM[1], 'labour', 'h', WEB_LABOUR_ITEM[5], null, 0, 'none', null, null, null, null],
      ['SUP-MON', 'Managed support — monthly', 'other', 'mo', 149, null, 0, 'none', null, null, null, null],
    ] as [$sku, $n, $k, $u, $p, $c, $pst, $st, $cat, $mk, $md, $cons]) {
      q('INSERT INTO catalog_items (sku, name, kind, unit, price, cost, pst_applies, stock_type, eq_category, eq_make, eq_model, consumable_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
        [$sku, $n, $k, $u, $p, $c, $pst, $st, $cat, $mk, $md, $cons ? val('SELECT id FROM consumables WHERE name = ?', [$cons]) : null]);
    }
    // Client portal logins (demo): Ridgeback admin + crew lead (own tickets only), Morice owner (full)
    foreach ([[0, 'Dale Kowalski', 'dkowalski@ridgeback.example', $ctids[0], [1,1,1,1,1,1,1]],
              [0, 'Tom Crewlead', 'tom@ridgeback.example', null, [1,0,0,0,0,0,0]],
              [1, 'Sandra Reyes', 'sreyes@morice.example', $ctids[1], [1,1,1,1,1,1,1]]] as [$ci, $n, $e, $ct, $pm]) {
      q('INSERT INTO portal_users (company_id, contact_id, name, email, password_hash, perm_tickets, perm_tickets_all, perm_sites, perm_plans, perm_quotes, perm_invoices, is_admin) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',
        [$cids[$ci], $ct, $n, $e, $pw, ...$pm]);
    }

    // IT and Web together: Northern Lakes buys both (Starlink + a website), Bulkley Family Clinic only gets a website
    q("INSERT INTO service_plans (company_id, site_id, title, every_months, next_due, due_day, lead_days, fee, assigned_to, created_by, division) VALUES (?,?,'Starlink seasonal check',6,CURDATE() + INTERVAL 2 MONTH,DAY(CURDATE() + INTERVAL 2 MONTH),14,270,?,?,'it')", [$cids[5], $s3, $tech, $admin]);
    foreach ([[5, 'New website for the lodge', 'won', 2500], [6, 'Clinic website refresh', 'quoted', 900]] as [$ci, $t, $st, $v]) {
        q("INSERT INTO deals (company_id, contact_id, title, service, stage, value, source, owner_id, division) VALUES (?,?,?,'Websites',?,?,'website',?,'web')", [$cids[$ci], $ctids[$ci], $t, $st, $v, $admin]);
        $did = (int)$pdo->lastInsertId();
        log_activity('system', 'deal', $did, "Deal created: $t", $cids[$ci]);
        q("INSERT INTO quotes (number, company_id, contact_id, deal_id, title, status, issued_on, valid_until, created_by, division) VALUES (?,?,?,?,?,?,CURDATE(),CURDATE() + INTERVAL 30 DAY,?,'web')",
          [next_number('quote'), $cids[$ci], $ctids[$ci], $did, $t, $st === 'won' ? 'accepted' : 'sent', $admin]);
        $wq = (int)$pdo->lastInsertId();
        q("INSERT INTO quote_items (quote_id, position, kind, description, qty, unit, unit_price, pst_applies) VALUES (?,0,'other',?,1,'ea',?,0)", [$wq, $v > 1000 ? 'Business website package (demo)' : 'Starter website package (demo)', $v]);
        q("INSERT INTO tasks (title, due_date, assigned_to, company_id, deal_id, division) VALUES (?, CURDATE() + INTERVAL 3 DAY, ?, ?, ?, 'web')", [$st === 'won' ? 'Collect photos and texts for the site' : 'Follow up on website quote', $admin, $cids[$ci], $did]);
    }
    q("INSERT INTO service_plans (company_id, title, every_months, next_due, due_day, lead_days, fee, assigned_to, created_by, bill_only, division) VALUES (?,'Website care plan',1,CURDATE() + INTERVAL 1 MONTH,DAY(CURDATE() + INTERVAL 1 MONTH),3,59,?,?,1,'web')", [$cids[5], $admin, $admin]);

    // The lodge's site is being built (its quote was accepted, so the deposit draft is made here), and its domain renews in 20 days
    $wd = (int)val("SELECT id FROM deals WHERE division = 'web' AND stage = 'won' LIMIT 1");
    web_deal_sync($wd, true);
    q("UPDATE web_projects SET stage = 'build', target_on = CURDATE() + INTERVAL 21 DAY WHERE deal_id = ?", [$wd]);
    q("INSERT INTO web_assets (company_id, kind, name, provider, renews_on, every_months, charge_client, price) VALUES (?,'domain','nllodge.example','Hostinger',CURDATE() + INTERVAL 20 DAY,12,1,35), (?,'domain','bfclinic.example','GoDaddy',CURDATE() + INTERVAL 5 MONTH,12,0,0)", [$cids[5], $cids[6]]);
    asset_reminders();

    // A website lead that is really an existing customer: try "Merge" on it
    q("INSERT INTO companies (name, phone, email, website, industry, notes) VALUES ('Mark Lindqvist (pinehollow.example)', '250-555-0202', ?, 'pinehollow.example', 'Other', ?)", ['mlindqvist@pinehollow.example', "Created from website form — possible duplicate of {$companies[2][0]} (#{$cids[2]})"]);
    $lead = (int)$pdo->lastInsertId();
    q("INSERT INTO contacts (company_id, first_name, last_name, phone, email, is_primary) VALUES (?,'Mark','Lindqvist','250-555-0202','mlindqvist@pinehollow.example',1)", [$lead]);
    $lc = (int)$pdo->lastInsertId();
    q("INSERT INTO deals (company_id, contact_id, title, service, stage, source, owner_id, message, division) VALUES (?,?,'Website request — Mark Lindqvist (pinehollow.example)','Websites','new','website',?,?,'web')", [$lead, $lc, $admin, "Our village website is from 2009. What would a new one cost? Best by phone.\n\nPage: https://terralinkweb.ca/website-check/"]);
    $ld = (int)$pdo->lastInsertId();
    log_activity('system', 'deal', $ld, 'Lead received from website form (https://terralinkweb.ca/website-check/)', $lead);
    q("INSERT INTO tasks (title, due_date, assigned_to, company_id, deal_id, division) VALUES ('Call back Mark Lindqvist — 250-555-0202', CURDATE(), ?, ?, ?, 'web')", [$admin, $lead, $ld]);
}

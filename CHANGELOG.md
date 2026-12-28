# TerraLink CRM changelog

## 1.26.0 — 2026-12-28
- **Install app** button that is always visible: on the sign-in pages, in the top bar on a computer and at the top of the More menu on a phone. In the CRM and the client portal.
- A click installs the app if the browser offers it; otherwise it shows the steps for that device and browser. Before, the button was hidden when the browser made no offer.
- Not shown inside the installed app.

## 1.25.1 — 2026-12-26
- The sign-in pages of the CRM and the client portal show both divisions, TerraLink IT and TerraLink Web, under the company name.
- Portal headline: "Your IT and website, in one place".

## 1.25.0 — 2026-12-26
- **Portal logins** page in the menu: every client login on one page, with a plain status (Works, Waiting for them, Link expired, No link sent yet, Blocked) and the button that helps.
- **Giving access** is one short form: pick the person, pick one of three levels (Support only / Manager, no prices / Owner, everything) or tick it yourself. Also from a company's Client portal tab and from a contact.
- **A login's page** starts with what they need to sign in: send a link, reset the 6-digit code, block or unblock.
- Changing a login's email now sends the new link by itself.
- Existing logins keep exactly the access they have.

## 1.24.1 — 2026-12-25
- **Live since 2026-12-25**, together with 1.20.0 to 1.24.0 below.
- Only web emails carry their own sender name. IT emails keep the sender name they have today.

## 1.24.0 — 2026-12-25
- **TerraLink Web look** (name, logo, hello@terralinkweb.ca) on web quotes, on invoices that hold only web work, on work summaries of web tickets, and on the emails about them. Company name, address, phone and GST number come from the same settings as before, so a new registered name is changed once.
- **Clients with IT and Web** get one TerraLink invoice with two sections, each with its own subtotal.
- Replies to emailed web quotes go to hello@terralinkweb.ca. Web quotes have their own terms text.
- Settings → TerraLink Web: name, email, "part of" or "a division of", quote terms.
- IT quotes, invoices, work summaries and emails look exactly as before.
- The CRM now tells n8n the sender name (`from_name`). The n8n workflow has to use it before clients see "TerraLink Web" as the sender.

## 1.23.1 — 2026-12-25
- Fix: new menu icons didn't show on devices that had used the CRM before (the icon file was kept for up to 30 days). Icons are now versioned like the other files, and old copies are cleared.
- `/api/leads` accepts `website` next to `business`, so the form on terralinkweb.ca can send the company name and the web address separately. The old form keeps working.
- Test copy: "Load fresh demo data" is in the red bar on every page (admins).

## 1.23.0 — 2026-12-25
- **Websites page** (menu, hidden in the IT view): a board with Design, Build, Review and Live, plus all renewals. A build starts by itself when a Web deal is won, and closes when the deal is no longer won.
- **50% deposit, 50% at launch:** accepting a web quote makes a draft invoice for the deposit, and pressing Live makes one for the rest. Always drafts of their own, never emailed without approval. They compare with what is already invoiced, so repeated clicks, revised quotes or voided invoices never bill twice. Web quotes state the terms (PDF, portal, CRM). An accepted web quote without a deal gets one.
- **Care plans only bill:** plans can be "only bill it" (default for Web), with no visits or tickets, and an optional start month for clients whose first year is included. New plan template "Website care plan".
- **Domains & hosting** per client: a task 30 days before each renewal, and the renewal is charged to the client on top of any plan, on that month's invoice draft. Each renewal is billed once, also when it's renewed early. Records where the client pays directly only remind.
- Leads from terralinkweb.ca are named after the person, e.g. "Ann Lee (annsbakery.ca)", instead of the web address. Existing ones are renamed once.
- Fix: long names and web addresses ran out of cards (pipeline, main contact, lists).
- CSV export for domains & hosting.
- Schema: tables `web_projects`, `web_assets`; `invoice_items.deal_id`, `bill_part`, `asset_id`, `renewal_on`; `service_plans.bill_only`, `billing_from`; `plan_templates.division`, `bill_only`.

## 1.22.0 — 2026-12-25
- **All / IT / Web switch** at the top of every page, remembered per user. It filters Dashboard, Pipeline, Quotes, Tickets, Tasks and Service plans, including their totals and the menu counts. All shows the same numbers as before.
- A filtered page says "Showing Web only" with a "Show all" link. New work starts with the label of the view you're in.
- My day, customer pages, invoices, Ready to bill and search always show both, with tags. The dashboard hides warranties and low stock in the Web view.
- Using the switch on a form doesn't reload the page, so nothing typed is lost.
- **Website work: $95/h** (new price list item LAB-WEB). Logged time on web tickets is billed at this rate at month end and pre-selected on the ticket. IT rates are unchanged.
- Schema: `users.division_view`; price list item LAB-WEB is added once.

## 1.21.0 — 2026-12-25
- **IT / Web label** on deals, quotes, tickets, tasks, service plans and invoice lines, shown as a small tag. Everything that existed becomes IT. Companies, contacts, sites, notes and portal logins have no label: they're shared.
- Work on a deal or ticket follows its label: linked quotes and tasks, plan tickets and invoice lines. Changing a label also updates lines on draft invoices, never on sent ones.
- New service **Websites** (always Web).
- **Leads from terralinkweb.ca** are filed as Web / Websites whatever words the message contains, and the visitor's web address is saved as the company's website. The same person writing to both websites within 10 minutes now gets two leads. `/api/leads` keeps its answer (`ok`, `deal_id`) and adds `division`.
- **Merge into existing customer** (admin and sales): suggests companies with the same email, phone, website or name, shows what moves, and never overwrites the real customer's details. Moved portal logins are switched off until checked. A company with issued invoices can't be merged away.
- Client portal: clients with website work choose "IT, internet or phones" or "Our website" when they open a ticket.
- Fix: a paid website care plan would have given the client the cheaper managed rate on IT hours billed automatically at month end. Only IT plans count now.
- Fix: My day had no space between the "Nothing assigned" card and the row below.
- CSV exports of deals, quotes, tickets and invoice lines have an "IT or Web" column at the end.
- Schema: `division` on deals, quotes, tickets, tasks, service_plans, invoice_items; `Websites` added to `deals.service`.

## 1.20.0 — 2026-12-25
- Test copy at crm-test.terralinksystems.com and portal-test.terralinksystems.com, switched on with `TEST_SITE` in that site's own config: TEST bar on every page, hidden from search engines, emails go to a test inbox (`/test`) and are never sent, demo data at the press of a button, and it refuses any database whose name doesn't contain "test".
- No change to the live CRM's behaviour and no schema change.
- `CLAUDE.md` with the rules for IT and Web in one CRM. README: website leads always create a new company.

## 1.19.1 — 2026-12-08
- Security: Hostinger PHP hardened for crm.terralinksystems.com (sodium extension enabled; expose_php Off; session strict mode, Secure/HttpOnly/SameSite=Lax cookies at PHP level)
- 2FA secrets saved while sodium was off (stored as `p:`) are now encrypted. This runs once as a migration and again on every daily job.
- `/api/health` reports `crypto` (sodium available)

## 1.19.0 — 2026-11-22
- Sign out after inactivity, set separately for staff and the client portal in Settings → Security (5 min to 12 h; defaults 1 h staff, 30 min portal). Settings `idle_minutes`, `portal_idle_minutes`; no schema change.
- Enforced on the server (`idle_timeout_check()` in `start_session()`, `$_SESSION['seen']`) and on the page: a 1-minute "Still there?" warning with Stay signed in / Sign out, then automatic sign-out back to the sign-in page with a message. Returning signs you in to the page you were on.
- Typing, tapping and scrolling count as activity (shared across open tabs); the page pings `GET /session/ping` at most every 5 minutes while someone is working, so long notes don't get lost.

## 1.18.2 — 2026-11-22
- Phones: the Home page count boxes are a compact 3-column grid (label + number only) instead of a sideways-swipe row. "Won in" uses the short month name.

## 1.18.1 — 2026-11-22
- Phones: a long email address, web link or word (e.g. in a website request message or contact details) no longer makes the page wider than the screen; it wraps inside its card. Applies to every page, not just deals.
- Phones under ~385 px wide: the account menu (avatar) no longer slides off the right edge of the top bar.

## 1.18.0 — 2026-11-22
- Installable app: the CRM and the client portal can be installed on phones and tablets (Android, iPhone/iPad) and desktops, and open full screen from their own icon.
- Service worker (`/sw.js`): keeps CSS/JS/icons on the device for faster loads; pages and data are never cached. Offline page (`/offline.html`) with Go back / Try again when there's no signal.
- Separate portal app (`/portal.webmanifest`, "TerraLink Client Portal", dark icon) so the two apps look different on a home screen. Proper maskable icons for Android.
- "Install app on this device" in the account menu and on the sign-in pages; iPhone/iPad get Add to Home Screen steps.
- App shortcuts (long-press the icon): My day, Tickets, New ticket (CRM); Open a ticket, My tickets (portal).

## 1.17.1 — 2026-11-19
- Fix: creating the 2FA key file used link(), which is disabled on Hostinger shared hosting and broke every page after 1.17.0. Now uses an exclusive create, and a key problem can never block the site.

## 1.17.0 — 2026-11-19 (security release)
- Client portal: two-step sign-in (authenticator app, recovery codes, trusted devices). Settings → Security → "Two-step sign-in (client portal)": optional, required for logins with Invoices or Manage users (default), or required for all. Staff can reset it on the portal login page.
- Client portal: a client's own admin can no longer change a colleague's login email (that allowed taking over a stronger login). When staff change it, the old password and sessions stop working; send a new login link.
- Signing out everywhere: a password change or reset, email or role change, deactivation or 2FA reset ends the person's other sessions (staff and portal).
- Login throttling also per account (10 tries an hour from any IP), on top of 8 per IP in 15 minutes. Settings shows the IP the CRM sees.
- 2FA secrets are now encrypted with their own key (crm-2fa.key next to crm-config.php, or TWOFA_KEY), not one derived from the API key. Existing secrets are re-encrypted automatically; nobody has to set up again.
- API keys can be split per job (LEADS_API_KEY, CRON_API_KEY, MAIL_WEBHOOK_KEY; all fall back to CRM_API_KEY). Settings shows keys masked only.
- Website leads always create a new company and contact, with a "possible existing client" note, instead of writing into an existing client's records.
- Techs can't open files attached to quotes.

## 1.16.0 — 2026-11-19
- **Two-step sign-in (2FA) for staff:** after the password, a 6-digit code from an authenticator app (Google/Microsoft Authenticator, 1Password, Authy, Bitwarden…). Set up under My account → Two-step sign-in by scanning a QR code.
- **You choose in Settings → Security:** optional for everyone, required for admins, or required for everyone. You can also require it for one person (Users → Edit). Anyone required without it is sent to the setup page until it's done.
- **8 recovery codes** (single use) for a lost phone, **"Trust this device for 30 days"**, and a list of trusted devices with "Forget all".
- **Admins can reset** someone's 2FA (Users → Edit) when they get a new phone.
- Security: codes can't be reused, 6 wrong codes locks the code step for 15 minutes, a password-reset link can't skip the code (and forgets trusted devices), secrets are encrypted in the database and backups, and users get an email whenever 2FA is turned on, off, reset or a recovery code is used.

## 1.15.0 — 2026-11-19 (audit release)
- **Client waiting:** when a client opens a ticket or replies in the portal, the ticket is flagged "Client waiting" until someone replies to the client, changes the status or closes it (internal notes don't clear it). New "Client waiting" filter on Tickets, a blue count next to Tickets in the menu, badges on tickets and My day, and the dashboard tile. Admins' morning email lists clients waiting on unassigned tickets.
- **Default assignee for portal tickets:** Settings → Client portal. New portal tickets go straight into that person's My day.
- **Overdue invoice reminders:** automatic polite reminder 3 days after the due date and a second one at 14 days, with the PDF attached and a portal link. Herb gets a one-line summary. On/off in Settings, and per company on its Edit page.
- **Closing emails clients:** closing a ticket emails the client who opened it (or the contact's portal login) that it's resolved, with a link to the work summary.
- **Portal links in emails:** quote emails get a "Review & accept online" button and invoice emails "View your invoices in the portal", when the company has a portal login with that access.
- **Site-limited portal logins:** a login can be limited to certain sites (e.g. a camp manager only sees that camp's tickets, gear and plans). A site-limited client admin can only give out their own sites.
- **Tech role tightened:** only admins can delete contacts, deals and equipment; techs no longer see quotes (menu, company tab, deal page, search, all quote pages).
- **Error log** (admin menu → Error log): crashes, fatal errors and PHP warnings on the live server are logged (same error counted, not repeated) with a stack trace; visitors get a friendly error page. Admins' morning email mentions new errors.
- **Audit fixes:** "Reply to client" is never pre-ticked (prevents internal notes reaching clients by accident); a company with invoices can't be deleted (it used to crash); old portal links and login attempts are cleaned up daily; HSTS and Permissions-Policy headers added.

## 1.14.0 — 2026-11-19
- **Client portal** at portal.terralinksystems.com: the same app and database on its own hostname, with its own logins and session. Staff pages are never served there.
- **Logins per company.** Each company can have several portal logins. Each login has ticks for: Tickets (own, or "see all company tickets"), Sites & equipment, Service plans, Quotes, Invoices & payments, Manage users. Plan fees and ticket charges only show with Invoices.
- **Staff:** a new **Client portal** tab on each company. Add a login from a contact or by name/email with a preset (Tickets only / Operations (no money) / Full access + manage users) or custom ticks. You can also email an invite (link valid 7 days), edit, disable or remove a login.
- **Client admins** (Manage users) add colleagues and set their access themselves, but can only give out access they have.
- **Tickets in the portal:** clients open tickets (site, urgency, photos), see their status, reply and add photos. Staff get an email; the client gets a confirmation. A client reply to "Waiting on client" puts the ticket back to Open. Closed tickets offer a follow-up ticket and a work summary PDF (no prices without Invoices; only client-visible notes).
- **Internal vs client-visible:** the ticket Update box has "Reply to client". Ticked, the note shows in the portal and is emailed to the client who opened the ticket (or the login linked to its contact). Otherwise notes stay internal. Ticket files: "share with client" toggle, client uploads are marked "From client".
- **Quotes:** clients see sent quotes with items, totals and PDF, and can accept (with an authorization tick and optional note/PO) or decline. Same effects as staff: deal Won/Lost, stock reserved/released. The quote shows who decided and when; the quote owner gets an email.
- **Invoices:** issued invoices (not drafts or void), balance owing, overdue flag, PDFs, and how to pay.
- **Sites & equipment** (serials, install dates, warranty status, "Report a problem" per device) and **service plans** (next visit, what's checked).

## 1.13.0 — 2026-11-19
- **Invoices** (new menu item, admin/sales). On the 1st of each month the daily job makes a **draft invoice per client** and emails Herb that they're ready to review. Nothing goes to clients until a draft is approved.
  - What goes on a draft: every closed, billable ticket not yet billed (grouped by ticket, with site and completion date), plus **service plan fees for the coming month** (billed in advance, fee ÷ months between visits).
  - Logged time nobody billed is added automatically at the field rate ($100/h managed rate for clients on a paid plan) and flagged "auto-billed time" for review.
- **Review:** change the billing email, terms or note; take a ticket off (it goes back to Ready to bill); remove plan or custom lines; add lines (a negative price makes a credit). "Make drafts now" runs month-end on demand.
- **Approve & email** (one at a time or ticked in bulk): gives the invoice its number (INV-0001…), sets the invoice and due dates, and emails the PDF to the client from the payment address. If the email fails it stays "Approved, not sent" with a Send button.
- **Invoice PDF:** groups lines by service plan and ticket, shows GST/PST, and has a "How to pay" box: Interac e-Transfer to payment@terralinksystems.com, EFT, credit card, and "We do not accept cheques."
- **Payments:** mark an invoice paid (date and method). Overdue invoices are flagged. Void sends a sent invoice's tickets back to Ready to bill; deleting a draft does the same.
- **Companies:** billing email and payment terms (empty = standard 15 days). **Settings → Invoices:** e-Transfer email, standard terms, who gets the review email, EFT and credit card text, footer note.
- CSV exports for invoices and invoice lines (for QuickBooks later). Money with a minus sign now shows as -$50.00.

## 1.12.0 — 2026-11-19
- **Charges on tickets:** a Charges card on every ticket. Add from the price list (mileage in km, labour in hours, installs, monthly items), override the price, or add a custom line. GST 5% / PST 7% totals are shown on the ticket and in its Details.
- **Bill logged time:** one button turns the time logged with "+ time…" into a labour line at the rate you pick (rounded up to the quarter hour). Billed time is tracked, so it's never billed twice.
- **Parts from stock:** price-list items linked to stock come off inventory when used on a ticket (consumables are deducted; equipment units are installed at the ticket's site, serials noted). Removing the charge puts the stock back.
- **Billable / no charge** switch per ticket. Tickets opened by a service plan start as no charge (covered by the plan).
- **Work summary PDF** per ticket: work done, time, charges and totals, with a client sign-off line.
- **Billing** page (admin/sales): "Ready to bill" lists closed, billable tickets with charges or unbilled time, with totals; tick and mark them billed. Billed tickets are locked (an admin can reopen) and can't be deleted.

## 1.11.0 — 2026-11-19
- **Plan templates** (Service plans → Templates): standard plans with a title, frequency, ticket lead time, priority, fee per visit, fee note and tech checklist. On a new plan, "Start from a template" fills everything in; you pick the company, site and first visit date. Editing a template doesn't change plans already made from it.
- Comes with TerraLink's eight standard plans: Network Care check, Managed IT site visit, Managed IT remote review, IT planning meeting, Backup restore test, Starlink seasonal check, Automation health review, Private AI Server maintenance.

## 1.10.0 — 2026-11-19
- **Price list import** (admins): "Import price list from CSV" on the Price list page adds new items and updates existing ones, matched by SKU, then by name. Uses the same columns as the price list export; stock links are kept.
- Price list CSV export now includes the Description column.

## 1.9.0 — 2026-11-19
- **Price list** (new menu item): standard items and rates with SKU, type, unit, sell price, optional cost (margin shown, never on quotes), PST default, and an optional link to stock (an equipment model or a consumable). Items used on quotes are hidden rather than deleted.
- **Quote picker:** "Add from price list" on the quote editor fills in the line (text, unit, price, PST) and shows the free stock under it, in red when there isn't enough
- **Stock on quotes:** a "Stock for this quote" card shows need / reserved / free / short for each stocked item, with **Reserve stock** and **Release** buttons. Stock is reserved automatically when a quote is accepted and released when it's declined, expires or is deleted; installing a reserved unit uses up its reservation.
- Inventory shows "Reserved · Q-…" on stock items and reserved/free amounts on consumables. "+ Add to price list" from a consumable. Price list CSV export.

## 1.8.0 — 2026-11-19
- **Email quotes:** "Email to client" on a quote sends a message with the quote PDF attached, from noreply@ with replies going to you, with an optional copy to yourself. A draft quote becomes Sent and its deal moves to Quoted; the email is logged on the quote.
- **Service plans** (new menu item): recurring visits (monthly to yearly) per company or site, with a checklist, assignee, priority and an optional fee. A ticket opens automatically N days before each visit, and plans keep their day of the month (the 31st stays at month end). "Open ticket now" is available on each plan. Shows recurring revenue per month; plan cards appear on company and site pages.
- **Morning summary email (6:30 am):** your tickets (overdue ones flagged), tasks due or overdue, new leads, quotes about to expire and low stock. It's skipped when there's nothing for you, and each person can turn it off under My account.
- New n8n workflow "TerraLink CRM — Daily Jobs" calls `POST /api/cron/daily` (X-CRM-Key) every morning; the run is safe to repeat (once per day)

## 1.7.0 — 2026-11-19
- **Photos & files** on companies, sites, deals, quotes, tickets and equipment: snap a photo on the phone or attach PDFs and Office files (25 MB each). Photos are turned upright, shrunk to 2560 px and get thumbnails. Files live outside the website folder and only open for signed-in users. The uploader or an admin can delete them, and they're removed when their record is deleted.
- **Import & export** (avatar menu, admins): CSV export of companies, contacts, deals, sites, equipment, consumables, tickets and quotes (Excel-safe); import companies and contacts from a template, Outlook or Google export, with a preview showing what will be created, added or skipped
- **Backup:** one-click database download (.sql.gz, restores with phpMyAdmin) and a zip of all photos and files; "last downloaded" date shown
- Clear message when an upload is bigger than the server allows; health check reports whether file storage is writable

## 1.6.0 — 2026-11-19
- **Look:** real TerraLink logo and app icons, login page in the website's style, light KPI cards (swipe strip on phones), owner avatars, **dark mode** (avatar menu → Theme)
- **My day:** one page per person with their open tickets (site access notes, phone, map) and tasks due; techs land here after login
- **Ticket response targets:** hours per priority in Settings (default 4 / 8 / 24 / 72); badges on tickets, an "Overdue" tab and a dashboard count
- **Tickets:** one Update box (note + status + time, saved together); time shown as "1 h 30 min"
- **Email:** forgot-password links and user invites (Users → Invite), sent through n8n; Settings shows recent emails and a test button
- Fixes: deal form makes you pick service and source; "UniFi UniFi" labels; dollar totals without stray cents; assignee dropdown no longer cut off; timeline "Hide automatic updates"; Settings no longer blanks fields the form didn't send

## 1.5.0 — 2026-11-19
- **Inventory:** equipment can be in stock without a site (location, supplier, purchase date, cost); Inventory page with Installed / In stock / Consumables tabs and stock value by category
- **Receive stock:** bulk-add one model by pasting/scanning serials (or a quantity)
- **Install** a stock item at a site from the item, or pick several from stock on the site page; **Return to stock** (optionally as faulty); deleting a site returns its gear to stock
- **Consumables:** count-only items (cable, connectors, mounts…) with receive / use at site / stock count, history, re-order levels, low-stock alerts on dashboard and menu
- Stock locations configurable in Settings; versioned migrations (`src/migrations.php`) run automatically and safely re-run

## 1.4.2 — 2026-11-19
- DB connection forces utf8mb4_unicode_ci (fixes "Illegal mix of collations" on Hostinger MySQL); leads duplicate check rewritten

## 1.4.1 — 2026-11-19
- Leads API: authenticated callers get the real error reason; rollback can no longer crash on a failed insert

## 1.4.0 — 2026-11-19
- Moved production to Hostinger web hosting (shared): `crm-config.php` outside the web root, root `.htaccess` → `public/`, automatic schema migration, setup token from config
- `hosting` branch carries vendor/ (no composer on shared hosting)
- `.htaccess` header rules made conditional (no 500 if mod_headers is missing)

## 1.3.1 — 2026-11-19
- Production stack generates DB passwords and the API key on the server (Docker volume), never in config files
- One-time first-admin setup link (printed to the app log, 48 h, single use)
- Settings shows the n8n API URL and key to admins
- Runs on stock images (Hostinger does not build): the app container fetches this repo at the pinned `APP_COMMIT` on start; `*_FILE` env support

## 1.3.0 — 2026-11-19 (first local build, not yet deployed)
- Core: companies, contacts, deals pipeline (New → Audit booked → Quoted → Won/Lost, drag & drop), activity timeline, tasks/follow-ups, global search
- Field: client sites (GPS, access notes, connectivity), installed equipment (UniFi, Starlink, phone lines… serial/MAC/IP/warranty), support tickets with time tracking
- Quotes: line items, Northern BC travel (km × rate), GST + per-line PST, PDF export, revisions; Accepted/Declined moves the linked deal to Won/Lost
- API: POST /api/leads for the n8n website callback form (header X-CRM-Key), duplicate guard, auto call-back task
- Users & roles (admin / sales / tech), login throttling, CSRF, self-hosted fonts
- Docker: PHP 8.3 + Apache, MySQL 8.4 (no public port), nightly backups (14 days), Traefik labels for crm.terralinksystems.com

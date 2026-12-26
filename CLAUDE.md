# Rules for the TerraLink CRM

One CRM for two divisions: IT (TerraLink Systems) and Web (TerraLink Web, terralinkweb.ca). This repo is public: no keys, customer names or real data in it, ever.

1. Customers, contacts and portal logins are shared by IT and Web. Never split or copy them.
2. A change for one division must be checked against the other before it goes live.
3. Test copy first, then Herb's yes, then a backup of the live database and files, then live.
4. Every change gets a new version number and a line in the changelog.
5. Migrations only add things. Never delete or rename a column that is in use.
6. If `/api/leads`, its key, or the place or name of `crm-config.php` changes, the form on terralinkweb.ca must be updated and tested the same day.

## Branches
- `test`: work in progress. `hosting-test` = `test` + `vendor/`, deployed to crm-test.terralinksystems.com.
- `master`: what is live. `hosting` = `master` + `vendor/`, deployed to crm.terralinksystems.com.
- The `hosting` branch must never contain `src/demo_data.php`, `bin/seed-demo.php` or `public/dev-router.php`.

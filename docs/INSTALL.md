# Install (test server only)

## Speed settings
See docs/PERFORMANCE.md. Upload public/.htaccess too (it is a hidden file).

## New installation
1. Copy `.env.example` to `.env` and set the database passwords.
2. `docker compose up --build -d`
3. `docker compose exec php php bin/provision.php tenant "Company name" BHD 10` (use the correct tax %).
4. Create users (password from stdin, 14 characters or more):
   `docker compose exec -T php php bin/provision.php user 1 you@company.com admin "Your name"`
   Create a second user: job cards and some approvals need a different person.
5. Open http://127.0.0.1:8080

## Without Docker
PHP 7.4 (PDO MySQL, mbstring, cURL), MySQL 8. Import `database/schema.sql`, set ARTIFY_DB_DSN, ARTIFY_DB_USER, ARTIFY_DB_PASS, point the web root at `public/`.
Make `storage/` writable by the web server and keep it outside the web root (or set ARTIFY_UPLOAD_DIR).
PHP limits: upload_max_filesize=6M, post_max_size=50M. Include `storage/` in backups.

## Upgrading the package you shared earlier (test copy, after a backup)
Run once, in this order, from `database/migrations/`:
20261224_rental_booking.sql, 20261224_workflow_screens.sql, 20261224_workflow_links.sql, 20261224_masters.sql, 20261224_rental_pricing.sql, 20261224_pro_features.sql, 20261224_scope_sections.sql, 20261224_editable.sql, 20261224_counter.sql, 20261224_api.sql, 20261224_cashier.sql, 20261227_screen_spec.sql, 20261227_more_pro.sql, 20261228_complete.sql, 20261229_web_automation.sql

## First day set-up
Financial period, branch, vehicle group, vehicle, customer. Then Rental Pricing (create list, add items, activate).
Optional: season, weekend and one-way surcharges. Then Rental Bookings.

## Tests
`for t in unit integration expanded enterprise_plus enterprise_max rental_booking operations workflow_screens scope_acceptance scope_sections; do php tests/$t.php; done` (needs PDO SQLite)

## Not included
Online payment, GPS, WhatsApp/email sending, provider e-signature, a full Arabic screen interface (printed documents can carry Arabic), books in more than one currency. No security test or MySQL 8 run has been done.

## Company logo
Save the official Artify360 logo as public/assets/logo.png. It then appears in the sidebar and on the sign-in page. No official logo file was in the shared package, so a text name is shown until you add it. For printed invoices, upload the logo on the print settings screen.

## Online booking, kiosk and automation
1. Apply database/migrations/20261229_web_automation.sql on an existing installation (new installations already include it).
2. Schedule: */15 * * * * php /path/to/bin/scheduler.php
3. Sign in as administrator, open Tools > Online booking and automation, switch on the pages you want and copy their links.
4. Customer messages are sent only after a message provider and template names are set there.
5. Both public pages limit repeated attempts by network address. Behind a proxy or load balancer, configure the web server to pass the real client address. Serve the site over HTTPS.
6. Online sign-up does not verify the customer's email address. Staff must check identity before handover.
7. The phone version is an installable web app (browser "Add to home screen"); it needs a connection and is not an app-store app.

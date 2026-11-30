Run from the project root with XAMPP Apache and MySQL running:

  C:\xampp\php\php.exe bin\migrate.php
  python tests\integration.py --base-url http://localhost:8080/Quanlyrapchieuphim
  node tests\reservation_timer.test.js
  node tests\client_assets.test.js
  python tests\commerce_browser.py --base-url http://localhost:8080/Quanlyrapchieuphim
  python tests\commerce_admin_browser.py --base-url http://localhost:8080/Quanlyrapchieuphim
  C:\xampp\php\php.exe tests\backup_restore.php
  python tests\data_browser.py --base-url http://localhost:8080/Quanlyrapchieuphim
  python tests\ticket_deletion_browser.py --base-url http://localhost:8080/Quanlyrapchieuphim
  python tests\movie_purge_browser.py --base-url http://localhost:8080/Quanlyrapchieuphim

integration.py creates uniquely named temporary accounts, rooms and tickets in
the configured database. It removes only those fixtures in a finally block.
Never point this test at a production database.

Existing installations: configure config.local.php, run bin/migrate.php, then
bin/migrate_passwords.php once. Passwords remain valid after migration.
Fresh installations: import schema.sql, configure config.local.php and run
bin/migrate.php. The old migrations/legacy/migration_tendangnhap.sql is for legacy schemas only;
it is not run by the migration runner because it drops old columns.

Reservations last at most 10 minutes and never extend beyond show start.
Booking, payment and relevant pages check expiry server-side. To clean idle
reservations every minute on Windows, run bin/install_cleanup_task.ps1 once.
The task uses the current Windows account and runs while that account is logged in.
You can also call bin/expire_reservations.php from your server scheduler.

Payment is a simulation. A real gateway needs its own merchant credentials and
a server-verified callback; client-selected success is not real payment proof.

Database health: C:\xampp\php\php.exe bin\check_database.php
Source layout: includes (bootstrap/config/shared helpers), services (queries and business rules), views (HTML), assets (CSS/JS). Root PHP entry points and legacy asset URLs stay compatible.
Settings cache lasts one request; valid changes in phpMyAdmin appear on the next request. Schema changes require matching migrations.

Shared settings are in includes/config.php (reservation duration, pagination,
password limits, roles and status codes). SQL status values in phpMyAdmin must
match those codes exactly; bin/check_database.php reports invalid values without
printing passwords or personal account data. Do not rename columns manually.
If you change structure, add a migration and update schema.sql together.

Ticket check-in: run bin/migrate.php to apply migration_kiemve.sql on existing
databases. Fresh installations use schema.sql. Paid tickets show a locally
generated QR in chitietve.php; previous paid tickets get their credential when
opened. QRCode.js is vendored under assets/vendor/qrcode with its MIT license
(upstream: https://github.com/davidshimjs/qrcodejs).
Staff/admin use kiemve.php to scan or enter #ticket-id, review the ticket, then
confirm entry. Camera scanning uses BarcodeDetector and requires a supported
browser plus HTTPS/localhost; manual entry and USB scanners remain available.
Check-in requires successful payment, an unused ticket and a non-cancelled show
from 30 minutes before start through show end. Atomic check-in records
SoatVeLuc and MaNguoiSoat; repeated/concurrent attempts cannot admit twice.
Integration test 16 covers QR visibility, ownership, roles, CSRF, payment,
time window, cancelled shows, concurrent admission and reuse prevention.

Concessions and coupons: apply migrations via bin/migrate.php on an existing
database. migration_sanpham_demo.sql adds six demo products only when the
catalog is empty, without overwriting existing items. Admin may edit their
prices, names and availability. No demo coupon is automatically enabled.
Admin manages sanpham.php and khuyenmai.php; staff may sell and deliver but
cannot edit the catalog or coupon rules. Each existing one-seat reservation
has one order (donhang), line items (donhang_sanpham) and a single payment.
Legacy tickets are backfilled without changing their amounts or status.
Prices/names are copied into line items and held until reservation expiry.
Products use on-sale/off-sale availability; there is no ingredient stock model.
Coupon limits are rechecked under a coupon lock at payment. A failed payment
or an expired reservation consumes no coupon usage. Paid orders are immutable.
Zero-total orders still require simulated payment confirmation for audit.
Staff delivery records time/user and cannot be repeated; ticket QR check-in
and concession delivery are separate actions.
Integration tests 17-20 cover totals, immutable snapshots, delivery, coupon
limits/scope, failed payments, availability, expiry cascades and permissions.
Test 21 covers inactive/future coupons, minimum order, changed promotions,
zero-total payment and administrator product validation/editing.
Test 22 covers deleting unused products/coupons, authorization and preserving
paid-order history by archiving referenced items. commerce_admin_browser.py
checks styled search/table, actual delete confirmation and the mobile layout.
It also exercises the account, show and movie search buttons.
Test 23 covers decimal product/ticket prices, coupon arithmetic and payment.
includes/money.php uses integer hundredths to preserve DECIMAL(10,2) values.
Product/coupon HTTP handling is shared in admin_commerce.php; their public
entry URLs remain unchanged and direct access to the shared file is blocked.
Test 24 checks malformed administrator form values without PHP warnings.
Test 25 opens the booking page directly and verifies that payment choices
are shown at final checkout, with no unused fields in the seat form.

Data settings: apply migration_nhatky.sql with bin/migrate.php. Admin-only
dulieu.php exports a versioned JSON snapshot (20 MB / 100,000 rows), validates
an upload, shows per-table counts, then requires the session-bound preview
token and exact KHOI PHUC confirmation. A preview expires in 15 minutes.
SQL dumps are deliberately not accepted or executed. Images are not bundled.
Files in backups/ are blocked by Apache and ignored by Git. Existing files
can be downloaded only through the authenticated, CSRF-protected endpoint.
Before restore, a private safety snapshot is saved. Business tables are replaced
using DELETE/INSERT in a single InnoDB transaction, with FK checks enabled.
Audit rows and migration history remain intact. Session generation rotates
only on success, logging all accounts out. Application requests hold a shared
filesystem lock; restore upgrades to an exclusive lock after in-flight requests
finish and rechecks session generation before replacing any data.

nhatky.php is an admin-only paginated/filterable audit viewer. Successful admin
catalog/account/show/seat/appearance changes, commerce changes, film removals,
staff ticket actions and backup/restore operations are logged. Explicit
descriptions exclude passwords, CSRF tokens and raw submitted form data.
Integration test 26 covers permissions, CSRF and audit visibility/privacy.
backup_restore.php creates/drops only a random cinema_restore_test_* database
and its private temporary files. It tests successful restore, safety snapshot,
FK rollback, malformed/checksum/schema/admin rejection, SQL-like values treated
as data, journal preservation and old-session invalidation. It requires local
MySQL CREATE DATABASE privilege. No live data is restored by that test.
data_browser.py tests actual download/upload/preview, invalid confirmation,
cancellation, malformed files and the audit screen in Edge/mobile. It never
confirms restoration against the configured application database.

Admin ticket deletion: ve.php offers individual deletion and page-scoped bulk
selection. xoave.php accepts only CSRF-protected admin POSTs. A 10-minute
session-bound preview lists every affected row, with a snapshot hash that is
rechecked under an exclusive application gate and database locks. Confirmation
requires XOA VE. Before any DELETE, a complete before-ticket-delete snapshot
must be saved; failure rolls back without deleting tickets. Cascades remove
payments/orders/line items; movies/shows/seats/accounts remain. Reviews are
removed only when no paid ticket remains for that customer/movie. Deleted
tickets no longer contribute revenue or coupon usage; this is not a refund.
The snapshot is downloadable in Data settings, labelled Truoc xoa ve.
Integration test 28 covers permissions, stale previews, confirmation, cascades,
snapshots, audit and replay prevention with isolated test records only.
backup_restore.php also verifies conditional review preservation/removal and
snapshot creation during ticket deletion in its disposable database.
ticket_deletion_browser.py tests row deletion preview, select-all, mobile
confirmation and actual deletion of its own generated fixtures only.

Whole-movie purge: gophim.php offers an admin-only session-bound 10-minute
confirmation requiring the exact movie title. services/movie_purge.php rechecks
the complete dependency snapshot under an exclusive application gate/database
locks, saves a before-movie-delete backup, then deletes the movie's tickets,
payment/order/item cascades, shows, reviews and genre links in one transaction.
Featured/banner references are pruned in both draft and published settings.
Rooms/seats/accounts/genres/coupons/products and physical poster files remain.
Audit history remains and Data settings lists the snapshot as Truoc xoa phim.
Normal archival still preserves history and enforces existing restrictions.
Integration test 29 checks paid-ticket purge, stale/wrong confirmation,
permissions, snapshot, cascade scope and journal. backup_restore.php injects
a failing DELETE trigger in its disposable database to verify full rollback,
then verifies successful purge and appearance cleanup without harming a control
movie. movie_purge_browser.py checks the real mobile confirmation flow using
only the movie/tickets created by its own fixture. No existing demo film is
purged by these tests.
commerce_browser.py requires Python Playwright and installed Edge; it verifies
the desktop/mobile checkout in a real browser and removes its own fixtures.

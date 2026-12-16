# Lemongrass Buffet – Inventory Management System

Laravel 12 · Inertia.js · Vue 3 (TypeScript) · Tailwind CSS · MySQL / MariaDB (XAMPP)

## Demo accounts

Every account uses the password `password`.

| Role | Username |
| --- | --- |
| Supervisor | `supervisor` |
| Staff | `staff` |
| Controller | `controller` |

## Run it on XAMPP

1. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
2. Open http://localhost/phpmyadmin, click **New**, and create a database named `lemongrass_ims` with collation `utf8mb4_unicode_ci`.
3. Select `lemongrass_ims`, open the **Import** tab, choose `database/sql/lemongrass_ims.sql`, and click **Import**. This creates every table and the demo data (3 users, 4 categories, 8 items, 5 requests, stock history).
4. In the project folder, copy `.env.example` to `.env` if there is no `.env`. The database section must read:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lemongrass_ims
DB_USERNAME=root
DB_PASSWORD=
```

5. Install dependencies and start the app:

```
composer install
npm install
php artisan key:generate
composer run dev
```

6. Open http://127.0.0.1:8000.

### Skip the SQL import (alternative)

With the empty `lemongrass_ims` database created, run `php artisan migrate:fresh --seed`. This builds the same tables and demo data.

### Regenerate the SQL file

```
mysqldump -uroot --skip-extended-insert --add-drop-table lemongrass_ims > database/sql/lemongrass_ims.sql
```

## Prices, locations, adjusted approvals and reports

- **Stock In** asks for the price per unit. The total cost is computed, and the latest price becomes the item's current unit price. Received requests and Stock Out entries are valued at that current price.
- **Storage location** is set per item in **Inventory Records** and shown on the stock, request and report pages.
- **Deliveries**: an approved request becomes **For Delivery**. Stock does not change yet. When the items arrive, Staff open **Deliveries** and click **Mark as received**; the approved quantities are then added to stock and the person and time are recorded. Requests approved before this feature are already counted in stock, so they are shown as received.
- **Adjusting an approval**: the Controller can change the quantity of each item before approving (0 leaves an item out). The requested and approved quantities are both kept, and the change is written in the timeline, notification and email.
- **Reports** (Supervisor and Controller): Stock on Hand, Stock Movement and Requests, with filters, clickable KPIs, Print and PDF export. Supervisors only see their own requests in the Requests report.
- **Dashboard charts** (Supervisor and Controller): Stock In vs Stock Out for the last 7 or 30 days, and Stock Value by Category. Entries without a price are not counted.
- **Branches**: every item belongs to Agdao, Matina or Quirino, so each branch has its own stock. Choose a branch first in requests, Stock In and Stock Out; Inventory Records and Reports can be filtered by branch. A request covers one branch.
- **Categories** (Controller): add and rename the groups used by inventory items.
- **Suppliers** (Controller): add, edit and archive suppliers. Staff choose one in Stock In, and the Stock Movement report can be filtered by supplier.
- **Archive**: items are archived, never deleted (Controller, **Inventory Records**). Archived items leave stock entries, new requests and stock totals, keep their history, and can be restored. An item in a pending request cannot be archived.
- Every save, submit, approve, reject and logout asks for confirmation.

## Deploy on Render

The repository has a `render.yaml` Blueprint and a `Dockerfile`.

1. In Render choose **New > Blueprint** and pick this repository.
2. When asked for `SEED_PASSWORD`, type a private password (8 or more characters). The accounts `supervisor`, `staff` and `controller` start with it instead of `password`.
3. Click **Apply** and wait for the first deploy.

Free plan limits: the app sleeps after 15 minutes without visitors, the free Postgres database expires 30 days after it is created, and SMTP is blocked, so email is sent through Brevo instead of Gmail.

### Email on Render (Brevo)

1. Create a free account at https://www.brevo.com, add your Gmail address as a **sender**, and confirm it.
2. In Brevo create an **API key**.
3. In Render open the web service, then **Environment**, and add `BREVO_API_KEY` (the key) and `MAIL_FROM_ADDRESS` (the confirmed sender). `MAIL_MAILER` must be `brevo`.
4. Submit a request. The result appears on **My Account** under **Recent emails sent to you**.

Never commit the API key. Without it, bell notifications still work.

## Email and in-system notifications

Who gets notified:

| Event | Bell notification and email go to |
| --- | --- |
| Request submitted (request form or Staff **Encoding** page) | Every Controller, plus any `CONTROLLER_NOTIFY_EMAILS` address that is not already a Controller's email |
| Request approved | The person who submitted it, and every Branch Supervisor (subject "Request IR-2026-001 approved", with who submitted and who decided, plus the Controller's remarks) |
| Request approved (bell only) | Every Staff account, so they can expect the delivery |
| Delivery received (bell only) | The person who submitted the request and every Controller |
| Request rejected | The person who submitted it, and every Branch Supervisor (subject "Request IR-2026-001 rejected", with the rejection reason) |

- A Supervisor who submitted the request gets only one bell notification and one email for the decision.
- Users without a saved email still get the bell notification. Their email is logged as skipped and is sent by `php artisan lemongrass:retry-emails` once they save an email on **My Account**.
- Notifications are created only after the database change is saved. A failed email never blocks or undoes a submission, approval or rejection.
- Rejected requests can be corrected with **Edit and resubmit** on the request page. A rejected request can also be approved later by the Controller (**Approve anyway**).
- Every email and bell item links to the request page, which shows details, remarks and a timeline.

### Connect Gmail

1. In your Google account turn on **2-Step Verification**, then open https://myaccount.google.com/apppasswords and create an App Password (16 letters). A normal Gmail password will not work.
2. Put it in `.env`:

```
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_SCHEME=smtp
MAIL_USERNAME=your_gmail_address@gmail.com
MAIL_PASSWORD=your_16_letter_app_password
MAIL_FROM_ADDRESS=your_gmail_address@gmail.com
MAIL_FROM_NAME="Lemongrass Buffet"
APP_URL=http://127.0.0.1:8000
BUSINESS_NAME="Lemongrass Buffet"
```

`MAIL_ENCRYPTION` is not used by Laravel 12. Port 587 already starts TLS. Never commit `.env` or share the App Password.

3. Run `php artisan config:clear`.
4. Log in as each demo user, click your name at the top right (**My Account**), and save a real email address. Users without an email still get bell notifications.
5. Optional: set `CONTROLLER_NOTIFY_EMAILS=boss@gmail.com,other@gmail.com` in `.env` to copy extra addresses on new-request emails.

### Test Gmail

After filling in `.env` and running `php artisan config:clear`, send a test email right away (no queue needed):

```
php artisan lemongrass:test-email
php artisan lemongrass:test-email someone@gmail.com
```

Without an address it sends to `MAIL_FROM_ADDRESS`. It prints **Sent** on success. On failure it prints the SMTP error (with the username and password hidden) and the usual fixes: use an App Password, set `MAIL_FROM_ADDRESS` equal to `MAIL_USERNAME`, then run `php artisan config:clear`.

### Queue worker

Emails are sent by a background queue. `composer run dev` already starts the worker. If you only use `php artisan serve`, open a second terminal and run:

```
php artisan queue:work
```

### If an email fails

The failure and its reason are saved in the `email_logs` table and shown on **My Account**. After fixing the cause (for example the App Password), run:

```
php artisan lemongrass:retry-emails
```

This resends only failed or skipped emails. It never changes a request decision and never sends an email twice.

### Upgrading a database you already imported

If you imported the earlier SQL file, run `php artisan migrate` once. It adds any missing tables and columns (notifications, prices, locations, approved quantities) and fills the request timeline from existing requests. Or import the new `database/sql/lemongrass_ims.sql` into an empty database.

## Troubleshooting

| Error | Cause and fix |
| --- | --- |
| `could not find driver` | PHP has no MySQL extension. Edit `C:\xampp\php\php.ini`, remove the `;` before `extension=pdo_mysql` and `extension=mysqli`, then restart Apache. Check with `php -m` that `pdo_mysql` is listed, and use XAMPP's PHP (`C:\xampp\php`) in your PATH. |
| `SQLSTATE[HY000] [2002] Connection refused` | MySQL is not running. Start **MySQL** in XAMPP. If port 3306 is taken, change the port in XAMPP's `my.ini` and set the same `DB_PORT` in `.env`. |
| `Unknown database 'lemongrass_ims'` | The database does not exist yet. Create it in phpMyAdmin (step 2), then import or migrate. |
| `Access denied for user 'root'@'localhost'` | The password in `.env` does not match MySQL. XAMPP's default is an empty password, so keep `DB_PASSWORD=` blank, or put your real password there. |
| Page shows old settings after editing `.env` | Run `php artisan config:clear`. |
| Email says "Gmail SMTP is not configured" | `MAIL_USERNAME` or `MAIL_PASSWORD` is empty. Fill them in `.env`, run `php artisan config:clear`, then `php artisan lemongrass:retry-emails`. |
| Gmail rejects the login (`Username and Password not accepted`) | Use a Google App Password, not your normal password. 2-Step Verification must be on. |
| Emails never leave the queue | The queue worker is not running. Start `php artisan queue:work`. |
| `Vite manifest not found` | Run `npm run build` once, or keep `composer run dev` running. |

## Folder structure

```
app/
  Http/
    Controllers/
      Approval/ApprovalController.php
      Auth/AuthenticatedSessionController.php
      Account/AccountController.php
      Dashboard/DashboardController.php
      Inventory/InventoryRecordController.php
      Inventory/StockController.php
      Notifications/NotificationController.php
      Reports/ReportController.php
      Requests/EncodingController.php
      Requests/InventoryRequestController.php
      Requests/RequestDetailController.php
    Middleware/
  Jobs/SendRequestEmail.php
  Mail/RequestStatusMail.php
  Console/Commands/RetryFailedEmails.php
    Requests/            form validation (SubmitInventoryRequest, StockMovementRequest, InventoryItemRequest)
  Models/
  Policies/
  Services/              business logic (DashboardService, InventoryRequestService, NotificationService, ReportService, StockService)
database/
  migrations/
  seeders/
  sql/lemongrass_ims.sql importable XAMPP/phpMyAdmin database
resources/js/
  pages/
    Auth/Login.vue
    Dashboard/{Staff,Controller,Supervisor}.vue
    Approval/Index.vue
    Account/Edit.vue
    Notifications/Index.vue
    InventoryRecords/Index.vue
    Reports/Index.vue
    Requests/{Index,Encoding,Show}.vue
    Stock/{In,Out}.vue
  components/
    layout/              BrandLogo, NotificationBell, PageHeader
    ui-kit/              StatCard, TableCard, StatusBadge, StockMeter, EmptyState, Pagination, Modal, ConfirmDialog, SummaryList, MovementType
    forms/               RequestForm, StockForm, FormField
    dashboard/           ApprovalQueue, StockHealthTable, MovementTable, SubmissionsTable, ActivityList, LowStockList, RequestList, QuickActions
    requests/            RequestDetailModal, ReviewModal, RequestTimeline, DecisionPanel, DecisionForm, RequestItemsTable
    stock/               RecentEntries
    ui/                  shadcn-vue primitives (generated, left untouched)
  layouts/AuthenticatedLayout.vue
  composables/useAppearance.ts
  lib/                   format.ts, utils.ts
  types/                 index.ts, ziggy.ts
resources/views/emails/    HTML and plain-text email templates
public/images/             Lemongrass Buffet logo files
config/lemongrass.php      branch name, display timezone, extra controller emails
routes/web.php
tests/Feature/
```

## Tests and build

```
php artisan test
npm run build
```

# NOVA

One PHP + SQLite site: storefront and admin panel sharing one database.

**Live demo: <https://nova-demo.alwaysdata.net>** — a free Alwaysdata deployment
using PHP 8.3 and SQLite. Deployment details and limitations: [LIVE.md](LIVE.md).

## Requirements

- PHP 8.0 or newer (developed and tested on PHP 8.3)
- The `pdo_sqlite` extension
- `mbstring` for correct multi-byte name handling (recommended)
- `fileinfo` for product image validation (falls back to `getimagesize` if absent)
- `curl` only for the automated HTTP tests
- Write access to `data/` (or the directory named by `NOVA_DB_PATH`) and to
  `uploads/products/`

## Run it locally

From the project folder:

    php -S localhost:8000 router.php

Open http://localhost:8000 for the store and http://localhost:8000/admin/ for the admin.

`router.php` is a development router that blocks `data/`, `inc/`, `.git`,
database files and executable files under `uploads/`, matching the production
`.htaccess` rules. Do not use the built-in server for production traffic.

Run the automated tests (they start their own server on a random port and use
throwaway databases under `.backups/tests/`, never the real one):

    php tests/run.php

Check syntax of a changed file with:

    php -l path/to/file.php

## First run

On a brand-new database the site creates the schema and a small sample catalog.
No administrator or customer accounts are created automatically.

1. Open http://localhost:8000/admin/setup.php
2. Create the first administrator. This page permanently disables itself as soon
   as an administrator exists.
3. Change the password later from **Admin → Account**.

Customers create their own accounts through the storefront signup page.
There are no default or seeded logins.

## Configuration

Configuration is read from environment variables (there is no `.env` loader):

| Variable | Default | Purpose |
| --- | --- | --- |
| `NOVA_DB_PATH` | `data/shop.sqlite` | Absolute path to the SQLite database, ideally outside the web root |
| `NOVA_DEBUG` | unset | `1` shows error details to the browser; keep unset in production |
| `NOVA_TIMEZONE` | `Asia/Karachi` | Zone used to display stored UTC timestamps |

## What works

Storefront: home page, product listing with search (name, description and
category), category filter, sorting (price, name, newest), category landing
pages, product pages with optional images, session cart with notices when a
product sells out or is removed, signup with optional delivery details,
login/logout, an account page for contact details and password changes,
checkout with an order summary and cash-on-delivery payment, order history and
an order-detail page that is limited to the owning customer.

Admin: one-time setup, login, dashboard with sales/order/product/customer totals
and low-stock list, products (add, edit, delete, stock +/-, image upload and
removal), categories (a category with products cannot be deleted), orders
(search by number/customer, status filter, pagination, full customer, shipping,
payment and line-item detail; status changes; cancelling restores stock and
reopening takes it again or is refused when stock is gone), customers (search,
pagination, order counts and total spent), and an account page for changing the
administrator password.

Cross-cutting: CSRF tokens protect every state-changing form; logout links carry
a per-session token; all SQL uses prepared statements; output is escaped;
sessions are `HttpOnly`, `SameSite=Lax`, strict mode and `Secure` under HTTPS;
responses carry CSP, `X-Content-Type-Options`, `X-Frame-Options`,
`Referrer-Policy` and `Permissions-Policy` headers; timestamps are stored in UTC
and displayed in the configured local zone; amounts keep paisa when present.

## Product images

Administrators can attach one image per product. JPEG, PNG and WebP up to 2 MB
are accepted; the type is verified from the file contents (not the extension),
the file is stored under `uploads/products/` with a random name, and replacing or
removing an image deletes the old file. `.htaccess` and `router.php` refuse to
execute anything in `uploads/`. The storefront keeps its letter-tile design for
products without an image.

The demo catalog's curated photography lives in `assets/products/` (tracked in
git, see [IMAGE-CREDITS.md](IMAGE-CREDITS.md)); administrator uploads go to
`uploads/products/` and are runtime data. Both folders are validated by
`product_image_path()` before being rendered or deleted.

Make `uploads/products/` writable by PHP on the server.

## Database

The schema lives in `inc/db.php` and is created on first request. SQLite runs
with foreign keys on, WAL journaling, a five-second busy timeout, and indexes on
the foreign key columns.

Schema changes are additive and versioned: `migrate_schema()` records applied
versions in the `schema_migrations` table and only adds nullable columns, so an
existing database keeps every record. Migrations run automatically on the first
request after an upgrade.

Back up `data/shop.sqlite` (and any `-wal`/`-shm` files) before upgrading or
deleting anything. Deleting the database file resets the site and permanently
deletes all orders and customers.

## Security notes

- CSRF tokens protect every state-changing form; the token is verified with
  `hash_equals`.
- Logging out requires a per-session token, so a third-party page cannot sign a
  visitor out.
- Sessions use `HttpOnly`, `SameSite=Lax`, strict mode, and `Secure`
  automatically when the request is HTTPS. Sessions idle out after two hours.
- Database exceptions and internal errors are logged, never shown to visitors.
- Stock deductions use guarded SQL updates inside transactions, so concurrent
  checkouts cannot oversell.
- Uploaded images are validated by content and can never execute.
- Login rate limiting, password-reset email and two-factor authentication are
  not implemented (see below).

## Not built yet

These are intentionally out of scope until a product decision or external
service is agreed:

- **Online payments** — no gateway is integrated. Checkout is cash on delivery
  only and says so. Adding a gateway needs an account and credentials.
- **Shipping charges, taxes and discounts** — these need agreed business rules;
  today the order total is the sum of the line prices.
- **Reviews and ratings** — needs moderation rules and a data model.
- **Analytics charts** — the dashboard shows totals instead; charts need a
  definition of the metrics to track.
- **CSV export** — needs a decision on which columns and who may export.
- **Email verification / password reset** — needs an SMTP or transactional email
  provider and credentials.
- **Sitemap / robots.txt** — trivial to add once the canonical host is known.
- **Login rate limiting** — worth adding together with a hosting/WAF decision.

## Deploying

Free shared hosting (InfinityFree) has its own step-by-step guide with the
capability audit, verification checklist and troubleshooting table:
[DEPLOYMENT.md](DEPLOYMENT.md).

### Apache

Upload the project to `public_html`, but **do not upload `.git/`,
`.backups/`, `data/*.sqlite` or `uploads/products/*`**. The included
`.htaccess` files block `.git`, `data/`, `inc/`, database files and PHP
execution under `uploads/`. This requires `AllowOverride` to permit
`.htaccess` (most cPanel hosts do by default).

Make sure `data/` and `uploads/products/` are writable by PHP (for example
`chmod 700 data` and `chmod 755 uploads/products`, keeping the database file
readable only by the web user). If the host ignores `.htaccess`, add the
equivalent rules in the vhost configuration.

### Nginx

`.htaccess` is ignored by Nginx. Add equivalent rules to the server block, for
example:

    location ~ ^/(\.git|data|inc)(/|$) { return 404; }
    location ~* \.(sqlite3?|db|db-journal|db-wal|db-shm|log)$ { return 404; }
    location ~ ^/uploads/.*\.(php|phtml|phar|cgi|pl|py|sh)$ { return 404; }
    location / { try_files $uri $uri/ /index.php?$query_string; }

Also ensure the PHP location block executes `.php` files and that `data/` is
outside the web root or covered by the rules above.

### Keep the database outside the web root (recommended)

Set `NOVA_DB_PATH` to an absolute path outside `public_html`, for example:

    NOVA_DB_PATH=/var/www/nova-private/shop.sqlite

The parent directory is created with restrictive permissions if missing.

### Production checklist

- Serve over HTTPS so the session cookie is marked `Secure`.
- Keep `NOVA_DEBUG` unset (error details stay hidden from visitors).
- Do not upload `.git/`, `.backups/`, `opencode.jsonc`, `AGENTS.md` or local
  database files.
- Back up the SQLite file (and any `-wal`/`-shm` files) regularly.
- Confirm that `data/` (or `NOVA_DB_PATH`) is not downloadable over HTTP.
- Confirm `uploads/products/` is writable and that PHP files there are refused.
- Change the administrator password from **Admin → Account** after setup.

## Tests

`php tests/run.php` runs two suites and exits non-zero on failure:

- `tests/unit.php` — helpers (money, timezone, escaping, cart rules,
  pagination), schema/seed, guarded stock updates, migrations on a legacy
  database, image validation and path safety.
- `tests/http.php` — end-to-end flows against the built-in server: browsing,
  search, sorting, categories, cart, signup/login, account updates, checkout,
  order details, ownership rules, admin setup/login, catalog and order
  management, image upload/removal, CSRF rejection, blocked paths and logout
  tokens.

Each simulated visitor has its own cookie jar. The suites write only under
`.backups/tests/`, plus one temporary image under `uploads/products/` that the
upload test removes again, and they use throwaway databases.

The suites live in `tests/` in the repository and are not included in the
deployment package.

## Switching to MySQL

All database access goes through `inc/db.php`. To switch:

1. Change the PDO line to `new PDO('mysql:host=...;dbname=...;charset=utf8mb4', $user, $pass)`.
2. In the CREATE TABLE statements, replace `INTEGER PRIMARY KEY AUTOINCREMENT` with
   `INT AUTO_INCREMENT PRIMARY KEY`, and `TEXT UNIQUE` columns with `VARCHAR(255) UNIQUE`.
3. Remove the SQLite `PRAGMA` lines, the `schema_migrations`/migration helpers and
   the `$fresh` file check (seed when the products table is empty instead).
4. In `admin/products.php`, `MAX(0, stock + ?)` becomes `GREATEST(0, stock + ?)`.
5. In `admin/customers.php`, add all selected columns to `GROUP BY` (or use
   `ANY_VALUE`) if `ONLY_FULL_GROUP_BY` is enabled.

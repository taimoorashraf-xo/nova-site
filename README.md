# NOVA

One PHP + SQLite site: storefront and admin panel sharing one database.

## Requirements

- PHP 8.0 or newer
- The `pdo_sqlite` extension
- Optional: `mbstring` for correct multi-byte name handling

## Run it locally

From the project folder:

    php -S localhost:8000 router.php

Open http://localhost:8000 for the store and http://localhost:8000/admin/ for the admin.

`router.php` is a development router that blocks `data/`, `inc/`, `.git` and database
files, matching the production `.htaccess` rules. Do not use the built-in server for
production traffic.

## First run

On a brand-new database the site creates the schema and a small sample catalog. No
administrator or customer accounts are created automatically.

1. Open http://localhost:8000/admin/setup.php
2. Create the first administrator. This page permanently disables itself as soon as an
   administrator exists.
3. Change the password later from **Admin → Account**.

Customers create their own accounts through the storefront signup page.

## What works

Storefront: product listing with search and category filter, product pages, session cart,
signup/login, checkout that creates a real order and subtracts stock safely, order history.

Admin: dashboard with real totals and low-stock list, products (add, edit, delete, stock
+/-), categories (a category with products cannot be deleted), orders (full customer,
shipping, payment and line-item detail; change status; cancelling puts stock back, reopening
takes it out again and is refused if stock is gone), customers with order counts and total
spent, and an account page for changing the administrator password.

Left out on purpose: reviews/feedback, analytics charts, image upload, CSV export.
Products use a letter tile instead of a photo.

## Security notes

- CSRF tokens protect every state-changing form on the storefront and in the admin.
- Sessions use `HttpOnly`, `SameSite=Lax`, strict mode, and `Secure` automatically when the
  request is HTTPS. Sessions idle out after two hours.
- Database exceptions and internal errors are logged, never shown to visitors. Set
  `NOVA_DEBUG=1` in the environment for local debugging output.
- Stock deductions use guarded SQL updates inside transactions, so concurrent checkouts
  cannot oversell.
- The admin and customer login pages no longer display demo credentials.

## Deploying

### Apache

Upload the project to `public_html`, but **do not upload `.git/`**. The included
`.htaccess` files block `.git`, `data/`, `inc/` and database files. This requires
`AllowOverride` to permit `.htaccess` (most cPanel hosts do by default).

Make sure `data/` is writable by PHP (for example `chmod 700 data`, and keep the database
file readable only by the web user). If the host ignores `.htaccess`, add the equivalent
rules in the vhost configuration.

### Nginx

`.htaccess` is ignored by Nginx. Add equivalent rules to the server block, for example:

    location ~ ^/(\.git|data|inc)(/|$) { return 404; }
    location ~* \.(sqlite3?|db|db-journal|db-wal|db-shm|log)$ { return 404; }
    location / { try_files $uri $uri/ /index.php?$query_string; }

Also ensure the PHP location block executes `.php` files and that `data/` is outside the
web root or covered by the rules above.

### Keep the database outside the web root (recommended)

Set `NOVA_DB_PATH` to an absolute path outside `public_html`, for example:

    NOVA_DB_PATH=/var/www/nova-private/shop.sqlite

The parent directory is created with restrictive permissions if missing.

### Production checklist

- Serve over HTTPS so the session cookie is marked `Secure`.
- Keep `NOVA_DEBUG` unset (error details stay hidden from visitors).
- Do not upload `.git/`, `opencode.jsonc`, `AGENTS.md` or local database files.
- Back up the SQLite file (and any `-wal`/`-shm` files) regularly.
- Confirm that `data/` (or `NOVA_DB_PATH`) is not downloadable over HTTP.
- Change the administrator password from **Admin → Account** after setup.

## Database

The schema lives in `inc/db.php` and is created on first request. SQLite runs with
foreign keys on, WAL journaling, a five-second busy timeout, and indexes on the foreign
key columns. Deleting the database file resets the site and permanently deletes all
orders and customers, so take a backup first.

The README no longer documents default logins because none are seeded.

## Switching to MySQL

All database access goes through `inc/db.php`. To switch:

1. Change the PDO line to `new PDO('mysql:host=...;dbname=...;charset=utf8mb4', $user, $pass)`.
2. In the CREATE TABLE statements, replace `INTEGER PRIMARY KEY AUTOINCREMENT` with
   `INT AUTO_INCREMENT PRIMARY KEY`, and `TEXT UNIQUE` columns with `VARCHAR(255) UNIQUE`.
3. Remove the SQLite `PRAGMA` lines and the `$fresh` file check (seed when the products
   table is empty instead).
4. In `admin/products.php`, `MAX(0, stock + ?)` becomes `GREATEST(0, stock + ?)`.
5. In `admin/customers.php`, add all selected columns to `GROUP BY` (or use
   `ANY_VALUE`) if `ONLY_FULL_GROUP_BY` is enabled.

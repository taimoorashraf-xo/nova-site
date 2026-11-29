# NOVA

One PHP + SQLite site: storefront and admin panel sharing one database.

## Run it locally

You need PHP 8+ with the pdo_sqlite extension (XAMPP has both).

    cd nova-site
    php -S localhost:8000

Open http://localhost:8000 for the store and http://localhost:8000/admin/login.php for the admin.

The database file (data/shop.sqlite) is created with sample data the first time any page loads.
Delete that file to reset everything.

## Logins

- Admin: admin@nova.com / admin123
- Customer: ali@mail.test / password123 (or sign up for a new one)

## What works

Storefront: product listing with search and category filter, product pages, session cart,
signup/login, checkout that creates a real order and subtracts stock, order history.

Admin: dashboard with real totals and low-stock list, products (add, edit, delete, stock +/-),
categories (a category with products cannot be deleted), orders (change status; cancelling
puts stock back, reopening takes it out again and is refused if stock is gone), customers
with order counts and total spent.

Left out on purpose: reviews/feedback, analytics charts, image upload, CSV export.
Products use a letter tile instead of a photo.

## Deploying

Easiest: any shared PHP host (cPanel). Upload the whole folder into public_html.
Make sure the data/ folder is writable by PHP. The .htaccess files in data/ and inc/ block
direct downloads of the database and source on Apache hosts. Change the admin password
right after the first login by editing the admins row (or ask me to add a profile page).

Some free hosts wipe files on redeploy. If yours does, SQLite will lose data, so use MySQL.

## Switching to MySQL

All database access goes through inc/db.php. To switch:

1. Change the PDO line to `new PDO('mysql:host=...;dbname=...;charset=utf8mb4', $user, $pass)`.
2. In the CREATE TABLE statements, replace `INTEGER PRIMARY KEY AUTOINCREMENT` with
   `INT AUTO_INCREMENT PRIMARY KEY`, and `TEXT UNIQUE` columns with `VARCHAR(255) UNIQUE`.
3. Remove the `PRAGMA foreign_keys` line and the `$fresh` file check (seed when
   the admins table is empty instead).
4. In admin/products.php, `MAX(0, stock + ?)` becomes `GREATEST(0, stock + ?)`.

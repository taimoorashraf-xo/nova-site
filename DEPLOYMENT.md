# Deploying the Nova demo on InfinityFree (free hosting)

> The live demonstration currently runs on **Alwaysdata** — see
> [LIVE.md](LIVE.md). This InfinityFree guide is kept as a tested alternative
> free host (its capability audit and the package are the same).

This guide deploys the university demonstration build to a free InfinityFree
account. No paid services, domains or add-ons are required.

The package is built for the root of the website (`htdocs`), not a subfolder.

## 1. What is in the package

```
index.php  products.php  product.php  category.php  cart.php  checkout.php
login.php  signup.php  logout.php  orders.php  order.php  account.php
admin/  partials/  inc/  css/  js/  assets/products/  uploads/
data/shop.sqlite        demo database (8 products, 1 admin, 1 customer, 2 orders)
data/.htaccess          blocks direct database access
.htaccess               blocks .git, data/, inc/ and database files
preflight.php           temporary readiness check (delete after setup)
README.md  DEPLOYMENT.md  IMAGE-CREDITS.md
```

Do **not** upload `.git/`, `.backups/`, `tests/` or your personal local database.
The package never contains them.

## 2. InfinityFree capabilities this build relies on

Verified against InfinityFree's documentation and forum (November 2026):

| Capability | InfinityFree free hosting | Impact here |
| --- | --- | --- |
| PHP version | One version at a time, currently PHP 8.3 | Compatible (app needs 8.0+) |
| SQLite / PDO SQLite | SQLite is listed as available | The whole app, no MySQL needed |
| SQLite file size | Max 10 MB per file | Demo database is ~60 KB |
| PHP upload limit | 20 MB per request | App limit is 2 MB per image |
| Other file size limit | 10 MB per file | Images are ~50–150 KB |
| PHP/HTML/JS file limit | 1 MB per file | Every source file is far smaller |
| `.htaccess` / `mod_rewrite` | Supported (some directives restricted) | Rules use rewrite + `Options -Indexes`; `-ExecCGI`/`php_flag` were removed for compatibility |
| Directory permissions | 755 directories, 644 files | `data/` and `uploads/products/` must be writable |
| HTTPS | Automatic wildcard SSL on every free subdomain | Use `https://your-name.infinityfreeapp.com` |
| Sessions | Standard PHP sessions | Works unchanged |
| Outbound connections | Partly restricted (some APIs blocked) | The app makes no outbound calls |
| SSH / cron | Not available on free hosting | Not needed; the demo DB ships ready |

`www.` on a free subdomain is not covered by the wildcard certificate — use the
bare subdomain.

If your account shows a different PHP version or SQLite is missing, stop and
check with InfinityFree support before changing the application architecture.

## 3. Step-by-step deployment

1. **Create the free account.** Go to https://infinityfree.net, sign up, and
   create a hosting account with a free subdomain (for example
   `nova-demo.infinityfreeapp.com`). Wait for the account to become active.
2. **Open the file manager.** In the InfinityFree control panel open
   **Online File Manager** (or connect with FTP/FileZilla using the FTP details
   from the control panel).
3. **Clean `htdocs`.** Delete the default placeholder files inside `htdocs`.
4. **Upload the package contents.** Upload **everything inside** the package
   folder into `htdocs` — not the folder itself. Overwrite when asked.
5. **Check permissions.** In the file manager set:
   - `data/` → 755 (must be writable by PHP)
   - `data/shop.sqlite` → 644
   - `uploads/products/` → 755
   - other folders 755, files 644
6. **Run the readiness check.** Open
   `https://your-name.infinityfreeapp.com/preflight.php`. Every line must say
   `OK`, and the product count should be 8.
7. **Delete `preflight.php`** once it passes.
8. **Open the storefront** at `https://your-name.infinityfreeapp.com/` and check
   that the eight product photos load.
9. **Log in to the admin panel** at
   `https://your-name.infinityfreeapp.com/admin/login.php` using the demo
   administrator credentials supplied separately (they are not stored in the
   package).
10. **Change the demo administrator password** from **Admin → Account** if the
    site will stay online longer than the demonstration.

## 4. Troubleshooting

| Symptom | Likely cause | Fix |
| --- | --- | --- |
| Every page returns 500 | A `.htaccess` directive rejected by the host | Rename `.htaccess` to `.htaccess.off`; if the site works, compare with the packaged file and re-enable rules one block at a time |
| "The store database is not available." | `data/` not writable or the DB file missing | Set `data/` to 755, confirm it is writable, and re-upload `data/shop.sqlite` |
| Images return 404 | `assets/products/` not uploaded or renamed | Re-upload the `assets` folder, keeping lowercase names |
| Login works but the cart empties | Session directory not writable (rare) | Contact InfinityFree support; PHP sessions are supported |
| Upload of a product image fails | File larger than 2 MB or not JPEG/PNG/WebP | Resize to under 2 MB; the app validates the real image type |
| HTTPS warning on `www.` | Wildcard certificate covers the bare subdomain only | Use `https://name.infinityfreeapp.com` |

If the host blocks SQLite (it should not; it is listed as available), **do not**
switch the app to MySQL silently — the SQLite-specific code (WAL, `MAX()`,
migrations) would need a reviewed change.

## 5. Verification checklist

- [ ] `preflight.php` reports every check OK and 8 products
- [ ] `preflight.php` deleted afterwards
- [ ] Home page shows the hero and four featured products with photos
- [ ] `products.php` lists all eight products with photos, search and sorting work
- [ ] A category page (e.g. `category.php?slug=hoodies`) shows only its products
- [ ] Product detail page shows the large photo, price and stock
- [ ] Signup, login and the account page work
- [ ] Add to cart, update quantity, checkout places a COD order
- [ ] Order history and order detail show the order
- [ ] Admin login, dashboard, products, categories, orders and customers work
- [ ] Product image upload/replacement/removal works in the admin
- [ ] `data/shop.sqlite` cannot be downloaded (`/data/shop.sqlite` returns 404)
- [ ] `/inc/db.php` returns 404 or is denied
- [ ] `/.git/config` is not reachable (nothing from `.git` was uploaded)
- [ ] The site loads over HTTPS

## 6. Backups

Download `data/shop.sqlite` through the file manager before and after the
demonstration. SQLite stores everything in that one file (plus temporary
`-wal`/`-shm` files while the site is active). Keep a copy outside the hosting
account.

## 7. Security notes

- The demo database contains hashed passwords only. Change the demo
  administrator password before any long-running public use.
- Keep `data/` blocked by `.htaccess`; never place the database in a public
  folder without those rules.
- Delete `preflight.php` when finished; it exposes capability details.
- Do not upload `.git/`, `.backups/`, `tests/`, `AGENTS.md` or your personal
  local database.

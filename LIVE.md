# Live deployment

**Public URL: <https://nova-demo.alwaysdata.net>**

| Item | Value |
| --- | --- |
| Provider | [Alwaysdata](https://www.alwaysdata.com/) — Free plan, 0 €/month, no card |
| Free allowance | 1 GB disk, 256 MB RAM, ¼ CPU, 3-day rolling backups, non-profit use |
| Address | Free `alwaysdata.net` subdomain (no custom domain) |
| PHP | 8.3 (pinned from the site configuration) |
| Database | SQLite file at `~/www/data/shop.sqlite`, WAL mode |
| Uploads | `~/www/uploads/products/` (writable, PHP execution blocked) |
| HTTPS | Automatic Let's Encrypt certificate; HTTP 301-redirects to HTTPS |
| Document root | `~/www` |
| Deployed | 29 November 2026 |

## How it was deployed

1. Free Alwaysdata profile created and e-mail validated.
2. Free hosting account `nova-demo` created (plan “Free”, product 2012).
3. Site PHP version pinned to 8.3; forced HTTPS enabled.
4. `dist/nova-site-demo` uploaded over FTPS (TLS required) into `~/www`.
5. `preflight.php` reported every requirement OK (PDO SQLite, writable dirs,
   8 products, HTTPS) and was then deleted from the server.
6. The demo database was restored to its pristine state after the verification
   order was placed, so the public demo contains exactly the sample data.

## Verification performed on the live URL

- 56 functional checks: pages, photos, search/sort, categories, registration,
  login, cart, checkout, order history, order ownership, admin dashboard,
  catalog/orders/customers, live image upload/removal, order cancel/reopen,
  CSRF, blocked paths.
- 14 post-restore checks: demo data restored, test accounts and products gone.
- Real Chrome browser run over 11 desktop/mobile page states: no console
  errors, no broken images, no failed requests, mobile navigation works.
- TLS certificate validates (`ssl_verify_result = 0`); HTTP redirects to HTTPS.
- `data/`, `inc/`, `.git`, `preflight.php` and the test suite are not reachable.

## Demo accounts

The administrator and demo-customer credentials were supplied privately when the
deployment was handed over. They are **not** stored in this repository, not in
the deployment package, and not printed on the site. Change the administrator
password from **Admin → Account** after the demonstration.

## Limitations of the free plan

- Non-profit use only, 1 GB total disk (site + database + uploads).
- 256 MB RAM / ¼ CPU shared; fine for a demonstration, not for production load.
- Free accounts are addressed only by the `alwaysdata.net` subdomain.
- 3-day rolling backups — download `www/data/shop.sqlite` before risky changes.
- No custom domain, no paid add-ons, no card required.

## Maintenance

- Administration panel: <https://admin.alwaysdata.com> (login with the profile
  e-mail; the account password is used for FTP/SSH).
- FTP host for this account: `ftp-nova-demo.alwaysdata.net`, TLS required.
- To refresh the demo data, upload a clean `shop.sqlite` to `www/data/` and keep
  `uploads/products/` in sync.

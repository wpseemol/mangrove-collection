# Deploying Mangrove Collection (cPanel / Apache)

One Laravel application, one domain:

| Part | Served at |
| --- | --- |
| Storefront (Livewire) | `https://mangrove-collection.com` |
| Dashboard (React, client side) | `https://mangrove-collection.com/dashboard` |
| API | `https://mangrove-collection.com/api/v1` |
| Health check | `https://mangrove-collection.com/api-health` |

Everything is plain PHP plus built JS/CSS (`public/build`), so no Node.js is needed on the server.
Sign-in uses an HttpOnly cookie session, and the storefront, dashboard and API share one origin, so there is
no CORS or cross-domain cookie setup.

---

## 1. How a deploy works

Every push to `main` (or **Actions > Deploy > Run workflow**) runs [`deploy.yml`](.github/workflows/deploy.yml):

1. **Test:** `pnpm lint`, `pnpm build` (type-check and Vite build) and `php artisan test`. A failure stops the deploy.
2. **Build:** `composer install --no-dev`, `pnpm build`, and the production `.env` is generated from the GitHub
   secrets (`APP_URL` is always set to `SITE_URL`, `APP_DEBUG=false`).
3. **Package:** a zip with the code, `vendor/` and `public/build`. Tests, sources, `node_modules` and uploaded
   files are not included.
4. **Upload:** [`scripts/deploy/ftp-deploy.sh`](scripts/deploy/ftp-deploy.sh) snapshots the zip, uploads it
   with curl (lftp as fallback) and a one-shot receiver over FTP, then calls the receiver once over HTTPS.
   The live site is not changed during this step.
5. **Activate:** [`scripts/deploy/receiver.php`](scripts/deploy/receiver.php) extracts to a staging folder first
   (a broken upload never touches the live site). It briefly serves a static maintenance page, replaces the old
   code and `public/build`, keeps `storage/`, `public/uploads/` and the cPanel PHP handler, then runs
   `migrate --force`, `db:seed --force`, `storage:link` and `optimize`, and lifts maintenance. It deletes
   itself and the zip whatever the outcome.
6. **Check:** the workflow requests `/api-health` and fails if it is not `200`.

Deploys are serialized (`concurrency: deploy-production`), so two pushes never overlap.

---

## 2. One-time setup

### 2.1 Server (cPanel)

1. **PHP:** in **MultiPHP Manager** set the domain to PHP **8.3 or newer** (8.5 recommended).
2. **PHP extensions** (**Select PHP Version > Extensions**): `pdo_mysql`, `mbstring`, `openssl`, `tokenizer`,
   `xml`, `dom`, `ctype`, `fileinfo`, `curl`, `gd` (and `zip` or `zlib`). The receiver lists any that are missing.
3. **Database:** create a MySQL database and user and give the user all privileges.
4. **Document root:** the domain's document root stays `public_html`. The receiver writes a root `.htaccess` that
   forces HTTPS, redirects `www.` to the apex domain and serves everything from `public/`, so the source, logs
   and `.env` are never reachable.
5. **FTP account:** create (or reuse) an account that can write to the home folder.

### 2.2 GitHub secrets and variables

**Settings > Secrets and variables > Actions**

Secrets:

| Secret | Notes |
| --- | --- |
| `FTP_HOST`, `FTP_USERNAME`, `FTP_PASSWORD` | FTP login |
| `APP_KEY` | `php artisan key:generate --show`. **Never change it later** (see below) |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | MySQL |
| `DB_HOST`, `DB_PORT` | Optional (default `localhost` / `3306` from `.env.example`) |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | Optional: the first admin created by the seeder. If the password is empty, a random one is printed once in the deploy log |
| `APP_ENV_FILE` | Optional: a complete `.env` file. When set, it replaces the individual secrets above |

Variables (all optional):

| Variable | Default | Meaning |
| --- | --- | --- |
| `SITE_URL` | `https://mangrove-collection.com` | Public URL, written to `APP_URL` and used for the health check |
| `FTP_APP_DIR` | `public_html` | Site folder relative to the FTP login folder |
| `FTP_KEEP_DIRS` | the old `api.` and `dashboard.` folders | Folders (relative to the FTP login folder) that a deploy must never delete. Their `uploads` are copied into the app on the first deploy |

> **Keep `APP_KEY` safe.** SMTP, SMS and Google settings stored in the database are encrypted with it. Changing
> it makes them unreadable and signs everybody out.

### 2.3 Google sign-in

The client ID and secret are saved in the dashboard (**Settings**), not in `.env`. In Google Cloud Console add `https://mangrove-collection.com/auth/google/callback` as an authorized redirect URI.

---

## 3. Moving from the old three-app setup

The old production had a static storefront in `public_html`, the dashboard on `dashboard.` and the Laravel API on
`api.`. The first deploy of this version is safe for that layout:

- The old `api.` and `dashboard.` folders (when inside `public_html`) are **not deleted** (`FTP_KEEP_DIRS`).
- The static storefront files in `public_html` are replaced by the Laravel app.
- The **database is reused as is**: use the same `DB_*` values and the same `APP_KEY` as the old API's `.env`.
  The deploy runs only the missing migrations.
- Uploaded images are **copied** from the old API folder (`public/uploads` and `storage/app/public`) into the new
  app on the first deploy, but only when the new folders are still empty. Nothing in the old folders is changed.

Before the first deploy:

1. Take a backup (see the README: database, `uploads`, `storage/app/public`, `.env`).
2. Copy the old API's `APP_KEY` into the `APP_KEY` secret.
3. If the old API folder is **outside** `public_html` (for example `~/api.mangrove-collection.com`), set
   `FTP_KEEP_DIRS` to that folder so its uploads are found, for example
   `api.mangrove-collection.com`.

After you have checked the new site, point the `api.` and `dashboard.` subdomains elsewhere or remove them, then
delete the old folders to free space. Old links keep working: `/product?slug=...`, `/blog/post?slug=...`,
`/account/orders/details?number=...` and `/dashboard/...` are redirected by the app.

---

## 4. After the first deploy

1. Sign in at `/dashboard` with `ADMIN_EMAIL` and change the password.
2. Open **Settings** and confirm SMTP, SMS and the Google sign-in keys.
3. Publish **Privacy** and **Terms** in the dashboard CMS pages if they are empty.
4. Optional demo content (only on a new, empty shop):

    ```bash
    php artisan db:seed --class=CatalogSeeder --force
    php artisan db:seed --class=BlogSeeder --force
    ```

After editing `.env` by hand on the server, run `php artisan optimize` (the config is cached).

---

## 5. Verification checklist

1. `https://mangrove-collection.com/api-health` returns `200`.
2. `https://mangrove-collection.com/.env` and `/composer.json` return `404`.
3. `http://` and `https://www.` redirect to `https://mangrove-collection.com`.
4. Product, category and blog pages load with images; `/sitemap.xml` and `/robots.txt` work.
5. Sign in as admin; `/dashboard` opens and shows data. Sign out of one place and refresh the other.
6. Add a product to the cart and place a test order.
7. The browser console shows no errors.

---

## 6. Troubleshooting

| Symptom | Cause / fix |
| --- | --- |
| Workflow stops at **Missing secret** | `APP_KEY`, `DB_DATABASE`, `DB_USERNAME` or `DB_PASSWORD` is empty. Add it as a repository secret |
| **FTP upload failed** | Wrong `FTP_HOST`, `FTP_USERNAME` or `FTP_PASSWORD`, or the account is read-only |
| **`file size increased during transfer`** | lftp saw the local zip change mid-upload. This is an FTP transfer issue, not existing files in `public_html`. The hardened script snapshots the zip and uploads with curl (then retries via lftp). Re-run the workflow |
| Site stuck on “We are updating the site” | Activate failed after the file swap. Re-run the deploy, or remove `.deploy-maintenance.html` and restore the root `.htaccess` that rewrites into `public/` |
| **Site document root not found** | `SITE_URL` did not serve a file uploaded to the expected folder. Check `FTP_APP_DIR` and that the domain's document root is that folder |
| **PHP x.y on the site domain** | The domain runs PHP older than 8.3, or an extension is missing. Fix it in MultiPHP Manager / Select PHP Version |
| **Health check failed** | Open the site and `storage/logs/laravel.log`. Usually a wrong `DB_*` value or a missing PHP extension |
| 500 errors | Check `storage/logs/laravel.log` and cPanel > Errors. `storage/` and `bootstrap/cache/` must be writable. Never enable `APP_DEBUG` on the live site |
| "No application encryption key has been specified" | `.env` is missing or `APP_KEY` is empty |
| Images 404 under `/storage/...` | `public/storage` is not a link to `storage/app/public`. Run `php artisan storage:link` |
| Images missing after the first deploy | The old uploads were not found. Set `FTP_KEEP_DIRS` to the old API folder and copy `public/uploads` and `storage/app/public` by hand (File Manager) |
| Pages show old CSS/JS | Hard refresh. The assets in `public/build` are hashed, so new deploys get new file names |
| Everyone is signed out after a deploy | `APP_KEY` changed. Restore the original key |
| Video upload fails with 413/422 | Raise `upload_max_filesize` and `post_max_size` (MultiPHP INI Editor) |
| Changes to `.env` ignored | The config is cached: run `php artisan optimize` |

### Run the deploy by hand

If you ever need to deploy without GitHub Actions, build locally (`composer install --no-dev`, `pnpm build`),
zip the project the same way as the workflow's **Package the app** step, and run:

```bash
FTP_HOST=... FTP_USERNAME=... FTP_PASSWORD=... SITE_URL=https://mangrove-collection.com \
  bash scripts/deploy/ftp-deploy.sh app.zip public_html
```

### Local development

See the README: `php artisan serve --port=8000` and `pnpm dev`, then open `http://localhost:8000`. Use `localhost`
everywhere, not `127.0.0.1`, because cookies are per host.

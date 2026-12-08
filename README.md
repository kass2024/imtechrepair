# IMTECHREPAIR

IMTECHREPAIR is a South African electronics store and IT repair booking platform. It uses ZAR for prices and the Africa/Johannesburg time zone for business dates and appointments.

| Service | Location |
| --- | --- |
| Live storefront | [imtechrepair.com](https://imtechrepair.com/) |
| Live admin | [Admin sign-in](https://imtechrepair.com/owner/login) |
| Local storefront | [127.0.0.1:8045](http://127.0.0.1:8045/) |
| Local admin | [Local admin sign-in](http://127.0.0.1:8045/owner/login) |
| Source and release branch | [kass2024/imtechrepair, main](https://github.com/kass2024/imtechrepair) |
| Store mailbox | [info@imtechrepair.com](mailto:info@imtechrepair.com) |

The storefront supports catalog search and filters, product photos and variants, ZAR prices, WhatsApp enquiries, wishlist, cart, guest checkout, order receipts, repair bookings, and Gemini shop chat. Admin manages the catalog, images, prices, inventory, orders, refunds, repair bookings, contact messages, chat transcripts, reporting, promotions and store settings.

## Technology stack

| Layer | Technologies |
| --- | --- |
| Application | PHP 8.2+ with Laravel 12, Eloquent ORM, Blade, Artisan and Composer 2. Production uses PHP 8.3 via Namecheap cPanel. |
| Authentication | Laravel Fortify, hashed passwords, verified email and role-based permissions. Single-owner admin access with optional Google2FA-compatible authenticator enrollment. |
| Frontend | HTML, CSS, JavaScript, Tailwind CSS 4, Alpine.js CSP build, Vite 7, Inter Variable and the Lucide icon font. |
| Database | PDO SQLite for local development, MariaDB 11.4 with InnoDB and Laravel's MySQL driver in production. Laravel migrations define the schema. |
| Background jobs | Laravel database queue and cPanel cron. Encrypted email jobs, failed-job tracking and scheduled release of expired stock reservations. |
| Email | Laravel Mail and Symfony Mailer. Production submits mail to cPanel's local sendmail transport. The local preview uses Laravel's log mailer. SMTP is supported through `MAIL_*` variables. |
| External services | Google Gemini API for catalog-grounded chat, Payfast hosted checkout integration, Google Maps location embed and WhatsApp product chat links. Payfast is disabled in the current live configuration pending merchant activation. |
| Images and uploads | PHP GD with WebP for product and service images, Laravel public storage for catalog uploads and private storage for repair attachments. |
| Verification and release | PHPUnit, Mockery, Faker, Laravel Pint, Git and GitHub. Vite builds the frontend bundle. The Python release script can package a Namecheap ZIP. |

Dependencies are pinned in `composer.lock` and `package-lock.json`. On Windows, the local PHP executable is `C:\xampp\php\php.exe`. Use Node.js 22.12+ for frontend builds. PHP needs the Laravel runtime extensions, BCMath, GD with WebP, and PDO SQLite or PDO MySQL.

## Database names and credentials

| Environment | Database | Login and secret location |
| --- | --- | --- |
| Local preview | `database/database.sqlite` | SQLite uses a local file, with no database username or password. The file is relative to the project directory. |
| Automated tests | `:memory:` | SQLite in memory. PHPUnit sets this in `phpunit.xml`. |
| Live | `visawgnz_imtechrepair` on `localhost:3306` | MariaDB user `visawgnz_imtechapp`. Its `DB_PASSWORD` is in the private `$HOME/.imtechrepair/app/.env` on cPanel. |

The following command displays the database password in the private cPanel Terminal.

```sh
cd "$HOME/.imtechrepair/app"
grep '^DB_PASSWORD=' .env
```

The admin username is `info@imtechrepair.com`. The application stores the admin password as a hash in the database. Use the existing password or the **Forgot your password?** link. On a new installation, `php artisan store:owner info@imtechrepair.com` prompts privately for the initial password after the role seed has run. The live account is already provisioned.

Keep `APP_KEY`, `DB_PASSWORD`, `GEMINI_API_KEY`, Payfast merchant secrets, SSH credentials and any SMTP password in the private environment or the hosting account's password manager. `.env.example` documents the variable names with empty secret fields. The repository is public.

See the [database schema](DATABASE_SCHEMA.md) for tables and relationships and the [backup and restore guide](BACKUP_RESTORE.md) for recovery.

## Run locally

The Windows workspace is `C:\methode-backup\water_level\E-commerce`. For a fresh checkout, install dependencies and compile the assets.

```sh
composer install
npm ci
npm run build
```

Copy `.env.example` to `.env` on a fresh install. Set the following values and remove the example MySQL database variables when using SQLite.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8045
DB_CONNECTION=sqlite
SESSION_SECURE_COOKIE=false
QUEUE_CONNECTION=database
MAIL_MAILER=log
MAIL_FROM_ADDRESS=preview@example.test
STORE_CONTACT_RECIPIENT=info@imtechrepair.com
STORE_REQUIRE_STAFF_MFA=false
PAYFAST_ENABLED=false
```

Create the empty `database/database.sqlite` file on first use. Then initialize and start the app.

```sh
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan store:owner info@imtechrepair.com
php artisan serve --host=127.0.0.1 --port=8045
```

Use the existing `APP_KEY` and database when reopening an installed copy. Start `php artisan queue:work --stop-when-empty` to write locally queued email to the application log. Follow the [installation guide](INSTALLATION.md) for Windows commands and the [owner guide](ADMIN_USER_GUIDE.md) for admin workflows.

## Deploy to Namecheap cPanel

The private Git checkout is `$HOME/.imtechrepair/app`. The public document root is `$HOME/imtechrepair.com`. Its front controller boots Laravel from the private checkout and uses the document root for public assets. The private application directory holds `.env`, Composer dependencies, private uploads, logs and framework state. HTTPS is configured for the domain.

### Release from GitHub

1. Build with `npm ci` and `npm run build`, then run `php artisan test`. Commit the code and compiled `public/build` assets and push the release to GitHub `main`.
2. Back up the live database and persistent uploads outside the document root. Check the private checkout with `git status --short`. Compare existing changes before updating.
3. Fetch and fast-forward to the verified release commit. If Composer dependencies changed, run `composer install --no-dev --optimize-autoloader` using the same PHP version as the site.
4. Copy the new Vite hashed assets to the live document root, then replace the manifest. Sync changed source-controlled images or other public assets when the release includes them. Preserve the live `index.php` shim and runtime uploads.
5. Apply pending migrations, rebuild Laravel caches, and verify that local `HEAD`, GitHub `main`, and cPanel `HEAD` match.

```sh
cd "$HOME/.imtechrepair/app"
git status --short
git fetch origin main
git merge --ff-only origin/main

web="$HOME/imtechrepair.com"
mkdir -p "$web/build/assets"
cp -a public/build/assets/. "$web/build/assets/"
cp public/build/manifest.json "$web/build/manifest.json.new"
mv "$web/build/manifest.json.new" "$web/build/manifest.json"

/usr/local/bin/php artisan migrate --force
/usr/local/bin/php artisan optimize
/usr/local/bin/php artisan migrate:status
git rev-parse HEAD
```

Use the [Namecheap deployment guide](DEPLOYMENT_NAMECHEAP.md) for first installation, document-root and upload configuration, or the ZIP release workflow. See [payment integration](PAYMENT_INTEGRATION.md) for Payfast sandbox and merchant setup and [shop chat](STORE_CHAT.md) for Gemini deployment.

### Mail and scheduled work

The live values are `MAIL_MAILER=sendmail`, `MAIL_FROM_ADDRESS=info@imtechrepair.com`, and `QUEUE_CONNECTION=database`. `STORE_CONTACT_RECIPIENT` defaults to `info@imtechrepair.com`. The contact form stores each enquiry under **Admin → Messages**, queues the full enquiry to the contact mailbox with the customer's email as Reply-To, and queues a separate receipt to the customer.

The production cron runs Laravel's scheduler every five minutes.

```cron
*/5 * * * * /usr/local/bin/php /home/visawgnz/.imtechrepair/app/artisan schedule:run >> /home/visawgnz/.imtechrepair/app/storage/logs/scheduler.log 2>&1
```

Use `/usr/local/bin/php artisan schedule:list` and `/usr/local/bin/php artisan queue:failed` in the private checkout to inspect delivery. After changing private environment settings, run `/usr/local/bin/php artisan optimize` to rebuild cached configuration.

### Verify the release

- Check the [health endpoint](https://imtechrepair.com/up), storefront, catalog images and admin sign-in.
- Submit a clearly labelled contact test and check that the enquiry appears under **Admin → Messages** and arrives in the configured mailbox.
- Validate cart, checkout, booking and chat using the intended payment and Gemini environments.
- Keep database backups, uploads, secrets and runtime logs outside the public web root and Git. Use the [backup and restore guide](BACKUP_RESTORE.md) for recovery.

Run `php artisan test` for the local suite. The concurrency check against MariaDB requires a disposable test database. See [testing](TESTING.md) and [security](SECURITY.md).

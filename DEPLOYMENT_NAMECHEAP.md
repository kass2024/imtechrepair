# Namecheap cPanel deployment

Confirm the exact hosting plan before directing traffic to it. Verify PHP 8.2+ on both the web and CLI, Composer or the bundled production dependencies, PDO MySQL, GD with WebP, BCMath, Laravel's base extensions, HTTPS, outgoing mail and HTTPS to Payfast, cron, document-root control and file-upload settings. Configure PHP's `upload_max_filesize` to support a 4 MB image and choose `post_max_size` for the planned number of images per request. [Namecheap PHP extensions and limits](https://www.namecheap.com/support/knowledgebase/article.aspx/9697/2219/php-modules-limits-and-extensions-on-shared-hosting-servers/) · [Namecheap SSL setup](https://www.namecheap.com/support/knowledgebase/article.aspx/804/33/ssl-certificate-activation-and-installation-for-domains-hosted-on-namecheap-hosting-servers/)

## Files and database

1. Create a cPanel database and a database user for this store. Keep the application's database separate from other sites.
2. Extract the release into a private directory such as `/home/CPANEL_USER/imtechrepair`. Set the domain document root to that directory's `public` folder when cPanel supports it. Preserve `public/.htaccess`. Enable HTTPS and check Apache rewrite behavior.
3. If the primary domain must use `public_html`, copy the **contents of public** to `public_html`. Keep the application, vendor, storage, environment and database backups in the private application directory. Point the front controller's three private references at `dirname(__DIR__).'/imtechrepair/storage/framework/maintenance.php'`, `dirname(__DIR__).'/imtechrepair/vendor/autoload.php'` and `dirname(__DIR__).'/imtechrepair/bootstrap/app.php'`. Set Laravel's public path before handling the request or creating links, using `$app->usePublicPath(__DIR__)` in the public controller. Copy built assets to the actual public directory and retain the private app's copy for CLI operations. Use a cPanel symlink from `public_html/storage` to `/home/CPANEL_USER/imtechrepair/storage/app/public`. Alternatively, create a public upload directory in the domain document root, restrict script execution there, and set `STORE_PUBLIC_UPLOAD_ROOT` in the private `.env` to that absolute path.
4. If serving symlinks is unavailable, ask support whether it can enable an approved alias to the public image directory. As a manual fallback on owner-operated shared hosting, mirror only `storage/app/public` into `public_html/storage` after each asset change, including deletions. Keep the directory non-executable and keep private booking photos in private storage.
5. Create `.env` in the private application directory from the example. Set the real HTTPS URL, database, mail and gateway configuration. Keep `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`. The live site uses `STORE_REQUIRE_STAFF_MFA=false` for optional authenticator enrollment. Keep private files owned by the cPanel account. Grant PHP write access to `storage` and `bootstrap/cache`, using the host's account ownership and permissions.

The production ZIP includes the Composer runtime vendor directory and compiled assets. Configure the Gemini key in the target environment when enabling [Store chat](STORE_CHAT.md). If updating from source, run the following from the private app folder with the cPanel PHP version. Use `php /path/to/composer.phar` if Composer is available only as a PHAR. [Composer on Namecheap shared hosting](https://www.namecheap.com/support/knowledgebase/article.aspx/9977/29/how-to-install-composer-on-shared-servers/)

```sh
composer install --no-dev --optimize-autoloader
php artisan key:generate               # new environment only
php artisan migrate --seed --force     # first install
php artisan storage:link               # direct Laravel public root
php artisan store:owner owner@example.com
php artisan optimize
```

When upgrading to the business card and workshop release, run `php artisan db:seed --class=StoreDetailsSeeder --force` after migrating and before optimizing. This adds categories and workshop repairs while preserving existing records.

After migrating to the catalog and WhatsApp release, run `php artisan db:seed --class=StarterCatalogSeeder --force` to add the enquiry catalog. Existing products are preserved. New products are created with the supplied starting prices in ZAR and zero stock. The price migration fills missing prices on the starter products of an existing installation. Existing selling prices are preserved.

Shop chat transcripts and the staff inbox are available after the chat migration. See [Shop chat setup](STORE_CHAT.md) for verifying the assistant and checking the inbox.

Upload the public catalogue assets before running the missing-photo migration. Manage the footer profile links under **Admin → Settings → Social media links**.

During routine deployments, use `php artisan migrate --force`, then `php artisan optimize`. Preserve the production application key and runtime directories. If interactive SSH is unavailable, use cPanel Terminal or ask the host operator to run the Artisan commands through a private shell. A one-time cPanel cron can run migrations with the account's PHP CLI and write output to a private log. Remove it after verifying `php artisan migrate:status`. Initial owner creation needs an interactive shell. Request account-level shell access or support to run it. Avoid web-accessible setup or migration endpoints.

## Jobs and validation

Namecheap documents a five-minute minimum interval for shared-hosting cron. Use the actual PHP CLI path and verify the scheduler and queued job entries on the selected plan. [Namecheap cron guidance](https://www.namecheap.com/support/knowledgebase/article.aspx/9453/29/how-to-run-scripts-via-cron-jobs/)

```cron
*/5 * * * * /actual/path/to/php /home/CPANEL_USER/imtechrepair/artisan schedule:run >> /home/CPANEL_USER/imtechrepair/storage/logs/scheduler.log 2>&1
```

The scheduler expires stale stock holds and processes the database queue with a bounded worker. Inspect `php artisan schedule:list`, `php artisan queue:failed` and scheduler logs. Rotate scheduler and application logs privately.

Verify `/up`, the storefront, an uploaded product image, catalog search, guest checkout, an on-site request, owner sign-in, private attachment access, contact form delivery to the configured mailbox, sitemap, the real WhatsApp number and the Payfast sandbox checklist before launch. Request `/.env`, `/composer.json`, and a guessed private photo URL in staging and verify that they are inaccessible. Confirm available resources and request limits with the host. Test backup restoration before using the store for real orders.

## Rebuild the release archive

From the source checkout, build with `npm ci` followed by `npm run build`. Then run `python scripts/build-release.py` from the project directory. On this Windows workspace use `py -3 scripts/build-release.py --php C:\xampp\php\php.exe --composer-phar .composer.phar --enable-zip`. The release command uses a clean staging directory, installs locked production dependencies and writes the archive to `dist`.

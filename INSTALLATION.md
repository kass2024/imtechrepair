# Installation

Use PHP 8.2 or newer with Composer 2 and Node.js 22.12+ for the frontend build. PHP needs the standard [Laravel extensions](https://laravel.com/docs/12.x/deployment#server-requirements), PDO SQLite for the quick start or PDO MySQL for a MySQL/MariaDB install, plus GD with WebP and BCMath. If PHP is not on PATH on Windows, substitute its absolute path. XAMPP on this workspace provides `C:\xampp\php\php.exe`. Use `npm.cmd` in PowerShell if the PowerShell npm shim is disabled.

## Local preview

Install dependencies and compile the frontend.

```sh
composer install
npm ci
npm run build
```

Copy `.env.example` to `.env` if it does not exist. For local SQLite, set these values and remove the example MySQL settings, particularly `DB_DATABASE`.

```dotenv
APP_ENV=local
APP_URL=http://127.0.0.1:8045
DB_CONNECTION=sqlite
SESSION_SECURE_COOKIE=false
MAIL_MAILER=log
MAIL_FROM_ADDRESS=preview@example.test
PAYFAST_ENABLED=false
```

Create an empty file at `database/database.sqlite` for a new database. For MySQL or MariaDB, create a dedicated database and account and use the example database variables.

```sh
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan db:seed --class=DemoStoreSeeder
php artisan serve --host=127.0.0.1 --port=8045
```

Generate the key only for a new installation. `DemoStoreSeeder` is optional and provides illustrative sample product records and collection payment for the local preview. Open **Admin sign-in** at /owner/login after starting the local server. Select **Create the first owner account** to choose your password. Alternatively create the owner from the terminal with php artisan store:owner owner@example.test. After signing in, use **Security** to enroll and confirm your authenticator. For local email testing, start a worker and inspect the local Laravel log.

```sh
php artisan queue:work --stop-when-empty
php artisan test
```

For storefront changes, rerun `npm run build` or use `npm run dev` during development. To reset cached application configuration after local changes, run `php artisan optimize:clear`.

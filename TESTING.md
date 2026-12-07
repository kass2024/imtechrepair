# Testing

## Automated checks

Run `npm ci`, `npm run build` and `php artisan test`. The feature suite uses an ephemeral SQLite database by default. It covers search and publication state, registration and password reset, authorization, cart persistence and merging, duplicate checkout, pricing and stock changes, coupon/tax/delivery totals, invoice download, reservations, offline payment, mocked Payfast notifications, booking scheduling, private images, order progress and refunds.

To run the full suite on MariaDB, create a **disposable** database with a name ending in `_qa`, set `DB_CONNECTION=mysql` and the connection variables for that database in the test shell, and set `RUN_MYSQL_RACE=1`. Run `php artisan test`. The QA suite rebuilds that schema. The concurrency test uses two PHP processes and row locks against the final available unit. Never point the test suite at production data.

## Browser and accessibility checks

The local browser verification uses the sample catalog. Confirm desktop and mobile navigation, keyboard search suggestions, cart changes, the checkout review layout and the on-site fee and fields when the selected service changes. The automated scan covers the homepage, catalog, a product, services, booking, contact and login using axe-core WCAG A and AA rules. Automated coverage does not establish whole-site conformance.


With the local sample catalog and server running, install the QA-only packages without changing the production lock. Set BROWSER_BIN to your Chrome or Edge executable if it is outside the default Windows Edge location.

    npm install --no-save --package-lock=false playwright-core axe-core
    node scripts/browser-qa.mjs
    node scripts/accessibility-qa.mjs

Screenshots from the workflow check are written to the ignored dist directory.
## External acceptance checks

Run a hosted Payfast sandbox payment against the externally reachable callback. Verify SMTP delivery to approved test recipients, HTTPS and document-root protection on the selected cPanel account, the published business WhatsApp link, refund handling in Payfast and backup restoration. See [Project status](PROJECT_STATUS.md) for what ran in this workspace.

# Database schema

The migration files are the schema source. Production targets MySQL or MariaDB with InnoDB. SQLite supports a zero-configuration local preview and fast tests. Monetary fields use integer cents and tax percentages use basis points. Business date ranges and booking input are interpreted in the South Africa time zone and stored in UTC.

```mermaid
erDiagram
    users }o--o{ roles : assigned
    roles }o--o{ permissions : grants
    users ||--o{ addresses : saves
    users ||--o| carts : owns
    users ||--o{ wishlists : saves
    categories ||--o{ products : groups
    brands ||--o{ products : labels
    products ||--o{ product_variants : offers
    products ||--o{ product_images : displays
    products ||--o{ inventory_movements : records
    users o|--o{ orders : places
    coupons o|--o{ orders : discounts
    orders ||--|{ order_items : contains
    orders ||--o{ order_status_histories : tracks
    orders ||--|| payments : has
    payments ||--o{ payment_webhook_events : verifies
    payments ||--o{ refunds : records
    orders ||--o{ return_requests : receives
    service_offerings ||--o{ bookings : receives
    users o|--o{ bookings : requests
```

- Guest carts live in Laravel sessions. Signed-in carts persist in `carts` and store keyed product/variant quantities. Wishlist entries and account addresses are related to the user.
- An order snapshots item SKU, name, price and quantity plus delivery, coupon, tax and total. The random checkout UUID has a unique index. Receipt tokens are separate from display references.
- Available stock excludes items reserved when orders are placed. Orders carry reservation-expiry and stock-release timestamps, with signed ledger movements for reservation, release and owner adjustment. The checkout transaction locks relevant product and variation rows. Payment state and fulfilment state have separate records.
- Payfast callback fingerprints deduplicate callbacks. Provider references support reconciliation. A unique gateway/payment reference and order-scoped payment row protect normal payment attribution. Refunds have a separate ledger and bounded totals.
- Booking records contain contact details, mode, issue, fee snapshot, requested/confirmed time and optional private image path. No card numbers, PINs or CVVs are stored.
- Support content, draft policies, announcements, settlement options, delivery rates, brand settings, invoices and notifications all use the shared store schema. Laravel runtime migrations provide sessions, cache locks, jobs, failed jobs, password resets and notifications.
- Maintain new schema changes in a migration. Check local and target migration sets before changing production.

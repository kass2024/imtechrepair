# Backups and recovery

Back up the dedicated store database, `storage/app/public`, `storage/app/private`, private environment settings, deployed release information and the production application key. Use cPanel Backup or an account-level database dump and a private encrypted file transfer. Store backups outside every web root, restrict permissions and keep an encrypted off-site copy. Set retention through the owner’s approved policy. A backup includes customer data and may contain uploaded fault photos.

## Restoration test

1. Select a backup and record its UTC timestamp, archive hash and release version. Create an isolated database and private staging directory.
2. Verify the file archive and import the SQL dump into the isolated database. Restore the upload directories and apply the corresponding release. Keep test gateway and mail credentials in the staging environment. Pair encrypted records with the original app key for recovery.
3. Verify migration status with `php artisan migrate:status`. Compare row counts for products, order items, orders, payments and bookings with the backup. Open a sample catalog image and a private booking attachment as an authorized test user.
4. Take the staging site through an order receipt, booking receipt, owner sign-in and restore of the scheduler configuration. Record the recovered timestamp and time to restore.

For an application rollback, restore the prior release and assets, then clear and rebuild the Laravel caches. Check migration compatibility. If a schema change requires data rollback, coordinate recovery from the verified pre-deploy snapshot and account for records added since the backup. Preserve the original database and uploads until the recovered system is verified.

# Operations guide

For the person who installs and looks after the software. New installation: see the main [README](../README.md).

## Go-live checklist

- [ ] In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, correct `APP_URL`, `APP_TIMEZONE=Asia/Dhaka`
- [ ] The database has its own user with a password (not `root` without one)
- [ ] **Change the passwords of `admin`, `manager` and `cashier`**, or make new accounts and switch these off
- [ ] No sample data: start with an empty database, run `php artisan migrate --force`, then `php artisan db:seed --class=ShopSetupSeeder --force` (roles, three staff accounts, settings, units and the walk-in customer)
- [ ] Settings: shop name, address, BIN, VAT rate, invoice prefix, highest cashier discount
- [ ] Nightly backup works, and copies are kept outside this computer
- [ ] Test sale, return and receipt on the shop's own printer

## Upgrade

Do this when the shop is closed.

```bash
php artisan pos:backup
php artisan down
# put the new code in place, then:
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan optimize
php artisan up
```

`optimize` also prepares the pages in advance. Without it, two people opening the same page for the first time on Windows can cause a one-off error.

If something goes wrong: put the old code back and restore the backup.

## Backup

- By hand: Settings > Backups > Back Up Now, or `php artisan pos:backup`
- Every night at 23:30, if the scheduler runs. On Windows, make a task in Task Scheduler that repeats every minute:
  - Program: `C:\xampp\php\php.exe`
  - Arguments: `artisan schedule:run`
  - Start in: the project folder
- The computer must be on at 23:30. If the shop closes earlier, change the time in `routes/console.php`.
- Files: `storage/app/backups`. The newest 30 are kept (`BACKUP_KEEP`). If `mysqldump` is not found, set `MYSQLDUMP_PATH`.
- Product pictures and the logo are not in the backup. Copy the `public/uploads` and `storage/app/public` folders now and then.
- **A backup on the same disk is lost with the disk.** Copy it to a pen drive or cloud storage every week.

## Restore

Restoring replaces everything entered after the backup. Make a new backup first, and try the file in an empty database:

```bash
gzip -dc storage/app/backups/pos-YYYYMMDD-HHMMSS.sql.gz | /c/xampp/mysql/bin/mysql -u USER -p DATABASE
```

(Git Bash. On plain Windows, unpack the file with 7-Zip and import it in phpMyAdmin.)

## Month end

1. Close all drawers and enter all expenses and purchases of the month.
2. Settings > Month Closing & Tally: check the figures, then Close Month.
3. Download the Tally XML for the month. **Import the first file into a test company in Tally**, not into the real books.

## Problems

| Sign | Look at |
| :--- | :--- |
| "Open your cash register shift first" | The user has no open drawer: Cash Drawer > open |
| "The books are closed up to ..." | The date is in a closed month |
| "The total has changed" | A price changed: refresh the POS page |
| Page shows "403" | The role does not have this permission |
| Page shows "500" | Last lines of `storage/logs/laravel.log` |

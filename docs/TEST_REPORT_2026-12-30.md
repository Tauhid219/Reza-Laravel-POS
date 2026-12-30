# Test report, 2026-12-30

Environment: Windows 11, PHP 8.3.36, MariaDB 10.4.32 (XAMPP), Laravel 12, Google Chrome.

## Automated tests

| Database | Before (282fe58) | After |
| :--- | :--- | :--- |
| MariaDB | 58 passed, **21 failed** | **122 passed** (657 assertions) |
| SQLite | 79 passed | 121 passed, 1 skipped (backup needs MariaDB) |

New test files: `CheckoutRulesTest`, `ReturnVoidTradeInTest`, `MoneyAndBooksTest`, `AccessAndAdminTest`, and a rewritten `RegistrationTest`. Older tests were changed only where a rule changed on purpose: drawer must be open for cash, no sign-up, no self-deletion, cashiers return to the drawer page after closing.

## In the browser (on an upgraded copy of the database)

- Cash sale, second sale without reloading, split payment with 5% discount, trade-in, hold and recall, barcode entry
- Refused as intended: credit for a walk-in customer, credit for a customer without permission, a changed total
- Return, cancellation, purchase, supplier payment, settings, bulk price preview, menus and dialogs
- 45 pages opened as Admin: no JavaScript error and no server error
- Six pages at phone width: nothing wider than the screen

## Other checks

| Check | Result |
| :--- | :--- |
| 10 sales sent at once from two servers, 4 pieces in stock | 4 sold, 6 refused, no duplicate invoice number |
| Upgrade of a copy, then of the local database | Stock, dues and counts unchanged; ledger equals stock |
| Backup restored into an empty database | Works; product count and stock equal |

## Not tested

- Import into real Tally. Only the structure and the balance of every voucher were checked.
- Real receipt, barcode and cash-drawer hardware; barcode scanner (typing the code plus Enter was tested)
- Heavy use: many thousands of products or sales
- The nightly backup through the Windows Task Scheduler
- An independent security test

## Run the tests

```bash
php artisan test --parallel --processes=4
```

For MariaDB, create an **empty** database first and never use the shop's own: the tests erase it. In Git Bash:

```bash
DB_CONNECTION=mysql DB_DATABASE=reza_laravel_pos_test php artisan test --parallel --processes=4
```

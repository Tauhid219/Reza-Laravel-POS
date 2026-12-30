# Project plan

Updated: 2026-12-30

## Goal and scope

A point-of-sale system that can be handed to a real shop: **one shop, one branch, electronics plus general retail**, in Bangladesh (৳, VAT, bKash/Nagad/Rocket). Decided on 2026-12-30.

Not in scope: several branches or warehouses, online shop, payroll, full double-entry accounting.

## Status

| Step | Content | Status |
| :--- | :--- | :--- |
| Roadmap phases 1-4 | Credit control, serial/IMEI, warranty/RMA, stock audit, dead stock, bulk price | Done 2026-11-05 |
| 1. Fix problems | See [AUDIT_2026-12-30.md](AUDIT_2026-12-30.md) | Done 2026-12-30 |
| 2. Urgent features | Returns, cancellation, expenses, net profit, supplier payment, stock history, split payment | Done 2026-12-30 |
| 3. Roadmap phase 5 | Trade-in, month closing, Tally XML | Done 2026-12-30; Tally import not yet tried in Tally |
| 4. "Later" list | Purchase return, brands, activity log, Excel (CSV), backup | Done 2026-12-30 |
| 4. "Later" list | SMS | **Not done**: needs the client's choice of SMS provider and an account |

## Before the first client goes live

1. Import a Tally XML file into a test company with the client's accountant.
2. Print on the client's own receipt printer and barcode printer.
3. Work through the go-live checklist in [OPERATIONS.md](OPERATIONS.md).

## Backlog

| Item | Why it matters | Note |
| :--- | :--- | :--- |
| SMS for dues and receipts | Often requested | Provider needed |
| Weighted average cost | Profit is more exact when purchase prices change | Today the latest purchase cost is used |
| Editing roles on screen | Each shop divides work differently | Roles page is view only; defaults are in `app/Support/Permissions.php` |
| Serial numbers in stock audits | An audit changes the quantity of a serial-tracked item but not which serial is missing | Until then, check serials by hand |
| Buying back a serial that was returned to a supplier | The same serial cannot be entered a second time | |
| Bengali screens | Counter staff may prefer it | Screens are in English |
| Replace Bootstrap 4 theme | The theme and the pages use different Bootstrap versions | Bridged by `public/css/bs5-compat.css` and `public/js/bs5-compat.js` |
| Remove unused files | Old sign-up and delete-account pages are no longer reachable | `auth/register`, `RegisteredUserController`, `delete-user-form` |

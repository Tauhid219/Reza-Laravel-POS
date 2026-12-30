# Decision records

Each entry: the decision, the reason, and what it costs. All dated 2026-12-30.

## 1. The server works out every amount
The browser's total is only compared with the server's; a difference above ৳0.05 is refused. **Why:** anything in a browser can be changed. **Cost:** if a price changes while the POS page is open, the cashier must refresh.

## 2. Every stock change goes through one service and leaves a row
`StockService::move()` is the only code that changes `products.stock_quantity`; `stock_movements` holds the history. **Why:** "why is the stock 7?" must always have an answer. Existing stock got an "opening" row.

## 3. Every movement of money goes into one ledger
`cash_transactions`, plus for money in and minus for money out. Expected cash in a drawer = opening float + its cash rows. **Cost:** cash sales need an open drawer.

## 4. A return is counted on the day it happens
It does not change the figures of the day of sale. **Why:** closed months must stay as they were. An unpaid due is cleared first; only the rest is paid back. Damaged goods do not go back into stock and stay as a cost.

## 5. Cancelling is not returning
Cancelling (Admin only) is for a sale entered by mistake and reverses all of it. It is refused if the sale has returns, its serial has moved on, its trade-in item was sold, or its month is closed. The invoice is kept and marked CANCELLED.

## 6. A trade-in is payment in kind
The bill keeps its full value and VAT; the old item pays part of it and enters stock as a new "(Used)" product at the agreed value. A registered customer is required, so there is a record of who handed the item over. The value cannot exceed the bill, so the shop never pays cash out this way.

## 7. VAT is never income
Net profit = sales without VAT − returns − cost of goods − expenses ± stock audit differences.

## 8. Cost price = latest purchase cost
Kept from the earlier version. **Cost:** profit is slightly off when purchase prices change. Weighted average is in the backlog.

## 9. Closing a month locks it
Nothing dated in or before the last closed month can be added, changed or cancelled. Only the latest closed month can be reopened, with a reason that is written to the activity log.

## 10. Permissions are defined in one place
`app/Support/Permissions.php`. Upgrades only grant permissions that are new, so a shop's own changes are kept. Cashiers cannot change prices, give more than the set discount (10% by default), see cost or profit, or grant credit.

## 11. A sale has a token
The POS sends a unique token with each sale. Sending it twice, after a network failure for example, returns the first sale instead of making a second.

## 12. Excel = CSV, PDF = the browser's print dialog
**Why:** no extra libraries to maintain. Text that Excel could run as a formula is made harmless.

## 13. A bridge between Bootstrap 4 and 5
A small CSS and JS file supplies what the pages expect. **Why:** rewriting some 50 pages would risk more than it gains now.

## 14. No self-registration, no deleting one's own account
Staff accounts are made and switched off by an administrator. Sales refer to the staff member, so accounts are deactivated, not deleted.

# Changelog

## Unreleased: 2026-12-30

### Added
- Sale return with refund, and cancelling a sale entered by mistake
- Split payment on the POS screen: cash, card, bKash, Nagad, Rocket, bank
- Trade-in of an old item at the counter
- Expenses, and net profit in the profit and loss report
- Payment of supplier dues, return of goods to a supplier
- Customer and supplier statements with running balance
- Cash in and cash out of the drawer
- Stock movement history, brands, activity log
- Month closing, Tally XML export
- Backup from the screen and every night, Excel (CSV) download of reports
- Highest discount a cashier may give (Settings)

### Changed
- **A cash sale now needs an open drawer**
- **Cashiers and managers see only the pages their role allows**
- Invoice and document numbers run in order for each day
- Dhaka time is used everywhere
- Serial-tracked products start with stock 0 and are filled by a purchase

### Removed
- Public sign-up page; deleting one's own account

### Fixed
- All problems listed in [AUDIT_2026-12-30.md](AUDIT_2026-12-30.md)
- A serial could have two open warranty claims
- Pages were wider than the screen on phones
- Demo passwords were shown on the login page in production

### Upgrade
Eight database migrations, four of them from November. See "Upgrade" in [OPERATIONS.md](OPERATIONS.md).

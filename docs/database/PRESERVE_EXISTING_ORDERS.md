# Keep existing order tables

The three September migrations were pending on the checked local database. They
have been moved to `docs/database/retired-migrations` so Laravel will not run them.
No database rollback was run and no existing data was deleted.

The replacement is
`2026_10_09_000000_extend_orders_without_recreating_tables.php`.
It alters the existing `orders` table, keeps its IDs and legacy columns, keeps
all `order_details` rows, and creates `order_items`. It also adds the stock,
payment and delivery fields and creates coupons, reviews and wishlists needed
by the current backend. Foreign keys on the new tables use restrictive deletes
to avoid SQL Server multiple cascade paths. The old product link on orders
becomes nullable and uses SET NULL instead of deleting the order.

## Before running

1. Back up the application database, including data and structure.
2. Stop the local web server and other applications that write to this database.
3. Run `php artisan migrate:status`. Use this replacement only if the three
   September migrations have NOT already run on that database.
4. Run:

```powershell
php artisan migrate --path=database/migrations/2026_10_09_000000_extend_orders_without_recreating_tables.php
```

Do not run `migrate:fresh`, `migrate:reset` or the retired migrations.
Do not run a full seeder merely to update the schema.

## Old records

The checked database had 31 orders and 7 order details. Orders with a detail
copy their buyer, address, status and date into the added columns. Orders without
a detail remain in place with an empty buyer and date. No account is guessed.
Each original order gets an order item using its original product and quantity.
Prices are reconstructed from current product prices, not historical prices
that were never stored. Stock remains the new column default of 100; it is not
a reconstructed inventory history.

If an order has multiple detail records, the lowest detail ID keeps the original
order ID. Each extra detail gets a new order with the same product and quantity,
and its own buyer, address, status and date. Only that detail's order_id changes.
No detail is deleted. The original order IDs remain, with extra IDs for splits.
The preserved order_details rows are legacy reference data; new checkout orders
use orders and order_items and do not also write order_details.

The replacement blocks automatic rollback to avoid losing new multi-item orders.
Restore the pre-migration backup if you need the exact old database. MySQL table
changes are not fully transactional. If a migration fails partway through, do
not blindly rerun it; restore the backup or inspect and repair the partial state.

The replacement and admin pages passed 6 tests on in-memory SQLite. It has not
been executed against the local MySQL database or verified on SQL Server.

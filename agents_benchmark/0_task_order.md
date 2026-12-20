# Task Order and Relationships

Work in this order. Each task builds on the previous one.

| # | File | Task |
|---|---|---|
| 1 | `agents_benchmark/1_purchase_order.md` | Purchase orders, suppliers, receiving, print/email |
| 2 | `agents_benchmark/2_multiple_pricing.md` | Price lists for customers, employees, groups |
| 3 | `agents_benchmark/3_weight_products.md` | Products sold and stocked by weight (kg) |
| 4 | `agents_benchmark/4_shelf_tags.md` | Scan products into a temporary batch and print shelf tags (price, barcode, name) |
| 5 | `agents_benchmark/5_bugs_collection.md` | Open list of known bugs and gaps (translations, stock casting, tests) |

## How they relate

**1 ↔ 3 (strong dependency):** Purchase order quantities and receipts must support decimal weights. Build task 1 with `decimal(12,3)` quantities and a unit field, or task 3 will require rewriting PO lines.

**2 ↔ 3 (strong dependency):** Price lists must support per-kg prices and quantity breaks in kg. Price resolution must not assume integer quantities.

**1 ↔ 2 (light dependency):** Purchase costs from task 1 are the input for any cost-plus pricing in task 2 (phase 3). Not needed for task 2 phase 1.

## Shared changes to plan once

- `inventory_transactions.quantity` and `invoice_items.quantity`: integer → decimal(12,3). Should be done in task 1 so tasks 2 and 3 inherit it.
- Unit of measure on products (`sale_unit`). Introduced in task 1 or 3; it is needed by both.

## Production rollout (app is live)

Each task is a separate release. Announce before each one.

- **Shared migrations:** the integer → decimal(12,3) change on `inventory_transactions.quantity` is done once, in task 1. It affects API output for all products, so it needs a client check and a staff announcement.
- **Before each release:** `mysqldump` backup, test migration on a copy of the database, low-traffic window, a rollback plan.
- **Task 1 announcements:** new Suppliers and Purchase Orders screens; new products are created when a PO is confirmed as received; supplier emails go out from the app; queue worker must be running.
- **Task 2 announcements:** prices can differ per customer or employee. Assigning a price list changes real charges. Staff must know which price applies to whom.
- **Task 3 announcements:** weight-based products; weight input on sales; decimal quantities may appear in reports and printed invoices.
- **Task 4 announcements:** scanner gets a tag mode; tags must be reprinted when prices change; tag batches are per user and temporary.
- **Rollback:** task 3's decimal change is not reversible once weight sales exist without truncating weights. Plan accordingly.
- Detailed warnings are in section "Database changes" of each task file.

## Database rules (apply to all tasks)

- **New tables:** created with a new migration file, one per table.
- **Changes to existing tables:** the original `create_*` migration is edited so fresh installs match. No new migration is created to alter an existing table.
- **Production:** migrations already ran there, so edited migrations do not re-run. Every change to an existing table is also written in `database_update.sql` (root), which is run once on production.
- **Deploy order:** back up with `mysqldump`, run `php artisan migrate` (new tables), then run `database_update.sql`.
- Each task file lists its changes to existing tables, and they must match `database_update.sql`.

## Naming note

The file numbers follow the task order above (task 1 = purchase orders, task 2 = multiple pricing, task 3 = weight products). The example you gave (`1_multiple_pricing`) would put pricing first; tell me if you want that order instead and I will rename the files.

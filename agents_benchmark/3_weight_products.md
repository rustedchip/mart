# Task 3 — Weight-Based Products

Status: PLAN — for review. No code written yet.

## 1. Goal

Some products are sold, bought, and stocked by weight (e.g. kg), not by unit count. For these products:

- Price is per unit of weight (e.g. price per kg), not per piece.
- Stock is tracked in weight (e.g. 25.350 kg on hand).
- Purchase orders are placed and received by weight, with cost per kg.
- Invoices and sales take the weight as the quantity, and the total = weight × price per kg.
- Weights are entered manually or read from a scale.

## 2. Current state (from codebase review)

- `inventory_transactions.quantity` is **integer**.
- `invoice_items.quantity` is **integer**.
- Stock is calculated as sum(purchase) − sum(sell) on those integer quantities.
- Products have no unit of measure field.

These integer columns block decimal weights and must change for this task.

## 3. Core model

### Unit of measure on products
- `inventory_products.sale_unit` enum: `unit` (default, existing products) | `weight`.
- `inventory_products.weight_unit`: `kg` (start here; `g` and `lb` can be added later). Stored as a unit, with the quantity stored in base units (kg) to avoid conversion errors.

### Decimal quantities
- Change `inventory_transactions.quantity` and `invoice_items.quantity` from integer to **decimal(12,3)**.
- Stock for weight products uses 3 decimals (grams precision). Unit products keep whole numbers, enforced by validation, not by column type.
- Existing data is unaffected: integers are valid decimals.

### Price per weight
- Base price on the product stays `selling_price`, interpreted as price per kg when `sale_unit = weight`.
- Price lists from task 2 apply the same way; a weight product's price list rows are per kg.

## 4. Sales and invoices

- Invoice line for a weight product: quantity = weight (kg), unit price = price per kg, line total = weight × price, rounded to 2 decimals (rounding rule to confirm, see section 9).
- Validation: weight must be > 0 and ≤ available stock (unless backorder is allowed).
- Printed invoice shows the weight with the unit (e.g. "1.250 kg").
- Quick-sell and POS: the screen shows a weight input field, not a quantity stepper.

## 5. Stock and inventory

- Stock is kept in kg with 3 decimals.
- Min/max stock thresholds (`min_stock`, `max_stock`) are in kg for weight products.
- Stock alerts (`email_alert`) use the same thresholds.
- Stock adjustments (count corrections) accept decimal weights.

## 6. Purchasing (task 1)

- PO line quantities for weight products are in kg (decimal 3 places).
- Estimated and actual cost are **per kg**.
- Receiving records the actual weight received (from scale or manual entry) and cost per kg.
- Partial receipts apply by weight the same way as units.

## 7. Scale integration (optional, phase 2)

- Option 1: manual weight entry (phase 1, no hardware).
- Option 2: serial/USB scale read in the browser (requires a supported scale and a web-serial-capable browser).
- Option 3: barcode labels with weight embedded (EAN-13 "2" prefix format, e.g. store-printed labels). Requires label printing and a parsing rule.

## 8. Reports

- Stock on hand in kg per product.
- Sales by weight and by revenue.
- Purchase cost per kg and variance (linked to task 1 reports).

## 9. Open decisions

- **A. Units:** kg only, or also g and lb? Recommend kg only in phase 1.
- **B. Rounding:** line total rounding (round half up to 2 decimals) — confirm.
- **C. Scale:** manual entry only, or a physical scale is planned? Which model/connection?
- **D. Barcode weight labels:** needed? If yes, which format (store-printed EAN-13 weight labels)?
- **E. Mixed products:** can one product be sold both by unit and by weight? Recommend no; one `sale_unit` per product.
- **F. Minimum weight:** any minimum step (e.g. 0.005 kg) to enforce?
- **G. Backorders:** can a weight sale exceed stock? Recommend no, same as units.

## 10. Phases

1. **Phase 1:** `sale_unit` field, decimal quantities in transactions and invoice items, price per kg, weight input on sales and invoices, weight-based purchasing and receipt, stock in kg.
2. **Phase 2:** reports by weight, price per kg in price lists (task 2 integration), label printing.
3. **Phase 3:** scale hardware integration, barcode weight labels.

## 11. Related tasks (see agents_benchmark/0_task_order.md)

- **Task 1 (purchase orders):** quantity must be decimal-ready. If task 1 is built with integer quantities, task 3 forces a rewrite of PO lines. **Recommended: build task 1 with decimal(12,3) quantities and a unit field from the start.**
- **Task 2 (multiple pricing):** price lists store a price per unit; for weight products that unit is per kg. The price resolution logic must not assume integer quantities, and quantity breaks (`min_quantity`) must work in kg.

## 12. Technical notes (project rules)

- Migrations and tests run in `mart-dev` via `docker exec`.
- Change `quantity` column types by editing the original create migrations and adding the same ALTERs to `database_update.sql` (see "Database rules" in `agents_benchmark/0_task_order.md`). Back up the DB first (`mysqldump`, per AGENTS.md).
- Follows `app/Http/Controllers/Api/V1/` pattern.
- React: weight input component in `client/src/components/inventory/`.
- No code comments; no `.env` changes.

## 13. Database changes

### New tables
- None required for phase 1.

### Modified tables
- `inventory_products`: add `sale_unit` (enum `unit` | `weight`, default `unit`), add `weight_unit` (nullable, `kg`).
- `inventory_transactions.quantity`: integer → decimal(12,3). Shared with task 1; do it once.
- `invoice_items.quantity`: integer → decimal(12,3).

### Behavior changes and warnings (production)
- **Quantity type change (shared with task 1):** API responses change from integer to decimal values. MySQL decimals come back as strings in PHP/Laravel by default. The React client must handle `"5.000"` and `5` consistently, or stock and cart screens may show wrong values or break comparisons.
- **Integer-only checks:** any validation or UI that assumes whole numbers (e.g. stepper buttons, `Number.isInteger`, `quantity > 0` in integer form) must be updated for weight products. Unit products must still reject decimals, so validation must be explicit.
- **Stock display:** existing unit products may show formatting changes if the display uses the decimal scale (e.g. "5.000"). Keep unit products displaying whole numbers.
- **Printed invoices and receipts:** the quantity column format changes for all lines unless unit lines are formatted separately. Test the printed layout.
- **Totals and rounding:** weight line totals are rounded to 2 decimals. Rounding rule must match existing invoice totals or cents will differ on printed invoices.
- **Reports:** any report that sums quantities as integers will change once decimals are stored. Check every report query.
- **Migration on production:** altering two large tables can lock them. Backup first (`mysqldump`, per AGENTS.md) and run in a low-traffic window. Test on a copy of the database first.
- **Rollback:** converting decimals back to integers truncates weights. Rollback is not safe after weight sales are recorded.

# Task 2 — Multiple Pricing

Status: PLAN — for review. No code written yet.

## 1. Goal

A product can have more than one price. Different people or groups get different prices, for example:

- **Customers:** a specific customer (e.g. a wholesale client) or a customer group (e.g. "VIP", "Retail", "Wholesale").
- **Employees:** staff discount.
- **Other groups** as needed later (suppliers/partners, promotions by date).

The system picks the correct price automatically when an invoice or sale is created, and the admin can override it when needed.

## 2. Current state (from codebase review)

- `inventory_products.selling_price` is a single decimal(9,2) value. This stays as the **base (standard) price**.
- `inventory_transactions` stores `selling_price` and `purchase_price` per movement.
- Invoices and invoice items store the price used at the time of sale (must stay unchanged when prices change later).
- `customers` has no price group field.
- No user/employee pricing exists.

## 3. Core model

### Price levels (price lists)
`price_lists`:
- id, name (e.g. "Standard", "Wholesale", "Employee"), type (`standard` | `group` | `customer` | `employee`), is_default, is_active, timestamps.

`price_list_items`:
- id, price_list_id, product_id, price (decimal 9,2), min_quantity (default 1), valid_from / valid_to (nullable), timestamps.
- Unique on (price_list_id, product_id, min_quantity, valid_from).

### Assignment
- `customers.price_list_id` (nullable → falls back to Standard).
- `users.price_list_id` for employees (nullable → Standard, or Employee list if set).
- Optional later: `customer_groups` if many customers share a price level. Recommended to start with `price_list_id` directly on customers and users, which is simpler.

### Standard price
- If a product has no row in a price list, the base `selling_price` from `inventory_products` is used. This keeps the current behavior working with no data migration.

## 4. Price resolution order

When pricing a product for a sale, the first match wins:

1. Customer-specific price list item for that product and quantity (if the customer has a list).
2. Employee price list item (if the seller/buyer is an employee with a list) — **see question A**.
3. Default/Standard price list item (if it exists).
4. Base `selling_price` on the product.

Quantity breaks: if a price list has `min_quantity` rows (e.g. 10+ units cheaper), the highest matching `min_quantity` that is ≤ the line quantity wins.

Date windows: rows with `valid_from`/`valid_to` apply only inside that window.

## 5. Where pricing is applied

- **Invoice / sale creation:** the price is resolved and written onto the invoice item. Later price changes do not change past invoices.
- **POS / quick sell** (`quick-sell` endpoint): same resolution.
- **Product view (admin):** shows all price levels for the product.
- **Customer view:** shows the customer's price list.
- Admin can override the price on an invoice line. Overrides are logged (old price, new price, user, reason).

## 6. Admin screens

- Price lists: create, edit, deactivate.
- Per product: a grid of price per price list (and quantity breaks).
- Bulk update: change prices by percentage or fixed amount for a price list or category (e.g. "Wholesale = Standard − 10%"). Preview before applying.
- Assign a price list to a customer or employee.

## 7. Interaction with purchase orders (task 1)

- Purchase cost (`actual_unit_cost`) is stored on receipts.
- Optional rule: a price list can be defined as **cost-plus** (e.g. cost × 1.3). This is a phase 2 item and needs a decision (section 9).
- Receiving goods does **not** change prices automatically (per task 1 plan).

## 8. Audit and history

- Every price change (price list item) is logged with user and timestamp.
- Past invoices keep the price they were sold at.

## 9. Open decisions

- **A. Employee pricing:** does the discount apply when an employee buys as a customer, or only when a staff member is the seller? Need a rule.
- **B. Customer assignment:** one price list per customer (recommended), or multiple?
- **C. Quantity breaks:** needed in phase 1, or later?
- **D. Date-based promotions:** needed in phase 1, or later?
- **E. Cost-plus pricing:** needed now, or later?
- **F. Override permission:** can any seller override prices, or admin only?
- **G. Currency:** pending (same as task 1). Prices stored per price list; a currency field can be added later.

## 10. Phases

1. **Phase 1:** price lists (standard, customer, employee), assignment to customers/users, price resolution on sales, invoice price stored, admin screens for price lists and per-product prices.
2. **Phase 2:** quantity breaks, date-based promotions, bulk % updates, override audit.
3. **Phase 3:** cost-plus rules tied to purchase costs, reports on margin by price list.

## 11. Technical notes (project rules)

- Migrations and tests run in `mart-dev` via `docker exec`.
- Follows `app/Http/Controllers/Api/V1/` pattern under `/v1/pricing/...`.
- React pages in `client/src/pages/pricing/`.
- No code comments; no `.env` changes.

## 12. Database changes

### New tables
- `price_lists`: id, name, type (`standard` | `group` | `customer` | `employee`), is_default, is_active, timestamps.
- `price_list_items`: id, price_list_id, product_id, price decimal(9,2), min_quantity (default 1), valid_from, valid_to, timestamps. Unique on (price_list_id, product_id, min_quantity, valid_from).
- `price_change_logs`: id, price_list_item_id, old_price, new_price, user_id, created_at.
- `invoice_price_overrides`: id, invoice_item_id, original_price, applied_price, user_id, reason, created_at.

### Modified tables
- `customers`: add `price_list_id` (nullable). Null = standard price, so existing customers are unaffected.
- `users`: add `price_list_id` (nullable). Null = standard price.
- `invoice_items`: add `price_list_id` (nullable) for traceability. Existing rows stay null.
- `inventory_products`: no change. `selling_price` stays as the base price.

### Behavior changes and warnings (production)
- **Assigning a price list changes what that person pays** at the next invoice or quick sale. Assigning a list by mistake changes real prices. Add a confirmation step and announce the rule to staff before enabling.
- **Every place that reads `selling_price` directly must use the new price resolver**: invoice creation, quick-sell (`/inventory/products/{id}/quick-sell`), `/inventory/invoices/{invoice}/products/{product}/sell`, the React `ProductPicker`, product views, and any report or export. If one place is missed, the same customer can see two prices.
- **Users and employees:** `users.price_list_id` applies to every user account, including admins. Confirm which users are employees before assigning.
- **Past invoices are not changed.** Prices are stored on invoice items at sale time. Reports that recalculate totals from current prices would show different numbers, so check them.
- **Overrides:** if sellers can override prices, announce it, since it changes what gets charged.
- **Quantity breaks (phase 2):** once enabled, totals for larger quantities change. Announce separately.
- **Currency:** prices are stored without currency. If currency is added later, existing prices need a default.

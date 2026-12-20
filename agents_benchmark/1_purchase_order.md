# Task 1 — Purchase Orders (Restock)

Status: PLAN — for review. No code written yet.

## 1. Goal

Admin can create a purchase order (PO) listing products to restock. The list contains existing products and new products that will be created when the goods arrive. Prices and quantities may change between order and delivery, so the PO must track both estimated and actual values. Partial deliveries are allowed. A PO can be printed or emailed to the supplier.

## 2. Roles and permissions

- Only the **admin** role can create, edit, send, receive, cancel, or print POs.
- No approval step. An admin's PO goes straight to "Sent" when emailed (or stays Draft).
- Other roles: no access to POs (to be confirmed if a read-only role is needed).

## 3. Suppliers

New `suppliers` table (replaces the free-text `inventory_products.supplier` field over time):

- id, name, contact_name, email, phone, address, notes, is_active, timestamps.
- Products link to a supplier (`supplier_id`, nullable). Existing text values are migrated later in a separate step.
- CRUD screens for suppliers, admin only.

## 4. Purchase order lifecycle

| Status | Meaning | Allowed next |
|---|---|---|
| Draft | Being built; fully editable | Sent, Cancelled |
| Sent | Emailed/printed to supplier; prices and quantities locked for the supplier view | Partially received, Received, Cancelled |
| Partially received | Some lines/quantities received | Received, Closed |
| Received | Admin confirms the goods were delivered; all lines fully received. New products are created at this point | Closed |
| Closed | Finished; nothing else to receive (remaining quantities cancelled) | — |
| Cancelled | Never received | — |

Rules:
- Partial receipts are allowed. Each receipt is a separate event.
- A line's outstanding quantity = ordered − received. Admin can close a PO early, which cancels remaining outstanding quantities.
- Changes after "Sent" are made as a revision note (see section 9), so the history is kept.

## 5. Purchase order header

- PO number (auto, e.g. PO-000001), supplier, status, order date, expected delivery date, notes, created_by, sent_at, closed_at.
- Totals: estimated total, received total, actual total, variance.
- Currency: **pending decision** (see section 11). Stored as a field so it can be added without a rewrite.

## 6. Purchase order lines

`purchase_order_items`:

- id, purchase_order_id, product_id (nullable for new products), description, sku/barcode (optional),
- ordered_qty, received_qty (derived sum of receipts), outstanding_qty (derived),
- estimated_unit_cost, actual_unit_cost (set at receipt), tax (pending section 11),
- line status (open / partial / received / cancelled).

### New products on a PO
Decided: new products are **not** created when the PO is made. They are created when the goods arrive.
- Admin adds a new product line to the PO as a description only (name, optional barcode, category, selling price, estimated cost). `product_id` stays empty.
- When the PO is confirmed as received, the product is created in the products table as a normal active product, with the actual cost and received quantity, and the PO line is linked to it.
- No `pending` status is used anywhere.

## 7. Receiving goods (the core flow)

1. Admin opens a PO in Sent or Partially received status and clicks **Receive**.
2. For each line, admin enters quantity received now and the actual unit cost (pre-filled with the estimate).
3. Saving creates one **receipt** record (date, notes, user) with its lines.
4. For each receipt line, the system creates an `inventory_transactions` row:
   - transaction = `purchase`, quantity = received now, purchase_price = actual unit cost, plus a reference to the PO and receipt.
   - Current stock is computed from these rows, so stock updates automatically.
5. New products (lines without a `product_id`) are created at this step, with the received quantity and actual cost, and linked to the PO line.
6. Variances are stored per line: quantity variance (received − ordered) and cost variance (actual − estimated).
7. Received quantities cannot exceed outstanding quantity unless admin explicitly confirms an over-delivery.

Price changes after receipt: the existing product selling price is **not** changed automatically. Admin can update it, and the multiple pricing rules from task 2 apply.

## 8. Printing and emailing

- **Print:** a printable PO view (HTML + browser print / PDF download) with company info, supplier info, line items, quantities, costs, totals, and PO number.
- **Email:** admin clicks **Send to supplier**. The system emails the PO (PDF attached) to the supplier's email, using the existing mail configuration in `.env` (no new secrets in the repo). Admin can edit the subject and message before sending. Sending is logged (who, when, to which address).
- Email sending runs through Laravel's queue so the UI does not wait on SMTP.

## 9. Audit trail

- Every status change, edit, receipt, and email is logged with user and timestamp.
- Editing a PO after Sent creates a revision record (old value, new value, reason) instead of silently overwriting.

## 10. Reports (phase 2, optional for task 1)

- Open POs and outstanding quantities by supplier.
- Estimated vs actual cost variance per PO.

## 11. Open decisions

- **A. Currency:** undecided. Plan: store a currency code per PO, default to the app's single currency, so multi-currency can be added later.
- **B. New products:** decided. Created only when the PO is confirmed as received (see section 6).
- **C. Tax on POs:** undecided. Plan: optional per-line tax rate, default 0.
- **D. Supplier email field:** required before sending, to be confirmed.

## 12. Technical notes (project rules)

- Migrations, tests, and artisan run inside `mart-dev` via `docker exec`.
- Controllers follow the existing `app/Http/Controllers/Api/V1/` pattern, under `/v1/inventory/purchase-orders` and `/v1/suppliers`.
- React pages go in `client/src/pages/purchasing/` (new folder), registered in `App.jsx` and `nav.js`.
- No code comments; no `.env` changes; `.env.example` updated if new mail/queue variables are needed.

## 13. Dependency on task 2

Purchase costs (`actual_unit_cost`) feed the pricing rules in task 2 (e.g. cost-plus pricing for specific customer groups). Task 1 should store cost cleanly so task 2 can use it.

## 14. Database changes

### New tables
- `suppliers`: id, name, contact_name, email, phone, address, notes, is_active, timestamps.
- `purchase_orders`: id, po_number (unique), supplier_id, status, currency (nullable until decided), order_date, expected_date, notes, created_by, sent_at, closed_at, timestamps.
- `purchase_order_items`: id, purchase_order_id, product_id (nullable), description, ordered_qty decimal(12,3), estimated_unit_cost decimal(12,2), tax_rate (default 0), timestamps.
- `purchase_order_receipts`: id, purchase_order_id, received_at, received_by, notes, timestamps.
- `purchase_order_receipt_items`: id, receipt_id, purchase_order_item_id, received_qty decimal(12,3), actual_unit_cost decimal(12,2), timestamps.
- `purchase_order_revisions`: id, purchase_order_id, user_id, field, old_value, new_value, reason, created_at.
- `purchase_order_emails`: id, purchase_order_id, user_id, to_address, subject, sent_at.

### Modified tables
- `inventory_products`: add `supplier_id` (nullable). No status column is needed, since new products are created only at receipt.
- `inventory_transactions`: add `purchase_order_id` and `purchase_order_receipt_id` (both nullable). Change `quantity` from integer to decimal(12,3).

### Behavior changes and warnings (production)
- **`inventory_transactions.quantity` type change** affects every stock calculation and every API response that returns quantities. MySQL decimals are returned as strings by default in PHP/Laravel, so the React client may receive `"5.000"` instead of `5`. Strict comparisons or integer checks in the client would break. Requires casting in the API and a client check before release.
- **Existing `POST /v1/inventory/products/{id}/restock` endpoint:** it already creates purchase transactions. Decide whether it stays for manual restock, or is hidden in favor of POs. Two paths writing stock must not double count.
- **New outgoing emails:** supplier emails use the mail configuration. Confirm `MAIL_*` values in production before enabling the send button.
- **Queue worker:** email is sent through the queue. If `QUEUE_CONNECTION` is `database` or `redis`, a worker must be running in production or emails will never send. Confirm before release.
- **`inventory_products.supplier` text field** stays in use until migrated. Reports and screens that read it keep working; do not remove it in task 1.
- **New products appear on confirmed receipt:** product lists, POS, and pickers gain products at the moment a PO is confirmed as received. Announce it to staff so they know new items can appear on that day.
- **Wrong confirmation creates real products:** confirming a PO as received creates products and stock. A mistake must be fixed by editing or deleting, so the confirmation step needs a clear warning in the UI.
- **Migration on production:** altering `inventory_transactions` on a large table can lock it. Take a `mysqldump` backup and run in a low-traffic window.

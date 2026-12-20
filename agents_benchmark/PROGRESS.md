# Progress Notes (read this first)

All agent planning and progress documents live in `agents_benchmark/`.

Last updated: 2026-12-03

## Environment
- Dev only for now. Live DB `mart` on container `mysql_development`; app `mart-dev` (http://localhost:5051).
- Run artisan/tests only inside `mart-dev` (`docker exec -w /var/www mart-dev php artisan ...`).
- Never run `migrate`/`migrate:fresh` on production. Production changes go only through `database_update.sql`.
- Backups: `/tmp/opencode/backup_before_update.sql`, `/tmp/opencode/backup_live_053342.sql` (old schema).

## Task order
1. Purchase orders + suppliers (`agents_benchmark/1_purchase_order.md`)
2. Multiple pricing (`agents_benchmark/2_multiple_pricing.md`)
3. Weight products (`agents_benchmark/3_weight_products.md`)
4. Shelf tags (`agents_benchmark/4_shelf_tags.md`)

## Rules
- Two languages: English and Spanish. Every user-facing string needs both.
  - API messages: keys in `resources/lang/en/repair-business.php` AND `resources/lang/es/repair-business.php` (use `Lang::get`). New keys use prefix `purchasing_`. Both files must have the same keys.
  - React UI (when built): keys in `client/src/i18n/locales.js` under both `en` and `es`.
  - Audit log text (`logs.data`) stays English, same as all existing log entries.
- Pre-existing gaps (not caused by this work, not fixed): `breakdown`, `ref`, `terms` exist in en but not es; `resources/lang/es/validation.php` is English text.
- New tables: new migration per table. Changes to existing tables: edit original create migration AND add to `database_update.sql`.
- `database_update.sql` must stay self-contained (ALTERs, CREATE TABLEs, migrations inserts). No foreign keys (matches current schema).
- No code comments. Follow `app/Http/Controllers/Api/V1/` pattern.

## Milestones
- [x] Plans written for tasks 1-4 (`*.md`)
- [x] Schema: existing-table changes in create migrations
- [x] Schema: 14 new-table migrations (`database/migrations/2026_12_03_1000xx_*`)
- [x] `database_update.sql` tested: production copy + fresh migrate match exactly
- [x] Live `mart` DB now at new schema (31 tables, seeded)
- [x] Task 1 M1: Suppliers API (CRUD + toggle-active, admin only). Files: `app/Models/Supplier.php`, `app/Http/Controllers/Api/V1/SupplierController.php`, routes `/v1/suppliers*` in `routes/api.php`. Tested on dev via curl (create, list, update, toggle, validation); test data removed.
- [x] Task 1 M2: Purchase orders API. Files: `app/Models/PurchaseOrder.php`, `app/Models/PurchaseOrderItem.php`, `app/Http/Controllers/Api/V1/PurchaseOrderController.php`, routes `/v1/purchase-orders*`. Endpoints: list, create (draft, PO-000001 numbering), show (with totals), update (draft only, replaces lines), send (draft->sent), cancel (draft/sent->cancelled), delete (draft only). Tested via curl: totals, validation, locks after send, cancel, delete rules. Test data removed.
  - Deferred to M3/M4: revisions after send (`purchase_order_revisions`), receive, close, print, email.
- [x] Task 1 M3: Receive flow. `POST /v1/purchase-orders/{id}/receive` (partial allowed, over-delivery needs `confirm_over_delivery`, fractional qty blocked for unit products, new products created from PO lines, stock transactions linked to PO/receipt), `PUT /v1/purchase-orders/{id}/close` (cancels remaining lines). Tested with `/tmp/opencode/m3_test.py`: 17/17 pass; test data removed.
  - Note: `InventoryProduct` has no `$fillable`; assign attributes explicitly (existing pattern).
  - Note for Task 3: `Notification::syncProductStock` casts stock with `(int)`. Must be changed to decimal before weight products.
- [x] Task 1 M4: Print view + email to supplier (queued) - see Current step
- [x] Task 1 M5: React screens. Files in `client/src/pages/purchasing/`: `SuppliersList.jsx`, `PurchaseOrdersList.jsx`, `PurchaseOrderForm.jsx` (create/edit draft), `PurchaseOrderView.jsx` (send, cancel, close, delete, receive panel, print, email), `statusTone.js`. Routes `/purchasing/suppliers`, `/purchasing/orders`, `/purchasing/orders/create`, `/purchasing/orders/:id`, `/purchasing/orders/:id/edit` (admin only). Menu section `nav.purchasing` in `components/layout/nav.js`. Translations: 107 new keys in `client/src/i18n/locales.js` (en and es, sets identical).
  - Verified: `vite build` passes. Browser E2E (Playwright in `mcr.microsoft.com/playwright`) 9/9: login, create supplier, create draft with new product line, send, receive, list. DB confirmed product created (price, supplier link), stock 6 at cost 2.00, PO received. Test data removed.
  - Fixed during testing: `Field` label now links to input via `htmlFor` (accessibility).
  - Not yet: receipt history screen, PO revisions after send, Spanish UI browser test (keys verified, not clicked through).
- [x] Task 2 phase 1: price lists, resolver, assignment (defaults for open questions below)
  - Backend: `app/Models/PriceList.php`, `PriceListItem.php`, `PriceChangeLog.php`, `app/Services/PriceResolver.php`, `app/Http/Controllers/Api/V1/PriceListController.php`. Routes `/v1/price-lists*`, `/v1/price-list-items/{id}`, `/v1/inventory/products/{id}/prices`, `/v1/pricing/resolve`.
  - Sale paths now resolve price from the invoice customer: `InventoryController::sellOnInvoice` and `BarcodeController::scanInvoice`. Quick-sell (no customer) stays on standard price.
  - Customers: `price_list_id` in store/update (only changed when sent; the customer form only sends it when price lists load, i.e. admins).
  - Frontend: `pages/pricing/PriceListsPage.jsx`, `PriceListDetail.jsx`, selector on `pages/customers/CustomerForm.jsx`. Routes `/pricing/lists`, `/pricing/lists/:id`. Keys `pricing.*` in both languages (sets identical).
  - Tests: `/tmp/opencode/m_pricing_test.py` 27/27 (API and invoice pricing); `/tmp/opencode/e2e/pricing.js` 7/7 (browser).
  - Price list types are free text (max 50 chars), suggestions: default, card, wholesale, group, employee.
  - A list marked default ("Default", seeded at install and created in `database_update.sql`) applies to customers with no list, then `selling_price` is the final fallback. Default list cannot be deleted.
  - Invoice price list (latest): `invoices.price_list_id` (edited create migration + `database_update.sql`). Set on create from the customer's list or the default list; changing the customer resets it (unpaid only). `PUT /v1/invoices/{id}/price-list` reprices every sell line and recalculates totals; new items use the invoice list. Paid invoices: regular users are locked (sell, add/edit/delete item, customer change, list change, all 403); admins get 409 with a warning unless `confirm: true`. Changes logged. `GET /v1/pricing/options` for all users.
  - Quantity breaks removed from the UI and API (min_quantity always 1).
  - Tests: `/tmp/opencode/m_invoice_pricing_test.py` 23/23 (API); `/tmp/opencode/e2e/invoice_pricing.js` 5/5 + 6/6 (browser, two phases).
  - Tests after the default-list change: `/tmp/opencode/m_pricing_test.py` 35/35 (before the invoice-list change). Production SQL on a restored copy: schema identical to fresh migrate (265 columns, indexes match).
  - Defaults chosen for open questions (CONFIRM WITH USER): A) employee discount = employee's customer record on an employee list; `users.price_list_id` not used for sales. B) one list per customer. C) quantity breaks supported; a line re-prices to the total quantity on the invoice. D) date windows supported. E) cost-plus deferred. F) overrides deferred (`invoice_price_overrides` table exists, not used). G) currency deferred.
  - Not done: `invoice_items.price_list_id` not populated (sales are stored as inventory transactions); overrides; price grid on product view (API exists); bulk % update; `users.price_list_id` unused.
  - Note: API rate limit is ~60 requests/minute; test scripts need pauses when run back to back.
- [x] Task 3: weight products. `inventory_products.sale_unit` (unit|weight) + `weight_unit` (kg); `StockService` (decimal stock, replaces int casts); `InventoryProduct::quantityError` (unit = whole numbers, weight = up to 3 decimals), applied to sales, restock, transaction edits, product create/update (unit locked after movements), and PO receiving. Weight products cannot be quick-sold or barcode-scanned (weight must be entered). PO lines carry `sale_unit`/`weight_unit` (edited `purchase_order_items` create migration and `database_update.sql`). Price is per kg, line total = kg x price.
  - Tests: `/tmp/opencode/m_weight_test.py` 25/25 (API); `/tmp/opencode/e2e/weight.js` 4/4 (browser: product form saved to DB, picker step 0.001, 1.5 kg sold at 12.50 = 18.75). Production SQL vs fresh migrate: 268 columns, indexes identical.
  - Not done: weight unit label on printed invoice; weight reports; scale hardware; weight barcode labels.
- [x] Task 4: shelf tags (phase 1, with defaults - CONFIRM with user). Backend: `TagBatchController` (`/v1/tag-batches/current`, `{id}`, `{id}/scan`, `{id}/items`, `{id}/items/{itemId}`, `{id}/clear`, `{id}/print`), models `TagBatch`, `TagBatchItem`, `TagPrintLog` (new tables; in `database_update.sql`), `app/Services/ShelfTagPdf.php` (DomPDF + milon/barcode SVG; EAN13 when valid, else Code128), view `resources/views/tags/print.blade.php`. Frontend `pages/tags/ShelfTagsPage.jsx` at `/tags` (menu: Inventory > Shelf Tags).
  - Defaults chosen (CONFIRM): tag 60x40 mm, 3 per row, letter paper; price = standard `selling_price` (per kg for weight products); any signed-in user can use it, each user has own batch; printing marks batch printed and starts a new one; no currency symbol on tags (currency not decided).
  - Tests: `/tmp/opencode/m_tags_test.py` 17/17 (API); `/tmp/opencode/e2e/tags.js` 7/7 (browser). PDF checked visually (barcodes render). Production SQL vs fresh migrate: 268 columns, indexes identical.
  - Flexible print (latest): paper `letter` (default), `a4`, `legal`; tag size presets 60x40, 50x30, 70x35, 100x50 mm or custom width/height (20-150 mm, 15-150 mm). Layout computes columns/rows from the paper; text and barcode scale with tag size. Query params on `GET /v1/tag-batches/{id}/print`. Print log stores paper and size. Checked: letter 60x40 = 3 cols; A4 80x45 = 2 cols, 5 rows, page size 595x842 pt. Tests: API 5 print variants (2 rejected), browser 7/7.
  - Default design (latest) matches `etiquetas_precios_automaticas.html`: Letter, 3 x 7 = 21 tags per page, tag 2.5 x 1.25 in (63.5 x 31.75 mm), yellow product name band (#f5d34d), bold price with "$" and 2 decimals, barcode (EAN-13 when valid, else Code 128) with digits (EAN shows its own digits), dashed grey border, "Código no compatible" for invalid codes. Other presets remain as options. Checked by rendering the PDF.
  - Not done: GlobalScanner reuse (uses its own input box instead); label printer support; print from purchase order shortcut; currency on tags.
- [~] Task 5: bugs collection (`agents_benchmark/5_bugs_collection.md`). FIXED: 1, 2, 3, 3b, 8, 9. Before go-live: decision on 4 (log language), parallel sales test for 3b. Planned: 5, 6, 8b.

## Assumptions (to confirm with user)
- Tax on POs: per-line tax_rate, default 0.
- Currency: USD ($) for now (confirmed by user). Logs stay in English (confirmed).
- Supplier email required only when sending.
- PO number format: PO-000001 (auto).

## Tests (repo)
- `docker exec -w /var/www mart-dev php vendor/bin/phpunit` -> 28 tests OK (incl. last-unit-sold-once test). In-memory SQLite (phpunit.xml). Never points at the MySQL database.

## Decisions confirmed by user
- Currency: US dollar ($) for now, used on shelf tags. Still to be stored/shown consistently in invoices and POs if needed later.
- Audit logs stay in English (bug item 4 closed as decided).

## Session end (2026-12-03)
- Done and tested: Task 1 (purchase orders, M1-M5), Task 2 phase 1 (price lists, default list, customer lists, invoice price list with paid lock and admin warning).
- Not started: Task 3 (weight products; blocked by stock int-cast bug, item 3 in agents_benchmark/5_bugs_collection.md), Task 4 (shelf tags).
- Open: bugs list items 1-9 in agents_benchmark/5_bugs_collection.md; pricing overrides, product price grid, bulk price changes, cost-plus, currency; user feedback pending.
- Before go-live: run database_update.sql once (no migrations on prod); queue worker if not sync; check API rate limit; Vite hostname fix.
- Dev DB `mart` is at new schema with seed data only (no test data left).

## Current step
- Translation done for M1-M3 API messages (23 `purchasing_*` keys in both languages). Verified Spanish responses via `/tmp/opencode/i18n_test.py`.
- [x] Task 1 M4: Print + email. `GET /v1/purchase-orders/{id}/print` (PDF via DomPDF, view `resources/views/purchase-order/print.blade.php`), `POST /v1/purchase-orders/{id}/email` (optional subject/message; queued `App\Mail\MailPurchaseOrder`; draft becomes sent; logged in `purchase_order_emails`; 422 if supplier has no email). Tests: `/tmp/opencode/m4_test.py` (print, 5 checks passed) and `/tmp/opencode/m4_inprocess.php` (email, 9/9 passed). Fixed: queued job could not JSON-encode raw PDF bytes; now base64.
  - Dev mail goes to Mailtrap sandbox (`MAIL_HOST=smtp.mailtrap.io`), not real suppliers.
  - Queue is `sync` in dev. Production queue driver must be confirmed (database/redis needs a worker).
- Task 1 complete (M1-M5). Task 2 phase 1 complete. Tasks 1, 2 (phase 1), 3 (phase 1), 4 (phase 1) built. Next: Task 5 bugs list and user feedback.
- Test tooling used: Vite must be reached by a hostname in `vite.config.js` `allowedHosts` (`builder`). Playwright runs in a throwaway container on network `development`.
- Test method used: mint a temporary sanctum token in `mart-dev` via php one-liner, call with curl on http://localhost:5051/api/v1, then delete the test rows and token.

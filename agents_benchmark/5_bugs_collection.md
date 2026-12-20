# Task 5 — Bugs Collection

Status legend: FIXED, OPEN (needs decision), OPEN (planned).

## Translation (EN / ES)

1. **FIXED.** Missing Spanish keys `terms`, `ref`, `breakdown` added to `resources/lang/es/repair-business.php`. Both app language files now have identical keys (372 each).
2. **FIXED.** `resources/lang/es/validation.php` is translated. Same 66 keys as English.

## Stock calculation

3. **FIXED (Task 3).** Stock comes from `App\Services\StockService::forProduct()` with 3 decimals. Quantity rules per product via `InventoryProduct::quantityError`.
3b. **FIXED (found in review).** Overselling under concurrent sales. Both sale paths (`sellOnInvoice` and the barcode scan) now lock the product row and check stock inside the same transaction as the write. Test covers the sequential case (last unit cannot be sold twice). A true parallel test was not run; to be safe, run a load test before go-live.

## Audit log

4. **DECIDED.** Audit logs stay in English (user decision). No change needed.

## Model and code conventions

5. **OPEN (planned, low risk).** `InventoryProduct` has no `$fillable`, so `create()` fails. Code uses explicit assignment. The new models (suppliers, price lists, tags) do declare `$fillable`. Add `$fillable` to `InventoryProduct` only after checking every existing assignment still works.

## Purchase orders (Task 1)

6. **OPEN (planned).** Revision history for sent orders (`purchase_order_revisions`) is not implemented. Editing a sent order is blocked, so no revision trail exists yet.
7. **REVIEWED.** Receiving runs inside one database transaction and locks the purchase order row (`lockForUpdate`), and stock is a sum of transactions, so concurrent receipts do not lose updates. Stock for sales is covered by item 3b.

## Tests

8. **FIXED.** Automated tests are in the repo (`tests/Feature`), 27 tests, run with `docker exec -w /var/www mart-dev php vendor/bin/phpunit`. They use in-memory SQLite (set in `phpunit.xml`), so they never touch the live database. Covers quantity rules, price resolution, invoice pricing and paid lock, purchase order receiving, and shelf tags. Removed the default Laravel `ExampleTest` (it tested the homepage and could not run without an app key).
8b. **OPEN.** Browser tests (Playwright scripts) are still in `/tmp/opencode/e2e/`, outside the repo. Move them into the repo if you want them kept.

## Dev tooling

9. **FIXED.** Vite reads `VITE_ALLOWED_HOSTS` (comma list) and `VITE_API_PROXY` from the project `.env` (`client/vite.config.js`). Defaults are `localhost,127.0.0.1` and `http://localhost:80`. Verified: an unlisted host returns 403, a listed host returns 200 and proxies `/api`. The example file `.env.example` documents both. Each developer must set `VITE_ALLOWED_HOSTS` in their own `.env` if they use another host name. The old hardcoded `builder` name is no longer allowed by default.

## Notes

- Before go-live, still needed: a parallel sales test for 3b.
- Item 5 and item 6 are not blocking.

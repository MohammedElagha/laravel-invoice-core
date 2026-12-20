# Core Invoice System – Implementation Plan

## Context
The project is a Laravel 9 teaching invoicing app (AdminLTE 3, SQLite default). Only `Item` CRUD exists, and its views are unstyled and use `Form::`. We need the core invoice domain: **orders, assets, calculations, checkouts, billings, invoices**, each with CRUD, wired into one business flow and ending in export + reporting.

Flow: `Order -> Assets (line items) -> Calculation -> Checkout -> Billing -> Invoice -> Export/Reports`

Decisions (confirmed with user):
- **Asset** = billable line on an order (item, qty, unit price, tax rate).
- **Export** = invoice PDF + CSV, plus report pages.
- **Progression** = explicit action button per stage; a service class creates the next record.

## Conventions to follow (CLAUDE.md)
- Match the existing `ItemController` style: plain controllers using Eloquent directly (no repositories), `$request->validate()`, `redirect(route(...))`, SoftDeletes, `$fillable`.
- Standard Laravel-style migrations (anonymous class, `Schema::create`), dated after `2022_12_12_120423_create_items_table.php`.
- New views extend `layouts.app` (AdminLTE) and use plain Blade and `@csrf`/`@method`, because `Form::` is the legacy approach. Add menu links in `resources/views/layouts/menu.blade.php`.
- Routes: use `Route::resource` inside an `auth` middleware group in `routes/web.php`. Leave the Item routes alone.
- Assets use Laravel Mix (`npx mix`), not Vite.

## Data model (migrations, one per table, in dependency order)
Money columns use `decimal(19,4)`, as in `items`. Currency is an enum `CZK|USD|EUR`, as in `items`.

1. `orders`: id, number (unique), customer_name, customer_email, customer_address, currency, status (`draft|confirmed|calculated|checked_out|billed|invoiced|cancelled`), notes, timestamps, softDeletes.
2. `assets`: id, order_id FK (cascade), item_id FK nullable, name, description, quantity (decimal), unit_price, tax_rate (decimal 5,2), timestamps, softDeletes.
3. `calculations`: id, order_id FK, subtotal, discount, tax_total, total, status (`draft|final`), calculated_at, timestamps, softDeletes. An order can have several calculations, and the latest `final` one is used.
4. `checkouts`: id, order_id FK, calculation_id FK, payment_method (`cash|card|bank_transfer`), amount, status (`pending|completed|failed`), checked_out_at, timestamps, softDeletes.
5. `billings`: id, order_id FK, checkout_id FK, billing_name, billing_address, tax_id, amount, due_date, status (`open|paid|void`), timestamps, softDeletes.
6. `invoices`: id, billing_id FK, order_id FK, number (unique), issued_at, due_date, subtotal, tax_total, total, currency, status (`draft|issued|paid|void`), timestamps, softDeletes.

## Models (`app/Models/`)
`Order`, `Asset`, `Calculation`, `Checkout`, `Billing`, `Invoice`. Each uses `HasFactory` and `SoftDeletes`, and declares `$fillable` and `$casts` (dates, decimals).
Relations: Order hasMany Assets, Calculations, Checkouts, Billings, Invoices. Asset belongsTo Order and Item. Calculation, Checkout, Billing and Invoice each belongTo the previous stage.
`Asset::getLineTotalAttribute()` returns qty × unit_price.

## Business flow (service layer)
`app/Services/InvoiceFlowService.php`, one method per transition. Each runs in `DB::transaction` and refuses to run (throws a validation error) unless the order status is the expected one:
- `calculate(Order)`: sums assets into subtotal, tax_total and total, creates a `Calculation`, and sets the order to `calculated`.
- `checkout(Calculation, payment_method)`: creates a `Checkout`, and sets the order to `checked_out`.
- `bill(Checkout, billing details)`: creates a `Billing` with a due date, and sets the order to `billed`.
- `invoice(Billing)`: creates an `Invoice` with a generated number (`INV-YYYY-0001`), and sets the order to `invoiced`.
Action routes: `POST orders/{order}/calculate`, `calculations/{c}/checkout`, `checkouts/{c}/bill`, `billings/{b}/invoice`. Each detail page shows only the button for the next valid stage.

## Controllers and routes
One resource controller per entity in `app/Http/Controllers/`: `OrderController`, `AssetController`, `CalculationController`, `CheckoutController`, `BillingController`, `InvoiceController`. They follow the `ItemController` style and use `Route::resource`.
- `AssetController` is nested under orders for create/store (`orders/{order}/assets`), and shallow for edit/update/destroy.
- Calculations, checkouts, billings and invoices get index/show/edit/update/destroy with full CRUD forms. They are normally created through the flow actions, and only the stage-specific fields can be edited.
- `InvoiceController@pdf` and `@export`: see below.
- Validation uses `$request->validate()` per method. Form Requests are not needed.

## Views (`resources/views/{orders,assets,calculations,checkouts,billings,invoices}/`)
`index`, `show`, `create`, `edit` per entity, extending `layouts.app`. The order `show` page is the hub: an asset table with inline add, totals, the stage timeline, and the next-action button. Add a shared status badge partial `resources/views/partials/status.blade.php`. Add menu entries for the 6 modules and Reports.

## Export and reporting
- **PDF**: add `barryvdh/laravel-dompdf` with `composer require`. `invoices/{invoice}/pdf` renders `resources/views/invoices/pdf.blade.php`.
- **CSV**: `invoices/export` streams CSV with `response()->streamDownload` and `fputcsv`, and no package. It accepts the same filters as the report (date range, status).
- **Reports**: `ReportController@index` on `/reports`, with filters for date range and status. It shows totals (invoiced, paid, outstanding), a count and sum by status, revenue by month, and top customers, all from Eloquent aggregates. Add a CSV export link.
- Update `home.blade.php` with summary KPIs.

## Seeders and factories
Factories for all 6 models. `InvoiceFlowSeeder` creates demo orders at different stages. Register it in `DatabaseSeeder`.

## Implementation order
1. Migrations and models, then `migrate:fresh --seed` to check them.
2. `InvoiceFlowService` with feature tests.
3. Order and Asset CRUD (controller, routes, views, menu).
4. Calculation, Checkout, Billing and Invoice CRUD, plus the flow actions.
5. PDF, CSV and Reports.
6. Factories and seeders, then a pass over the UI.

## Critical files
- New: `database/migrations/2022_12_20_*` (6 files), `app/Models/*`, `app/Services/InvoiceFlowService.php`, `app/Http/Controllers/*Controller.php`, `resources/views/**`
- Modified: `routes/web.php`, `resources/views/layouts/menu.blade.php`, `resources/views/home.blade.php`, `composer.json`, `database/seeders/DatabaseSeeder.php`
- Reuse: the `Item` model (the asset's item_id link and price default), the `layouts.app` AdminLTE layout, the `ItemController` patterns.

## Verification
- `php artisan migrate:fresh --seed`, then `php artisan test`. The new feature tests cover the full flow (order -> invoice), invalid transitions being rejected, calculation maths (tax and totals), CRUD smoke tests per entity, and CSV content.
- `./vendor/bin/pint`
- Manual: `npx mix && php artisan serve`, then log in as demo@example.com and walk through create order -> add assets -> Calculate -> Checkout -> Bill -> Invoice -> download PDF and CSV -> check /reports.

---

# Task List (not started)

## Phase 1 – Data layer
- [ ] T1. Migration `orders`
- [ ] T2. Migration `assets` (FK orders, items)
- [ ] T3. Migration `calculations` (FK orders)
- [ ] T4. Migration `checkouts` (FK orders, calculations)
- [ ] T5. Migration `billings` (FK orders, checkouts)
- [ ] T6. Migration `invoices` (FK billings, orders)
- [ ] T7. Models `Order`, `Asset`, `Calculation`, `Checkout`, `Billing`, `Invoice` (fillable, casts, relations, `Asset::line_total`)
- [ ] T8. Factories for all 6 models

## Phase 2 – Business flow
- [ ] T9. `InvoiceFlowService`: `calculate`, `checkout`, `bill`, `invoice` (transactions, status guards, invoice numbering)
- [ ] T10. Feature tests for the flow: happy path, invalid transitions, tax and total maths

## Phase 3 – CRUD (controller + routes + views + menu entry, per module)
- [ ] T11. Orders (the hub `show` page with asset table, timeline and next-action button)
- [ ] T12. Assets (nested create/store under an order, shallow edit/update/destroy)
- [ ] T13. Calculations (index/show/edit/update/destroy + `POST orders/{order}/calculate`)
- [ ] T14. Checkouts (CRUD + `POST calculations/{c}/checkout`)
- [ ] T15. Billings (CRUD + `POST checkouts/{c}/bill`)
- [ ] T16. Invoices (CRUD + `POST billings/{b}/invoice`)
- [ ] T17. Shared status badge partial and `layouts/menu.blade.php` links
- [ ] T18. CRUD smoke tests per module

## Phase 4 – Export and reporting
- [ ] T19. Install `barryvdh/laravel-dompdf`; invoice PDF view and `invoices/{id}/pdf`
- [ ] T20. CSV export `invoices/export` (streamed, with filters)
- [ ] T21. `ReportController` and `/reports` page (totals, by status, by month, top customers, filters, CSV link)
- [ ] T22. Dashboard KPIs on `home.blade.php`
- [ ] T23. Tests for CSV content and report figures

## Phase 5 – Finish
- [ ] T24. `InvoiceFlowSeeder` demo data, registered in `DatabaseSeeder`
- [ ] T25. Run `migrate:fresh --seed`, `php artisan test`, `./vendor/bin/pint`, then a manual walkthrough

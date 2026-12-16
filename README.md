# Batch POS & Inventory Management

A standalone, batch-based POS, inventory and invoicing module for a small business. Built with **Laravel 13** and **PostgreSQL**.

It intentionally contains **no double-entry accounting, general ledger, P&L, tax or external accounting integration**. It focuses on stock in/out, per-batch balances and printable sales invoices.

## Features

- **Product master** - inventory code (unique, uppercase), product name, unit and unit selling price.
- **Batch-based stock in** - every receipt creates its own batch with manufacturing date, expire date, initial quantity and a linked `IN` movement. Batch number, manufacturing date and expire date can be corrected later from the batch list.
- **Manual batch selection POS** - choose product -> choose the exact batch (MFG/EXP/remaining balance shown) -> enter quantity -> confirm. No automatic FIFO; only the selected batch is deducted.
- **Invoices** - every confirmed sale creates an invoice (`INV-YYYY-NNNNN`) with customer details, line items, unit prices, totals and remarks. Open it from **Invoices** and use **Print / Save as PDF** (A4 layout). Batch numbers and MFG/EXP dates stay in the stock records and are not printed on the customer invoice.
- **Editable invoices** - after a sale, customer name, phone, remarks, line quantities and unit prices can be corrected with **Edit Invoice**. Quantity changes automatically adjust the linked batch balance and `OUT_POS` transaction; lines cannot be added or removed.
- **Historical price snapshots** - invoice lines store the product name, unit and unit price used at sale time, so later price/name changes do not alter old invoices.
- **Stock balance views** - product totals plus batch-level In / Out / Balance, with filters for manufacturing date, expire date and expiry status.
- **Stock movement log** - every `IN`, `OUT_POS` and `ADJUSTMENT` transaction with reference and remarks. POS references link straight to their invoice.
- **Stock adjustments** - positive/negative corrections with a required reason.
- **Excel export** - inventory report and stock movements export to `.xlsx`.
- **Shop settings** - edit shop name, address, phone, email, currency and invoice footer from **Shop Settings**; the saved values are used on invoice headers and POS screens.
- **Data integrity** - all stock changes run in database transactions with row locks, and PostgreSQL `CHECK` constraints block negative balances, invalid quantities and negative prices.
- **Session login** - single-owner login (seeded account).

## Requirements

- PHP 8.3+ with `pdo_pgsql`, `bcmath`, `zip`, `dom` (tested on PHP 8.5)
- Composer 2
- Node.js 20+ / npm
- PostgreSQL 14+ (tested on PostgreSQL 18)

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create the database (or use pgAdmin):

```sql
CREATE DATABASE pos;
```

Set the PostgreSQL connection in `.env` (especially `DB_PASSWORD`):

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pos
DB_USERNAME=postgres
DB_PASSWORD=your-password
```

Set your initial shop details used on invoices (these are only defaults until you save them in **Shop Settings** inside the app):

```dotenv
SHOP_NAME="Your Shop Name"
SHOP_ADDRESS="No. 1, Main Road, Yangon"
SHOP_PHONE="09-xxx-xxx-xxx"
SHOP_EMAIL=""
SHOP_CURRENCY=MMK
SHOP_INVOICE_FOOTER="Thank you for your purchase."
```

Then migrate and seed the owner account:

```bash
php artisan migrate --seed
```

Optionally load demo products/batches (including the October / November / December example from the PRD):

```bash
php artisan db:seed --class=DemoDataSeeder
```

Build the frontend assets and start the app:

```bash
npm install
npm run build
php artisan serve
```

Open <http://127.0.0.1:8000>.

### Seeded login

- Email: `owner@batchpos.test`
- Password: `password`

Change this password before using the app with real data, for example through `php artisan tinker`:

```bash
php artisan tinker --execute 'App\Models\User::where("email", "owner@batchpos.test")->first()->update(["password" => "new-password"]);'
```

## Main screens

| Screen | Path |
| --- | --- |
| Dashboard / expiry alerts | `/dashboard` |
| POS - new sale | `/pos` |
| Invoices - list, view and print | `/invoices` |
| Products (including unit price) | `/products` |
| Stock In / batches | `/batches` |
| Stock balance report (+ Excel export) | `/reports/inventory` |
| Stock movement log (+ Excel export) | `/reports/movements` |
| Shop settings (name, address, phone, currency, invoice footer) | `/settings` |

## Invoice workflow

1. Go to **POS**, pick a product and a batch, then add quantities to the sale.
2. Optionally enter customer name, phone and remarks.
3. Confirm Sale. Stock is deducted and the invoice opens automatically.
4. Click **Print / Save as PDF** and choose your printer or "Save as PDF".
5. Re-open any invoice from **Invoices**, or from the reference link in **Stock Movements**.
6. Use **Edit Invoice** to correct customer details, remarks, quantities or prices. Editing a quantity keeps the batch balance and stock movement log in sync.

## Tests

The test suite uses a separate PostgreSQL database:

```sql
CREATE DATABASE pos_testing;
```

`phpunit.xml` sets `DB_CONNECTION=pgsql` and `DB_DATABASE=pos_testing`; host, port and credentials are inherited from `.env`.

```bash
php artisan test
```

The suite covers login, product CRUD and deletion guards, stock in validation, manual batch POS deductions (including the PRD October/November/December scenario), invoice creation and snapshots, invoice search/date filters, insufficient-stock rollback, adjustments, report filters, Excel exports and the database negative-stock constraint.

## Notes

- Quantities are stored as `NUMERIC(14,2)` and calculated with bcmath in PHP.
- Money amounts are whole numbers with no decimal places: unit prices must be whole numbers, and line totals/invoice totals are rounded half-up to the nearest whole currency unit.
- Stock transactions are an append-only log. Batches and products cannot be deleted once stock movements exist, and sale records cannot be deleted from the UI.
- Expired batches are shown with a red badge but are not blocked from sale, because the PRD only requires visibility. Add a hard block in `RecordPosSaleAction` if you need that policy.
- Invoice numbering uses the first stock transaction id (`INV-YYYY-NNNNN`) so it stays unique without a counter table. The format can be changed in `RecordPosSaleAction`.

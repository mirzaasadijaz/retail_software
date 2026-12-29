# Retail Software

A web application for small shops to keep a product catalogue, control stock and see where every unit went. Built with Laravel 12, Blade, Tailwind CSS and Alpine.js.

![Dashboard](docs/screenshots/dashboard.png)

## The problem it solves

Shops that track stock in a notebook or spreadsheet end up with numbers nobody can explain. A quantity is overwritten, two people sell the last item, and there is no record of who changed what.

Here, a stock level only changes by recording a movement. Each movement stores the quantity, the resulting balance, the person and an optional note. Stock can't go below zero, even when several people work at once.

## Features

| Area | What it does |
|---|---|
| **Dashboard** | Stock value, units, product count, items to restock, a 14-day chart of units in and out, latest movements |
| **Products** | Create, edit, archive and restore; search by name or SKU; filter by stock level; sort; opening stock |
| **Inventory** | Record stock in or stock out, current stock levels, low and out-of-stock indicators |
| **Stock movements** | Full ledger with filters for product, type and date range, plus a history on each product page |
| **Accounts** | Login with rate limiting, profile, password change, account deletion |
| **Roles** | Administrators manage the catalogue; staff view it and record movements |

| | Administrator | Staff |
|---|:-:|:-:|
| View dashboard, products, stock and ledger | ✓ | ✓ |
| Record stock movements | ✓ | ✓ |
| Create, edit, archive and restore products | ✓ | – |

## Screenshots

All screenshots show the running application with the fictional demo data.

| Products | Inventory |
|---|---|
| ![Products](docs/screenshots/products.png) | ![Inventory, rejecting a removal larger than the stock](docs/screenshots/inventory.png) |
| **Product history** | **Stock movements** |
| ![Product history](docs/screenshots/product-history.png) | ![Stock movements](docs/screenshots/movements.png) |
| **Validation** | **Login** |
| ![Product form](docs/screenshots/product-form.png) | ![Login](docs/screenshots/login.png) |

<img src="docs/screenshots/mobile-dashboard.png" alt="Dashboard on a phone" width="260">

## Technology

- **Back end:** PHP 8.3, Laravel 12, Eloquent
- **Front end:** Blade components, Tailwind CSS 3, Alpine.js, Vite
- **Database:** SQLite, MySQL or PostgreSQL
- **Quality:** Pest 4, Laravel Pint, GitHub Actions
- **Deployment:** Docker (nginx and PHP-FPM)

## Architecture

```
Request → route (auth) → Form Request (validation, policy) → controller → InventoryService → database
```

| Path | Responsibility |
|---|---|
| `app/Services/InventoryService.php` | The only code that changes stock. Locks the product row, checks the rules, then writes the new level and the ledger line in one transaction |
| `app/Services/DashboardMetrics.php` | Aggregate queries behind the dashboard |
| `app/Policies/ProductPolicy.php` | Who may do what |
| `app/Http/Requests/` | Input validation |
| `app/Enums/` | Roles, movement types and stock levels |
| `resources/views/components/` | Reusable interface parts |

Business rules:

- `quantity` can't be set through a form or mass assignment. The opening stock of a new product is booked as its first movement.
- Concurrent movements on one product wait for each other (`SELECT … FOR UPDATE`), so two sales can't both take the last unit.
- `net_total` (quantity × price) is recalculated whenever a product is saved.
- Products are archived rather than deleted, which keeps their history.

## Database

```mermaid
erDiagram
    users ||--o{ product_transactions : records
    products ||--o{ product_transactions : has
    users {
        bigint id PK
        string name
        string email UK
        string password
        string role "admin or staff"
    }
    products {
        bigint id PK
        string name
        string sku UK "nullable"
        int quantity
        decimal price "10,2"
        decimal net_total "15,2"
        text description
        timestamp deleted_at "archived"
    }
    product_transactions {
        bigint id PK
        bigint product_id FK
        bigint user_id FK "null if the user was deleted"
        string type "add or use"
        int quantity
        int balance_after "null for old records"
        text notes
        timestamp created_at
    }
```

## Installation

Requirements: PHP 8.3+ with the PDO driver for your database, Composer 2, Node.js 22.

```bash
git clone https://github.com/mirzaasadijaz/retail_software.git
cd retail_software

composer install
npm ci

cp .env.example .env
php artisan key:generate
```

### Environment

SQLite works without further configuration. For MySQL or PostgreSQL, set `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` and `DB_PASSWORD` in `.env`.

| Variable | Default | Purpose |
|---|---|---|
| `RETAIL_CURRENCY` | `Rs.` | Symbol in front of amounts |
| `RETAIL_LOW_STOCK_THRESHOLD` | `10` | At or below this, a product is low on stock |
| `TRUSTED_PROXIES` | empty | Proxies whose forwarded headers are trusted |
| `DEMO_MODE` | `false` | Allows demo data in production |
| `DEMO_PASSWORD` | `password` | Password of the demo accounts |

### Database and demo data

```bash
php artisan migrate          # with SQLite, confirm creating the file
php artisan db:seed          # optional demo data
```

The seeder adds 18 fictional products and 30 days of movements. It does nothing if the database already has users or products.

| Demo account | Password | Role |
|---|---|---|
| `admin@example.com` | `password` | Administrator |
| `staff@example.com` | `password` | Staff |

Without demo data, create the first account yourself. There is no public registration.

```bash
php artisan user:create "Your Name" you@example.com --admin
```

### Run

```bash
npm run build
php artisan serve
```

Open <http://localhost:8000>. While developing, `composer dev` runs the server and Vite together.

## Testing

```bash
php artisan test
vendor/bin/pint --test
```

The 81 tests cover login and rate limiting, both roles, guest access, product and stock validation, stock never going negative, rollback after a failed write, ledger consistency, demo data and upgrading a database that already has records. Tests use an in-memory SQLite database, so they never touch your data. CI runs the suite on SQLite and PostgreSQL, then checks code style, dependency advisories and the front-end build.

## Security

- Passwords are hashed with bcrypt, and login is limited to five failed attempts per email and IP address.
- Every write is checked on the server by a policy or Form Request; hidden buttons are only a convenience.
- Roles can't be changed through any form, and the last administrator can't delete their own account.
- Forms have CSRF protection, Blade escapes output, and queries are parameterised. Sort options come from a fixed list.
- Responses include headers against framing and content sniffing, plus HSTS over HTTPS in production.
- `migrate:fresh`, `db:wipe` and similar commands are blocked in production.
- `.env` files are ignored by Git and excluded from the Docker image.

## Deployment

The image is self-contained and listens on port **8080**. On start it runs pending migrations and caches the configuration.

```bash
docker build -t retail-software .
docker run -p 8080:8080 \
  -e APP_KEY="$(php artisan key:generate --show)" \
  -e APP_URL=https://shop.example.com \
  -e DB_CONNECTION=pgsql -e DB_HOST=… -e DB_DATABASE=… -e DB_USERNAME=… -e DB_PASSWORD=… \
  -e SESSION_SECURE_COOKIE=true \
  retail-software
```

- Generate `APP_KEY` once and keep it. A new key signs everyone out.
- Behind a platform load balancer such as Render's, set `TRUSTED_PROXIES=*` so that links use HTTPS.
- For a public demo, use a separate, empty database with `DEMO_MODE=true` and your own `DEMO_PASSWORD`.
- Back up the database before upgrading an existing installation. Users that already exist become administrators, because they had full access before roles were introduced.

## Limitations

- There are no modules for categories, sales invoices, purchases, suppliers or customers. Sales and deliveries are recorded as stock movements with a note.
- Stock value uses the current selling price. Cost price and profit are not tracked.
- Accounts are created from the command line, and there is no password reset by email.
- There is one stock location and one currency.
- There is no public API and no data export.
- The interface is English only.

## Author

**Asad** · [@mirzaasadijaz](https://github.com/mirzaasadijaz)

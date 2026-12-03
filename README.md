# BoxPerks — Customer Loyalty Rewards

A PHP website for a factory that sells boxed physical products. Customers register, enter the one-time code printed inside/on a product box, and earn points. Factory staff use a production dashboard to create product-box records; each box automatically receives its own permanent, one-time redeem code. Staff can also issue bulk batches, configure rewards, review redemptions, and monitor activity.

## Tech stack
- PHP 8.1+ (plain PHP; no framework)
- MySQL 8.0+ / MariaDB 10.5+ through PDO MySQL
- HTML, CSS, vanilla JavaScript
- PHP sessions, `password_hash`, CSRF tokens, prepared SQL statements

## Requirements
- PHP 8.1 or newer
- MySQL 8.0+ or MariaDB 10.5+
- PHP extensions: `pdo_mysql`
- Apache (XAMPP/WAMP) or another PHP-capable web server

## Set up with XAMPP
1. Start **Apache** and **MySQL** from the XAMPP Control Panel.
2. Open phpMyAdmin at `http://localhost/phpmyadmin`.
3. Import `database/create_database.sql` (or run its SQL in the SQL tab). This creates the `customer_loyalty` database.
4. Copy `.env.example` to `.env`.
5. Edit `.env` with your MySQL settings. A typical local XAMPP setup is:
   - `DB_HOST=127.0.0.1`
   - `DB_PORT=3306`
   - `DB_NAME=customer_loyalty`
   - `DB_USER=root`
   - `DB_PASS=` (blank by default in many local XAMPP installations; set your actual password if configured)
6. Put the project folder inside XAMPP's `htdocs` directory.
7. Open `http://localhost/customer-loyalty-rewards/public/`.

On the first website request, the app automatically creates its MySQL tables and demo records. You do not need SQLite, `pdo_sqlite`, or a local database file.

### Run with PHP's built-in server
After creating the MySQL database and configuring `.env`, run this from the project directory:
`php -S localhost:8000 -t public`
Then open `http://localhost:8000`.

### Demo accounts
- Admin: `admin@example.com` / `Admin123!`
- Customer: `customer@example.com` / `Customer123!`

Demo accounts are created automatically on first run. Change these passwords before any real deployment. The seeded admin account is for demonstration only.

## Demo flow
1. Sign in as the customer and open **Redeem code**.
2. Enter a code from the sample code list below. Each code can be redeemed only once globally.
3. View the updated points balance and available rewards.
4. Sign out and sign in as admin to open the Factory dashboard. Use **Create a product box** for an individual box: submitting the box label automatically creates the box record and a unique code. Print the displayed code inside that physical box. The code is shown only once; the database stores its hash. For a production run, use **Bulk production batch** to generate codes for up to 500 boxes in one operation. Customers never need admin access; they only sign in to redeem the code printed in their own box.

### Automatic product-box code generation
The `product_boxes` table links each issued box to exactly one row in `box_codes`. Creating a product box and issuing its code happen in one database transaction, so a box cannot be saved without its code or vice versa. Every code is generated using secure randomness and can be redeemed only once. The factory dashboard lists the latest created boxes and whether their codes have been redeemed.

Note: In this starter website, the box-creation form is the event that triggers code generation. If your factory already uses separate inventory, billing, ERP, or packaging software, that software must be connected to this app (API/integration) to trigger code creation automatically without a staff member submitting the form.

## Sample single-use codes
`BOX-7K4M-9Q2P`, `BOX-8R3N-5W6T`, `BOX-2H9D-4C7V`, `BOX-6P1A-8L3X`, `BOX-5T8B-2M4J`

## Security notes
- Box codes are generated using cryptographically secure randomness and stored as SHA-256 hashes (not plaintext).
- A unique database constraint and a transaction prevent a code being claimed more than once, including concurrent attempts.
- Codes are case-normalized; invalid and already-used codes receive a generic error.
- Login uses password hashing; state-changing forms use CSRF tokens; SQL uses prepared statements.
- Use a strong MySQL password, keep `.env` private, enable HTTPS, and back up the database. This is an educational starter project, not a production-certified loyalty platform.

## Project structure
- `public/` — web entry point and assets
- `app/` — database connection, auth, helpers, page controllers
- `database/` — MySQL database creation script
- `storage/` — reserved for runtime files
- `tests/` — test notes
- `ASSUMPTIONS.md`, `ARCHITECTURE.md`, `AI_LOG.md` — assignment evidence

## Tests
The previous SQLite-specific smoke test is not applicable to this MySQL version. Verify the main flows using the demo accounts after the MySQL database is configured. Automated integration tests should be run against a separate test database, not a production database.

## Deployment
No public deployment is included. Configure a MySQL database and a dedicated database user with only the required privileges. Point the web server document root at `public/`, keep `.env` outside public access, and replace demo credentials before launch.

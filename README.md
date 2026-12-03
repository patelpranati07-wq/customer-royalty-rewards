# BoxPerks — Customer Loyalty Rewards

A PHP website for a factory that sells boxed physical products. Customers register, enter the one-time code printed inside/on a product box, and earn points. Factory staff use an admin dashboard to issue codes, configure rewards, review redemptions, and monitor activity.

## Tech stack
- PHP 8.1+ (plain PHP; no framework)
- SQLite via PDO (easy local setup; no database server required)
- HTML, CSS, vanilla JavaScript
- PHP sessions, `password_hash`, CSRF tokens, prepared SQL statements

## Requirements
- PHP 8.1 or newer
- PHP extensions: `pdo_sqlite`, `sqlite3`
- A web server (PHP built-in server is sufficient)

## Run locally
1. Unzip the project.
2. In a terminal, enter the project directory.
3. Run: `php -S localhost:8000 -t public`
4. Open http://localhost:8000
5. The SQLite database is created automatically at `storage/loyalty.sqlite` on first request.

### Demo accounts
- Admin: `admin@example.com` / `Admin123!
- Customer: `customer@example.com` / `Customer123!`

Demo accounts are created automatically on first run. Change these passwords before any real deployment. The seeded admin account is for demonstration only.

## Demo flow
1. Sign in as the customer and open **Redeem code**.
2. Enter a code from the sample code list below. Each code can be redeemed only once globally.
3. View the updated points balance and available rewards.
4. Sign out and sign in as admin to view the dashboard, create batches of codes, add/edit rewards, and review redemption activity.

### Sample single-use codes
`BOX-7K4M-9Q2P`, `BOX-8R3N-5W6T`, `BOX-2H9D-4C7V`, `BOX-6P1A-8L3X`, `BOX-5T8B-2M4J`

## Security notes
- Box codes are generated using cryptographically secure randomness and stored as SHA-256 hashes (not plaintext).
- A unique database constraint and a transaction prevent a code being claimed more than once, including concurrent attempts.
- Codes are case-normalized; invalid and already-used codes receive a generic error.
- Login uses password hashing; state-changing forms use CSRF tokens; SQL uses prepared statements.
- This is an educational starter project, not a production-certified loyalty platform. Add HTTPS, email verification, backups, monitoring, and stronger abuse controls before launch.

## Project structure
- `public/` — web entry point, assets
- `app/` — configuration, database, auth, helpers, page controllers
- `storage/` — SQLite database (created at runtime; ignored by git)
- `tests/` — automated smoke/security checks
- `ASSUMPTIONS.md`, `ARCHITECTURE.md`, `AI_LOG.md` — assignment evidence

## Tests
Run `php tests/run.php`. It checks code generation/hash handling, one-time redemption, and reward eligibility using an isolated temporary SQLite database. See `tests/README.md`.

## Deployment
No public deployment is included. Deploy the `public/` directory as the web root on a PHP host with SQLite enabled, and ensure `storage/` is writable but not publicly accessible. Set `APP_ENV=production` and replace demo credentials before launch.

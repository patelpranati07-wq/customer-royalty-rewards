# Test notes

This project now uses MySQL (PDO MySQL), not SQLite. Enable `pdo_mysql`, create the database using `database/create_database.sql`, configure `.env`, and exercise the registration/login, single-use box-code redemption, and reward-claim flows using the demo accounts.

Run `php tests/run.php` to confirm the PDO MySQL driver is enabled. This lightweight check is not a full integration test; use a separate disposable MySQL database for automated integration testing.

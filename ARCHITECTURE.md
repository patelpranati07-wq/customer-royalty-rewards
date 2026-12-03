# Architecture

## Stack choice
Plain PHP 8.1+ with PDO/MySQL was selected because the assignment explicitly requests PHP, the project is small enough not to need a framework, and MySQL matches the requested relational database setup. Server-rendered pages keep the code explainable. Vanilla CSS/JS avoids build tooling.

## Main components
- `public/index.php`: front controller and route dispatch.
- `app/Database.php`: connection, schema creation, demo seeding.
- `app/Auth.php`: session login/logout and role checks.
- `app/Helpers.php`: escaping, CSRF, redirects, flash messages.
- `app/LoyaltyService.php`: secure code generation, issuance, redemption, reward claims.
- `app/Views.php`: shared page layout and page rendering.
- MySQL database `customer_loyalty`: persistent application data; tables are created automatically on first run.

## Data model
- **users**: email (unique), password hash, role (`customer`/`admin`), points, creation time.
- **box_codes**: SHA-256 code hash (unique), points value, status, batch ID, created time, redeemed-by user and time.
- **rewards**: name, description, point cost, active flag, creation time.
- **reward_claims**: customer, reward, points spent, claim time, fulfilment status.
- **redemptions**: customer, code ID, points earned, redemption time. `code_id` is unique.

## Redemption sequence
1. Customer submits the code with a CSRF token.
2. Input is normalized and hashed; plaintext is never stored.
3. A database transaction starts and selects the matching unused code.
4. The code is marked redeemed and a redemption row is inserted. The unique `redemptions.code_id` constraint is a second line of defence.
5. The customer's points are incremented and the transaction commits. Any failure rolls back all changes.

## Diagram

```mermaid
flowchart TD
    C[Customer] -->|Register / sign in| WEB[PHP website]
    C -->|Enter box code| SVC[Loyalty service]
    ADMIN[Factory admin] -->|Dashboard / manage| WEB
    WEB --> AUTH[Session + role checks]
    WEB --> SVC
    SVC --> DB[(MySQL database)]
    DB --> U[Users and points]
    DB --> BC[Hashed one-time box codes]
    DB --> RW[Rewards and claims]
    DB --> RD[Redemption audit history]
```

## Fraud controls and limitations
- High-entropy random code material from `random_bytes`.
- Codes are stored as SHA-256 hashes, so a database read does not reveal usable codes.
- Unique hash and unique redemption constraints stop duplicate use.
- Atomic transactions ensure points and code state change together.
- CSRF protection, password hashing, output escaping, prepared statements, and role checks protect common web attack surfaces.
- A copied unused code can still be redeemed by the first person who obtains it. Put codes inside sealed packaging or use scratch-off labels; for high-risk products, add serial/QR signing, purchase/retailer validation, per-account limits, and fraud review.

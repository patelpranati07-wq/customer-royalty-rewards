# Test plan

## Automated
Run `php tests/run.php`. The script uses a temporary SQLite database and removes it afterward.

Expected checks:
- A generated code has a unique hash.
- A code can be redeemed once.
- Reusing the same code is rejected.
- A reward claim deducts points only when the customer can afford it.

## Manual browser test
1. Start the site and sign in with the demo customer.
2. Redeem `BOX-7K4M-9Q2P`; confirm the balance increases by 10.
3. Submit the same code again; confirm it is rejected and points do not change.
4. Claim the “₹100 product voucher” reward after earning enough points; confirm the balance decreases by the reward cost.
5. Sign in as admin; verify the dashboard counts and redemption activity.
6. Generate a batch of codes; copy the displayed codes and confirm the batch is counted as issued.
7. Sign in as a customer and redeem one newly generated code.
8. Submit a form without a valid CSRF token (e.g. remove the hidden token in browser devtools); confirm the request is rejected.
9. Try opening `/admin` while signed in as a customer; confirm access is denied.

Record actual results/date in this file when you run the tests on your machine.

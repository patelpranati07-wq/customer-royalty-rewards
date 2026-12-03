# AI_LOG.md — key AI interactions and review notes

This log records representative prompts, decisions, and corrections made while building the project. The developer must be able to explain the final implementation.

1. **Prompt:** “Design a small PHP loyalty website for boxed products with customer and factory-admin roles.”  
   **Outcome:** Initially chose plain PHP, then updated the project to MySQL as requested; retained server-rendered pages, and separate service/auth/helper files. Reviewed the architecture and kept the scope small enough to demo.

2. **Prompt:** “How should a customer prove a purchase without retailer integration?”  
   **Outcome:** Use a unique one-time code printed inside each box. Documented the limitation that a stolen unused code can be claimed by its first holder.

3. **Prompt:** “Implement secure code issuance and one-time redemption.”  
   **AI mistake noticed:** An early implementation idea stored raw box codes in the database.  
   **How it was caught:** A database leak would expose every unused code and allow fraud.  
   **Fix:** Store only SHA-256 hashes; show plaintext codes only once at batch creation.

4. **Prompt:** “Prevent two customers redeeming the same code at the same time.”  
   **AI mistake noticed:** A simple ‘check used, then update’ flow without a transaction can race.  
   **How it was caught:** Two requests could both read the unused state before either update completed.  
   **Fix:** Use a database transaction, conditional update, and unique `redemptions.code_id` constraint.

5. **Prompt:** “Add an admin dashboard with meaningful factory monitoring.”  
   **Outcome:** Added counts for customers, issued codes, used codes, points issued, rewards claimed, recent activity, and code batch creation.

6. **Prompt:** “Add customer reward claiming.”  
   **AI mistake noticed:** A naive flow could subtract points before confirming the claim insert succeeded.  
   **How it was caught:** A failed insert would leave the customer's balance incorrect.  
   **Fix:** Deduct points and create the claim in the same transaction; rollback on error.

7. **Prompt:** “Review the PHP forms for common web security problems.”  
   **Outcome:** Added CSRF tokens, output escaping, prepared statements, password hashing, role checks, and generic invalid-code errors.

8. **Prompt:** “Create a test plan for the demo.”  
   **Outcome:** Added an automated SQLite test script and manual browser test checklist. The test script is runnable with PHP CLI and requires `pdo_sqlite`.

9. **Prompt:** “Database I want in MySQL.”  
   **Outcome:** Replaced the SQLite connection and schema with PDO MySQL/InnoDB, added MySQL environment settings and a database creation script, and updated setup instructions. The app creates tables and demo records on first request after the MySQL database is created.

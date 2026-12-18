# Running the Portfolio collection in Postman Desktop

## Run recorded on 18 December 2026

| Environment | Iterations | Tests | Passed | Failed | Skipped | Errors | Success rate |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| Portfolio-Local | 1 | 30 | 30 | 0 | 0 | 0 | 100% |

Postman Desktop reported a duration of **3.472 seconds** and an average response time of **27 ms**. [View the original runner screenshot](screenshots/postman.png).

The checks covered public pages, access restrictions, contact validation, CSRF, login, session rotation, the inbox and logout. The isolated inbox started empty. After the run, a database query matched exactly one row by its generated sender, test email and message body. The disposable administrator was removed after verification.

## Prepare the isolated application

If the test copy is already installed, verify its database settings and skip to account creation. All 30 Local requests use the isolated copy.

1. In phpMyAdmin, create a new empty database named `portfolio_postman`. Import [schema.sql](../database/schema.sql) and run the following SQL in that database.

   ```sql
   INSERT INTO profile (id, full_name) VALUES (1, 'Test');
   INSERT INTO portfolio_settings (profile_id, headline, roles, introduction)
   VALUES (1, 'Test', 'Tester', 'Hello');
   ```

2. Create a dedicated local MySQL user with SELECT on this database and INSERT on its `portfolio_messages` table only. Use phpMyAdmin's administrative account for setup and account imports.
3. Create `C:\xampp1\htdocs\rhai_portfolio_test`. Copy the **contents** of the checkout's `portfolio` folder directly into it, including hidden `.htaccess` files. Exclude `config.php`, private uploads and stored résumés. Keep the protected directories. Add `Require local` to the top of the test copy's root `.htaccess`.
4. Copy [config.example.php](../deploy/config.example.php) to `C:\xampp1\htdocs\rhai_portfolio_test\config.php`. Fill in the dedicated database credentials, set the host to `127.0.0.1` and the database to `portfolio_postman`. Keep secure cookies off for local HTTP. Append this code inside the PHP block of the **test copy only**.

   ```php
   if (DB_HOST !== '127.0.0.1' || DB_NAME !== 'portfolio_postman') {
       http_response_code(503);
       exit;
   }
   header('X-Portfolio-Test: portfolio_postman');
   ```

5. Open [the isolated homepage](http://localhost/rhai_portfolio_test/). Look for the name Test. There is no extra `portfolio/` in this URL.

## Create an account and run

1. Use the [PowerShell administrator instructions](../README.md#create-a-local-administrator) with a new disposable password and replace `professor` with a unique test username. Import that file into **portfolio_postman** only, then delete the file.
2. In Postman Desktop, select **Import** and choose the three JSON files in the checkout root. Use a private workspace. Select **Portfolio-Local**. Keep `baseUrl` at `http://localhost/rhai_portfolio_test/`. Set local values for `adminUsername` and `adminPassword` to the disposable account and set `enableIsolatedTests` to `true`. Never share or export the populated environment.
3. Select **Portfolio → Run collection**. Run both folders in order, once, with zero delay. Leave the collection's disabled redirects and disabled cookie jar in place. The scripts pass the session cookie explicitly. Avoid saving responses. Run the requests together so session variables survive and the repeat submission arrives within 45 seconds.
4. Check that all **30 requests** ran and review failed or skipped checks. A failed isolation marker or session assertion can skip later requests. Fix the first failure and restart from the beginning. Each successful submission adds a synthetic message even if a later check fails.
5. To confirm persistence, copy the generated sender starting with `Postman-` from **Submit unique message**. In phpMyAdmin select `portfolio_postman`, replace the placeholder below with the complete sender and expect one row.

   ```sql
   SELECT COUNT(*) AS matches_found
   FROM portfolio_messages
   WHERE sender = 'REPLACE_WITH_COMPLETE_SENDER'
     AND email = 'qa@example.invalid';
   ```

6. Capture the runner summary for submission with credentials, request bodies and cookies hidden. Clear both credential values, set `enableIsolatedTests` back to `false` and remove the disposable account from the test database when finished.

For a read-only hosted check, select **Portfolio-Production** and run only **Public GET checks**. Check the destination first. A hosting challenge or TLS error is a failed or blocked check. Keep the result separate from the local run.

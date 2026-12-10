# Deploy RhaiWeb to InfinityFree

**Expected cost: ₱0/month** on the Free plan using its free subdomain, HTTPS, PHP 8.4, and MySQL/MariaDB. The app uses PDO MySQL, Fileinfo, mbstring, and PHP sessions. Verify these on the assigned server during rollout. The local test environment uses PHP 8.2. [Free plan](https://www.infinityfree.com/) · [PHP 8.4 announcement](https://forum.infinityfree.com/t/free-hosting-is-now-upgraded-to-php-8-4/120906)

## 1. Create the site

In the [InfinityFree dashboard](https://dash.infinityfree.com/), create a Free Hosting account with an available free subdomain and open its control panel. Use the assigned hostname without `www`. HTTPS is included automatically for supported free subdomains. [Free-subdomain HTTPS](https://forum.infinityfree.com/t/why-ssl-doesnt-work-on-www-subdomains-and-other-free-subdomain-ssl-issues/116209)

## 2. Upload the application

1. Extract the release ZIP locally. Using File Manager or FTP, upload the **contents** of its `htdocs/` directory into the hosting account's `htdocs/`. Include hidden `.htaccess` files. The public entry points are `/index.php`, `/resume.php`, and `/admin/login.php`. Keep the ZIP and its `setup/` directory local. [InfinityFree migration guide](https://forum.infinityfree.com/t/how-to-migrate-your-website-to-infinityfree/49315)
2. If your installation has additional runtime photos or a stored résumé PDF, transfer only the referenced files privately to `htdocs/assets/uploads/` or `htdocs/storage/`. Review the résumé before exposing it through the public download link.
3. In **MySQL Databases**, create an empty database. Copy [the configuration example](config.example.php) to `htdocs/config.php`. Set the database name, MySQL username, password, and provider-assigned MySQL hostname. Set `PORTFOLIO_SECURE_COOKIES` to `true` on the HTTPS site. Set the PHP control-panel option `display_errors` to Off if it is available.

## 3. Import the database

1. In the control panel, open **phpMyAdmin**, select the new database, and use **Import** to load `setup/schema.sql` from the extracted ZIP.
2. Import the current portfolio content from a private export. You can generate it from your existing XAMPP installation with the command below. The file carries profile, settings, education and portfolio content, including hidden profile fields. Keep it private and check the admin privacy settings before sharing the URL.

   ```powershell
   New-Item -ItemType Directory -Force release | Out-Null
   & C:/xampp1/php/php.exe scripts/export-content.php release/portfolio-content.sql
   ```

3. Create a fresh admin using a unique 16–72 character ASCII password from your password manager. Substitute your preferred username. PowerShell masks password entry and passes it to PHP over standard input. Import the resulting `release/admin.sql` in phpMyAdmin. Keep this file private because it contains the bcrypt password hash.

   ```powershell
   $secret = Read-Host 'New production admin password' -AsSecureString
   ([System.Net.NetworkCredential]::new('', $secret)).Password |
     & C:/xampp1/php/php.exe scripts/create-admin.php YOUR_ADMIN_NAME release/admin.sql
   Remove-Variable secret
   ```

## 4. Enforce HTTPS and verify

1. Visit the assigned HTTPS URL and confirm the certificate is valid. Append these lines to `htdocs/.htaccess`, substituting the exact assigned hostname. [InfinityFree redirect guide](https://forum.infinityfree.com/t/how-to-force-all-traffic-to-https/49322)

   ```apache
   RewriteEngine On
   RewriteCond %{HTTP:X-Forwarded-Proto} !https
   RewriteCond %{HTTPS} off
   RewriteRule ^ https://YOUR-FREE-SUBDOMAIN.example%{REQUEST_URI} [R=301,L]
   ```

2. Check the HTTP redirect, home page, navigation, images, résumé, login, logout, dashboard access after logout, and a test contact submission in the admin inbox. Confirm `/config.php`, `/includes/db.php`, and direct `/storage/` requests are blocked. Check for `Secure`, `HttpOnly`, and `SameSite=Lax` on the PHP session cookie.
3. Test a small image and PDF in the dashboard if you use uploads. The app permits photos up to 5 MiB and PDFs up to 10 MiB. InfinityFree caps PHP, JavaScript, and HTML files at 1 MB, `.htaccess` at 10 kB, and other files at 10 MB. The server's PHP request limits also apply. [File limits](https://forum.infinityfree.com/t/file-size-and-upload-limits/49308)

InfinityFree requires browser JavaScript and cookies and enforces shared resource limits. The contact form stores submissions in MySQL and needs no email service. [Browser security](https://forum.infinityfree.com/t/browser-security-system-features-and-limitations/49353)

## Future updates

Edit content through the live dashboard. For code changes, test locally, commit the change, then upload only changed application files from `portfolio/` to the live `htdocs/`. Preserve the production config, HTTPS rules, uploads, and database. Keep private backups of files and the database before changes. For schema changes, apply a targeted migration to the existing production database. [Backup guide](https://forum.infinityfree.com/t/how-to-backup-your-website/49304)

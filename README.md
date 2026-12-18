# RhaiWeb | RhaizaPortfolio

I'm Rhaiza Y. Alberto, a 3rd year Computer Science student at Western Mindanao State University. I built RhaiWeb to share my education, projects and work experience. I wanted to update my résumé from a dashboard and learn how a PHP form connects to a MySQL database.

![Desktop homepage in dark mode](docs/screenshots/desktop.webp)

## Objectives and features

- Make my work easy to browse on a phone or laptop. The site has section links, light and dark themes, and a résumé that opens as HTML or downloads as a PDF when one is uploaded.
- Keep content in a database. An administrator can edit the profile, education, skills, projects, experience and visibility settings.
- Handle contact messages from submission to review. PHP validates the form, saves accepted messages in MySQL and displays them in the admin inbox.
- Test what visitors and signed-in administrators can do, including what happens after logout.

## How the project is organized

The frontend uses HTML, CSS, vanilla JavaScript, Inter and Lucide. The backend uses PHP 8.2 with PDO MySQL, mbstring, Fileinfo and sessions. I tested it on Apache 2.4 and MariaDB in XAMPP. No frontend build or Composer install is required.

| Path | Purpose |
| --- | --- |
| `index.php`, `.htaccess` | Redirect the checkout root and protect project files |
| `portfolio/index.php`, `portfolio/resume.php` | Homepage, contact form and résumé |
| `portfolio/admin/` | Login, access check, dashboard and logout |
| `portfolio/includes/` | Database connection, queries, validation and CSRF helpers |
| `portfolio/assets/` | Styles, scripts, fonts, images and uploads |
| `portfolio/storage/` | Protected résumé storage and MariaDB migrations |
| `database/schema.sql` | Empty database structure |
| `deploy/`, `scripts/` | Configuration example, deployment notes and command-line tools |
| `Portfolio*.json` | Postman collection and two environments |

## Run locally with XAMPP

Install XAMPP with PHP 8.2 and start **Apache** and **MySQL** in the control panel. These examples use `C:\xampp1` and Apache on port 80. Adjust the drive and XAMPP folder if needed. Keep the checkout name `rhai_portfolio` for the supplied Postman URLs.

For a new checkout, run in PowerShell after the repository has been published.

```powershell
Set-Location C:\xampp1\htdocs
git clone https://github.com/Rhaiza726/RhaizaPortfolio.git rhai_portfolio
Set-Location rhai_portfolio
```

If you already have a working installation, keep its configuration and database. Skip the fresh setup below.

### Set up a fresh demonstration database

1. Open [phpMyAdmin](http://localhost/phpmyadmin/). Create and select an empty database named `portfolio_demo` with `utf8mb4`. Import [database/schema.sql](database/schema.sql).
2. In the SQL tab, create the profile used by the homepage.

   ```sql
   INSERT INTO profile (id, full_name, photo_url)
   VALUES (1, 'Rhaiza Y. Alberto', 'assets/uploads/profile_3f0939d9af764aae.jpg');
   ```

3. Import [upgrade.sql](portfolio/storage/upgrade.sql), then [academic.sql](portfolio/storage/academic.sql). These MariaDB scripts add starter settings, education and portfolio content. Use this sequence only for a fresh demo. The migrations can update existing content. Private profile fields, inbox messages, uploaded PDFs and admin accounts are omitted.
4. Create a local database user with SELECT, INSERT, UPDATE and DELETE on `portfolio_demo` only. From the checkout root, run `Copy-Item deploy/config.example.php portfolio/config.php`. Edit the copy. Set `DB_HOST` to `127.0.0.1`, `DB_NAME` to `portfolio_demo`, and `DB_USER` and `DB_PASS` to the local database account details. Leave `PORTFOLIO_SECURE_COOKIES` false for local HTTP.

### Create a local administrator

The professor can choose a new password on their own computer. From the checkout root in PowerShell, run the following and enter a unique password of 16–72 printable ASCII characters. The password is masked and passed to PHP through standard input.

```powershell
$out = Join-Path $env:TEMP ("portfolio-" + [guid]::NewGuid() + ".sql")
$secret = Read-Host 'Local demo password' -AsSecureString
try {
    ([System.Net.NetworkCredential]::new('', $secret)).Password |
        & C:\xampp1\php\php.exe scripts/create-admin.php professor $out
    if ($LASTEXITCODE -eq 0) { Write-Output $out }
} finally {
    $secret.Dispose()
    Remove-Variable secret
}
```

Import the printed SQL file into **portfolio_demo** in phpMyAdmin. It contains a bcrypt hash. Delete the file after import with `Remove-Item -LiteralPath $out`. Sign in as `professor` with the password you chose. The script creates a new account and never overwrites one. Choose another username if needed.

| Page | Local URL |
| --- | --- |
| Homepage | [http://localhost/rhai_portfolio/portfolio/](http://localhost/rhai_portfolio/portfolio/) |
| Résumé | [resume.php](http://localhost/rhai_portfolio/portfolio/resume.php) |
| Admin login | [admin/login.php](http://localhost/rhai_portfolio/portfolio/admin/login.php) |
| Dashboard | [admin/dashboard.php](http://localhost/rhai_portfolio/portfolio/admin/dashboard.php) |

[The checkout root](http://localhost/rhai_portfolio/) redirects to the homepage. The dashboard redirects signed-out visitors to login. Apache must honor `.htaccess` and load `mod_rewrite`. Keep directory listings disabled. A direct request for `portfolio/config.php` should return 403. A 503 on the homepage usually means the configuration is missing or the database connection failed.

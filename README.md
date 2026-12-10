# RhaiWeb Portfolio

RhaiWeb showcases my education, software projects, technical skills, and experience. The PHP dashboard manages portfolio content, appearance, résumé uploads, and incoming messages.

![RhaiWeb desktop homepage in dark mode](docs/screenshots/desktop.webp)

<details>
<summary>Mobile preview</summary>

![RhaiWeb mobile homepage in dark mode](docs/screenshots/mobile.webp)

</details>

## Features and stack

- Responsive portfolio with light and dark themes, project images, section navigation, and a downloadable résumé.
- Session-based admin login with portfolio editing and a contact inbox.
- Contact submissions stored in MySQL.
- PHP 8.2 or newer, PDO MySQL, mbstring, Fileinfo, PHP sessions, MySQL or MariaDB, and Apache 2.4 with .htaccess overrides. The frontend uses vanilla JavaScript, CSS, Inter, and Lucide. The PHP app requires no dependency installation or build step.

## Run locally

1. Copy or clone the project into XAMPP's `htdocs` folder and start Apache and MySQL.
2. For the existing installation, keep its database and `portfolio/config.php`. For a fresh installation, create an empty database in phpMyAdmin and import [the schema](database/schema.sql), then import your private content export. To start with an empty portfolio, initialize a profile and its settings in phpMyAdmin:

   ```sql
   INSERT INTO profile (id, full_name) VALUES (1, 'Your Name');
   INSERT INTO portfolio_settings (profile_id, headline, roles, introduction)
     VALUES (1, 'Your headline', 'Your role', 'Introduce yourself here.');
   ```

3. For a fresh install, copy [the configuration example](deploy/config.example.php) to `portfolio/config.php`, enter your local database details, and leave `PORTFOLIO_SECURE_COOKIES` false for local HTTP. Follow the [admin creation steps](deploy/INFINITYFREE.md#3-import-the-database) and import the resulting SQL into the local database.
4. Open the [local preview](http://localhost/rhai_portfolio/portfolio/) for a checkout named `rhai_portfolio`. Use [Admin Login](http://localhost/rhai_portfolio/portfolio/admin/login.php) to manage the site.

## Deploy

Use the [InfinityFree deployment guide](deploy/INFINITYFREE.md) to host the full app together on its free PHP and MySQL plan. The guide covers HTTPS, database import, account setup, file uploads and updates.

An optional Netlify proxy configuration is available for a public HTTPS PHP origin that accepts proxy requests. Its build command is `node scripts/build-netlify.mjs`, its publish directory is `dist`, and it uses `PORTFOLIO_ORIGIN` at build time. Deploy directly to the PHP host when using InfinityFree.

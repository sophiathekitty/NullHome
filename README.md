# NullHome Template

A self-hosted home automation skeleton built with PHP 8.2+, MySQL 8+, and vanilla JavaScript (ES2022). No frameworks, no Composer runtime dependencies, no JS bundlers — just clean, readable code you can own and extend.

---

## Folder Structure

| Path | Purpose |
|---|---|
| `.github/workflows/` | GitHub Actions CI (PHP + JS test suites) |
| `api/` | API front controller (`index.php`) |
| `app/` | SPA shell — outputs the main HTML document |
| `controllers/` | PHP controller classes (one per API resource) |
| `install/` | Web-based install wizard |
| `models/` | PHP model classes (PDO-backed data layer) |
| `modules/db/` | `DB.php` (PDO singleton), `QueryBuilder.php`, and `DatabaseValidationService.php` |
| `public/css/` | Application stylesheets |
| `public/js/` | Client-side JavaScript (MVC pattern) |
| `services/` | Cron-triggered PHP service scripts |
| `tests/` | PHPUnit test suite |
| `tests/js/` | Jest test suite |
| `views/` | PHP view partials (extend here) |

---

## Setup

### 1. Clone the repository

```bash
git clone https://github.com/your-username/NullHome-template-.git
cd NullHome-template-
```

### 2. Configure the database

```bash
cp config.php.example config.php
# Edit config.php and set your DB_HOST, DB_NAME, DB_USER, DB_PASS
```

### 3. Install dependencies

```bash
composer install
npm install
```

### 4. Initialise the database

```bash
php services/reboot.php
```

Alternatively, visit the app in a browser without `config.php` present to use the web-based install wizard.

### 5. Web server

**Apache** — ensure `mod_rewrite` is enabled. The included `.htaccess` handles routing automatically.

**Nginx** — add the following to your server block:

```nginx
location / {
    try_files $uri $uri/ /index.php?$query_string;
}

location ^~ /api/ {
    try_files $uri $uri/ /api/index.php?$query_string;
}
```

---

## Running PHP Tests

```bash
# Create a test database config
cp config.php.example config.test.php
# Edit config.test.php and set DB_NAME to your test database name

# Run tests
./vendor/bin/phpunit --testdox
```

---

## Running JS Tests

```bash
# Run the test suite
npm test

# Run with coverage report (must meet >= 80% line coverage)
npm run test:coverage

# Run the linter (must report zero errors)
npm run lint
```

---

## Cron Jobs

Add the following to your crontab (`crontab -e`):

```cron
@reboot              php /path/to/services/reboot.php
* * * * *            php /path/to/services/every_minute.php
0 * * * *            php /path/to/services/every_hour.php
0 0 * * *            php /path/to/services/every_day.php
0 0 1 * *            php /path/to/services/every_month.php
```

---

## Further Reading

- [CONVENTIONS.md](CONVENTIONS.md) — PHP and JS coding conventions, PHPDoc/JSDoc standards, and MVC layering rules.
- [API_CONVENTIONS.md](API_CONVENTIONS.md) — API URL structure, routing algorithm, and response envelope shape.
- [APP_CONVENTIONS.md](APP_CONVENTIONS.md) — Front-end MVC architecture, BaseModel/BaseView/BaseController interfaces, and JS testing conventions.

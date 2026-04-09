<?php

/**
 * Install wizard.
 *
 * Displayed when config.php does not exist. Guides the user through setting up
 * the database connection and writes config.php once validated.
 */

// If already configured, redirect to the app.
if (defined('APP_ROOT') || file_exists(__DIR__ . '/../config.php')) {
    header('Location: /');
    exit;
}

// Temporary APP_ROOT for path building during install.
define('APP_ROOT', dirname(__DIR__));

$errors  = [];
$success = false;
$results = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host    = trim($_POST['db_host']    ?? '');
    $name    = trim($_POST['db_name']    ?? '');
    $user    = trim($_POST['db_user']    ?? '');
    $pass    = $_POST['db_pass']         ?? '';

    // ── Validate inputs ───────────────────────────────────────────────────────
    if ($host === '') { $errors[] = 'Database host is required.'; }
    if ($name === '') { $errors[] = 'Database name is required.'; }
    if ($user === '') { $errors[] = 'Database username is required.'; }

    if (empty($errors)) {
        // ── Test connection ───────────────────────────────────────────────────
        try {
            $testDsn = "mysql:host={$host};charset=utf8mb4";
            $testPdo = new PDO($testDsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            // Create the database if it does not exist.
            $testPdo->exec("CREATE DATABASE IF NOT EXISTS `{$name}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        } catch (PDOException $e) {
            $errors[] = 'Database connection failed: ' . $e->getMessage();
        }
    }

    if (empty($errors)) {
        // ── Write config.php ──────────────────────────────────────────────────
        $configContent = <<<PHP
<?php
define('DB_HOST',    '{$host}');
define('DB_NAME',    '{$name}');
define('DB_USER',    '{$user}');
define('DB_PASS',    '{$pass}');
define('DB_CHARSET', 'utf8mb4');
define('APP_ROOT',   __DIR__);
PHP;

        if (is_writable(APP_ROOT)) {
            file_put_contents(APP_ROOT . '/config.php', $configContent);
        } else {
            $errors[] = 'The application root directory is not writable. Cannot write config.php.';
        }
    }

    if (empty($errors)) {
        // ── Run database validation ───────────────────────────────────────────
        try {
            require_once APP_ROOT . '/modules/db/DB.php';
            require_once APP_ROOT . '/modules/db/DatabaseValidationService.php';

            // Re-define constants for the newly written config.
            define('DB_HOST',    $host);
            define('DB_NAME',    $name);
            define('DB_USER',    $user);
            define('DB_PASS',    $pass);
            define('DB_CHARSET', 'utf8mb4');

            $validation = DatabaseValidationService::validate();
            $results    = $validation['results'];

            if ($validation['success']) {
                $success = true;
            } else {
                $errors[] = 'Database setup failed: ' . $validation['error'];
            }
        } catch (Throwable $e) {
            $errors[] = 'Unexpected error during setup: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>nullhome — Install</title>
    <link rel="stylesheet" href="/public/css/install.css">
</head>
<body>
    <div class="install-wrapper">
        <h1>nullhome — Installation</h1>

        <?php if ($success): ?>
            <div class="install-success">
                <p>Installation complete! Your database has been set up successfully.</p>
                <ul>
                    <?php foreach ($results as $result): ?>
                        <li>
                            <strong><?= htmlspecialchars($result['model']) ?></strong>
                            (<?= htmlspecialchars($result['table']) ?>):
                            <?= htmlspecialchars($result['status']) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a href="/" class="btn">Go to the app &rarr;</a>
            </div>
        <?php else: ?>
            <?php if (!empty($errors)): ?>
                <div class="install-errors">
                    <ul>
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="post" class="install-form">
                <div class="form-group">
                    <label for="db_host">Database Host</label>
                    <input type="text" id="db_host" name="db_host"
                           value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost') ?>"
                           required>
                </div>
                <div class="form-group">
                    <label for="db_name">Database Name</label>
                    <input type="text" id="db_name" name="db_name"
                           value="<?= htmlspecialchars($_POST['db_name'] ?? 'nullhome') ?>"
                           required>
                </div>
                <div class="form-group">
                    <label for="db_user">Database Username</label>
                    <input type="text" id="db_user" name="db_user"
                           value="<?= htmlspecialchars($_POST['db_user'] ?? '') ?>"
                           required>
                </div>
                <div class="form-group">
                    <label for="db_pass">Database Password</label>
                    <input type="password" id="db_pass" name="db_pass">
                </div>
                <button type="submit" class="btn">Install</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>

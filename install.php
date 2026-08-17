<?php
/**
 * One-click installer — creates database tables.
 * Visit: http://localhost/Word_Converter/install.php
 * Delete this file after installation.
 */

declare(strict_types=1);

require_once __DIR__ . '/config/config.php';

$messages = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $dsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);

        $schema = file_get_contents(__DIR__ . '/database/schema.sql');
        if ($schema === false) {
            throw new RuntimeException('Could not read database/schema.sql');
        }

        // Split and run statements
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        $pdo->exec("USE `" . DB_NAME . "`");

        // Remove CREATE DATABASE / USE from schema body
        $schema = preg_replace('/CREATE DATABASE.*?;/is', '', $schema);
        $schema = preg_replace('/USE\s+`?[\w]+`?\s*;/i', '', $schema);

        $statements = array_filter(array_map('trim', explode(';', $schema)));
        foreach ($statements as $stmt) {
            if ($stmt === '' || str_starts_with($stmt, '--')) {
                continue;
            }
            $pdo->exec($stmt);
        }

        // Ensure storage dirs
        foreach ([STORAGE_PATH, UPLOAD_PATH, CONVERTED_PATH, TEMP_PATH, LOG_PATH] as $dir) {
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
        }

        $messages[] = 'Database "' . DB_NAME . '" created and tables imported successfully.';
        $messages[] = 'Storage directories are ready.';
        $messages[] = 'You can now delete install.php for security.';
        $success = true;
    } catch (Throwable $e) {
        $messages[] = 'Error: ' . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Install — PDF2Word</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f3f6f8; font-family: system-ui, sans-serif; }
    .card { max-width: 520px; margin: 4rem auto; border: none; box-shadow: 0 8px 30px rgba(0,0,0,.08); border-radius: 14px; }
    .btn-teal { background: #0d9488; color: #fff; border: none; }
    .btn-teal:hover { background: #0f766e; color: #fff; }
  </style>
</head>
<body>
  <div class="card p-4">
    <h1 class="h4 mb-3">PDF2Word Installer</h1>
    <p class="text-muted">This will create the MySQL database and tables using credentials in <code>config/config.php</code>.</p>
    <ul class="small text-muted">
      <li>Host: <?= htmlspecialchars(DB_HOST) ?>:<?= htmlspecialchars(DB_PORT) ?></li>
      <li>Database: <?= htmlspecialchars(DB_NAME) ?></li>
      <li>User: <?= htmlspecialchars(DB_USER) ?></li>
    </ul>

    <?php foreach ($messages as $msg): ?>
      <div class="alert alert-<?= $success ? 'success' : 'danger' ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endforeach; ?>

    <?php if ($success): ?>
      <a href="<?= htmlspecialchars(APP_URL) ?>/" class="btn btn-teal w-100">Open Application</a>
    <?php else: ?>
      <form method="post">
        <button type="submit" class="btn btn-teal w-100">Install Database</button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>

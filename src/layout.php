<?php
declare(strict_types=1);

/**
 * Renders the shared page header and navigation bar.
 */
function render_header(string $title, string $activePage = ''): void
{
    $user = current_user();
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= e($title) ?> — Security with PHP</title>
  <link rel="stylesheet" href="/styles.css" />
</head>
<body>
  <header class="topbar">
    <div class="container topbar-inner">
      <a class="brand" href="/index.php">
        <span class="brand-badge">PHP</span>
        <span>Security with PHP</span>
      </a>
      <nav class="nav">
        <a href="/index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">1. Site Setup</a>
        <a href="/sqli_xss_demo.php" class="<?= $activePage === 'sqli_xss' ? 'active' : '' ?>">2. SQLi &amp; XSS</a>
        <a href="/upload.php" class="<?= $activePage === 'upload' ? 'active' : '' ?>">3. Secure Upload</a>
      </nav>
      <div class="auth-pill">
        <?php if ($user !== null): ?>
          <span class="badge badge-ok">Logged in: <?= e($user['username']) ?></span>
          <form method="post" action="/logout.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
            <button type="submit" class="btn btn-sm btn-outline">Logout</button>
          </form>
        <?php else: ?>
          <span class="badge badge-warn">Guest</span>
          <a href="/login.php" class="btn btn-sm btn-primary">Login</a>
          <a href="/register.php" class="btn btn-sm btn-outline">Register</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <main class="container main-content">
    <?php
}

/**
 * Renders the shared page footer.
 */
function render_footer(): void
{
    ?>
  </main>
  <footer class="footer">
    <div class="container">
      Security with PHP Demo &bull; Core &amp; Native PHP 8+ (PDO Prepared Statements, UTF-8 Escaping, Off-Webroot Authenticated Uploads)
    </div>
  </footer>
</body>
</html>
    <?php
}

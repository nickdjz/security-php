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
  <title><?= e($title) ?></title>
  <link rel="stylesheet" href="/styles.css" />
</head>
<body>
  <header class="topbar">
    <div class="container topbar-inner">
      <a class="brand" href="/index.php">File &amp; Post Portal</a>
      <nav class="nav">
        <a href="/index.php" class="<?= $activePage === 'home' ? 'active' : '' ?>">Home</a>
        <a href="/posts.php" class="<?= $activePage === 'posts' ? 'active' : '' ?>">Posts</a>
        <a href="/upload.php" class="<?= $activePage === 'upload' ? 'active' : '' ?>">Uploads</a>
      </nav>
      <div class="auth-bar">
        <?php if ($user !== null): ?>
          <span class="user-label">Hi, <strong><?= e($user['username']) ?></strong></span>
          <form method="post" action="/logout.php" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
            <button type="submit" class="btn btn-sm btn-outline">Logout</button>
          </form>
        <?php else: ?>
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
      &copy; <?= date('Y') ?> File &amp; Post Portal
    </div>
  </footer>
</body>
</html>
    <?php
}

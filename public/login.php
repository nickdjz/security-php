<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

if (current_user() !== null) {
    header('Location: /index.php');
    exit;
}

$error = '';
$next = (string) ($_GET['next'] ?? $_POST['next'] ?? '/upload.php');
// Prevent open redirect: allow relative local paths only
if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = '/upload.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token. Please refresh and try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $pdo = get_db();
        $stmt = $pdo->prepare('SELECT id, username, password_hash FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int) $user['id'];
            $_SESSION['username'] = (string) $user['username'];
            header('Location: ' . $next);
            exit;
        }

        $error = 'Invalid username or password.';
    }
}

render_header('Login');
?>
<div class="grid-2">
  <div class="card">
    <h1>Login</h1>
    <p class="subtitle">Authenticate to upload and view private files.</p>

    <?php if ($error !== ''): ?>
      <div class="alert alert-err"><?= e($error) ?></div>
    <?php endif; ?>

    <form method="post" action="/login.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />
      <input type="hidden" name="next" value="<?= e($next) ?>" />

      <label for="username">Username</label>
      <input id="username" type="text" name="username" required autocomplete="username" value="<?= e((string) ($_POST['username'] ?? '')) ?>" />

      <label for="password">Password</label>
      <input id="password" type="password" name="password" required autocomplete="current-password" />

      <button type="submit" class="btn btn-primary">Sign In</button>
    </form>
  </div>

  <div class="card">
    <h2>Security Built Into This Login</h2>
    <ul class="muted">
      <li><strong>SQLi Immune:</strong> Uses <code>PDO::prepare()</code> — trying <code>' OR '1'='1</code> fails.</li>
      <li><strong>Password Hashing:</strong> Verified with <code>password_verify()</code> against bcrypt/Argon2 hashes.</li>
      <li><strong>Session Fixation Protection:</strong> Calls <code>session_regenerate_id(true)</code> after login.</li>
      <li><strong>CSRF &amp; Open-Redirect Protection:</strong> Validates CSRF token and local-only <code>next</code> path.</li>
    </ul>
    <hr />
    <p class="muted">Demo user: <code>alice</code> / <code>Password123!</code></p>
    <p class="muted">No account? <a href="/register.php">Register here</a>.</p>
  </div>
</div>
<?php
render_footer();

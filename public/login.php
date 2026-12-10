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
if (!str_starts_with($next, '/') || str_starts_with($next, '//')) {
    $next = '/upload.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Session expired. Please try again.';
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
<div class="card narrow-card">
  <h1>Sign In</h1>
  <p class="subtitle">Enter your account details to continue.</p>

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

    <button type="submit" class="btn btn-primary">Login</button>
  </form>

  <hr />
  <p class="muted">Don't have an account? <a href="/register.php">Create one</a>.</p>
</div>
<?php
render_footer();

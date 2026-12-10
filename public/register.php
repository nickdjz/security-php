<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

if (current_user() !== null) {
    header('Location: /index.php');
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } else {
        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
            $error = 'Username must be 3-30 characters (letters, numbers, underscore only).';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } else {
            $pdo = get_db();
            $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
            $check->execute([$username]);

            if ($check->fetch()) {
                $error = 'That username is already taken.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)');
                $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
                $success = 'Account created.';
            }
        }
    }
}

render_header('Register');
?>
<div class="card narrow-card">
  <h1>Create Account</h1>
  <p class="subtitle">Register a new user account.</p>

  <?php if ($error !== ''): ?>
    <div class="alert alert-err"><?= e($error) ?></div>
  <?php endif; ?>
  <?php if ($success !== ''): ?>
    <div class="alert alert-ok"><?= e($success) ?> <a href="/login.php">Sign in now</a>.</div>
  <?php endif; ?>

  <form method="post" action="/register.php">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

    <label for="username">Username</label>
    <input id="username" type="text" name="username" required value="<?= e((string) ($_POST['username'] ?? '')) ?>" />

    <label for="password">Password (minimum 8 characters)</label>
    <input id="password" type="password" name="password" required />

    <button type="submit" class="btn btn-primary">Register</button>
  </form>

  <hr />
  <p class="muted">Already registered? <a href="/login.php">Login</a>.</p>
</div>
<?php
render_footer();

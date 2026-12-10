<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

$pdo = get_db();
$message = '';
$error = '';

// Handle XSS-safe & SQLi-safe post creation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token.';
    } else {
        $author = trim((string) ($_POST['author_name'] ?? ''));
        $title  = trim((string) ($_POST['title'] ?? ''));
        $body   = trim((string) ($_POST['body'] ?? ''));

        if ($author === '' || $title === '' || $body === '') {
            $error = 'All fields are required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO posts (author_name, title, body) VALUES (?, ?, ?)');
            $stmt->execute([$author, $title, $body]);
            $message = 'Post saved via PDO prepared statement and rendered safely with htmlspecialchars().';
        }
    }
}

// Handle SQLi-safe search
$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare('SELECT id, author_name, title, body, created_at FROM posts WHERE title LIKE ? OR body LIKE ? ORDER BY id DESC');
    $stmt->execute([$like, $like]);
    $posts = $stmt->fetchAll();
} else {
    $posts = $pdo->query('SELECT id, author_name, title, body, created_at FROM posts ORDER BY id DESC')->fetchAll();
}

render_header('2. SQL Injection & XSS Demo', 'sqli_xss');
?>
<h1>2. Preventing SQL Injection &amp; XSS in Core PHP</h1>
<p class="subtitle">Try entering SQL injection payloads like <code>' OR '1'='1</code> or XSS payloads like <code>&lt;script&gt;alert('XSS')&lt;/script&gt;</code>.</p>

<?php if ($message !== ''): ?>
  <div class="alert alert-ok"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid-2">
  <!-- Part A: SQL Injection Prevention -->
  <div class="card">
    <h2>A. SQL Injection Prevention (PDO)</h2>
    <p class="muted">Search uses a parameterized query so payloads like <code>' OR '1'='1</code> are matched as literal text, never SQL syntax.</p>

    <form method="get" action="/sqli_xss_demo.php">
      <label for="q">Search Posts</label>
      <input id="q" type="text" name="q" placeholder="Try: ' OR '1'='1" value="<?= e($search) ?>" />
      <button type="submit" class="btn btn-primary">Search Safely</button>
      <?php if ($search !== ''): ?>
        <a href="/sqli_xss_demo.php" class="btn btn-outline">Reset</a>
      <?php endif; ?>
    </form>

    <h3 class="mt-4">Safe Core PHP Query</h3>
    <pre>$stmt = $pdo->prepare(
  'SELECT * FROM posts WHERE title LIKE ? OR body LIKE ?'
);
$stmt->execute(['%' . $search . '%', '%' . $search . '%']);</pre>
  </div>

  <!-- Part B: XSS Prevention -->
  <div class="card">
    <h2>B. XSS Prevention (Output Escaping)</h2>
    <p class="muted">Submit HTML/JS payloads below. Output uses <code>htmlspecialchars($val, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')</code> + CSP.</p>

    <form method="post" action="/sqli_xss_demo.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

      <label for="author_name">Your Name</label>
      <input id="author_name" type="text" name="author_name" required value="<?= e(current_user()['username'] ?? 'GuestTester') ?>" />

      <label for="title">Title</label>
      <input id="title" type="text" name="title" required placeholder="e.g. &lt;script&gt;alert(1)&lt;/script&gt;" />

      <label for="body">Message</label>
      <textarea id="body" name="body" required placeholder="e.g. &lt;img src=x onerror=alert('XSS')&gt;"></textarea>

      <button type="submit" class="btn btn-primary">Post Safely</button>
    </form>
  </div>
</div>

<div class="card">
  <h2>Posts (<?= count($posts) ?> matching<?= $search !== '' ? ' "' . e($search) . '"' : '' ?>)</h2>
  <?php if (empty($posts)): ?>
    <div class="alert alert-info">No posts matched <code><?= e($search) ?></code> — proving SQL injection payload was treated strictly as data!</div>
  <?php else: ?>
    <?php foreach ($posts as $post): ?>
      <div class="post-item">
        <div class="post-meta">
          By <strong><?= e($post['author_name']) ?></strong> &bull; <?= e($post['created_at']) ?>
        </div>
        <h3><?= e($post['title']) ?></h3>
        <div><?= nl2br(e($post['body'])) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php
render_footer();

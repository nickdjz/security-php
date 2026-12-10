<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

$pdo = get_db();
$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Session expired. Please try again.';
    } else {
        $author = trim((string) ($_POST['author_name'] ?? ''));
        $title  = trim((string) ($_POST['title'] ?? ''));
        $body   = trim((string) ($_POST['body'] ?? ''));

        if ($author === '' || $title === '' || $body === '') {
            $error = 'All fields are required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO posts (author_name, title, body) VALUES (?, ?, ?)');
            $stmt->execute([$author, $title, $body]);
            $message = 'Post published.';
        }
    }
}

$search = trim((string) ($_GET['q'] ?? ''));
if ($search !== '') {
    $like = '%' . $search . '%';
    $stmt = $pdo->prepare('SELECT id, author_name, title, body, created_at FROM posts WHERE title LIKE ? OR body LIKE ? ORDER BY id DESC');
    $stmt->execute([$like, $like]);
    $posts = $stmt->fetchAll();
} else {
    $posts = $pdo->query('SELECT id, author_name, title, body, created_at FROM posts ORDER BY id DESC')->fetchAll();
}

render_header('Posts', 'posts');
?>
<h1>Posts</h1>
<p class="subtitle">Search posts or publish a new message.</p>

<?php if ($message !== ''): ?>
  <div class="alert alert-ok"><?= e($message) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
  <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h2>Search Posts</h2>
    <form method="get" action="/posts.php">
      <label for="q">Keyword</label>
      <input id="q" type="text" name="q" placeholder="Search title or message..." value="<?= e($search) ?>" />
      <button type="submit" class="btn btn-primary">Search</button>
      <?php if ($search !== ''): ?>
        <a href="/posts.php" class="btn btn-outline">Clear</a>
      <?php endif; ?>
    </form>
  </div>

  <div class="card">
    <h2>New Post</h2>
    <form method="post" action="/posts.php">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

      <label for="author_name">Name</label>
      <input id="author_name" type="text" name="author_name" required value="<?= e(current_user()['username'] ?? '') ?>" />

      <label for="title">Title</label>
      <input id="title" type="text" name="title" required />

      <label for="body">Message</label>
      <textarea id="body" name="body" required></textarea>

      <button type="submit" class="btn btn-primary">Publish</button>
    </form>
  </div>
</div>

<div class="card">
  <h2>All Posts (<?= count($posts) ?>)</h2>
  <?php if (empty($posts)): ?>
    <p class="muted">No posts found<?= $search !== '' ? ' for "' . e($search) . '"' : '' ?>.</p>
  <?php else: ?>
    <?php foreach ($posts as $post): ?>
      <div class="post-item">
        <div class="post-meta">
          <strong><?= e($post['author_name']) ?></strong> &bull; <?= e($post['created_at']) ?>
        </div>
        <h3><?= e($post['title']) ?></h3>
        <div><?= nl2br(e($post['body'])) ?></div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>
<?php
render_footer();

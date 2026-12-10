<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

$pdo = get_db();
$user = current_user();

$recentPosts = $pdo->query('SELECT id, author_name, title, body, created_at FROM posts ORDER BY id DESC LIMIT 3')->fetchAll();
$uploadCount = (int) $pdo->query('SELECT COUNT(*) FROM uploads')->fetchColumn();

render_header('Home', 'home');
?>
<h1>Welcome<?= $user !== null ? ', ' . e($user['username']) : '' ?></h1>
<p class="subtitle">Browse community posts or sign in to upload and view files.</p>

<div class="grid-2">
  <div class="card">
    <h2>Posts</h2>
    <p class="muted">Search existing posts or add a new message.</p>
    <a class="btn btn-primary" href="/posts.php">Go to Posts</a>
  </div>

  <div class="card">
    <h2>Private Uploads</h2>
    <p class="muted">
      <?= $uploadCount ?> file<?= $uploadCount === 1 ? '' : 's' ?> stored.
      <?= $user !== null ? 'You can upload and view files.' : 'Sign in to upload or view files.' ?>
    </p>
    <a class="btn btn-primary" href="/upload.php">Go to Uploads</a>
  </div>
</div>

<div class="card">
  <h2>Recent Posts</h2>
  <?php if (empty($recentPosts)): ?>
    <p class="muted">No posts yet.</p>
  <?php else: ?>
    <?php foreach ($recentPosts as $post): ?>
      <div class="post-item">
        <div class="post-meta">
          <?= e($post['author_name']) ?> &bull; <?= e($post['created_at']) ?>
        </div>
        <h3><?= e($post['title']) ?></h3>
        <div><?= nl2br(e($post['body'])) ?></div>
      </div>
    <?php endforeach; ?>
    <div class="mt-3">
      <a href="/posts.php">View all posts &rarr;</a>
    </div>
  <?php endif; ?>
</div>
<?php
render_footer();

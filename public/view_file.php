<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

// Strict Gate: ONLY logged-in users can view uploaded files
if (current_user() === null) {
    http_response_code(401);
    $next = '/view_file.php' . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : '');
    render_header('401 Unauthorized');
    ?>
    <div class="card narrow-card">
      <span class="badge badge-err">401 Unauthorized</span>
      <h1 class="mt-3">Login Required to View File</h1>
      <p class="muted">
        Per Topic 3 (<em>"Only login user could view the success file upload"</em>), uploaded files are stored outside the public webroot and cannot be viewed without an authenticated session.
      </p>
      <a class="btn btn-primary" href="/login.php?next=<?= e(rawurlencode($next)) ?>">Sign In to View File</a>
      <a class="btn btn-outline" href="/index.php">Back Home</a>
    </div>
    <?php
    render_footer();
    exit;
}

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Invalid file ID.');
}

$pdo = get_db();
$stmt = $pdo->prepare('SELECT id, original_name, stored_name, mime_type, file_size FROM uploads WHERE id = ?');
$stmt->execute([$id]);
$record = $stmt->fetch();

if (!$record) {
    http_response_code(404);
    exit('File not found.');
}

$uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads';
$safeStoredName = basename((string) $record['stored_name']);
$filePath = $uploadsDir . DIRECTORY_SEPARATOR . $safeStoredName;

if (!is_file($filePath)) {
    http_response_code(404);
    exit('Stored file is missing on disk.');
}

$isDownload = isset($_GET['download']) && $_GET['download'] === '1';
$disposition = $isDownload ? 'attachment' : 'inline';
$safeFilename = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $record['original_name']) ?: 'download';

header('Content-Type: ' . $record['mime_type']);
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
header('Content-Length: ' . (string) filesize($filePath));

// Clear output buffer if active before streaming binary file
while (ob_get_level() > 0) {
    ob_end_clean();
}

readfile($filePath);
exit;

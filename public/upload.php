<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

// Enforce authentication: guests are redirected to login.php
$user = require_login();
$pdo = get_db();

$error = '';
$uploadedRecord = null;

$allowedMimeToExt = [
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'image/webp'      => 'webp',
    'application/pdf' => 'pdf',
    'text/plain'      => 'txt',
];
$maxBytes = 2 * 1024 * 1024; // 2 MB

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid CSRF token. Please refresh and try again.';
    } elseif (!isset($_FILES['document'])) {
        $error = 'No file field received.';
    } else {
        $file = $_FILES['document'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'Upload failed with PHP error code: ' . (int) $file['error'];
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $error = 'Invalid temporary upload.';
        } elseif ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            $error = 'File must be between 1 byte and 2 MB.';
        } else {
            // Inspect actual file bytes with Fileinfo (never trust $_FILES['type'])
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($file['tmp_name']);

            if (!is_string($detectedMime) || !isset($allowedMimeToExt[$detectedMime])) {
                $error = 'Unsupported or unsafe file type detected (' . ($detectedMime ?: 'unknown') . '). Allowed: JPG, PNG, WEBP, PDF, TXT.';
            } else {
                $ext = $allowedMimeToExt[$detectedMime];
                $storedName = bin2hex(random_bytes(16)) . '.' . $ext;

                $uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads';
                if (!is_dir($uploadsDir)) {
                    mkdir($uploadsDir, 0750, true);
                }
                $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                    $error = 'Failed to save uploaded file.';
                } else {
                    $rawName = basename((string) $file['name']);
                    $cleanOriginal = preg_replace('/[^\w.\- ]+/', '_', $rawName) ?: ('file.' . $ext);
                    $cleanOriginal = substr($cleanOriginal, 0, 150);

                    $stmt = $pdo->prepare(
                        'INSERT INTO uploads (user_id, original_name, stored_name, mime_type, file_size) VALUES (?, ?, ?, ?, ?)'
                    );
                    $stmt->execute([
                        $user['id'],
                        $cleanOriginal,
                        $storedName,
                        $detectedMime,
                        (int) $file['size'],
                    ]);

                    $newId = (int) $pdo->lastInsertId();
                    $uploadedRecord = [
                        'id'            => $newId,
                        'original_name' => $cleanOriginal,
                        'stored_name'   => $storedName,
                        'mime_type'     => $detectedMime,
                        'file_size'     => (int) $file['size'],
                    ];
                }
            }
        }
    }
}

$uploadsStmt = $pdo->query(
    'SELECT u.id, u.original_name, u.stored_name, u.mime_type, u.file_size, u.created_at, usr.username
     FROM uploads u
     JOIN users usr ON usr.id = u.user_id
     ORDER BY u.id DESC'
);
$uploads = $uploadsStmt->fetchAll();

render_header('3. Secure File Upload', 'upload');
?>
<h1>3. Secure File Upload Handling in Native PHP</h1>
<p class="subtitle">Authenticated upload with server-side <code>finfo</code> inspection, off-webroot storage, and login-only viewing.</p>

<?php if ($error !== ''): ?>
  <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($uploadedRecord !== null): ?>
  <div class="alert alert-ok">
    <strong>Upload Successful!</strong> Saved outside webroot as <code><?= e($uploadedRecord['stored_name']) ?></code> (<?= e($uploadedRecord['mime_type']) ?>).
    <div class="mt-2">
      <a class="btn btn-sm btn-primary" href="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>" target="_blank" rel="noopener">View Uploaded File</a>
      <a class="btn btn-sm btn-outline" href="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>&amp;download=1">Download</a>
    </div>
    <?php if (str_starts_with($uploadedRecord['mime_type'], 'image/')): ?>
      <div class="mt-3">
        <img src="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>" alt="<?= e($uploadedRecord['original_name']) ?>" class="preview-img" />
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="grid-2">
  <div class="card">
    <h2>Upload a File (Max 2 MB)</h2>
    <p class="muted">Allowed types: <strong>JPG, PNG, WEBP, PDF, TXT</strong>. Executable files like <code>.php</code> are rejected by byte inspection.</p>

    <form method="post" action="/upload.php" enctype="multipart/form-data">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

      <label for="document">Select File</label>
      <input id="document" type="file" name="document" required />

      <button type="submit" class="btn btn-primary">Upload Securely</button>
    </form>
  </div>

  <div class="card">
    <h2>How Login-Only Viewing Works</h2>
    <ul class="muted">
      <li>Uploaded files are stored in <code>storage/uploads/</code> (above <code>public/</code>), so direct URL access is impossible.</li>
      <li>Every view goes through <code>/view_file.php?id=&lt;id&gt;</code>.</li>
      <li>If a guest (not logged in) opens <code>/view_file.php?id=1</code>, PHP returns <strong>401 Unauthorized</strong>.</li>
      <li>Logged-in users receive safe headers (<code>X-Content-Type-Options: nosniff</code>) and streamed bytes via <code>readfile()</code>.</li>
    </ul>
  </div>
</div>

<div class="card">
  <h2>Uploaded Files (Visible to Logged-In Users Only)</h2>
  <?php if (empty($uploads)): ?>
    <p class="muted">No files uploaded yet. Upload a PNG, JPG, PDF, or TXT file above to test.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>ID</th>
          <th>Original Name</th>
          <th>MIME Type</th>
          <th>Size</th>
          <th>Uploaded By</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($uploads as $row): ?>
          <tr>
            <td>#<?= (int) $row['id'] ?></td>
            <td><?= e($row['original_name']) ?></td>
            <td><code><?= e($row['mime_type']) ?></code></td>
            <td><?= number_format((int) $row['file_size']) ?> B</td>
            <td><?= e($row['username']) ?></td>
            <td>
              <a class="btn btn-sm btn-primary" href="/view_file.php?id=<?= (int) $row['id'] ?>" target="_blank" rel="noopener">View</a>
              <a class="btn btn-sm btn-outline" href="/view_file.php?id=<?= (int) $row['id'] ?>&amp;download=1">Download</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  <?php endif; ?>
</div>
<?php
render_footer();

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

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
        $error = 'Session expired. Please try again.';
    } elseif (!isset($_FILES['document'])) {
        $error = 'Please choose a file to upload.';
    } else {
        $file = $_FILES['document'];

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $error = 'File upload failed (error code ' . (int) $file['error'] . ').';
        } elseif (!is_uploaded_file($file['tmp_name'])) {
            $error = 'Invalid file upload.';
        } elseif ($file['size'] <= 0 || $file['size'] > $maxBytes) {
            $error = 'File size must be between 1 byte and 2 MB.';
        } else {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->file($file['tmp_name']);

            if (!is_string($detectedMime) || !isset($allowedMimeToExt[$detectedMime])) {
                $error = 'Unsupported file type. Allowed formats: JPG, PNG, WEBP, PDF, TXT.';
            } else {
                $ext = $allowedMimeToExt[$detectedMime];
                $storedName = bin2hex(random_bytes(16)) . '.' . $ext;

                $uploadsDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'uploads';
                if (!is_dir($uploadsDir)) {
                    mkdir($uploadsDir, 0750, true);
                }
                $destPath = $uploadsDir . DIRECTORY_SEPARATOR . $storedName;

                if (!move_uploaded_file($file['tmp_name'], $destPath)) {
                    $error = 'Could not save uploaded file.';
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
                        'mime_type'     => $detectedMime,
                    ];
                }
            }
        }
    }
}

$uploadsStmt = $pdo->query(
    'SELECT u.id, u.original_name, u.mime_type, u.file_size, u.created_at, usr.username
     FROM uploads u
     JOIN users usr ON usr.id = u.user_id
     ORDER BY u.id DESC'
);
$uploads = $uploadsStmt->fetchAll();

render_header('Uploads', 'upload');
?>
<h1>Uploads</h1>
<p class="subtitle">Upload documents or images. Only signed-in users can view uploaded files.</p>

<?php if ($error !== ''): ?>
  <div class="alert alert-err"><?= e($error) ?></div>
<?php endif; ?>

<?php if ($uploadedRecord !== null): ?>
  <div class="alert alert-ok">
    <strong><?= e($uploadedRecord['original_name']) ?></strong> uploaded successfully.
    <div class="mt-2">
      <a class="btn btn-sm btn-primary" href="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>" target="_blank" rel="noopener">View File</a>
      <a class="btn btn-sm btn-outline" href="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>&amp;download=1">Download</a>
    </div>
    <?php if (str_starts_with($uploadedRecord['mime_type'], 'image/')): ?>
      <div class="mt-3">
        <img src="/view_file.php?id=<?= (int) $uploadedRecord['id'] ?>" alt="<?= e($uploadedRecord['original_name']) ?>" class="preview-img" />
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>

<div class="card">
  <h2>Upload a File</h2>
  <p class="muted">Accepted: JPG, PNG, WEBP, PDF, TXT (max 2 MB).</p>

  <form method="post" action="/upload.php" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>" />

    <label for="document">Choose File</label>
    <input id="document" type="file" name="document" required />

    <button type="submit" class="btn btn-primary">Upload</button>
  </form>
</div>

<div class="card">
  <h2>Uploaded Files</h2>
  <?php if (empty($uploads)): ?>
    <p class="muted">No files uploaded yet.</p>
  <?php else: ?>
    <table>
      <thead>
        <tr>
          <th>File Name</th>
          <th>Type</th>
          <th>Size</th>
          <th>Uploaded By</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($uploads as $row): ?>
          <tr>
            <td><?= e($row['original_name']) ?></td>
            <td><code><?= e($row['mime_type']) ?></code></td>
            <td><?= number_format((int) $row['file_size']) ?> B</td>
            <td><?= e($row['username']) ?></td>
            <td><?= e($row['created_at']) ?></td>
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

<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/src/bootstrap.php';
require_once dirname(__DIR__) . '/src/layout.php';

// Ensure DB initializes cleanly on home load
$pdo = get_db();

$phpVersion = PHP_VERSION;
$displayErrors = ini_get('display_errors') ?: '0';
$strictMode = ini_get('session.use_strict_mode') ?: '0';
$cookieHttpOnly = ini_get('session.cookie_httponly') ?: '0';
$cookieSameSite = ini_get('session.cookie_samesite') ?: 'unset';
$finfoLoaded = extension_loaded('fileinfo');
$pdoSqliteLoaded = extension_loaded('pdo_sqlite');

render_header('1. Set up a PHP Site', 'home');
?>
<h1>Security with PHP — Live Demo</h1>
<p class="subtitle">Implementing all 3 points from the presentation paper in Core &amp; Native PHP.</p>

<div class="grid-3">
  <div class="card">
    <span class="badge badge-ok">Topic 1</span>
    <h3>Set up a PHP Site</h3>
    <p class="muted">Webroot points strictly to <code>public/</code>. Database, config, and uploads live outside webroot in <code>config/</code>, <code>src/</code>, and <code>storage/</code>.</p>
    <a class="btn btn-sm btn-outline" href="#setup-checks">Inspect Runtime Checks</a>
  </div>
  <div class="card">
    <span class="badge badge-ok">Topic 2</span>
    <h3>Preventing SQLi &amp; XSS</h3>
    <p class="muted">PDO prepared statements with native prepares disabled emulation, plus UTF-8 <code>htmlspecialchars()</code> output encoding and CSP headers.</p>
    <a class="btn btn-sm btn-primary" href="/sqli_xss_demo.php">Open SQLi &amp; XSS Demo</a>
  </div>
  <div class="card">
    <span class="badge badge-ok">Topic 3</span>
    <h3>Secure File Upload</h3>
    <p class="muted">Server-side <code>finfo</code> MIME check, random filenames outside webroot, and login-gated viewing via <code>view_file.php</code>.</p>
    <a class="btn btn-sm btn-primary" href="/upload.php">Open Upload Demo</a>
  </div>
</div>

<div class="card" id="setup-checks">
  <h2>1. PHP Site Setup &amp; Runtime Security Status</h2>
  <p class="muted">Live checks from <code>src/bootstrap.php</code> and your current PHP runtime.</p>
  <table>
    <thead>
      <tr>
        <th>Setting / Control</th>
        <th>Current Value</th>
        <th>Purpose</th>
      </tr>
    </thead>
    <tbody>
      <tr>
        <td>PHP Version</td>
        <td><code><?= e($phpVersion) ?></code></td>
        <td>Supported PHP 8+ runtime with strict types enabled</td>
      </tr>
      <tr>
        <td>Webroot Isolation</td>
        <td><span class="badge badge-ok">Active (<code>public/</code>)</span></td>
        <td><code>storage/database.sqlite</code> &amp; <code>storage/uploads/</code> cannot be accessed via URL</td>
      </tr>
      <tr>
        <td><code>session.use_strict_mode</code></td>
        <td><code><?= e((string) $strictMode) ?></code></td>
        <td>Prevents uninitialized / attacker-supplied session IDs</td>
      </tr>
      <tr>
        <td><code>session.cookie_httponly</code></td>
        <td><code><?= e((string) $cookieHttpOnly) ?></code> (via <code>session_set_cookie_params</code>)</td>
        <td>Blocks JavaScript <code>document.cookie</code> access during XSS</td>
      </tr>
      <tr>
        <td><code>session.cookie_samesite</code></td>
        <td><code><?= e((string) $cookieSameSite) ?></code></td>
        <td>Mitigates Cross-Site Request Forgery (alongside CSRF tokens)</td>
      </tr>
      <tr>
        <td><code>display_errors</code></td>
        <td><code><?= e((string) $displayErrors) ?></code></td>
        <td>Set <code>display_errors = Off</code> in production <code>php.ini</code> (see <code>config/php.ini.recommended</code>)</td>
      </tr>
      <tr>
        <td>Extensions (<code>pdo_sqlite</code>, <code>fileinfo</code>)</td>
        <td>
          <?= $pdoSqliteLoaded ? '<span class="badge badge-ok">pdo_sqlite OK</span>' : '<span class="badge badge-err">pdo_sqlite Missing</span>' ?>
          <?= $finfoLoaded ? '<span class="badge badge-ok">fileinfo OK</span>' : '<span class="badge badge-err">fileinfo Missing</span>' ?>
        </td>
        <td>Required for PDO prepared statements and real MIME byte inspection</td>
      </tr>
    </tbody>
  </table>
</div>

<div class="card">
  <h2>Demo Account for Presentation</h2>
  <p>To test authenticated features (including Topic 3: <em>"Only login user could view the success file upload"</em>):</p>
  <pre>Username: alice
Password: Password123!</pre>
</div>
<?php
render_footer();

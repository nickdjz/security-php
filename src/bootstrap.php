<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

/**
 * Sends baseline security headers on every response.
 */
function send_security_headers(): void
{
    if (headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self'; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'");
}

/**
 * Starts a hardened PHP session.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => $isHttps, // True on HTTPS in production; allows local HTTP testing
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Context-aware HTML escaping helper to prevent XSS.
 */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Generates and stores a per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies submitted CSRF token using constant-time comparison.
 */
function verify_csrf(?string $submitted): bool
{
    if (!isset($_SESSION['csrf_token']) || !is_string($submitted)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $submitted);
}

/**
 * Returns the currently logged-in user array or null.
 */
function current_user(): ?array
{
    if (!isset($_SESSION['user_id'], $_SESSION['username'])) {
        return null;
    }
    return [
        'id'       => (int) $_SESSION['user_id'],
        'username' => (string) $_SESSION['username'],
    ];
}

/**
 * Enforces authentication; redirects guests to login.php.
 */
function require_login(): array
{
    $user = current_user();
    if ($user !== null) {
        return $user;
    }

    $next = $_SERVER['REQUEST_URI'] ?? '/index.php';
    header('Location: /login.php?next=' . rawurlencode($next));
    exit;
}

send_security_headers();
start_secure_session();

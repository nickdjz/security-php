# Security with PHP — Demo Project

A Core/Native PHP 8+ application implementing the three topics from the presentation paper:

1. **Set up a PHP site**: Webroot isolation (`public/`), production `php.ini` recommendations, security headers, hardened sessions, CSRF protection, and SQLite PDO setup outside the web root.
2. **Preventing SQL Injection and XSS in Core PHP Applications**: PDO prepared statements (`ATTR_EMULATE_PREPARES => false`), password hashing, and context-aware output encoding (`htmlspecialchars(..., ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`) + Content Security Policy.
3. **Secure File Upload Handling in Native PHP (Only logged-in users can view uploaded files)**: Server-side `finfo` MIME validation, file size & upload error checks, random filenames stored outside `public/` in `storage/uploads/`, and a login-gated `view_file.php` proxy.

## Folder Structure

```text
php-security-demo/
├── config/
│   ├── database.php          # PDO connection + schema auto-init + seeded demo user
│   └── php.ini.recommended   # Hardened production php.ini settings
├── src/
│   ├── bootstrap.php         # Headers, session hardening, CSRF, escaping & auth helpers
│   └── layout.php            # Shared HTML header/footer templates
├── storage/                  # Outside public/ webroot (not directly reachable via HTTP)
│   ├── database.sqlite       # Auto-created on first request
│   └── uploads/              # Private uploaded files with random names
└── public/                   # Web server DocumentRoot points ONLY here
    ├── .htaccess             # Apache hardening rules
    ├── styles.css
    ├── index.php             # Topic 1: Site setup & security status overview
    ├── login.php             # Prepared-statement login + session_regenerate_id
    ├── register.php          # User registration with password_hash()
    ├── logout.php            # Secure session destroy
    ├── sqli_xss_demo.php     # Topic 2: SQLi-safe search + XSS-safe comments
    ├── upload.php            # Topic 3: Authenticated secure upload handler
    └── view_file.php         # Topic 3: Login-only file viewer (readfile proxy)
```

## Quick Start

Run the built-in PHP server pointing **only** at `public/`:

```powershell
cd C:\Users\User\.gemini\antigravity\scratch\php-security-demo
php -S 127.0.0.1:8000 -t public
```

Then open `http://127.0.0.1:8000` in your browser.

### Demo Account
- **Username:** `alice`
- **Password:** `Password123!`

*(You can also register a new account on `register.php`.)*

## How to Demonstrate Each Security Control

1. **Site Setup**: Try requesting `/.env` or notice `storage/` and `config/` sit above `public/`, so they cannot be accessed by URL.
2. **SQL Injection**: On **SQLi & XSS Demo**, search for `' OR '1'='1` — prepared statements treat it as a literal string rather than SQL syntax.
3. **XSS**: Post `<script>alert('XSS')</script>` or `<img src=x onerror=alert(1)>` — `e()` encodes it into harmless text and CSP blocks inline scripts.
4. **Login-Only File Upload & View**:
   - While logged out, visit `/upload.php` or `/view_file.php?id=1` -> access is denied / redirected to `login.php`.
   - Log in as `alice`, upload a `.png`, `.jpg`, `.pdf`, or `.txt` file, and view it through `view_file.php?id=...`.
   - Try uploading a `.php` file -> rejected by `finfo` MIME allowlist.

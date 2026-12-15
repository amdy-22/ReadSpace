<?php
// ============================================
// config/database.php - config, connexion PDO, helpers d'auth
// ============================================

// --- Secrets ---

// config/secrets.php est ignore par git (voir .gitignore).
if (is_file(__DIR__ . '/secrets.php')) require __DIR__ . '/secrets.php';

function env_or(string $key, string $default = ''): string {
    $v = getenv($key);
    return ($v !== false && $v !== '') ? $v : $default;
}

// Secrets (fichier local d'abord, sinon variable d'env, sinon vide)
defined('DB_PASS')           || define('DB_PASS', env_or('DB_PASS'));
defined('ANTHROPIC_API_KEY') || define('ANTHROPIC_API_KEY', env_or('ANTHROPIC_API_KEY'));
defined('SMTP_USER')         || define('SMTP_USER', env_or('SMTP_USER'));
defined('SMTP_PASS')         || define('SMTP_PASS', env_or('SMTP_PASS'));

// Passe a 'production' sur le serveur en ligne
define('APP_ENV', getenv('APP_ENV') ?: 'development');

if (APP_ENV === 'production') {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    error_reporting(E_ALL);            // on logue tout...
} else {
    ini_set('display_errors', '1');    // ...mais on n'affiche qu'en local
    error_reporting(E_ALL);
}

// --- Non sensible (peut rester versionne) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'readspace');
define('DB_USER', 'root');
define('DB_CHARSET', 'utf8mb4');
define('MAIL_FROM_NAME', 'ReadSpace');
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('BASE_URL', env_or('BASE_URL', 'http://localhost/readspace'));

// --- Connexion PDO (singleton) ---
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB connexion echouée: ' . $e->getMessage());
            http_response_code(500);
            die('Service temporairement indisponible.');
        }
    }
    return $pdo;
}

// --- Session + helpers d'auth ---
if (session_status() === PHP_SESSION_NONE) session_start();

function getCurrentUser(): ?array {
    static $cached = null;
    static $loaded = false;
    if ($loaded) return $cached;
    $loaded = true;

    $id = $_SESSION['user']['id'] ?? null;
    if (!$id) return $cached = null;

    try {
        $st = getDB()->prepare("SELECT * FROM users WHERE id = ? AND is_active = 1");
        $st->execute([$id]);
        $user = $st->fetch();
    } catch (\Throwable $e) {
        // En cas d'erreur DB, retomber sur la session plutot que deconnecter a tort
        return $cached = ($_SESSION['user'] ?? null);
    }

    if (!$user) {
        // Compte supprime ou desactive -> deconnexion
        $_SESSION = [];
        return $cached = null;
    }

    unset($user['password']);       // jamais le hash en session
    $_SESSION['user'] = $user;      // on garde la session a jour
    return $cached = $user;
}
function isLoggedIn(): bool { 
    return getCurrentUser() !== null; 
}

function isAuthor(): bool { 
    $u = getCurrentUser(); 
    return $u && in_array($u['role'], ['author','admin']); 
}

function isAdmin(): bool { 
    $u = getCurrentUser(); 
    return $u && $u['role'] === 'admin'; 
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}
function requireAuthor(): void { requireLogin(); if (!isAuthor()) { header('Location: ' . BASE_URL . '/become-author.php'); exit; } }
function requireAdmin(): void { requireLogin(); if (!isAdmin()) { header('Location: ' . BASE_URL . '/index.php'); exit; } }
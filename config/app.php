<?php
/**
 * Application Configuration
 * AnakKos - Student Budget Management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Application settings
define('APP_NAME', 'AnakKos');
define('APP_VERSION', '1.0.0');

// Dynamic APP_URL detection
// Dynamic APP_URL detection (Support Cloudflare)
$protocol = 'http';

// Cek apakah HTTPS aktif (Server langsung) ATAU dari Cloudflare (Forwarded Proto)
if (
    (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || 
    (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
) {
    $protocol = 'https';
}

$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

// Get the base path by finding the config directory and going up one level
$scriptPath = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME']));
$configDir = str_replace('\\', '/', __DIR__);
$docRoot = str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT']);
$basePath = str_replace($docRoot, '', dirname($configDir));
$basePath = rtrim($basePath, '/');

define('APP_URL', $protocol . '://' . $host . $basePath);

// Budget settings
define('SURVIVAL_THRESHOLD', 0.20); // 20% - triggers survival mode
define('DEFAULT_DAYS_IN_MONTH', 30);

// Currency settings
define('CURRENCY_SYMBOL', 'Rp');
define('CURRENCY_CODE', 'IDR');

// Quick amount presets (in Rupiah)
define('QUICK_AMOUNTS', [5000, 10000, 15000, 20000, 25000, 50000]);

// Error reporting (disable in production)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Include required files
require_once __DIR__ . '/database.php';

/**
 * Format currency to Indonesian Rupiah
 */
function formatRupiah(float $amount, bool $withSymbol = true): string {
    $formatted = number_format($amount, 0, ',', '.');
    return $withSymbol ? CURRENCY_SYMBOL . ' ' . $formatted : $formatted;
}

/**
 * Format currency short (e.g., 1.5jt, 500rb)
 */
function formatRupiahShort(float $amount): string {
    if ($amount >= 1000000) {
        return CURRENCY_SYMBOL . ' ' . number_format($amount / 1000000, 1, ',', '.') . 'jt';
    } elseif ($amount >= 1000) {
        return CURRENCY_SYMBOL . ' ' . number_format($amount / 1000, 0, ',', '.') . 'rb';
    }
    return formatRupiah($amount);
}

/**
 * Get days remaining in current month
 */
function getDaysRemaining(): int {
    $today = new DateTime();
    $endOfMonth = new DateTime('last day of this month');
    return (int) $today->diff($endOfMonth)->days + 1; // Include today
}

/**
 * Get total days in current month
 */
function getDaysInMonth(): int {
    return (int) date('t');
}

/**
 * Get current user ID from session
 */
function getCurrentUserId(): ?int {
    return $_SESSION['user_id'] ?? null;
}

/**
 * Check if user is logged in
 */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']) && $_SESSION['user_id'] > 0;
}

/**
 * Redirect to URL
 */
function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

/**
 * Set flash message
 */
function setFlash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

/**
 * Get and clear flash message
 */
function getFlash(): ?array {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Sanitize input
 */
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

/**
 * CSRF token generation
 */
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token
 */
function verifyCsrfToken(string $token): bool {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * JSON response helper
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

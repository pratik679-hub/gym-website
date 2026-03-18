<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Database Configuration
 * File: backend/config/db.php
 * ============================================================
 */

// ── Credentials (use env vars in production) ────────────────
define('DB_HOST',    getenv('DB_HOST')    ?: 'localhost');
define('DB_NAME',    getenv('DB_NAME')    ?: 'universal_powerhouse');
define('DB_USER',    getenv('DB_USER')    ?: 'root');
define('DB_PASS',    getenv('DB_PASSWORD')?: '');
define('DB_CHARSET', 'utf8mb4');

// ── Application constants ────────────────────────────────────
define('APP_NAME',    'Universal Power House');
define('APP_URL',     getenv('APP_URL') ?: 'http://localhost');
define('INVOICE_DIR', __DIR__ . '/../../assets/invoices/');
define('UPLOAD_DIR',  __DIR__ . '/../../assets/uploads/');
define('TAX_RATE',    0.00); // Set e.g. 0.18 for 18% GST

// ── Create required directories ──────────────────────────────
foreach ([INVOICE_DIR, UPLOAD_DIR] as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
}

// ── PDO connection (singleton) ───────────────────────────────
function get_pdo(): PDO {
    static $pdo = null;
    if ($pdo !== null) return $pdo;

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=%s',
        DB_HOST, DB_NAME, DB_CHARSET
    );
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        // Never expose DB errors in production
        $err = (defined('APP_DEBUG') && APP_DEBUG)
            ? $e->getMessage()
            : 'Database connection failed. Please try again later.';
        json_error($err, 500);
    }
    return $pdo;
}

// ── Shared response helpers ──────────────────────────────────
function json_success(string $message, array $data = [], int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => true, 'message' => $message] + $data, JSON_UNESCAPED_UNICODE);
    exit;
}

function json_error(string $message, int $code = 400, array $extra = []): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['success' => false, 'message' => $message] + $extra, JSON_UNESCAPED_UNICODE);
    exit;
}

// ── CORS headers (restrict in production to your domain) ────
function set_cors(): void {
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, Authorization');
    header('Access-Control-Allow-Credentials: true');
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

// ── Get JSON body or form POST ───────────────────────────────
function get_input(): array {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $decoded = json_decode($raw, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            return array_merge($_POST, $decoded);
        }
    }
    return $_POST;
}

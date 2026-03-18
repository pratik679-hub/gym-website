<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Session Auth Guard
 * File: backend/auth/session.php
 * ============================================================
 * Include at top of every protected admin page.
 * ============================================================
 */

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => isset($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Require admin authentication — redirect to login if not authenticated
 */
function require_admin_auth(): void {
    if (empty($_SESSION['admin_id']) || empty($_SESSION['admin_logged_in'])) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header('Location: /admin/login.php?redirect=' . $redirect);
        exit;
    }
}

/**
 * Require member authentication — redirect to login if not authenticated
 */
function require_member_auth(): void {
    if (empty($_SESSION['member_id']) || empty($_SESSION['member_logged_in'])) {
        header('Location: /member/login.php');
        exit;
    }
}

/**
 * Get current admin data from session
 */
function current_admin(): array {
    return [
        'id'   => $_SESSION['admin_id']   ?? 0,
        'name' => $_SESSION['admin_name'] ?? 'Admin',
        'role' => $_SESSION['admin_role'] ?? 'admin',
    ];
}

/**
 * Get current member data from session
 */
function current_member(): array {
    return [
        'id'    => $_SESSION['member_id']    ?? 0,
        'name'  => $_SESSION['member_name']  ?? '',
        'phone' => $_SESSION['member_phone'] ?? '',
    ];
}

/**
 * Check if admin is logged in (boolean, no redirect)
 */
function is_admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['admin_logged_in']);
}

/**
 * Destroy all session data and redirect
 */
function logout_and_redirect(string $url = '/'): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
    header('Location: ' . $url);
    exit;
}

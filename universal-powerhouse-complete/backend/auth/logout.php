<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Logout
 * File: backend/auth/logout.php
 * ============================================================
 */

require_once __DIR__ . '/session.php';

$type = $_GET['type'] ?? 'admin';
$redirect = $type === 'member' ? '/member/login.php' : '/admin/login.php';
logout_and_redirect($redirect);

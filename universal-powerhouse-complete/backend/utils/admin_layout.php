<?php
/**
 * ============================================================
 * UNIVERSAL POWER HOUSE — Admin Layout Helper
 * File: backend/utils/admin_layout.php
 * ============================================================
 * Provides admin_header() and admin_footer() for all admin pages.
 * ============================================================
 */

function admin_page_title(string $page): string {
    $titles = [
        'dashboard'  => 'Dashboard',
        'members'    => 'Members',
        'plans'      => 'Membership Plans',
        'payments'   => 'Payments',
        'attendance' => 'Attendance',
        'trainers'   => 'Trainers',
        'leads'      => 'Leads',
        'invoices'   => 'Invoices',
    ];
    return ($titles[$page] ?? ucfirst($page)) . ' — UPH Admin';
}

function admin_header(string $page, string $title = ''): void {
    $admin    = current_admin();
    $pt       = $title ?: admin_page_title($page);
    $csrf     = csrf_token();
    $nav_items = [
        'dashboard'  => ['Dashboard',  'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6'],
        'members'    => ['Members',    'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z'],
        'plans'      => ['Plans',      'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2'],
        'payments'   => ['Payments',   'M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z'],
        'attendance' => ['Attendance', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4'],
        'trainers'   => ['Trainers',   'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z'],
        'leads'      => ['Leads',      'M13 10V3L4 14h7v7l9-11h-7z'],
        'invoices'   => ['Invoices',   'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z'],
    ];

    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>{$pt}</title>
<meta name="robots" content="noindex, nofollow"/>
<link rel="stylesheet" href="/assets/css/style.css"/>
<link rel="stylesheet" href="/assets/css/admin.css"/>
<meta name="csrf-token" content="{$csrf}"/>
</head>
<body class="admin-body">

<div class="admin-layout">
  <!-- Sidebar -->
  <aside class="admin-sidebar" id="admin-sidebar">
    <div class="sidebar-logo">
      <a href="/admin/dashboard.php">
        <span class="logo-line1">UNIVERSAL</span>
        <span class="logo-line2">POWER HOUSE</span>
        <span class="logo-badge">Admin Panel</span>
      </a>
    </div>
    <nav class="sidebar-nav">
HTML;
    foreach ($nav_items as $key => [$label, $icon_path]) {
        $active = ($page === $key) ? 'active' : '';
        echo <<<HTML
      <a href="/admin/{$key}.php" class="sidebar-link {$active}">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{$icon_path}"/>
        </svg>
        {$label}
      </a>
HTML;
    }
    $admin_name = htmlspecialchars($admin['name']);
    echo <<<HTML
    </nav>
    <div class="sidebar-footer">
      <div class="admin-user-info">
        <div class="admin-avatar">{$admin_name[0]}</div>
        <div>
          <div class="admin-user-name">{$admin_name}</div>
          <div class="admin-user-role">{$admin['role']}</div>
        </div>
      </div>
      <a href="/backend/auth/logout.php?type=admin" class="sidebar-logout">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
        Logout
      </a>
    </div>
  </aside>

  <!-- Main -->
  <div class="admin-main">
    <header class="admin-topbar">
      <button class="sidebar-toggle" id="sidebar-toggle" onclick="document.getElementById('admin-sidebar').classList.toggle('open')">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" style="width:1.5rem;height:1.5rem">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
        </svg>
      </button>
      <h1 class="topbar-title">{$pt}</h1>
      <div class="topbar-right">
        <a href="/" target="_blank" class="topbar-site-link">View Site</a>
      </div>
    </header>
    <div class="admin-content" id="admin-content">
HTML;
}

function admin_footer(): void {
    echo <<<HTML
    </div><!-- end admin-content -->
  </div><!-- end admin-main -->
</div><!-- end admin-layout -->

<div id="toast-container"></div>
<div id="modal-overlay" class="modal-overlay hidden" onclick="closeModal()"></div>
<div id="modal-box" class="modal-box hidden"></div>

<script src="/assets/js/admin.js"></script>
</body>
</html>
HTML;
}

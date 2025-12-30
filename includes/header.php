<?php
/**
 * Header Include - Clean Sidebar Navigation
 */

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../classes/User.php';
require_once __DIR__ . '/../classes/Budget.php';
require_once __DIR__ . '/../classes/Expense.php';
require_once __DIR__ . '/../classes/Goal.php';
require_once __DIR__ . '/../classes/Bill.php';

// Get current user if logged in
$currentUser = null;
$budget = null;
$survivalMode = false;

if (isLoggedIn()) {
    $currentUser = User::current();
    if ($currentUser) {
        $budget = new Budget($currentUser->getId());
        $survivalMode = $budget->isInSurvivalMode();
    }
}

// Page title
$pageTitle = $pageTitle ?? 'AnakKos';

// Navigation items
$navItems = [
    ['url' => '/pages/dashboard', 'label' => 'Dashboard', 'id' => 'dashboard'],
    ['url' => '/pages/expenses', 'label' => 'Pengeluaran', 'id' => 'expenses'],
    ['url' => '/pages/goals', 'label' => 'Tabungan', 'id' => 'goals'],
    ['url' => '/pages/bills', 'label' => 'Pengingat', 'id' => 'bills'],
    ['url' => '/pages/split-bill', 'label' => 'Patungan', 'id' => 'split'],
    ['url' => '/pages/report', 'label' => 'Laporan', 'id' => 'report'],
];

// Get current page
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="AnakKos - Aplikasi pengelola budget untuk mahasiswa">
    <meta name="app-url" content="<?= APP_URL ?>">
    <title><?= htmlspecialchars($pageTitle) ?> - AnakKos</title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body class="<?= $survivalMode ? 'survival-mode' : '' ?>">
    <div class="app-layout">
        <!-- Sidebar Navigation -->
        <?php if ($currentUser): ?>
        <aside class="sidebar" id="sidebar">
            <!-- Sidebar Header -->
            <div class="sidebar-header">
                <a href="<?= APP_URL ?>/pages/dashboard" class="sidebar-logo">
                    <img src="<?= APP_URL ?>/logo.jpg" alt="AnakKos Logo" class="logo-img">
                    <span class="logo-text">AnakKos</span>
                </a>
            </div>
            
            <!-- Sidebar Navigation -->
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <ul class="nav-menu">
                        <?php foreach ($navItems as $item): ?>
                        <li class="nav-item">
                            <a href="<?= APP_URL . $item['url'] ?>" 
                               class="nav-link <?= $currentPage === $item['id'] ? 'active' : '' ?>">
                                <span class="nav-link-text"><?= $item['label'] ?></span>
                            </a>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <div class="nav-section">
                    <div class="nav-section-title">Lainnya</div>
                    <ul class="nav-menu">
                        <li class="nav-item">
                            <a href="<?= APP_URL ?>/pages/settings" 
                               class="nav-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
                                <span class="nav-link-text">Pengaturan</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>
            
            <!-- Sidebar Footer -->
            <div class="sidebar-footer">
                <div class="sidebar-user">
                    <div class="user-avatar">
                        <?= strtoupper(substr($currentUser->getName(), 0, 1)) ?>
                    </div>
                    <div class="user-info">
                        <div class="user-name"><?= htmlspecialchars($currentUser->getName()) ?></div>
                        <div class="user-email"><?= htmlspecialchars($currentUser->getEmail()) ?></div>
                    </div>
                </div>
                <a href="<?= APP_URL ?>/auth/logout" class="logout-link">Keluar</a>
            </div>
        </aside>
        
        <!-- Sidebar Overlay (for mobile) -->
        <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>
        <?php endif; ?>
        
        <!-- Main Content -->
        <main class="main-content">
            <?php if ($currentUser): ?>
            <!-- Top Header -->
            <header class="top-header">
                <div class="page-title-section">
                    <!-- Mobile Menu Button -->
                    <button class="mobile-menu-btn" onclick="toggleSidebar()">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <line x1="3" y1="12" x2="21" y2="12"/>
                            <line x1="3" y1="6" x2="21" y2="6"/>
                            <line x1="3" y1="18" x2="21" y2="18"/>
                        </svg>
                    </button>
                    <div>
                        <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
                        <?php if ($budget): ?>
                        <p class="page-subtitle">
                            Sisa: <?= formatRupiah($budget->getMonthlyBalance()) ?>
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="header-actions">
                    <div class="header-avatar">
                        <?= strtoupper(substr($currentUser->getName(), 0, 1)) ?>
                    </div>
                </div>
            </header>
            <?php endif; ?>
            
            <!-- Content Area -->
            <div class="content-area">

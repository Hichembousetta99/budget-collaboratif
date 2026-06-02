<?php
// Détermine la page active pour surligner le bon lien
$currentFile = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));

function navActive(string $file, string $currentFile, string $dir = '', string $currentDir = ''): string {
    if ($dir && $currentDir !== $dir) return '';
    return $currentFile === $file ? 'active' : '';
}

$alertObj    = new Alert();
$unreadCount = isLoggedIn() ? $alertObj->countUnread(currentUserId()) : 0;
?>

<aside class="sidebar" id="sidebar">
    <!-- Logo -->
    <div class="sidebar-brand">
        <span class="brand-icon">💰</span>
        <span class="brand-name">BudgetCollab</span>
        <button class="sidebar-toggle" id="sidebarToggle" aria-label="Réduire menu">&#8249;</button>
    </div>

    <!-- Profil utilisateur -->
    <?php if (isLoggedIn()): ?>
    <div class="sidebar-user">
        <div class="user-avatar"><?= strtoupper(substr(currentUserName(), 0, 1)) ?></div>
        <div class="user-info">
            <span class="user-name"><?= e(currentUserName()) ?></span>
            <span class="user-role badge badge-<?= isAdmin() ? 'admin' : 'user' ?>">
                <?= isAdmin() ? 'Admin' : 'Utilisateur' ?>
            </span>
        </div>
    </div>
    <?php endif; ?>

    <!-- Navigation principale -->
    <nav class="sidebar-nav">
        <div class="nav-section">
            <span class="nav-section-title">Principal</span>
            <a href="<?= BASE_URL ?>pages/dashboard.php"
               class="nav-link <?= navActive('dashboard.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">📊</span>
                <span class="nav-label">Tableau de bord</span>
            </a>
            <a href="<?= BASE_URL ?>pages/transactions.php"
               class="nav-link <?= navActive('transactions.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">💳</span>
                <span class="nav-label">Transactions</span>
            </a>
            <a href="<?= BASE_URL ?>pages/budgets.php"
               class="nav-link <?= navActive('budgets.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">🎯</span>
                <span class="nav-label">Budgets</span>
            </a>
            <a href="<?= BASE_URL ?>pages/categories.php"
               class="nav-link <?= navActive('categories.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">🏷️</span>
                <span class="nav-label">Catégories</span>
            </a>
            <a href="<?= BASE_URL ?>pages/budget_shared.php"
               class="nav-link <?= navActive('budget_shared.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">👥</span>
                <span class="nav-label">Budgets partagés</span>
            </a>
        </div>

        <div class="nav-section">
            <span class="nav-section-title">Compte</span>
            <a href="<?= BASE_URL ?>pages/profile.php"
               class="nav-link <?= navActive('profile.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">👤</span>
                <span class="nav-label">Mon profil</span>
            </a>
            <?php if ($unreadCount > 0): ?>
            <a href="<?= BASE_URL ?>pages/profile.php#alertes" class="nav-link">
                <span class="nav-icon">🔔</span>
                <span class="nav-label">Alertes</span>
                <span class="nav-badge"><?= $unreadCount ?></span>
            </a>
            <?php endif; ?>
            <?php if (isAdmin()): ?>
            <a href="<?= BASE_URL ?>pages/admin.php"
               class="nav-link <?= navActive('admin.php', $currentFile, 'pages', $currentDir) ?>">
                <span class="nav-icon">⚙️</span>
                <span class="nav-label">Administration</span>
            </a>
            <?php endif; ?>
        </div>
    </nav>

    <!-- Déconnexion -->
    <div class="sidebar-footer">
        <button class="theme-toggle" id="themeToggle" title="Changer le thème">
            <span class="theme-icon">🌙</span>
            <span class="nav-label">Mode sombre</span>
        </button>
        <a href="<?= BASE_URL ?>auth/logout.php" class="nav-link logout-link">
            <span class="nav-icon">🚪</span>
            <span class="nav-label">Déconnexion</span>
        </a>
    </div>
</aside>

<!-- Overlay mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main content wrapper -->
<div class="main-wrapper">
    <!-- Topbar -->
    <header class="topbar">
        <button class="menu-btn" id="menuBtn" aria-label="Menu">☰</button>
        <div class="topbar-title"><?= e($pageTitle ?? 'BudgetCollab') ?></div>
        <div class="topbar-actions">
            <?php if ($unreadCount > 0): ?>
            <a href="<?= BASE_URL ?>pages/profile.php#alertes" class="topbar-notif" title="<?= $unreadCount ?> alertes non lues">
                🔔 <span class="notif-count"><?= $unreadCount ?></span>
            </a>
            <?php endif; ?>
            <span class="topbar-user"><?= e(currentUserName()) ?></span>
        </div>
    </header>

    <!-- Messages flash -->
    <div class="flash-container">
        <?= renderFlash() ?>
    </div>

    <main class="main-content">

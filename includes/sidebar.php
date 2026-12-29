<?php
if (!isset($settings)) {
    if (isset($pdo)) {
        $stmt_settings = $pdo->query("SELECT * FROM system_settings WHERE id = 1");
        $settings = $stmt_settings->fetch() ?: ['organization_name' => 'VMS', 'organization_logo' => null];
    } else {
        $settings = ['organization_name' => 'VMS', 'organization_logo' => null];
    }
}
if (!isset($navbarConfig)) {
    $navbarConfig = require __DIR__ . '/navbar_config.php';
}
if (!isset($officeName)) {
    $officeName = "VMS";
    if (isset($_SESSION['user']['office_id'])) {
        if (!isset($_SESSION['user']['office_name']) && isset($pdo)) {
            $stmt = $pdo->prepare("SELECT office_name FROM provincial_offices WHERE id = ?");
            $stmt->execute([$_SESSION['user']['office_id']]);
            $_SESSION['user']['office_name'] = $stmt->fetchColumn();
        }
        $officeName = $_SESSION['user']['office_name'] ?? "VMS";
    }
}
$sidebarBrandTextColor = !empty($navbarConfig['brand_color'])
    ? $navbarConfig['brand_color']
    : (($navbarConfig['navbar_theme'] ?? '') === 'navbar-dark' ? '#ffffff' : '#212529');
?>
<div class="sidebar-menu d-flex flex-column bg-white">
    <div class="sidebar-header flex-shrink-0 p-3 <?= $navbarConfig['bg_class'] ?? 'bg-primary' ?>" style="<?= $navbarConfig['custom_style'] ?? '' ?>">
        <a href="<?= BASE_URL ?>modules/dashboard/index.php" class="text-decoration-none d-flex align-items-center" style="color: <?= htmlspecialchars($sidebarBrandTextColor) ?>;">
            <?php if (!empty($settings['organization_logo'])): ?>
                <img src="<?= BASE_URL . htmlspecialchars($settings['organization_logo']) ?>" alt="Logo" class="me-2 flex-shrink-0" style="height: 38px; width: 38px; object-fit: contain; border-radius: 6px; background: white; padding: 2px;">
            <?php else: ?>
                <i class="fas fa-building me-2 flex-shrink-0" style="font-size: 1.5rem;"></i>
            <?php endif; ?>
            <div class="d-flex flex-column" style="min-width: 0;">
                <span class="fw-semibold" style="font-size: 0.95rem; line-height: 1.25;">
                    <?= htmlspecialchars($settings['organization_name']) ?>
                </span>
                <?php if (!empty($navbarConfig['show_office_name'])): ?>
                    <span class="text-truncate" style="font-size: 0.72rem; opacity: 0.9; font-weight: 400;">
                        <?= htmlspecialchars($officeName) ?>
                    </span>
                <?php endif; ?>
            </div>
        </a>
    </div>
    <div class="sidebar-scroll flex-grow-1 p-3">
    <ul class="nav nav-pills flex-column mb-0">
        <li class="nav-item">
            <a href="<?= BASE_URL ?>modules/dashboard/index.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'dashboard') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
            </a>
        </li>
        
        <li class="nav-item mt-3 text-uppercase small text-muted fw-bold ps-3">Visitors</li>
        
        <?php if(hasPrivilege('tile_register_visitor')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/visitors/register.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'visitors/register.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-user-plus me-2"></i> Register Visitor
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_active_visitors') || hasPrivilege('tile_view_visits')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/visits/list.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'visits/list.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-list-alt me-2"></i> View Visits
            </a>
        </li>
        <?php endif; ?>

        <li>
            <a href="<?= BASE_URL ?>modules/visitors/search.php" target="_blank" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'visitors/search.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-search me-2"></i> Public Portal
            </a>
        </li>

        <?php if(hasPrivilege('tile_reports')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/reports/index.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'reports/index.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-chart-bar me-2"></i> Reports
            </a>
        </li>
        <?php endif; ?>
        
        <?php if(hasPrivilege('tile_office_performance')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/performance/index.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'performance/index.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-chart-line me-2"></i> Office Performance
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_information_analysis')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/analysis/index.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'analysis/index.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-sitemap me-2"></i> Information Analysis
            </a>
        </li>
        <?php endif; ?>
        
        <li class="nav-item mt-3 text-uppercase small text-muted fw-bold ps-3">Feedback</li>

        <?php if(hasPrivilege('tile_add_feedback')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/feedback/add.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'feedback/add.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-smile-beam me-2"></i> Add Feedback
            </a>
        </li>
        <?php endif; ?>
        
        <?php if(hasPrivilege('tile_view_feedback')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/feedback/view.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'feedback/view.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-comments me-2"></i> View Feedback
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_section_feedback')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/feedback/section.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'feedback/section.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-chart-pie me-2"></i> Section Feedback
            </a>
        </li>
        <?php endif; ?>

        <li class="nav-item mt-3 text-uppercase small text-muted fw-bold ps-3">Administration</li>
        
        <?php if(hasPrivilege('tile_create_user')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/auth/create_user.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'auth/create_user.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-user-shield me-2"></i> Create User
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_manage_offices')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/settings/offices.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/offices.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-building me-2"></i> Manage Offices
            </a>
        </li>
        <?php endif; ?>
        
        <?php if(hasPrivilege('tile_office_hierarchy')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/settings/office_hierarchy.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/office_hierarchy.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-sitemap me-2"></i> Office Hierarchy
            </a>
        </li>
        <?php endif; ?>
        
        <?php if(hasPrivilege('tile_settings')): ?>
        <li class="nav-item mt-3 text-uppercase small text-muted fw-bold ps-3">System</li>
        
        <li>
            <a href="<?= BASE_URL ?>modules/settings/index.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/index.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-cogs me-2"></i> General Settings
            </a>
        </li>

        <?php if(hasPrivilege('tile_manage_reasons')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/settings/reasons.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/reasons.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-list-ul me-2"></i> Visit Reasons
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_manage_privileges')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/settings/privileges.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/privileges.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-user-lock me-2"></i> Privileges
            </a>
        </li>
        <?php endif; ?>

        <?php if(hasPrivilege('tile_backup')): ?>
        <li>
            <a href="<?= BASE_URL ?>modules/settings/backup.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'settings/backup.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-database me-2"></i> Backup
            </a>
        </li>
        <?php endif; ?>
        <?php endif; ?>
        
        <li class="nav-item mt-3 text-uppercase small text-muted fw-bold ps-3">My Account</li>
        <li>
            <a href="<?= BASE_URL ?>modules/auth/change_password.php" class="nav-link link-dark <?= (strpos($_SERVER['PHP_SELF'], 'auth/change_password.php') !== false) ? 'active text-white' : '' ?>">
                <i class="fas fa-key me-2"></i> Change My PW
            </a>
        </li>
    </ul>
    </div>
    <div class="sidebar-footer flex-shrink-0 p-3 pt-2 border-top bg-white">
        <a href="<?= BASE_URL ?>modules/auth/logout.php" class="nav-link text-danger px-2 py-2 mb-2 d-flex align-items-center rounded">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
        <?php
        // Determine user level label
        $levelLabel = "";
        if (isset($_SESSION['user']['role']) && $_SESSION['user']['role'] == 'admin') {
            $levelLabel = "Super Admin";
        } elseif (isset($_SESSION['user']['office_id'])) {
             // Fetch level from DB if not in session, or just show role
             // For now, let's show the Role nicely
             $levelLabel = ucfirst(str_replace('_', ' ', $_SESSION['user']['role']));
        }
        ?>
        <?php if (isset($_SESSION['user']['username'])): ?>
        <div class="text-dark fw-semibold small text-truncate px-2">
            <i class="fas fa-user-circle me-1 text-primary"></i> <?= htmlspecialchars($_SESSION['user']['username']) ?>
        </div>
        <?php endif; ?>
        <div class="text-muted small px-2">
            Logged in as: <strong><?= $levelLabel ?></strong>
        </div>
    </div>
</div>

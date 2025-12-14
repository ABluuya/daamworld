<?php
require_once dirname(__DIR__) . '/../includes/config.php';

$current_page = basename($_SERVER['PHP_SELF'], '.php');
$user = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - Admin' : 'Admin'; ?> | <?php echo SITE_NAME; ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/admin.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo ASSETS_URL; ?>/images/favicon.png">
</head>
<body>
    <div class="admin-wrapper">
        <!-- Sidebar -->
        <aside class="admin-sidebar" id="adminSidebar">
            <div class="sidebar-header">
                <a href="<?php echo SITE_URL; ?>/admin/" class="logo">
                    <span>Da.am </span>World
                </a>
            </div>
            
            <nav class="sidebar-nav">
                <div class="nav-section">
                    <span class="nav-section-title">Үндсэн</span>
                    <a href="<?php echo SITE_URL; ?>/admin/" class="<?php echo $current_page == 'index' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i>
                        <span>Dashboard</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/bookings.php" class="<?php echo $current_page == 'bookings' ? 'active' : ''; ?>">
                        <i class="fas fa-shopping-cart"></i>
                        <span>Захиалгууд</span>
                        <?php 
                        $pending = db()->fetchColumn("SELECT COUNT(*) FROM bookings WHERE status = 'pending'");
                        if ($pending > 0): ?>
                            <span class="badge"><?php echo $pending; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                
                <div class="nav-section">
                    <span class="nav-section-title">Контент</span>
                    <a href="<?php echo SITE_URL; ?>/admin/destinations.php" class="<?php echo $current_page == 'destinations' ? 'active' : ''; ?>">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Газар нутаг</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/tours.php" class="<?php echo $current_page == 'tours' ? 'active' : ''; ?>">
                        <i class="fas fa-route"></i>
                        <span>Аяллууд</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/blog.php" class="<?php echo $current_page == 'blog' ? 'active' : ''; ?>">
                        <i class="fas fa-newspaper"></i>
                        <span>Блог</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <span class="nav-section-title">Маркетинг</span>
                    <a href="<?php echo SITE_URL; ?>/admin/reviews.php" class="<?php echo $current_page == 'reviews' ? 'active' : ''; ?>">
                        <i class="fas fa-star"></i>
                        <span>Үнэлгээ</span>
                    </a>
                </div>
                
                <div class="nav-section">
                    <span class="nav-section-title">Систем</span>
                    <a href="<?php echo SITE_URL; ?>/admin/features.php" class="<?php echo $current_page == 'features' ? 'active' : ''; ?>">
                        <i class="fas fa-th-large"></i>
                        <span>Онцлог (Яагаад бид)</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/about-page.php" class="<?php echo $current_page == 'about-page' ? 'active' : ''; ?>">
                        <i class="fas fa-info-circle"></i>
                        <span>Бидний тухай хуудас</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="<?php echo $current_page == 'users' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i>
                        <span>Хэрэглэгчид</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/messages.php" class="<?php echo $current_page == 'messages' ? 'active' : ''; ?>">
                        <i class="fas fa-envelope"></i>
                        <span>Мессежүүд</span>
                        <?php 
                        $unread = db()->fetchColumn("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
                        if ($unread > 0): ?>
                            <span class="badge"><?php echo $unread; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/settings.php" class="<?php echo $current_page == 'settings' ? 'active' : ''; ?>">
                        <i class="fas fa-cog"></i>
                        <span>Тохиргоо</span>
                    </a>
                    <a href="<?php echo SITE_URL; ?>/admin/audit-logs.php" class="<?php echo $current_page == 'audit-logs' ? 'active' : ''; ?>">
                        <i class="fas fa-history"></i>
                        <span>Лог</span>
                    </a>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <div class="admin-main">
            <!-- Top Bar -->
            <div class="admin-topbar">
                <div class="topbar-left">
                    <div class="topbar-search">
                        <i class="fas fa-search"></i>
                        <input type="text" placeholder="Хайх...">
                    </div>
                </div>
                
                <div class="topbar-right">
                    <a href="<?php echo SITE_URL; ?>" class="topbar-icon" title="Сайт руу очих" target="_blank">
                        <i class="fas fa-external-link-alt"></i>
                    </a>
                    
                    <div class="topbar-icon" title="Мэдэгдэл">
                        <i class="fas fa-bell"></i>
                        <span class="badge"></span>
                    </div>
                    
                    <div class="user-dropdown">
                        <img src="https://i.pravatar.cc/100?u=<?php echo $user['email']; ?>" alt="<?php echo sanitize($user['name']); ?>">
                        <div class="user-dropdown-info">
                            <strong><?php echo sanitize($user['name']); ?></strong>
                            <span><?php echo ucfirst($user['role']); ?></span>
                        </div>
                        <i class="fas fa-chevron-down" style="margin-left: 8px; color: var(--text-muted);"></i>
                    </div>
                </div>
            </div>
            
            <!-- Content -->
            <div class="admin-content">
                <!-- Page Header -->
                <div class="page-header">
                    <h1><?php echo $page_title ?? 'Dashboard'; ?></h1>
                    
                    <?php if (isset($page_actions)): ?>
                        <div class="page-actions">
                            <?php echo $page_actions; ?>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Flash Messages -->
                <?php if (isset($_SESSION['flash_message'])): ?>
                    <div class="alert alert-<?php echo $_SESSION['flash_type'] ?? 'info'; ?>" data-dismiss="5000">
                        <i class="fas fa-<?php echo $_SESSION['flash_type'] == 'success' ? 'check-circle' : 'info-circle'; ?>"></i>
                        <?php echo $_SESSION['flash_message']; ?>
                    </div>
                    <?php unset($_SESSION['flash_message'], $_SESSION['flash_type']); ?>
                <?php endif; ?>


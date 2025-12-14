<?php
require_once __DIR__ . '/config.php';

$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo $page_description ?? 'Монголын хамгийн сайн аяллууд - Da.am World Mongolia'; ?>">
    <meta name="keywords" content="<?php echo $page_keywords ?? 'монгол аялал, travel mongolia, tour, destination'; ?>">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo $page_title ?? SITE_NAME; ?>">
    <meta property="og:description" content="<?php echo $page_description ?? 'Монголын хамгийн сайн аяллууд'; ?>">
    <meta property="og:image" content="<?php echo $page_image ?? ASSETS_URL . '/images/og-image.jpg'; ?>">
    <meta property="og:url" content="<?php echo SITE_URL . $_SERVER['REQUEST_URI']; ?>">
    <meta property="og:type" content="website">
    
    <title><?php echo isset($page_title) ? $page_title . ' | ' . SITE_NAME : SITE_NAME; ?></title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Styles -->
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    
    <?php if (isset($extra_css)): ?>
        <?php foreach ($extra_css as $css): ?>
            <link rel="stylesheet" href="<?php echo $css; ?>">
        <?php endforeach; ?>
    <?php endif; ?>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="<?php echo ASSETS_URL; ?>/images/favicon.png">
</head>
<body>
    <!-- Header -->
    <header class="header" id="header">
        <div class="container">
            <div class="header-inner">
                <!-- Logo -->
                <a href="<?php echo SITE_URL; ?>" class="logo">
                    <span>Da.am </span>World
                </a>
                
                <!-- Navigation -->
                <nav class="nav-menu" id="navMenu">
                    <a href="<?php echo SITE_URL; ?>" class="<?php echo $current_page == 'index' ? 'active' : ''; ?>">Нүүр</a>
                    <a href="<?php echo SITE_URL; ?>/destinations.php" class="<?php echo $current_page == 'destinations' ? 'active' : ''; ?>">Газар нутаг</a>
                    <a href="<?php echo SITE_URL; ?>/tours.php" class="<?php echo $current_page == 'tours' ? 'active' : ''; ?>">Аяллууд</a>
                    <a href="<?php echo SITE_URL; ?>/blog.php" class="<?php echo $current_page == 'blog' ? 'active' : ''; ?>">Блог</a>
                    <a href="<?php echo SITE_URL; ?>/about.php" class="<?php echo $current_page == 'about' ? 'active' : ''; ?>">Бидний тухай</a>
                    <a href="<?php echo SITE_URL; ?>/contact.php" class="<?php echo $current_page == 'contact' ? 'active' : ''; ?>">Холбоо барих</a>
                </nav>
                
                <!-- Header Actions -->
                <div class="header-actions">
                    <div class="search-toggle" id="searchToggle">
                        <i class="fas fa-search"></i>
                    </div>
                    
                    <?php if (isLoggedIn()): 
                        $user = getCurrentUser();
                        $initials = mb_substr($user['name'], 0, 1, 'UTF-8');
                    ?>
                        <div class="user-dropdown" id="userDropdown">
                            <div class="user-avatar"><?php echo $initials; ?></div>
                            <div class="dropdown-menu">
                                <div class="dropdown-header">
                                    <strong><?php echo sanitize($user['name']); ?></strong>
                                    <span><?php echo sanitize($user['email']); ?></span>
                                </div>
                                <a href="<?php echo SITE_URL; ?>/profile.php">
                                    <i class="fas fa-user"></i> Профайл
                                </a>
                                <a href="<?php echo SITE_URL; ?>/my-bookings.php">
                                    <i class="fas fa-ticket-alt"></i> Миний захиалгууд
                                </a>
                                <a href="<?php echo SITE_URL; ?>/saved.php">
                                    <i class="fas fa-heart"></i> Хадгалсан
                                </a>
                                <?php if (isAdmin()): ?>
                                    <a href="<?php echo SITE_URL; ?>/admin/">
                                        <i class="fas fa-cog"></i> Админ панел
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo SITE_URL; ?>/logout.php" class="logout-link">
                                    <i class="fas fa-sign-out-alt"></i> Гарах
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="<?php echo SITE_URL; ?>/login.php" class="btn btn-outline btn-sm">Нэвтрэх</a>
                        <a href="<?php echo SITE_URL; ?>/register.php" class="btn btn-primary btn-sm">Бүртгүүлэх</a>
                    <?php endif; ?>
                    
                    <div class="mobile-menu-toggle" id="mobileMenuToggle">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
        </div>
    </header>
    
    <!-- Search Modal -->
    <div class="modal-overlay" id="searchModal">
        <div class="modal" style="max-width: 600px;">
            <div class="modal-header">
                <h3>Хайлт</h3>
                <div class="modal-close" id="searchClose">
                    <i class="fas fa-times"></i>
                </div>
            </div>
            <div class="modal-body">
                <form action="<?php echo SITE_URL; ?>/search.php" method="GET">
                    <div class="form-group">
                        <input type="text" name="q" class="form-control" placeholder="Аялал, газар хайх..." autofocus>
                    </div>
                    <button type="submit" class="btn btn-primary w-full">
                        <i class="fas fa-search"></i> Хайх
                    </button>
                </form>
            </div>
        </div>
    </div>
    
    <main>


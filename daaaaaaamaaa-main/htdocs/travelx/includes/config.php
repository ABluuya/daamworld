<?php
/**
 * Da.am World - Configuration File
 * Аяллын портал тохиргоо   
 */

// Prevent multiple includes
if (defined('CONFIG_LOADED')) {
    return;
}
define('CONFIG_LOADED', true);

// Error reporting (production mode - disable errors)
error_reporting(0);
ini_set('display_errors', 0);

// Session start
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Database Configuration (Local XAMPP)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'travelx_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Site Configuration
define('SITE_URL', 'http://localhost/daaaaaaamaaa-main/htdocs/travelx');
define('SITE_NAME', 'Da.am World Mongolia');
define('ADMIN_EMAIL', 'admin@da.amworld.travel');

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('UPLOADS_PATH', ROOT_PATH . '/uploads');
define('ASSETS_URL', SITE_URL . '/assets');
define('UPLOADS_URL', SITE_URL . '/uploads');

// Design Colors
define('PRIMARY_COLOR', '#FFA500');
define('SECONDARY_COLOR', '#FFFFFF');
define('TEXT_DARK', '#222222');
define('TEXT_LIGHT', '#666666');

// Pagination
define('ITEMS_PER_PAGE', 12);

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_EDITOR', 'editor');
define('ROLE_USER', 'user');

// Booking Statuses
define('STATUS_PENDING', 'pending');
define('STATUS_CONFIRMED', 'confirmed');
define('STATUS_CANCELLED', 'cancelled');
define('STATUS_REFUNDED', 'refunded');
define('STATUS_COMPLETED', 'completed');

// Currency
define('DEFAULT_CURRENCY', 'MNT');
define('CURRENCY_SYMBOL', '₮');

// Timezone
date_default_timezone_set('Asia/Ulaanbaatar');

// Language
define('DEFAULT_LANG', 'mn');
$GLOBALS['available_languages'] = ['mn' => 'Монгол', 'en' => 'English'];

// CSRF Token
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// Helper Functions
function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function formatMoney($amount) {
    return number_format($amount, 0, '.', ',') . ' ' . CURRENCY_SYMBOL;
}

function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

function timeAgo($datetime) {
    $now = new DateTime();
    $past = new DateTime($datetime);
    $diff = $now->diff($past);
    
    if ($diff->y > 0) return $diff->y . ' жилийн өмнө';
    if ($diff->m > 0) return $diff->m . ' сарын өмнө';
    if ($diff->d > 0) return $diff->d . ' хоногийн өмнө';
    if ($diff->h > 0) return $diff->h . ' цагийн өмнө';
    if ($diff->i > 0) return $diff->i . ' минутын өмнө';
    return 'Дөнгөж сая';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && in_array($_SESSION['user_role'], [ROLE_ADMIN, ROLE_EDITOR]);
}

function getCurrentUser() {
    if (!isLoggedIn()) return null;
    return [
        'id' => $_SESSION['user_id'],
        'name' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['user_role']
    ];
}

/**
 * Upload image file
 * @param array $file - $_FILES['fieldname']
 * @param string $folder - subfolder name (tours, destinations, blog, users)
 * @param string|null $oldFile - old filename to delete
 * @return string|false - new filename or false on failure
 */
function uploadImage($file, $folder, $oldFile = null) {
    if (empty($file['name']) || $file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }
    
    // Allowed image types
    $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    
    // Get file info
    $extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $mimeType = mime_content_type($file['tmp_name']);
    
    // Validate file type
    if (!in_array($mimeType, $allowedTypes) || !in_array($extension, $allowedExtensions)) {
        return false;
    }
    
    // Max file size: 10MB
    if ($file['size'] > 10 * 1024 * 1024) {
        return false;
    }
    
    // Create upload directory if not exists
    $uploadDir = UPLOADS_PATH . '/' . $folder . '/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $filename = time() . '_' . uniqid() . '.' . $extension;
    $targetPath = $uploadDir . $filename;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $targetPath)) {
        // Delete old file if exists
        if ($oldFile && file_exists($uploadDir . $oldFile)) {
            @unlink($uploadDir . $oldFile);
        }
        return $filename;
    }
    
    return false;
}


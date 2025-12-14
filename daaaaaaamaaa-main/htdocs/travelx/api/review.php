<?php
/**
 * Da.am World API - Submit Review
 */

require_once __DIR__ . '/../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(SITE_URL);
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $_SESSION['flash_message'] = 'CSRF токен буруу байна';
    $_SESSION['flash_type'] = 'danger';
    redirect($_SERVER['HTTP_REFERER'] ?? SITE_URL);
}

$tourId = (int)($_POST['tour_id'] ?? 0);
$rating = (int)($_POST['rating'] ?? 5);
$name = trim($_POST['name'] ?? '');
$email = trim($_POST['email'] ?? '');
$title = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');

// Validation
if (!$tourId || !$name || !$email || !$content) {
    $_SESSION['flash_message'] = 'Бүх талбарыг бөглөнө үү';
    $_SESSION['flash_type'] = 'danger';
    redirect($_SERVER['HTTP_REFERER'] ?? SITE_URL);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['flash_message'] = 'Зөв имэйл хаяг оруулна уу';
    $_SESSION['flash_type'] = 'danger';
    redirect($_SERVER['HTTP_REFERER'] ?? SITE_URL);
}

$rating = max(1, min(5, $rating));

// Get tour
$tour = db()->fetchOne("SELECT slug FROM tours WHERE id = ?", [$tourId]);

if (!$tour) {
    redirect(SITE_URL . '/tours.php');
}

// Insert review
db()->insert('reviews', [
    'tour_id' => $tourId,
    'user_id' => isLoggedIn() ? $_SESSION['user_id'] : null,
    'name' => $name,
    'email' => $email,
    'rating' => $rating,
    'title' => $title,
    'content' => $content,
    'is_approved' => 0, // Requires moderation
    'created_at' => date('Y-m-d H:i:s')
]);

$_SESSION['flash_message'] = 'Үнэлгээ илгээгдлээ. Баталгаажуулсны дараа харагдана.';
$_SESSION['flash_type'] = 'success';

redirect(SITE_URL . '/tour.php?slug=' . $tour['slug']);


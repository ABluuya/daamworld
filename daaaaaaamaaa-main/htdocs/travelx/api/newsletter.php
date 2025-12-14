<?php
/**
 * Da.am World API - Newsletter Subscribe
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../includes/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$email = trim($_POST['email'] ?? '');

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'Зөв имэйл хаяг оруулна уу']);
    exit;
}

// Check if already subscribed
$existing = db()->fetchOne("SELECT * FROM newsletter_subscribers WHERE email = ?", [$email]);

if ($existing) {
    if ($existing['is_active']) {
        echo json_encode(['success' => false, 'message' => 'Энэ имэйл хаяг бүртгэлтэй байна']);
    } else {
        // Reactivate
        db()->update('newsletter_subscribers', [
            'is_active' => 1,
            'subscribed_at' => date('Y-m-d H:i:s'),
            'unsubscribed_at' => null
        ], 'email = ?', [$email]);
        echo json_encode(['success' => true, 'message' => 'Амжилттай бүртгэгдлээ!']);
    }
} else {
    db()->insert('newsletter_subscribers', [
        'email' => $email,
        'is_active' => 1,
        'subscribed_at' => date('Y-m-d H:i:s')
    ]);
    echo json_encode(['success' => true, 'message' => 'Амжилттай бүртгэгдлээ! Баярлалаа.']);
}


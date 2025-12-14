<?php
/**
 * Da.am World Admin - Login
 */

require_once __DIR__ . '/../includes/auth.php';

if (isLoggedIn() && isAdmin()) {
    redirect(SITE_URL . '/admin/');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        $result = Auth::login($email, $password);
        
        if ($result['success']) {
            if (isAdmin()) {
                redirect(SITE_URL . '/admin/');
            } else {
                Auth::logout();
                $error = 'Та админ эрхгүй байна';
            }
        } else {
            $error = $result['message'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="mn">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ нэвтрэх | <?php echo SITE_NAME; ?></title>
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Poppins:wght@500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?php echo ASSETS_URL; ?>/css/style.css">
    
    <style>
        body {
            background: linear-gradient(135deg, var(--text-dark) 0%, #1a1a2e 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .login-card {
            background: white;
            padding: 48px;
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-lg);
            width: 100%;
            max-width: 420px;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <a href="<?php echo SITE_URL; ?>" class="logo" style="font-size: 2rem;">
                <span style="color: var(--primary);">Da.am </span>World
            </a>
            <p class="text-muted mt-2">Админ панелд нэвтрэх</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
            
            <div class="form-group">
                <label class="form-label">Имэйл</label>
                <input type="email" name="email" class="form-control" required
                       value="<?php echo sanitize($_POST['email'] ?? ''); ?>"
                       placeholder="admin@example.com" autofocus>
            </div>
            
            <div class="form-group">
                <label class="form-label">Нууц үг</label>
                <input type="password" name="password" class="form-control" required
                       placeholder="••••••••">
            </div>
            
            <button type="submit" class="btn btn-primary btn-lg w-full">
                <i class="fas fa-sign-in-alt"></i> Нэвтрэх
            </button>
        </form>
        
        <div class="text-center mt-4">
            <a href="<?php echo SITE_URL; ?>" class="text-muted">
                <i class="fas fa-arrow-left"></i> Сайт руу буцах
            </a>
        </div>
    </div>
</body>
</html>


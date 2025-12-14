<?php
/**
 * Da.am World - Login Page
 */

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(SITE_URL);
}

$page_title = 'Нэвтрэх';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $error = 'Бүх талбарыг бөглөнө үү';
        } else {
            $result = Auth::login($email, $password);
            
            if ($result['success']) {
                $redirect = $_GET['redirect'] ?? SITE_URL;
                redirect($redirect);
            } else {
                $error = $result['message'];
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="min-height: calc(100vh - 300px); display: flex; align-items: center;">
    <div class="container">
        <div class="card" style="max-width: 450px; margin: 0 auto; padding: 40px;">
            <div class="text-center mb-4">
                <h1 style="margin-bottom: 8px;">Нэвтрэх</h1>
                <p class="text-muted">Da.am World-д тавтай морил</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" data-validate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label class="form-label">Имэйл хаяг</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?php echo sanitize($_POST['email'] ?? ''); ?>"
                           placeholder="example@email.com">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Нууц үг</label>
                    <input type="password" name="password" class="form-control" required
                           placeholder="••••••••">
                </div>
                
                <div class="flex justify-between items-center mb-4">
                    <div class="form-check">
                        <input type="checkbox" name="remember" id="remember">
                        <label for="remember">Сануулах</label>
                    </div>
                    <a href="<?php echo SITE_URL; ?>/forgot-password.php" style="font-size: 0.875rem;">
                        Нууц үгээ мартсан?
                    </a>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-full">
                    Нэвтрэх
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p class="text-muted" style="margin: 0;">
                    Бүртгэлгүй юу? 
                    <a href="<?php echo SITE_URL; ?>/register.php">Бүртгүүлэх</a>
                </p>
            </div>
            
            <!-- Social Login -->
            <div class="text-center mt-4">
                <p class="text-muted" style="margin-bottom: 16px;">Эсвэл</p>
                <div class="flex gap-3 justify-center">
                    <button type="button" class="btn btn-outline" style="flex: 1;">
                        <i class="fab fa-google"></i> Google
                    </button>
                    <button type="button" class="btn btn-outline" style="flex: 1;">
                        <i class="fab fa-facebook-f"></i> Facebook
                    </button>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


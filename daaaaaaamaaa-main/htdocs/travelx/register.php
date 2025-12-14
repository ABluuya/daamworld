<?php
/**
 * Da.am World - Registration Page
 */

require_once __DIR__ . '/includes/auth.php';

if (isLoggedIn()) {
    redirect(SITE_URL);
}

$page_title = 'Бүртгүүлэх';
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';
        
        if (empty($name) || empty($email) || empty($password)) {
            $error = 'Бүх талбарыг бөглөнө үү';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Зөв имэйл хаяг оруулна уу';
        } elseif (strlen($password) < 6) {
            $error = 'Нууц үг хамгийн багадаа 6 тэмдэгт байх ёстой';
        } elseif ($password !== $password_confirm) {
            $error = 'Нууц үг таарахгүй байна';
        } else {
            $result = Auth::register($name, $email, $password);
            
            if ($result['success']) {
                // Auto login
                Auth::login($email, $password);
                
                $_SESSION['flash_message'] = 'Бүртгэл амжилттай үүслээ!';
                $_SESSION['flash_type'] = 'success';
                
                redirect(SITE_URL);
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
                <h1 style="margin-bottom: 8px;">Бүртгүүлэх</h1>
                <p class="text-muted">Шинэ хэрэглэгч үүсгэх</p>
            </div>
            
            <?php if ($error): ?>
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" data-validate>
                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                
                <div class="form-group">
                    <label class="form-label required">Нэр</label>
                    <input type="text" name="name" class="form-control" required
                           value="<?php echo sanitize($_POST['name'] ?? ''); ?>"
                           placeholder="Таны нэр">
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Имэйл хаяг</label>
                    <input type="email" name="email" class="form-control" required
                           value="<?php echo sanitize($_POST['email'] ?? ''); ?>"
                           placeholder="example@email.com">
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Нууц үг</label>
                    <input type="password" name="password" class="form-control" required
                           placeholder="Хамгийн багадаа 6 тэмдэгт" minlength="6">
                </div>
                
                <div class="form-group">
                    <label class="form-label required">Нууц үг давтах</label>
                    <input type="password" name="password_confirm" class="form-control" required
                           placeholder="Нууц үгээ дахин оруулна уу">
                </div>
                
                <div class="form-check mb-4">
                    <input type="checkbox" name="agree" id="agree" required>
                    <label for="agree">
                        <a href="<?php echo SITE_URL; ?>/terms.php">Үйлчилгээний нөхцөл</a>-ийг зөвшөөрч байна
                    </label>
                </div>
                
                <button type="submit" class="btn btn-primary btn-lg w-full">
                    Бүртгүүлэх
                </button>
            </form>
            
            <div class="text-center mt-4">
                <p class="text-muted" style="margin: 0;">
                    Бүртгэлтэй юу? 
                    <a href="<?php echo SITE_URL; ?>/login.php">Нэвтрэх</a>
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


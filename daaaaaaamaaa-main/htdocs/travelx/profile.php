<?php
/**
 * Da.am World - User Profile Page
 */

require_once __DIR__ . '/includes/auth.php';
Auth::requireLogin();

$page_title = 'Миний профайл';

$user = db()->fetchOne("SELECT * FROM users WHERE id = ?", [$_SESSION['user_id']]);
$error = '';
$success = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $name = trim($_POST['name'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        
        if (empty($name)) {
            $error = 'Нэр оруулна уу';
        } else {
            db()->update('users', [
                'name' => $name,
                'phone' => $phone
            ], 'id = ?', [$_SESSION['user_id']]);
            
            $_SESSION['user_name'] = $name;
            $success = 'Профайл шинэчлэгдлээ';
            $user['name'] = $name;
            $user['phone'] = $phone;
        }
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $current = $_POST['current_password'] ?? '';
        $new = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        
        if (empty($current) || empty($new)) {
            $error = 'Бүх талбарыг бөглөнө үү';
        } elseif (strlen($new) < 6) {
            $error = 'Шинэ нууц үг хамгийн багадаа 6 тэмдэгт байх ёстой';
        } elseif ($new !== $confirm) {
            $error = 'Шинэ нууц үг таарахгүй байна';
        } else {
            $result = Auth::updatePassword($_SESSION['user_id'], $current, $new);
            if ($result['success']) {
                $success = $result['message'];
            } else {
                $error = $result['message'];
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="background: var(--bg-light); min-height: calc(100vh - 200px);">
    <div class="container">
        <div class="grid" style="grid-template-columns: 250px 1fr; gap: 30px;">
            <!-- Sidebar -->
            <div>
                <div class="card" style="padding: 24px; text-align: center;">
                    <img src="https://i.pravatar.cc/100?u=<?php echo $user['email']; ?>" 
                         alt="" style="width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 16px;">
                    <h4 style="margin-bottom: 4px;"><?php echo sanitize($user['name']); ?></h4>
                    <p class="text-muted"><?php echo sanitize($user['email']); ?></p>
                </div>
                
                <nav class="card mt-3" style="padding: 0; overflow: hidden;">
                    <a href="profile.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; border-bottom: 1px solid var(--border-color); background: rgba(255,165,0,0.1); color: var(--primary);">
                        <i class="fas fa-user"></i> Профайл
                    </a>
                    <a href="my-bookings.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                        <i class="fas fa-ticket-alt"></i> Миний захиалгууд
                    </a>
                    <a href="saved.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                        <i class="fas fa-heart"></i> Хадгалсан
                    </a>
                    <a href="logout.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; color: var(--danger);">
                        <i class="fas fa-sign-out-alt"></i> Гарах
                    </a>
                </nav>
            </div>
            
            <!-- Content -->
            <div>
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <!-- Profile Info -->
                <div class="card" style="padding: 24px; margin-bottom: 24px;">
                    <h3 style="margin-bottom: 20px;">Хувийн мэдээлэл</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="update_profile" value="1">
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Нэр</label>
                                <input type="text" name="name" class="form-control" required
                                       value="<?php echo sanitize($user['name']); ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Имэйл</label>
                                <input type="email" class="form-control" disabled
                                       value="<?php echo sanitize($user['email']); ?>">
                                <div class="form-hint">Имэйл өөрчлөх боломжгүй</div>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Утас</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?php echo sanitize($user['phone'] ?? ''); ?>"
                                   placeholder="+976 XXXX-XXXX">
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Хадгалах
                        </button>
                    </form>
                </div>
                
                <!-- Change Password -->
                <div class="card" style="padding: 24px;">
                    <h3 style="margin-bottom: 20px;">Нууц үг солих</h3>
                    
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="change_password" value="1">
                        
                        <div class="form-group">
                            <label class="form-label">Одоогийн нууц үг</label>
                            <input type="password" name="current_password" class="form-control" required>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label class="form-label">Шинэ нууц үг</label>
                                <input type="password" name="new_password" class="form-control" required minlength="6">
                            </div>
                            <div class="form-group">
                                <label class="form-label">Шинэ нууц үг давтах</label>
                                <input type="password" name="confirm_password" class="form-control" required>
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-key"></i> Нууц үг солих
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


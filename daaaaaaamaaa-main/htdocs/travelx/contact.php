<?php
/**
 * Da.am World - Contact Page
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Холбоо барих';
$page_description = 'Da.am World-тэй холбогдоход хялбар';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $error = 'CSRF токен буруу байна';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');
        
        if (empty($name) || empty($email) || empty($message)) {
            $error = 'Бүх заавал талбарыг бөглөнө үү';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Зөв имэйл хаяг оруулна уу';
        } else {
            db()->insert('contact_messages', [
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'subject' => $subject,
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            $success = 'Таны мессеж амжилттай илгээгдлээ. Бид удахгүй тантай холбогдоно.';
            
            // Clear form
            $_POST = [];
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section style="background: linear-gradient(135deg, var(--primary), #E69500); padding: 60px 0; color: white;">
    <div class="container text-center">
        <h1 style="color: white;">Холбоо барих</h1>
        <p style="opacity: 0.9;">Бидэнтэй холбогдоход хялбар. Асуулт, санал хүсэлтээ илгээнэ үү.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 60px;">
            <!-- Contact Form -->
            <div>
                <h2>Мессеж илгээх</h2>
                <p class="text-muted mb-4">Бидэнтэй холбогдохыг хүсвэл доорх маягтыг бөглөнө үү</p>
                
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
                
                <form method="POST" data-validate>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Нэр</label>
                            <input type="text" name="name" class="form-control" required
                                   value="<?php echo sanitize($_POST['name'] ?? ''); ?>"
                                   placeholder="Таны нэр">
                        </div>
                        <div class="form-group">
                            <label class="form-label required">Имэйл</label>
                            <input type="email" name="email" class="form-control" required
                                   value="<?php echo sanitize($_POST['email'] ?? ''); ?>"
                                   placeholder="example@email.com">
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Утас</label>
                            <input type="tel" name="phone" class="form-control"
                                   value="<?php echo sanitize($_POST['phone'] ?? ''); ?>"
                                   placeholder="+976 XXXX-XXXX">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Гарчиг</label>
                            <select name="subject" class="form-control">
                                <option value="">Сонгох</option>
                                <option value="general">Ерөнхий асуулт</option>
                                <option value="booking">Захиалгын тухай</option>
                                <option value="partnership">Хамтран ажиллах</option>
                                <option value="complaint">Гомдол</option>
                                <option value="other">Бусад</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Мессеж</label>
                        <textarea name="message" class="form-control" rows="5" required
                                  placeholder="Таны мессеж..."><?php echo sanitize($_POST['message'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" class="btn btn-primary btn-lg">
                        <i class="fas fa-paper-plane"></i> Илгээх
                    </button>
                </form>
            </div>
            
            <!-- Contact Info -->
            <div>
                <h2>Холбоо барих мэдээлэл</h2>
                <p class="text-muted mb-4">Бидэнтэй дараах хаягаар холбогдох боломжтой</p>
                
                <div class="contact-info">
                    <div class="flex gap-4 mb-4" style="padding: 20px; background: var(--bg-light); border-radius: var(--radius);">
                        <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-map-marker-alt" style="color: white;"></i>
                        </div>
                        <div>
                            <h4 style="margin-bottom: 4px;">Хаяг</h4>
                            <p class="text-muted" style="margin: 0;">
                                Улаанбаатар хот, Сүхбаатар дүүрэг<br>
                                Peace Avenue 15, 1-р давхар
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex gap-4 mb-4" style="padding: 20px; background: var(--bg-light); border-radius: var(--radius);">
                        <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-phone" style="color: white;"></i>
                        </div>
                        <div>
                            <h4 style="margin-bottom: 4px;">Утас</h4>
                            <p class="text-muted" style="margin: 0;">
                                +976 7700-0000<br>
                                +976 9900-0000
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex gap-4 mb-4" style="padding: 20px; background: var(--bg-light); border-radius: var(--radius);">
                        <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-envelope" style="color: white;"></i>
                        </div>
                        <div>
                            <h4 style="margin-bottom: 4px;">Имэйл</h4>
                            <p class="text-muted" style="margin: 0;">
                                info@daamworld.travel<br>
                                booking@daamworld.travel
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex gap-4" style="padding: 20px; background: var(--bg-light); border-radius: var(--radius);">
                        <div style="width: 50px; height: 50px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                            <i class="fas fa-clock" style="color: white;"></i>
                        </div>
                        <div>
                            <h4 style="margin-bottom: 4px;">Ажиллах цаг</h4>
                            <p class="text-muted" style="margin: 0;">
                                Даваа - Баасан: 09:00 - 18:00<br>
                                Бямба: 10:00 - 15:00
                            </p>
                        </div>
                    </div>
                </div>
                
                <!-- Social Links -->
                <div class="mt-4">
                    <h4>Сошиал хаягууд</h4>
                    <div class="flex gap-3">
                        <a href="#" class="btn btn-outline btn-icon">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="btn btn-outline btn-icon">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="btn btn-outline btn-icon">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="btn btn-outline btn-icon">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Map -->
        <div class="mt-5">
            <h2>Газрын зураг</h2>
            <div style="border-radius: var(--radius-md); overflow: hidden; height: 400px; background: var(--bg-light);">
                <iframe 
                    src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d2674.1234567890123!2d106.91234567890123!3d47.91234567890123!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zNDfCsDU0JzQ0LjQiTiAxMDbCsDU0JzQ0LjQiRQ!5e0!3m2!1sen!2smn!4v1234567890123"
                    width="100%" 
                    height="100%" 
                    style="border:0;" 
                    allowfullscreen="" 
                    loading="lazy">
                </iframe>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


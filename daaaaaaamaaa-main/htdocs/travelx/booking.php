<?php
/**
 * Da.am World - Booking Page (Multi-step)
 */

require_once __DIR__ . '/includes/auth.php';

$tourId = (int)($_GET['tour'] ?? $_POST['tour_id'] ?? 0);

if (!$tourId) {
    redirect(SITE_URL . '/tours.php');
}

$tour = db()->fetchOne(
    "SELECT t.*, d.name as destination_name 
     FROM tours t 
     LEFT JOIN destinations d ON t.destination_id = d.id 
     WHERE t.id = ? AND t.is_active = 1", 
    [$tourId]
);

if (!$tour) {
    redirect(SITE_URL . '/tours.php');
}

$page_title = 'Захиалга - ' . $tour['title'];

// Initialize booking session
if (!isset($_SESSION['booking'])) {
    $_SESSION['booking'] = [];
}

// Current step
$step = (int)($_GET['step'] ?? 1);
$error = '';
$success = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $currentStep = (int)$_POST['step'];
    
    switch ($currentStep) {
        case 1: // Tour options
            $_SESSION['booking']['tour_id'] = $tourId;
            $_SESSION['booking']['tour_date'] = $_POST['tour_date'];
            $_SESSION['booking']['adults'] = (int)$_POST['adults'];
            $_SESSION['booking']['children'] = (int)$_POST['children'];
            
            $price = $tour['sale_price'] ?: $tour['price'];
            $_SESSION['booking']['subtotal'] = $price * ($_SESSION['booking']['adults'] + ($_SESSION['booking']['children'] * 0.5));
            
            redirect('booking.php?tour=' . $tourId . '&step=2');
            break;
            
        case 2: // Guest details
            $_SESSION['booking']['guest_name'] = trim($_POST['guest_name']);
            $_SESSION['booking']['guest_email'] = trim($_POST['guest_email']);
            $_SESSION['booking']['guest_phone'] = trim($_POST['guest_phone']);
            $_SESSION['booking']['special_requests'] = trim($_POST['special_requests']);
            
            redirect('booking.php?tour=' . $tourId . '&step=3');
            break;
            
        case 3: // Extras and coupon
            if (!empty($_POST['coupon_code'])) {
                $coupon = db()->fetchOne(
                    "SELECT * FROM coupons WHERE code = ? AND is_active = 1 
                     AND (valid_from IS NULL OR valid_from <= NOW()) 
                     AND (valid_to IS NULL OR valid_to >= NOW())
                     AND (usage_limit IS NULL OR usage_count < usage_limit)",
                    [strtoupper(trim($_POST['coupon_code']))]
                );
                
                if ($coupon) {
                    if ($coupon['min_order_amount'] > 0 && $_SESSION['booking']['subtotal'] < $coupon['min_order_amount']) {
                        $error = 'Захиалгын дүн хамгийн багадаа ' . formatMoney($coupon['min_order_amount']) . ' байх ёстой';
                    } else {
                        $_SESSION['booking']['coupon_id'] = $coupon['id'];
                        $_SESSION['booking']['coupon_code'] = $coupon['code'];
                        
                        if ($coupon['discount_type'] === 'percentage') {
                            $discount = $_SESSION['booking']['subtotal'] * ($coupon['discount_amount'] / 100);
                            if ($coupon['max_discount_amount'] && $discount > $coupon['max_discount_amount']) {
                                $discount = $coupon['max_discount_amount'];
                            }
                        } else {
                            $discount = $coupon['discount_amount'];
                        }
                        
                        $_SESSION['booking']['discount'] = $discount;
                    }
                } else {
                    $error = 'Купон код буруу эсвэл хүчингүй байна';
                }
            }
            
            if (!$error) {
                redirect('booking.php?tour=' . $tourId . '&step=4');
            }
            break;
            
        case 4: // Payment & Confirmation
            // Generate booking code
            $bookingCode = 'TRX' . date('ymd') . strtoupper(substr(md5(uniqid()), 0, 6));
            
            $discount = $_SESSION['booking']['discount'] ?? 0;
            $total = $_SESSION['booking']['subtotal'] - $discount;
            
            // Create booking
            $bookingId = db()->insert('bookings', [
                'booking_code' => $bookingCode,
                'user_id' => isLoggedIn() ? $_SESSION['user_id'] : null,
                'tour_id' => $_SESSION['booking']['tour_id'],
                'tour_date' => $_SESSION['booking']['tour_date'],
                'guests_adult' => $_SESSION['booking']['adults'],
                'guests_child' => $_SESSION['booking']['children'],
                'guest_name' => $_SESSION['booking']['guest_name'],
                'guest_email' => $_SESSION['booking']['guest_email'],
                'guest_phone' => $_SESSION['booking']['guest_phone'],
                'special_requests' => $_SESSION['booking']['special_requests'] ?? null,
                'subtotal' => $_SESSION['booking']['subtotal'],
                'discount_amount' => $discount,
                'coupon_id' => $_SESSION['booking']['coupon_id'] ?? null,
                'total_amount' => $total,
                'status' => 'pending',
                'payment_method' => $_POST['payment_method'] ?? 'bank_transfer',
                'created_at' => date('Y-m-d H:i:s')
            ]);
            
            // Update coupon usage
            if (!empty($_SESSION['booking']['coupon_id'])) {
                db()->query("UPDATE coupons SET usage_count = usage_count + 1 WHERE id = ?", [$_SESSION['booking']['coupon_id']]);
            }
            
            // Log
            Auth::logAction($_SESSION['user_id'] ?? 0, 'booking_create', 'bookings', $bookingId);
            
            // Clear booking session
            $_SESSION['booking_code'] = $bookingCode;
            unset($_SESSION['booking']);
            
            redirect('booking.php?tour=' . $tourId . '&step=5');
            break;
    }
}

// Calculate totals for display
$booking = $_SESSION['booking'] ?? [];
$subtotal = $booking['subtotal'] ?? 0;
$discount = $booking['discount'] ?? 0;
$total = $subtotal - $discount;

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="background: var(--bg-light); min-height: calc(100vh - 200px);">
    <div class="container">
        <div class="grid" style="grid-template-columns: 1fr 380px; gap: 40px; align-items: start;">
            <!-- Main Content -->
            <div>
                <!-- Progress Steps -->
                <div class="booking-steps mb-4">
                    <style>
                        .booking-steps {
                            display: flex;
                            justify-content: space-between;
                            background: white;
                            padding: 20px;
                            border-radius: var(--radius-md);
                            box-shadow: var(--shadow-sm);
                        }
                        .booking-step {
                            display: flex;
                            align-items: center;
                            gap: 12px;
                            color: var(--text-muted);
                        }
                        .booking-step.active { color: var(--primary); }
                        .booking-step.completed { color: var(--success); }
                        .booking-step .step-number {
                            width: 32px;
                            height: 32px;
                            border-radius: 50%;
                            background: var(--bg-light);
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            font-weight: 600;
                        }
                        .booking-step.active .step-number { background: var(--primary); color: white; }
                        .booking-step.completed .step-number { background: var(--success); color: white; }
                    </style>
                    
                    <?php 
                    $steps = [
                        1 => 'Сонголт',
                        2 => 'Мэдээлэл',
                        3 => 'Нэмэлт',
                        4 => 'Төлбөр',
                        5 => 'Баталгаа'
                    ];
                    foreach ($steps as $num => $label):
                        $class = '';
                        if ($num < $step) $class = 'completed';
                        elseif ($num == $step) $class = 'active';
                    ?>
                        <div class="booking-step <?php echo $class; ?>">
                            <div class="step-number">
                                <?php if ($num < $step): ?>
                                    <i class="fas fa-check"></i>
                                <?php else: ?>
                                    <?php echo $num; ?>
                                <?php endif; ?>
                            </div>
                            <span><?php echo $label; ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($error): ?>
                    <div class="alert alert-danger mb-4">
                        <i class="fas fa-exclamation-circle"></i> <?php echo sanitize($error); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Step Content -->
                <div class="card" style="padding: 32px;">
                    <?php if ($step == 1): ?>
                        <!-- Step 1: Tour Options -->
                        <h2>1. Аяллын сонголт</h2>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="step" value="1">
                            <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                            
                            <div class="form-group">
                                <label class="form-label required">Аяллын огноо</label>
                                <input type="date" name="tour_date" class="form-control" required
                                       min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>"
                                       value="<?php echo $booking['tour_date'] ?? $_GET['date'] ?? ''; ?>">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Том хүн</label>
                                    <select name="adults" class="form-control" required>
                                        <?php for ($i = 1; $i <= min(10, $tour['capacity']); $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo ($booking['adults'] ?? $_GET['adults'] ?? 1) == $i ? 'selected' : ''; ?>>
                                                <?php echo $i; ?> хүн
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="form-label">Хүүхэд (4-12 нас)</label>
                                    <select name="children" class="form-control">
                                        <?php for ($i = 0; $i <= 5; $i++): ?>
                                            <option value="<?php echo $i; ?>" <?php echo ($booking['children'] ?? $_GET['children'] ?? 0) == $i ? 'selected' : ''; ?>>
                                                <?php echo $i; ?> хүүхэд
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <div class="form-hint">Хүүхэд 50% хөнгөлөлттэй</div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary btn-lg">
                                Үргэлжлүүлэх <i class="fas fa-arrow-right"></i>
                            </button>
                        </form>
                        
                    <?php elseif ($step == 2): ?>
                        <!-- Step 2: Guest Details -->
                        <h2>2. Зочны мэдээлэл</h2>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="step" value="2">
                            <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                            
                            <div class="form-group">
                                <label class="form-label required">Холбоо барих нэр</label>
                                <input type="text" name="guest_name" class="form-control" required
                                       value="<?php echo sanitize($booking['guest_name'] ?? ($_SESSION['user_name'] ?? '')); ?>"
                                       placeholder="Таны бүтэн нэр">
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label class="form-label required">Имэйл</label>
                                    <input type="email" name="guest_email" class="form-control" required
                                           value="<?php echo sanitize($booking['guest_email'] ?? ($_SESSION['user_email'] ?? '')); ?>"
                                           placeholder="example@email.com">
                                </div>
                                <div class="form-group">
                                    <label class="form-label required">Утасны дугаар</label>
                                    <input type="tel" name="guest_phone" class="form-control" required
                                           value="<?php echo sanitize($booking['guest_phone'] ?? ''); ?>"
                                           placeholder="+976 XXXX-XXXX">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label class="form-label">Тусгай хүсэлт (заавал биш)</label>
                                <textarea name="special_requests" class="form-control" rows="3"
                                          placeholder="Хоолны онцлог, эрүүл мэндийн асуудал гэх мэт..."><?php echo sanitize($booking['special_requests'] ?? ''); ?></textarea>
                            </div>
                            
                            <div class="flex gap-3">
                                <a href="?tour=<?php echo $tourId; ?>&step=1" class="btn btn-outline">
                                    <i class="fas fa-arrow-left"></i> Буцах
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    Үргэлжлүүлэх <i class="fas fa-arrow-right"></i>
                                </button>
                            </div>
                        </form>
                        
                    <?php elseif ($step == 3): ?>
                        <!-- Step 3: Extras & Coupon -->
                        <h2>3. Хөнгөлөлт</h2>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="step" value="3">
                            <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                            
                            <div class="form-group">
                                <label class="form-label">Купон код</label>
                                <div class="flex gap-2">
                                    <input type="text" name="coupon_code" class="form-control" 
                                           value="<?php echo sanitize($booking['coupon_code'] ?? ''); ?>"
                                           placeholder="Купон код оруулах"
                                           style="text-transform: uppercase;">
                                    <button type="submit" class="btn btn-outline">Хэрэглэх</button>
                                </div>
                            </div>
                            
                            <?php if (!empty($booking['coupon_code'])): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle"></i>
                                    "<?php echo sanitize($booking['coupon_code']); ?>" купон амжилттай хэрэглэгдлээ!
                                    <br>Хөнгөлөлт: <strong>-<?php echo formatMoney($booking['discount']); ?></strong>
                                </div>
                            <?php endif; ?>
                            
                            <div class="flex gap-3 mt-4">
                                <a href="?tour=<?php echo $tourId; ?>&step=2" class="btn btn-outline">
                                    <i class="fas fa-arrow-left"></i> Буцах
                                </a>
                                <a href="?tour=<?php echo $tourId; ?>&step=4" class="btn btn-primary btn-lg">
                                    Үргэлжлүүлэх <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </form>
                        
                    <?php elseif ($step == 4): ?>
                        <!-- Step 4: Payment -->
                        <h2>4. Төлбөр</h2>
                        
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="step" value="4">
                            <input type="hidden" name="tour_id" value="<?php echo $tourId; ?>">
                            
                            <div class="form-group">
                                <label class="form-label required">Төлбөрийн хэлбэр</label>
                                
                                <label class="payment-option" style="display: flex; align-items: center; gap: 16px; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius); cursor: pointer; margin-bottom: 12px;">
                                    <input type="radio" name="payment_method" value="bank_transfer" checked>
                                    <div>
                                        <strong>Банкны шилжүүлэг</strong>
                                        <p class="text-muted" style="margin: 0; font-size: 0.875rem;">
                                            Хаан Банк: 5020XXXXXX (Da.am World ХХК)
                                        </p>
                                    </div>
                                </label>
                                
                                <label class="payment-option" style="display: flex; align-items: center; gap: 16px; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius); cursor: pointer; margin-bottom: 12px;">
                                    <input type="radio" name="payment_method" value="qpay">
                                    <div>
                                        <strong>QPay</strong>
                                        <p class="text-muted" style="margin: 0; font-size: 0.875rem;">
                                            Бүх банкны аппликейшнээр төлөх боломжтой
                                        </p>
                                    </div>
                                </label>
                                
                                <label class="payment-option" style="display: flex; align-items: center; gap: 16px; padding: 16px; border: 2px solid var(--border-color); border-radius: var(--radius); cursor: pointer;">
                                    <input type="radio" name="payment_method" value="card">
                                    <div>
                                        <strong>Карт (Stripe)</strong>
                                        <p class="text-muted" style="margin: 0; font-size: 0.875rem;">
                                            Visa, MasterCard
                                        </p>
                                    </div>
                                </label>
                            </div>
                            
                            <div class="form-check mb-4">
                                <input type="checkbox" name="agree_terms" id="agree_terms" required>
                                <label for="agree_terms">
                                    <a href="<?php echo SITE_URL; ?>/terms.php" target="_blank">Үйлчилгээний нөхцөл</a>-ийг зөвшөөрч байна
                                </label>
                            </div>
                            
                            <div class="flex gap-3">
                                <a href="?tour=<?php echo $tourId; ?>&step=3" class="btn btn-outline">
                                    <i class="fas fa-arrow-left"></i> Буцах
                                </a>
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-lock"></i> Захиалгыг баталгаажуулах
                                </button>
                            </div>
                        </form>
                        
                    <?php elseif ($step == 5): ?>
                        <!-- Step 5: Confirmation -->
                        <div class="text-center">
                            <div style="width: 80px; height: 80px; background: var(--success); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px;">
                                <i class="fas fa-check fa-2x" style="color: white;"></i>
                            </div>
                            
                            <h2>Захиалга амжилттай!</h2>
                            <p class="text-muted">Таны захиалга амжилттай бүртгэгдлээ.</p>
                            
                            <div style="background: var(--bg-light); padding: 24px; border-radius: var(--radius); margin: 24px 0;">
                                <p style="margin: 0;">Захиалгын код:</p>
                                <h2 style="color: var(--primary); margin: 8px 0;"><?php echo $_SESSION['booking_code'] ?? 'TRX000000'; ?></h2>
                                <p class="text-muted" style="margin: 0;">Энэ кодыг хадгалж авна уу</p>
                            </div>
                            
                            <p>Баталгаажуулалтын имэйл илгээгдсэн. Төлбөр хийсний дараа манай баг тантай холбогдох болно.</p>
                            
                            <div class="flex gap-3 justify-center mt-4">
                                <?php if (isLoggedIn()): ?>
                                    <a href="<?php echo SITE_URL; ?>/my-bookings.php" class="btn btn-primary">
                                        <i class="fas fa-list"></i> Миний захиалгууд
                                    </a>
                                <?php endif; ?>
                                <a href="<?php echo SITE_URL; ?>/tours.php" class="btn btn-outline">
                                    <i class="fas fa-arrow-left"></i> Аяллууд руу буцах
                                </a>
                            </div>
                        </div>
                        <?php unset($_SESSION['booking_code']); ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Order Summary Sidebar -->
            <?php if ($step < 5): ?>
            <div style="position: sticky; top: 90px;">
                <div class="card" style="padding: 24px;">
                    <h3 style="margin-bottom: 20px;">Захиалгын мэдээлэл</h3>
                    
                    <div class="flex gap-3 mb-4" style="padding-bottom: 16px; border-bottom: 1px solid var(--border-color);">
                        <img src="<?php echo $tour['featured_image'] ? UPLOADS_URL . '/tours/' . $tour['featured_image'] : 'https://via.placeholder.com/80'; ?>" 
                             alt="" style="width: 80px; height: 60px; border-radius: var(--radius); object-fit: cover;">
                        <div>
                            <strong><?php echo sanitize($tour['title']); ?></strong>
                            <p class="text-muted" style="margin: 0; font-size: 0.875rem;">
                                <?php echo $tour['duration_days']; ?> хоног
                            </p>
                        </div>
                    </div>
                    
                    <?php if (!empty($booking['tour_date'])): ?>
                        <div class="flex justify-between mb-2">
                            <span class="text-muted">Огноо:</span>
                            <strong><?php echo date('Y.m.d', strtotime($booking['tour_date'])); ?></strong>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($booking['adults'])): ?>
                        <div class="flex justify-between mb-2">
                            <span class="text-muted">Зочид:</span>
                            <strong>
                                <?php echo $booking['adults']; ?> том
                                <?php if ($booking['children']): ?>, <?php echo $booking['children']; ?> хүүхэд<?php endif; ?>
                            </strong>
                        </div>
                    <?php endif; ?>
                    
                    <hr style="margin: 16px 0;">
                    
                    <div class="flex justify-between mb-2">
                        <span class="text-muted">Нийлбэр:</span>
                        <span><?php echo formatMoney($subtotal); ?></span>
                    </div>
                    
                    <?php if ($discount > 0): ?>
                        <div class="flex justify-between mb-2 text-success">
                            <span>Хөнгөлөлт:</span>
                            <span>-<?php echo formatMoney($discount); ?></span>
                        </div>
                    <?php endif; ?>
                    
                    <div class="flex justify-between" style="font-size: 1.25rem; font-weight: 700; padding-top: 12px; border-top: 2px solid var(--text-dark);">
                        <span>Нийт:</span>
                        <span style="color: var(--primary);"><?php echo formatMoney($total); ?></span>
                    </div>
                </div>
                
                <div class="text-center mt-3">
                    <small class="text-muted">
                        <i class="fas fa-shield-alt"></i> Аюулгүй захиалга
                    </small>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


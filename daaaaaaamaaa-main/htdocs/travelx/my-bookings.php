<?php
/**
 * Da.am World - User Bookings Page
 */

require_once __DIR__ . '/includes/auth.php';
Auth::requireLogin();

$page_title = 'Миний захиалгууд';

$bookings = db()->fetchAll(
    "SELECT b.*, t.title as tour_title, t.slug as tour_slug, t.featured_image 
     FROM bookings b 
     LEFT JOIN tours t ON b.tour_id = t.id 
     WHERE b.user_id = ? OR b.guest_email = ?
     ORDER BY b.created_at DESC",
    [$_SESSION['user_id'], $_SESSION['user_email']]
);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="background: var(--bg-light); min-height: calc(100vh - 200px);">
    <div class="container">
        <div class="grid" style="grid-template-columns: 250px 1fr; gap: 30px;">
            <!-- Sidebar -->
            <div>
                <div class="card" style="padding: 24px; text-align: center;">
                    <img src="https://i.pravatar.cc/100?u=<?php echo $_SESSION['user_email']; ?>" 
                         alt="" style="width: 80px; height: 80px; border-radius: 50%; margin: 0 auto 16px;">
                    <h4 style="margin-bottom: 4px;"><?php echo sanitize($_SESSION['user_name']); ?></h4>
                    <p class="text-muted"><?php echo sanitize($_SESSION['user_email']); ?></p>
                </div>
                
                <nav class="card mt-3" style="padding: 0; overflow: hidden;">
                    <a href="profile.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; border-bottom: 1px solid var(--border-color);">
                        <i class="fas fa-user"></i> Профайл
                    </a>
                    <a href="my-bookings.php" class="flex items-center gap-3" 
                       style="padding: 14px 20px; border-bottom: 1px solid var(--border-color); background: rgba(255,165,0,0.1); color: var(--primary);">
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
                <h2 style="margin-bottom: 24px;">Миний захиалгууд</h2>
                
                <?php if (empty($bookings)): ?>
                    <div class="card text-center" style="padding: 60px;">
                        <i class="fas fa-ticket-alt fa-4x text-muted mb-4"></i>
                        <h3>Захиалга байхгүй</h3>
                        <p class="text-muted">Та одоогоор ямар нэгэн аялал захиалаагүй байна</p>
                        <a href="<?php echo SITE_URL; ?>/tours.php" class="btn btn-primary mt-3">
                            <i class="fas fa-search"></i> Аялал хайх
                        </a>
                    </div>
                <?php else: ?>
                    <?php foreach ($bookings as $booking): ?>
                        <div class="card mb-3" style="padding: 0; overflow: hidden;">
                            <div class="flex" style="flex-wrap: wrap;">
                                <div style="width: 200px; flex-shrink: 0;">
                                    <img src="<?php echo $booking['featured_image'] ? UPLOADS_URL . '/tours/' . $booking['featured_image'] : 'https://via.placeholder.com/200x150'; ?>" 
                                         alt="" style="width: 100%; height: 150px; object-fit: cover;">
                                </div>
                                <div style="flex: 1; padding: 20px;">
                                    <div class="flex justify-between items-start">
                                        <div>
                                            <span class="text-muted" style="font-size: 0.875rem;">
                                                Захиалгын код: <strong><?php echo $booking['booking_code']; ?></strong>
                                            </span>
                                            <h4 style="margin: 8px 0;">
                                                <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $booking['tour_slug']; ?>">
                                                    <?php echo sanitize($booking['tour_title']); ?>
                                                </a>
                                            </h4>
                                        </div>
                                        
                                        <?php
                                        $statusClass = [
                                            'pending' => 'warning',
                                            'confirmed' => 'success',
                                            'cancelled' => 'danger',
                                            'refunded' => 'info',
                                            'completed' => 'success'
                                        ][$booking['status']] ?? 'info';
                                        $statusText = [
                                            'pending' => 'Хүлээгдэж буй',
                                            'confirmed' => 'Баталгаажсан',
                                            'cancelled' => 'Цуцалсан',
                                            'refunded' => 'Буцаалт',
                                            'completed' => 'Дууссан'
                                        ][$booking['status']] ?? $booking['status'];
                                        ?>
                                        <span class="badge badge-<?php echo $statusClass; ?>"><?php echo $statusText; ?></span>
                                    </div>
                                    
                                    <div class="flex gap-4 mt-3" style="font-size: 0.875rem; color: var(--text-light);">
                                        <span><i class="far fa-calendar"></i> <?php echo date('Y.m.d', strtotime($booking['tour_date'])); ?></span>
                                        <span><i class="fas fa-users"></i> <?php echo $booking['guests_adult']; ?> том<?php echo $booking['guests_child'] ? ', ' . $booking['guests_child'] . ' хүүхэд' : ''; ?></span>
                                        <span><strong><?php echo formatMoney($booking['total_amount']); ?></strong></span>
                                    </div>
                                    
                                    <div class="flex gap-2 mt-3">
                                        <?php if ($booking['status'] === 'pending'): ?>
                                            <a href="#" class="btn btn-sm btn-outline">
                                                <i class="fas fa-times"></i> Цуцлах
                                            </a>
                                        <?php endif; ?>
                                        <a href="<?php echo SITE_URL; ?>/tour.php?slug=<?php echo $booking['tour_slug']; ?>" class="btn btn-sm btn-outline">
                                            Аялал үзэх
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


<?php
/**
 * Da.am World Admin - Tour Edit/Create
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$tour = $isEdit ? db()->fetchOne("SELECT * FROM tours WHERE id = ?", [$id]) : null;

if ($isEdit && !$tour) {
    $_SESSION['flash_message'] = 'Аялал олдсонгүй';
    $_SESSION['flash_type'] = 'danger';
    redirect('tours.php');
}

// Get tour dates if editing
$tourDates = [];
if ($isEdit) {
    $tourDates = db()->fetchAll("SELECT * FROM tour_dates WHERE tour_id = ? ORDER BY departure_date ASC", [$id]);
}

$page_title = $isEdit ? 'Аялал засах: ' . sanitize($tour['title']) : 'Шинэ аялал нэмэх';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_message'] = 'CSRF токен буруу байна';
        $_SESSION['flash_type'] = 'danger';
    } else {
        $title = trim($_POST['title']);
        $data = [
            'title' => $title,
            'title_en' => '',
            'slug' => $isEdit ? $tour['slug'] : slugify($title),
            'destination_id' => (int)$_POST['destination_id'] ?: null,
            'duration_days' => (int)$_POST['duration_days'],
            'price' => (int)$_POST['price'],
            'sale_price' => (int)($_POST['sale_price'] ?? 0) ?: null,
            'capacity' => (int)$_POST['capacity'],
            'min_guests' => (int)($_POST['min_guests'] ?? 1),
            'summary' => trim($_POST['summary']),
            'description' => $_POST['description'],
            'itinerary' => json_encode($_POST['itinerary'] ?? []),
            'included' => json_encode(array_filter(explode("\n", $_POST['included'] ?? ''))),
            'excluded' => json_encode(array_filter(explode("\n", $_POST['excluded'] ?? ''))),
            'difficulty_level' => 'easy',
            'category' => '',
            'cancellation_policy' => $_POST['cancellation_policy'],
            'seo_title' => $title,
            'seo_description' => trim($_POST['summary']),
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Handle image upload
        if (!empty($_FILES['featured_image']['name'])) {
            $oldImage = $isEdit ? ($tour['featured_image'] ?? null) : null;
            $newImage = uploadImage($_FILES['featured_image'], 'tours', $oldImage);
            if ($newImage) {
                $data['featured_image'] = $newImage;
            }
        }
        
        try {
            if ($isEdit) {
                db()->update('tours', $data, 'id = ?', [$id]);
                $tourId = $id;
                Auth::logAction($_SESSION['user_id'], 'update', 'tours', $id);
                $_SESSION['flash_message'] = 'Аялал амжилттай шинэчлэгдлээ';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $tourId = db()->insert('tours', $data);
                Auth::logAction($_SESSION['user_id'], 'create', 'tours', $tourId);
                $_SESSION['flash_message'] = 'Аялал амжилттай нэмэгдлээ';
            }
            
            // Handle tour dates
            if (!empty($_POST['tour_dates'])) {
                // Delete old dates that are not in the new list
                $existingDateIds = array_filter(array_column($_POST['tour_dates'], 'id'));
                if ($isEdit) {
                    if (!empty($existingDateIds)) {
                        $placeholders = implode(',', array_fill(0, count($existingDateIds), '?'));
                        $params = array_merge([$tourId], $existingDateIds);
                        db()->query("DELETE FROM tour_dates WHERE tour_id = ? AND id NOT IN ($placeholders)", $params);
                    } else {
                        db()->query("DELETE FROM tour_dates WHERE tour_id = ?", [$tourId]);
                    }
                }
                
                foreach ($_POST['tour_dates'] as $dateData) {
                    if (empty($dateData['date'])) continue;
                    
                    $dateInfo = [
                        'tour_id' => $tourId,
                        'departure_date' => $dateData['date'],
                        'capacity' => (int)($dateData['capacity'] ?? $data['capacity'] ?? 20),
                        'booked_count' => (int)($dateData['booked_count'] ?? 0),
                        'status' => 'available'
                    ];
                    
                    // Check if fully booked
                    if ($dateInfo['booked_count'] >= $dateInfo['capacity']) {
                        $dateInfo['status'] = 'full';
                    }
                    
                    if (!empty($dateData['id'])) {
                        // Update existing
                        db()->update('tour_dates', $dateInfo, 'id = ?', [$dateData['id']]);
                    } else {
                        // Insert new
                        db()->insert('tour_dates', $dateInfo);
                    }
                }
            }
            
            $_SESSION['flash_type'] = 'success';
            redirect('tours.php');
        } catch (Exception $e) {
            $_SESSION['flash_message'] = 'Алдаа гарлаа: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }
    }
}

$destinations = db()->fetchAll("SELECT id, name FROM destinations WHERE is_active = 1 ORDER BY name");

require_once __DIR__ . '/includes/header.php';
?>

<form method="POST" enctype="multipart/form-data" class="needs-validation">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="grid" style="grid-template-columns: 2fr 1fr;">
        <!-- Main Content -->
        <div>
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Үндсэн мэдээлэл</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label class="form-label required">Гарчиг</label>
                        <input type="text" name="title" class="form-control" required
                               value="<?php echo sanitize($tour['title'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Товч тайлбар</label>
                        <textarea name="summary" class="form-control" rows="3"><?php echo sanitize($tour['summary'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Дэлгэрэнгүй тайлбар</label>
                        <textarea name="description" class="form-control wysiwyg-editor" rows="10"><?php echo $tour['description'] ?? ''; ?></textarea>
                    </div>
                </div>
            </div>
            
            <!-- Itinerary -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Хөтөлбөр (Өдөр бүрийн)</h3>
                </div>
                <div class="form-card-body">
                    <div id="itinerary-container">
                        <?php 
                        $itinerary = json_decode($tour['itinerary'] ?? '[]', true) ?: [];
                        if (empty($itinerary)) $itinerary = [['day' => 1, 'title' => '', 'description' => '']];
                        foreach ($itinerary as $i => $day): 
                        ?>
                            <div class="itinerary-day mb-4" data-day="<?php echo $i; ?>">
                                <div class="flex items-center gap-3 mb-2">
                                    <strong>Өдөр <?php echo ($day['day'] ?? $i + 1); ?></strong>
                                    <button type="button" class="btn btn-sm btn-outline remove-day" style="margin-left: auto;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                                <input type="hidden" name="itinerary[<?php echo $i; ?>][day]" value="<?php echo ($day['day'] ?? $i + 1); ?>">
                                <input type="text" name="itinerary[<?php echo $i; ?>][title]" class="form-control mb-2" 
                                       placeholder="Гарчиг" value="<?php echo sanitize($day['title'] ?? ''); ?>">
                                <textarea name="itinerary[<?php echo $i; ?>][description]" class="form-control" 
                                          rows="2" placeholder="Тайлбар"><?php echo sanitize($day['description'] ?? ''); ?></textarea>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="btn btn-outline btn-sm" id="add-day">
                        <i class="fas fa-plus"></i> Өдөр нэмэх
                    </button>
                </div>
            </div>
            
            <!-- Included/Excluded -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Үнэд орсон / Ороогүй</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label">Үнэд орсон зүйлс</label>
                            <textarea name="included" class="form-control" rows="5" 
                                      placeholder="Мөр тус бүрт нэг зүйл бичнэ үү"><?php 
                                echo implode("\n", json_decode($tour['included'] ?? '[]', true) ?: []); 
                            ?></textarea>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Үнэд ороогүй зүйлс</label>
                            <textarea name="excluded" class="form-control" rows="5"
                                      placeholder="Мөр тус бүрт нэг зүйл бичнэ үү"><?php 
                                echo implode("\n", json_decode($tour['excluded'] ?? '[]', true) ?: []); 
                            ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Sidebar -->
        <div>
            <!-- Publish -->
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Нийтлэх</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_active" id="is_active" value="1" 
                               <?php echo ($tour['is_active'] ?? 1) ? 'checked' : ''; ?>>
                        <label for="is_active">Идэвхтэй</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1"
                               <?php echo ($tour['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="is_featured">Онцлох аялал</label>
                    </div>
                </div>
                <div class="form-card-footer">
                    <a href="tours.php" class="btn btn-outline">Цуцлах</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Хадгалах
                    </button>
                </div>
            </div>
            
            <!-- Image -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Зураг</h3>
                </div>
                <div class="form-card-body">
                    <label class="image-upload" for="featured_image_input">
                        <input type="file" name="featured_image" id="featured_image_input" accept="image/jpeg,image/png,image/gif,image/webp">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Зураг сонгох эсвэл <span>энд дарна уу</span></p>
                        <small style="color: var(--text-muted); margin-top: 8px; display: block;">JPG, PNG, GIF, WebP (10MB хүртэл)</small>
                    </label>
                    
                    <div class="image-preview mt-3">
                        <?php if (!empty($tour['featured_image'])): ?>
                            <div class="image-preview-item" style="width: 100%; height: auto; max-height: 200px;">
                                <img src="<?php echo UPLOADS_URL; ?>/tours/<?php echo $tour['featured_image']; ?>" alt="" style="width: 100%; height: auto; max-height: 200px; object-fit: contain;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            
            <!-- Details -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Дэлгэрэнгүй</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label class="form-label">Газар нутаг</label>
                        <select name="destination_id" class="form-control">
                            <option value="">-- Сонгох --</option>
                            <?php foreach ($destinations as $dest): ?>
                                <option value="<?php echo $dest['id']; ?>" 
                                    <?php echo ($tour['destination_id'] ?? '') == $dest['id'] ? 'selected' : ''; ?>>
                                    <?php echo sanitize($dest['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label required">Хоног</label>
                            <input type="number" name="duration_days" class="form-control" min="1" required
                                   value="<?php echo $tour['duration_days'] ?? 1; ?>">
                        </div>
                        <div class="form-group">
                            <label class="form-label">Багтаамж</label>
                            <input type="number" name="capacity" class="form-control" min="1"
                                   value="<?php echo $tour['capacity'] ?? 20; ?>">
                        </div>
                    </div>
                    
                </div>
            </div>
            
            <!-- Pricing -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Үнэ</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label class="form-label required">Үндсэн үнэ (₮)</label>
                        <input type="number" name="price" class="form-control" min="0" required
                               value="<?php echo $tour['price'] ?? ''; ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Хямдралтай үнэ (₮)</label>
                        <input type="number" name="sale_price" class="form-control" min="0"
                               value="<?php echo $tour['sale_price'] ?? ''; ?>">
                    </div>
                </div>
            </div>
            
            <!-- Cancellation -->
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Цуцлах бодлого</h3>
                </div>
                <div class="form-card-body">
                    <textarea name="cancellation_policy" class="form-control" rows="4"><?php echo sanitize($tour['cancellation_policy'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Tour Dates Section (Full Width) -->
    <div class="form-card mt-4">
        <div class="form-card-header">
            <h3><i class="fas fa-calendar-alt"></i> Аяллын огноонууд</h3>
        </div>
        <div class="form-card-body">
            <p class="text-muted mb-3">Аялал гарах огноог нэмнэ үү. Огноо өнгөрсөн эсвэл багтаамж дүүрсэн тохиолдолд хэрэглэгчдэд харагдахгүй.</p>
            
            <div id="tour-dates-container">
                <?php if (!empty($tourDates)): ?>
                    <?php foreach ($tourDates as $i => $dateRow): ?>
                    <div class="tour-date-row mb-3" style="background: var(--bg-light); padding: 16px; border-radius: var(--radius); position: relative;">
                        <button type="button" class="btn btn-sm btn-danger remove-date-btn" style="position: absolute; top: 8px; right: 8px; padding: 4px 8px;">
                            <i class="fas fa-times"></i>
                        </button>
                        <input type="hidden" name="tour_dates[<?php echo $i; ?>][id]" value="<?php echo $dateRow['id']; ?>">
                        <div class="grid" style="grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; align-items: end;">
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label">Гарах огноо</label>
                                <input type="date" name="tour_dates[<?php echo $i; ?>][date]" class="form-control" 
                                       value="<?php echo $dateRow['departure_date']; ?>" required>
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label">Багтаамж</label>
                                <input type="number" name="tour_dates[<?php echo $i; ?>][capacity]" class="form-control" 
                                       min="1" value="<?php echo $dateRow['capacity']; ?>">
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label">Захиалсан</label>
                                <input type="number" name="tour_dates[<?php echo $i; ?>][booked_count]" class="form-control" 
                                       min="0" value="<?php echo $dateRow['booked_count']; ?>">
                            </div>
                            <div>
                                <?php 
                                $isPast = strtotime($dateRow['departure_date']) < strtotime('today');
                                $isFull = $dateRow['booked_count'] >= $dateRow['capacity'];
                                $remaining = $dateRow['capacity'] - $dateRow['booked_count'];
                                ?>
                                <?php if ($isPast): ?>
                                    <span class="badge" style="background: var(--text-muted);">Өнгөрсөн</span>
                                <?php elseif ($isFull): ?>
                                    <span class="badge" style="background: var(--danger);">Дүүрсэн</span>
                                <?php else: ?>
                                    <span class="badge" style="background: var(--success);"><?php echo $remaining; ?> сул</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button type="button" class="btn btn-outline" id="add-tour-date">
                <i class="fas fa-plus"></i> Огноо нэмэх
            </button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Add itinerary day
    const container = document.getElementById('itinerary-container');
    const addBtn = document.getElementById('add-day');
    
    addBtn.addEventListener('click', function() {
        const days = container.querySelectorAll('.itinerary-day');
        const newIndex = days.length;
        const newDay = document.createElement('div');
        newDay.className = 'itinerary-day mb-4';
        newDay.innerHTML = `
            <div class="flex items-center gap-3 mb-2">
                <strong>Өдөр ${newIndex + 1}</strong>
                <button type="button" class="btn btn-sm btn-outline remove-day" style="margin-left: auto;">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <input type="hidden" name="itinerary[${newIndex}][day]" value="${newIndex + 1}">
            <input type="text" name="itinerary[${newIndex}][title]" class="form-control mb-2" placeholder="Гарчиг">
            <textarea name="itinerary[${newIndex}][description]" class="form-control" rows="2" placeholder="Тайлбар"></textarea>
        `;
        container.appendChild(newDay);
    });
    
    // Remove itinerary day
    container.addEventListener('click', function(e) {
        if (e.target.closest('.remove-day')) {
            const day = e.target.closest('.itinerary-day');
            if (container.querySelectorAll('.itinerary-day').length > 1) {
                day.remove();
            }
        }
    });
    
    // Tour dates functionality
    const datesContainer = document.getElementById('tour-dates-container');
    const addDateBtn = document.getElementById('add-tour-date');
    let dateIndex = datesContainer.querySelectorAll('.tour-date-row').length;
    
    addDateBtn.addEventListener('click', function() {
        const today = new Date().toISOString().split('T')[0];
        const defaultCapacity = document.querySelector('input[name="capacity"]')?.value || 20;
        
        const newRow = document.createElement('div');
        newRow.className = 'tour-date-row mb-3';
        newRow.style.cssText = 'background: var(--bg-light); padding: 16px; border-radius: var(--radius); position: relative;';
        newRow.innerHTML = `
            <button type="button" class="btn btn-sm btn-danger remove-date-btn" style="position: absolute; top: 8px; right: 8px; padding: 4px 8px;">
                <i class="fas fa-times"></i>
            </button>
            <input type="hidden" name="tour_dates[${dateIndex}][id]" value="">
            <div class="grid" style="grid-template-columns: 1fr 1fr 1fr 1fr; gap: 16px; align-items: end;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Гарах огноо</label>
                    <input type="date" name="tour_dates[${dateIndex}][date]" class="form-control" min="${today}" required>
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Багтаамж</label>
                    <input type="number" name="tour_dates[${dateIndex}][capacity]" class="form-control" min="1" value="${defaultCapacity}">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Захиалсан</label>
                    <input type="number" name="tour_dates[${dateIndex}][booked_count]" class="form-control" min="0" value="0">
                </div>
                <div>
                    <span class="badge" style="background: var(--success);">${defaultCapacity} сул</span>
                </div>
            </div>
        `;
        datesContainer.appendChild(newRow);
        dateIndex++;
    });
    
    // Remove tour date
    datesContainer.addEventListener('click', function(e) {
        if (e.target.closest('.remove-date-btn')) {
            e.target.closest('.tour-date-row').remove();
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


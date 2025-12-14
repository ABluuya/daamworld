<?php
/**
 * Da.am World Admin - Destination Edit/Create
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$destination = $isEdit ? db()->fetchOne("SELECT * FROM destinations WHERE id = ?", [$id]) : null;

if ($isEdit && !$destination) {
    $_SESSION['flash_message'] = 'Газар олдсонгүй';
    $_SESSION['flash_type'] = 'danger';
    redirect('destinations.php');
}

$page_title = $isEdit ? 'Газар засах: ' . sanitize($destination['name']) : 'Шинэ газар нэмэх';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
        $_SESSION['flash_message'] = 'CSRF токен буруу байна';
        $_SESSION['flash_type'] = 'danger';
    } else {
        $name = trim($_POST['name']);
        $data = [
            'name' => $name,
            'name_en' => '',
            'slug' => $isEdit ? $destination['slug'] : slugify($name),
            'region' => trim($_POST['region'] ?? ''),
            'summary' => trim($_POST['summary']),
            'description' => $_POST['description'],
            'seo_title' => $name,
            'seo_description' => trim($_POST['summary']),
            'seo_keywords' => '',
            'is_featured' => isset($_POST['is_featured']) ? 1 : 0,
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Handle image upload
        if (!empty($_FILES['featured_image']['name'])) {
            $oldImage = $isEdit ? ($destination['featured_image'] ?? null) : null;
            $newImage = uploadImage($_FILES['featured_image'], 'destinations', $oldImage);
            if ($newImage) {
                $data['featured_image'] = $newImage;
            }
        }
        
        try {
            if ($isEdit) {
                db()->update('destinations', $data, 'id = ?', [$id]);
                Auth::logAction($_SESSION['user_id'], 'update', 'destinations', $id);
                $_SESSION['flash_message'] = 'Газар амжилттай шинэчлэгдлээ';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $newId = db()->insert('destinations', $data);
                Auth::logAction($_SESSION['user_id'], 'create', 'destinations', $newId);
                $_SESSION['flash_message'] = 'Газар амжилттай нэмэгдлээ';
            }
            $_SESSION['flash_type'] = 'success';
            redirect('destinations.php');
        } catch (Exception $e) {
            $_SESSION['flash_message'] = 'Алдаа гарлаа: ' . $e->getMessage();
            $_SESSION['flash_type'] = 'danger';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<form method="POST" enctype="multipart/form-data" class="needs-validation">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="grid" style="grid-template-columns: 2fr 1fr;">
        <div>
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Үндсэн мэдээлэл</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label class="form-label required">Нэр</label>
                        <input type="text" name="name" class="form-control" required
                               value="<?php echo sanitize($destination['name'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Бүс нутаг</label>
                        <input type="text" name="region" class="form-control"
                               value="<?php echo sanitize($destination['region'] ?? ''); ?>"
                               placeholder="Жишээ: Хөвсгөл, Өмнөговь">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Товч тайлбар</label>
                        <textarea name="summary" class="form-control" rows="3"><?php echo sanitize($destination['summary'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Дэлгэрэнгүй</label>
                        <textarea name="description" class="form-control wysiwyg-editor" rows="10"><?php echo $destination['description'] ?? ''; ?></textarea>
                    </div>
                </div>
            </div>
            
        </div>
        
        <!-- Sidebar -->
        <div>
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Нийтлэх</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_active" id="is_active" value="1" 
                               <?php echo ($destination['is_active'] ?? 1) ? 'checked' : ''; ?>>
                        <label for="is_active">Идэвхтэй</label>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_featured" id="is_featured" value="1"
                               <?php echo ($destination['is_featured'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="is_featured">Онцлох газар</label>
                    </div>
                </div>
                <div class="form-card-footer">
                    <a href="destinations.php" class="btn btn-outline">Цуцлах</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Хадгалах
                    </button>
                </div>
            </div>
            
            <div class="form-card mt-4">
                <div class="form-card-header">
                    <h3>Зураг</h3>
                </div>
                <div class="form-card-body">
                    <label class="image-upload" for="dest_featured_image">
                        <input type="file" name="featured_image" id="dest_featured_image" accept="image/jpeg,image/png,image/gif,image/webp">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Зураг сонгох эсвэл <span>энд дарна уу</span></p>
                        <small style="color: var(--text-muted); margin-top: 8px; display: block;">JPG, PNG, GIF, WebP (10MB хүртэл)</small>
                    </label>
                    
                    <div class="image-preview mt-3">
                        <?php if (!empty($destination['featured_image'])): ?>
                            <div class="image-preview-item" style="width: 100%; height: auto; max-height: 200px;">
                                <img src="<?php echo UPLOADS_URL; ?>/destinations/<?php echo $destination['featured_image']; ?>" alt="" style="width: 100%; height: auto; max-height: 200px; object-fit: contain;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


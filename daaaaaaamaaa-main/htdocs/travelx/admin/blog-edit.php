<?php
/**
 * Da.am World Admin - Blog Post Edit/Create
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$id = (int)($_GET['id'] ?? 0);
$isEdit = $id > 0;

$post = $isEdit ? db()->fetchOne("SELECT * FROM blog_posts WHERE id = ?", [$id]) : null;

if ($isEdit && !$post) {
    $_SESSION['flash_message'] = 'Нийтлэл олдсонгүй';
    $_SESSION['flash_type'] = 'danger';
    redirect('blog.php');
}

$page_title = $isEdit ? 'Нийтлэл засах' : 'Шинэ нийтлэл';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $title = trim($_POST['title']);
    $data = [
        'title' => $title,
        'title_en' => '',
        'slug' => $isEdit ? $post['slug'] : slugify($title),
        'excerpt' => trim($_POST['excerpt']),
        'content' => $_POST['content'],
        'category' => trim($_POST['category'] ?? ''),
        'seo_title' => $title,
        'seo_description' => trim($_POST['excerpt']),
        'is_published' => isset($_POST['is_published']) ? 1 : 0,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    
    if ($data['is_published'] && (!$isEdit || !$post['published_at'])) {
        $data['published_at'] = date('Y-m-d H:i:s');
    }
    
    // Handle image upload
    if (!empty($_FILES['featured_image']['name'])) {
        $oldImage = $isEdit ? ($post['featured_image'] ?? null) : null;
        $newImage = uploadImage($_FILES['featured_image'], 'blog', $oldImage);
        if ($newImage) {
            $data['featured_image'] = $newImage;
        }
    }
    
    try {
        if ($isEdit) {
            db()->update('blog_posts', $data, 'id = ?', [$id]);
            Auth::logAction($_SESSION['user_id'], 'update', 'blog_posts', $id);
            $_SESSION['flash_message'] = 'Нийтлэл шинэчлэгдлээ';
        } else {
            $data['author_id'] = $_SESSION['user_id'];
            $data['created_at'] = date('Y-m-d H:i:s');
            $newId = db()->insert('blog_posts', $data);
            Auth::logAction($_SESSION['user_id'], 'create', 'blog_posts', $newId);
            $_SESSION['flash_message'] = 'Нийтлэл нэмэгдлээ';
        }
        $_SESSION['flash_type'] = 'success';
        redirect('blog.php');
    } catch (Exception $e) {
        $_SESSION['flash_message'] = 'Алдаа: ' . $e->getMessage();
        $_SESSION['flash_type'] = 'danger';
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<form method="POST" enctype="multipart/form-data">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="grid" style="grid-template-columns: 2fr 1fr;">
        <div>
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Нийтлэлийн мэдээлэл</h3>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label class="form-label required">Гарчиг</label>
                        <input type="text" name="title" class="form-control" required
                               value="<?php echo sanitize($post['title'] ?? ''); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Ангилал</label>
                        <input type="text" name="category" class="form-control"
                               value="<?php echo sanitize($post['category'] ?? ''); ?>"
                               placeholder="Жишээ: tips, destinations">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Товч тайлбар</label>
                        <textarea name="excerpt" class="form-control" rows="3"><?php echo sanitize($post['excerpt'] ?? ''); ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Агуулга</label>
                        <textarea name="content" class="form-control wysiwyg-editor" rows="15"><?php echo $post['content'] ?? ''; ?></textarea>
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
                        <input type="checkbox" name="is_published" id="is_published" value="1"
                               <?php echo ($post['is_published'] ?? 0) ? 'checked' : ''; ?>>
                        <label for="is_published">Нийтлэх</label>
                    </div>
                    
                    <?php if ($isEdit && $post['published_at']): ?>
                        <p class="text-muted" style="font-size: 0.875rem;">
                            <i class="far fa-calendar"></i>
                            Нийтлэгдсэн: <?php echo date('Y.m.d H:i', strtotime($post['published_at'])); ?>
                        </p>
                    <?php endif; ?>
                </div>
                <div class="form-card-footer">
                    <a href="blog.php" class="btn btn-outline">Цуцлах</a>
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
                    <label class="image-upload" for="blog_featured_image">
                        <input type="file" name="featured_image" id="blog_featured_image" accept="image/jpeg,image/png,image/gif,image/webp">
                        <i class="fas fa-cloud-upload-alt"></i>
                        <p>Зураг сонгох эсвэл <span>энд дарна уу</span></p>
                        <small style="color: var(--text-muted); margin-top: 8px; display: block;">JPG, PNG, GIF, WebP (10MB хүртэл)</small>
                    </label>
                    
                    <div class="image-preview mt-3">
                        <?php if (!empty($post['featured_image'])): ?>
                            <div class="image-preview-item" style="width: 100%; height: auto; max-height: 200px;">
                                <img src="<?php echo UPLOADS_URL; ?>/blog/<?php echo $post['featured_image']; ?>" alt="" style="width: 100%; height: auto; max-height: 200px; object-fit: contain;">
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


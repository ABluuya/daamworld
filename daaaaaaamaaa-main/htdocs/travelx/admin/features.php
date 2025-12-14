<?php
/**
 * Da.am World Admin - Why Choose Us Features Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Яагаад биднийг сонгох вэ?';

// Get current features from settings
$featuresJson = db()->fetchColumn("SELECT setting_value FROM site_settings WHERE setting_key = 'why_choose_us_features'");
$features = $featuresJson ? json_decode($featuresJson, true) : [];

// Default features if empty
if (empty($features)) {
    $features = [
        ['icon' => 'fas fa-shield-alt', 'title' => 'Найдвартай', 'description' => 'Бүх аяллууд баталгаажсан, даатгалтай'],
        ['icon' => 'fas fa-dollar-sign', 'title' => 'Хямд үнэ', 'description' => 'Шилдэг үнийн санал, хямдралууд'],
        ['icon' => 'fas fa-headset', 'title' => '24/7 Дэмжлэг', 'description' => 'Аялалын турш тусламж авах боломжтой'],
        ['icon' => 'fas fa-star', 'title' => 'Өндөр чанар', 'description' => 'Туршлагатай хөтөч, тав тухтай үйлчилгээ'],
    ];
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $newFeatures = [];
    
    if (!empty($_POST['features'])) {
        foreach ($_POST['features'] as $feature) {
            if (!empty($feature['title'])) {
                $newFeatures[] = [
                    'icon' => trim($feature['icon']),
                    'title' => trim($feature['title']),
                    'description' => trim($feature['description'])
                ];
            }
        }
    }
    
    $featuresJson = json_encode($newFeatures, JSON_UNESCAPED_UNICODE);
    
    // Check if setting exists
    $exists = db()->fetchColumn("SELECT id FROM site_settings WHERE setting_key = 'why_choose_us_features'");
    
    if ($exists) {
        db()->update('site_settings', 
            ['setting_value' => $featuresJson, 'updated_at' => date('Y-m-d H:i:s')], 
            'setting_key = ?', 
            ['why_choose_us_features']
        );
    } else {
        db()->insert('site_settings', [
            'setting_key' => 'why_choose_us_features',
            'setting_value' => $featuresJson,
            'setting_type' => 'json',
            'setting_group' => 'homepage',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    Auth::logAction($_SESSION['user_id'], 'update_features', 'site_settings', null);
    
    $_SESSION['flash_message'] = 'Амжилттай хадгалагдлаа';
    $_SESSION['flash_type'] = 'success';
    
    $features = $newFeatures;
}

// Popular icons for reference
$popularIcons = [
    'fas fa-shield-alt' => 'Бамбай',
    'fas fa-dollar-sign' => 'Доллар',
    'fas fa-headset' => 'Дэмжлэг',
    'fas fa-star' => 'Од',
    'fas fa-heart' => 'Зүрх',
    'fas fa-check-circle' => 'Чек',
    'fas fa-clock' => 'Цаг',
    'fas fa-map-marker-alt' => 'Байршил',
    'fas fa-plane' => 'Онгоц',
    'fas fa-users' => 'Хүмүүс',
    'fas fa-trophy' => 'Цом',
    'fas fa-thumbs-up' => 'Like',
    'fas fa-gem' => 'Алмаз',
    'fas fa-award' => 'Шагнал',
    'fas fa-globe' => 'Дэлхий',
    'fas fa-camera' => 'Камер',
];

require_once __DIR__ . '/includes/header.php';
?>

<style>
.feature-card {
    background: white;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    padding: 24px;
    margin-bottom: 20px;
    position: relative;
}

.feature-card-header {
    display: flex;
    align-items: center;
    gap: 16px;
    margin-bottom: 20px;
}

.feature-icon-preview {
    width: 60px;
    height: 60px;
    background: rgba(255, 165, 0, 0.1);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    color: var(--primary);
}

.feature-number {
    background: var(--primary);
    color: white;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 600;
}

.remove-feature {
    position: absolute;
    top: 16px;
    right: 16px;
    background: var(--danger);
    color: white;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: var(--transition);
}

.remove-feature:hover {
    transform: scale(1.1);
}

.icons-grid {
    display: grid;
    grid-template-columns: repeat(8, 1fr);
    gap: 8px;
    margin-top: 8px;
}

.icon-option {
    width: 40px;
    height: 40px;
    border: 2px solid var(--border-color);
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: var(--transition);
}

.icon-option:hover {
    border-color: var(--primary);
    background: rgba(255, 165, 0, 0.1);
}

.icon-option.selected {
    border-color: var(--primary);
    background: var(--primary);
    color: white;
}
</style>

<form method="POST" id="featuresForm">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="flex justify-between items-center mb-4">
        <p class="text-muted" style="margin: 0;">Нүүр хуудасны "Яагаад биднийг сонгох вэ?" хэсгийн мэдээллүүд</p>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Хадгалах
        </button>
    </div>
    
    <div id="features-container">
        <?php foreach ($features as $index => $feature): ?>
        <div class="feature-card" data-index="<?php echo $index; ?>">
            <button type="button" class="remove-feature" onclick="removeFeature(this)" title="Устгах">
                <i class="fas fa-times"></i>
            </button>
            
            <div class="feature-card-header">
                <span class="feature-number"><?php echo $index + 1; ?></span>
                <div class="feature-icon-preview">
                    <i class="<?php echo sanitize($feature['icon']); ?>"></i>
                </div>
                <div style="flex: 1;">
                    <strong style="font-size: 1.1rem;"><?php echo sanitize($feature['title']); ?></strong>
                </div>
            </div>
            
            <div class="grid" style="grid-template-columns: 1fr 2fr; gap: 20px;">
                <div>
                    <div class="form-group">
                        <label class="form-label">Icon (FontAwesome)</label>
                        <input type="text" name="features[<?php echo $index; ?>][icon]" class="form-control icon-input" 
                               value="<?php echo sanitize($feature['icon']); ?>" 
                               placeholder="fas fa-star"
                               onchange="updateIconPreview(this)">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Түгээмэл icons</label>
                        <div class="icons-grid">
                            <?php foreach ($popularIcons as $iconClass => $iconName): ?>
                            <div class="icon-option <?php echo $feature['icon'] === $iconClass ? 'selected' : ''; ?>" 
                                 onclick="selectIcon(this, '<?php echo $iconClass; ?>')" 
                                 title="<?php echo $iconName; ?>">
                                <i class="<?php echo $iconClass; ?>"></i>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div>
                    <div class="form-group">
                        <label class="form-label required">Гарчиг</label>
                        <input type="text" name="features[<?php echo $index; ?>][title]" class="form-control" 
                               value="<?php echo sanitize($feature['title']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Тайлбар</label>
                        <textarea name="features[<?php echo $index; ?>][description]" class="form-control" rows="2"><?php echo sanitize($feature['description']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <button type="button" class="btn btn-outline w-full" onclick="addFeature()" style="padding: 20px;">
        <i class="fas fa-plus"></i> Шинэ онцлог нэмэх
    </button>
</form>

<script>
let featureIndex = <?php echo count($features); ?>;

function addFeature() {
    const container = document.getElementById('features-container');
    const card = document.createElement('div');
    card.className = 'feature-card';
    card.dataset.index = featureIndex;
    
    card.innerHTML = `
        <button type="button" class="remove-feature" onclick="removeFeature(this)" title="Устгах">
            <i class="fas fa-times"></i>
        </button>
        
        <div class="feature-card-header">
            <span class="feature-number">${featureIndex + 1}</span>
            <div class="feature-icon-preview">
                <i class="fas fa-star"></i>
            </div>
            <div style="flex: 1;">
                <strong style="font-size: 1.1rem;">Шинэ онцлог</strong>
            </div>
        </div>
        
        <div class="grid" style="grid-template-columns: 1fr 2fr; gap: 20px;">
            <div>
                <div class="form-group">
                    <label class="form-label">Icon (FontAwesome)</label>
                    <input type="text" name="features[${featureIndex}][icon]" class="form-control icon-input" 
                           value="fas fa-star" placeholder="fas fa-star" onchange="updateIconPreview(this)">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Түгээмэл icons</label>
                    <div class="icons-grid">
                        <?php foreach ($popularIcons as $iconClass => $iconName): ?>
                        <div class="icon-option" onclick="selectIcon(this, '<?php echo $iconClass; ?>')" title="<?php echo $iconName; ?>">
                            <i class="<?php echo $iconClass; ?>"></i>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
            
            <div>
                <div class="form-group">
                    <label class="form-label required">Гарчиг</label>
                    <input type="text" name="features[${featureIndex}][title]" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Тайлбар</label>
                    <textarea name="features[${featureIndex}][description]" class="form-control" rows="2"></textarea>
                </div>
            </div>
        </div>
    `;
    
    container.appendChild(card);
    featureIndex++;
    updateNumbers();
}

function removeFeature(btn) {
    if (document.querySelectorAll('.feature-card').length <= 1) {
        alert('Хамгийн багадаа 1 онцлог байх ёстой!');
        return;
    }
    
    if (confirm('Энэ онцлогийг устгах уу?')) {
        btn.closest('.feature-card').remove();
        updateNumbers();
    }
}

function updateNumbers() {
    document.querySelectorAll('.feature-card').forEach((card, index) => {
        card.querySelector('.feature-number').textContent = index + 1;
    });
}

function selectIcon(element, iconClass) {
    const card = element.closest('.feature-card');
    
    // Remove selected from all icons in this card
    card.querySelectorAll('.icon-option').forEach(opt => opt.classList.remove('selected'));
    
    // Add selected to clicked icon
    element.classList.add('selected');
    
    // Update input value
    card.querySelector('.icon-input').value = iconClass;
    
    // Update preview
    card.querySelector('.feature-icon-preview i').className = iconClass;
}

function updateIconPreview(input) {
    const card = input.closest('.feature-card');
    card.querySelector('.feature-icon-preview i').className = input.value;
    
    // Update selected state
    card.querySelectorAll('.icon-option').forEach(opt => {
        if (opt.querySelector('i').className === input.value) {
            opt.classList.add('selected');
        } else {
            opt.classList.remove('selected');
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


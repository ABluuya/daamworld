<?php
/**
 * Da.am World Admin - About Page Content Management
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

$page_title = 'Бидний тухай хуудас';

// Get current content from settings
$aboutContent = [];
$contentJson = db()->fetchColumn("SELECT setting_value FROM site_settings WHERE setting_key = 'about_page_content'");
if ($contentJson) {
    $aboutContent = json_decode($contentJson, true);
}

// Default content
$defaults = [
    'hero_title' => 'Бидний тухай',
    'hero_subtitle' => 'Da.am World нь Монгол орноор аялах хамгийн шилдэг туршлагыг санал болгодог',
    'story_title' => 'Бидний түүх',
    'story_text' => "Da.am World нь 2015 онд байгуулагдсан бөгөөд Монгол орны үзэсгэлэнт байгаль, баялаг соёл түүхийг дэлхийн жуулчдад таниулах зорилготой.\n\nБид анх 5 хүний багаар эхэлж, өнөөдөр 50 гаруй мэргэжлийн хөтөч, жолооч, үйлчилгээний ажилтантай болсон.\n\nЖил бүр 5000 гаруй жуулчин манай үйлчилгээг ашиглаж, Монголын гайхамшигтай танилцдаг.",
    'stat1_number' => '5000+',
    'stat1_label' => 'Сэтгэл хангалуун үйлчлүүлэгч',
    'stat2_number' => '50+',
    'stat2_label' => 'Туршлагатай хөтөч',
    'stat3_number' => '100+',
    'stat3_label' => 'Аяллын маршрут',
    'mission_title' => 'Бидний эрхэм зорилго',
    'mission_text' => 'Монгол орны байгаль, соёлыг дэлхийд таниулж, экологийн хариуцлагатай аялал жуулчлалыг хөгжүүлэх.',
    'vision_title' => 'Бидний алсын хараа',
    'vision_text' => 'Монгол улсыг дэлхийн тэргүүлэх аялал жуулчлалын газар болгоход хувь нэмрээ оруулах.',
    'values' => [
        ['icon' => 'fas fa-heart', 'title' => 'Хайр сэтгэл', 'description' => 'Монгол орон, байгалийг хайрлан хамгаална'],
        ['icon' => 'fas fa-handshake', 'title' => 'Шударга байдал', 'description' => 'Ил тод, шударга үйлчилгээ үзүүлнэ'],
        ['icon' => 'fas fa-leaf', 'title' => 'Тогтвортой байдал', 'description' => 'Экологийн хариуцлагатай аялал'],
        ['icon' => 'fas fa-star', 'title' => 'Чанар', 'description' => 'Дээд зэрэглэлийн үйлчилгээ'],
    ],
    'team' => [
        ['name' => 'Батбаяр Д.', 'position' => 'Гүйцэтгэх захирал', 'image' => ''],
        ['name' => 'Сараа Б.', 'position' => 'Маркетингийн менежер', 'image' => ''],
    ],
    'show_team' => true,
    'show_values' => true,
    'show_cta' => true,
];

$aboutContent = array_merge($defaults, $aboutContent);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    $newContent = [
        'hero_title' => trim($_POST['hero_title'] ?? ''),
        'hero_subtitle' => trim($_POST['hero_subtitle'] ?? ''),
        'story_title' => trim($_POST['story_title'] ?? ''),
        'story_text' => trim($_POST['story_text'] ?? ''),
        'stat1_number' => trim($_POST['stat1_number'] ?? ''),
        'stat1_label' => trim($_POST['stat1_label'] ?? ''),
        'stat2_number' => trim($_POST['stat2_number'] ?? ''),
        'stat2_label' => trim($_POST['stat2_label'] ?? ''),
        'stat3_number' => trim($_POST['stat3_number'] ?? ''),
        'stat3_label' => trim($_POST['stat3_label'] ?? ''),
        'mission_title' => trim($_POST['mission_title'] ?? ''),
        'mission_text' => trim($_POST['mission_text'] ?? ''),
        'vision_title' => trim($_POST['vision_title'] ?? ''),
        'vision_text' => trim($_POST['vision_text'] ?? ''),
        'show_team' => isset($_POST['show_team']),
        'show_values' => isset($_POST['show_values']),
        'show_cta' => isset($_POST['show_cta']),
        'values' => [],
        'team' => [],
    ];
    
    // Process values
    if (!empty($_POST['values'])) {
        foreach ($_POST['values'] as $value) {
            if (!empty($value['title'])) {
                $newContent['values'][] = [
                    'icon' => trim($value['icon']),
                    'title' => trim($value['title']),
                    'description' => trim($value['description']),
                ];
            }
        }
    }
    
    // Process team
    if (!empty($_POST['team'])) {
        foreach ($_POST['team'] as $member) {
            if (!empty($member['name'])) {
                $newContent['team'][] = [
                    'name' => trim($member['name']),
                    'position' => trim($member['position']),
                    'image' => trim($member['image']),
                ];
            }
        }
    }
    
    $contentJson = json_encode($newContent, JSON_UNESCAPED_UNICODE);
    
    $exists = db()->fetchColumn("SELECT id FROM site_settings WHERE setting_key = 'about_page_content'");
    
    if ($exists) {
        db()->update('site_settings', 
            ['setting_value' => $contentJson, 'updated_at' => date('Y-m-d H:i:s')], 
            'setting_key = ?', 
            ['about_page_content']
        );
    } else {
        db()->insert('site_settings', [
            'setting_key' => 'about_page_content',
            'setting_value' => $contentJson,
            'setting_type' => 'json',
            'setting_group' => 'pages',
            'created_at' => date('Y-m-d H:i:s')
        ]);
    }
    
    Auth::logAction($_SESSION['user_id'], 'update_about_page', 'site_settings', null);
    
    $_SESSION['flash_message'] = 'Амжилттай хадгалагдлаа';
    $_SESSION['flash_type'] = 'success';
    
    $aboutContent = $newContent;
}

require_once __DIR__ . '/includes/header.php';
?>

<style>
.content-section {
    background: white;
    border-radius: var(--radius-md);
    box-shadow: var(--shadow-sm);
    margin-bottom: 24px;
    overflow: hidden;
}
.content-section-header {
    background: var(--bg-light);
    padding: 16px 24px;
    border-bottom: 1px solid var(--border-color);
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.content-section-header h3 {
    margin: 0;
    font-size: 1rem;
}
.content-section-body {
    padding: 24px;
}
.item-card {
    background: var(--bg-light);
    border-radius: var(--radius);
    padding: 20px;
    margin-bottom: 16px;
    position: relative;
}
.item-card .remove-btn {
    position: absolute;
    top: 10px;
    right: 10px;
    background: var(--danger);
    color: white;
    border: none;
    width: 28px;
    height: 28px;
    border-radius: 50%;
    cursor: pointer;
}
.icon-select-wrapper {
    display: flex;
    align-items: center;
    gap: 10px;
}
.icon-select-wrapper select {
    flex: 1;
}
.icon-preview {
    width: 40px;
    height: 40px;
    background: linear-gradient(135deg, var(--primary), #ff8c00);
    color: white;
    border-radius: var(--radius);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.2rem;
    flex-shrink: 0;
}
</style>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="flex justify-between items-center mb-4">
        <p class="text-muted" style="margin: 0;">"Бидний тухай" хуудасны бүх мэдээллийг энд засварлана</p>
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-save"></i> Хадгалах
        </button>
    </div>
    
    <!-- Hero Section -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-heading"></i> Hero хэсэг</h3>
        </div>
        <div class="content-section-body">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Гарчиг</label>
                    <input type="text" name="hero_title" class="form-control" 
                           value="<?php echo sanitize($aboutContent['hero_title']); ?>">
                </div>
                <div class="form-group">
                    <label class="form-label">Дэд гарчиг</label>
                    <input type="text" name="hero_subtitle" class="form-control" 
                           value="<?php echo sanitize($aboutContent['hero_subtitle']); ?>">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Story Section -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-book-open"></i> Бидний түүх</h3>
        </div>
        <div class="content-section-body">
            <div class="form-group">
                <label class="form-label">Гарчиг</label>
                <input type="text" name="story_title" class="form-control" 
                       value="<?php echo sanitize($aboutContent['story_title']); ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Текст (шинэ мөр = шинэ параграф)</label>
                <textarea name="story_text" class="form-control" rows="6"><?php echo sanitize($aboutContent['story_text']); ?></textarea>
            </div>
            
            <h4 style="margin: 24px 0 16px;">Статистик тоонууд</h4>
            <div class="grid" style="grid-template-columns: repeat(3, 1fr); gap: 20px;">
                <div class="item-card">
                    <div class="form-group">
                        <label class="form-label">Тоо #1</label>
                        <input type="text" name="stat1_number" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat1_number']); ?>" placeholder="5000+">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Тайлбар</label>
                        <input type="text" name="stat1_label" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat1_label']); ?>">
                    </div>
                </div>
                <div class="item-card">
                    <div class="form-group">
                        <label class="form-label">Тоо #2</label>
                        <input type="text" name="stat2_number" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat2_number']); ?>" placeholder="50+">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Тайлбар</label>
                        <input type="text" name="stat2_label" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat2_label']); ?>">
                    </div>
                </div>
                <div class="item-card">
                    <div class="form-group">
                        <label class="form-label">Тоо #3</label>
                        <input type="text" name="stat3_number" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat3_number']); ?>" placeholder="100+">
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Тайлбар</label>
                        <input type="text" name="stat3_label" class="form-control" 
                               value="<?php echo sanitize($aboutContent['stat3_label']); ?>">
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Mission & Vision -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-bullseye"></i> Зорилго & Алсын хараа</h3>
        </div>
        <div class="content-section-body">
            <div class="grid grid-2" style="gap: 24px;">
                <div>
                    <div class="form-group">
                        <label class="form-label">Зорилгын гарчиг</label>
                        <input type="text" name="mission_title" class="form-control" 
                               value="<?php echo sanitize($aboutContent['mission_title']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Зорилгын текст</label>
                        <textarea name="mission_text" class="form-control" rows="4"><?php echo sanitize($aboutContent['mission_text']); ?></textarea>
                    </div>
                </div>
                <div>
                    <div class="form-group">
                        <label class="form-label">Алсын харааны гарчиг</label>
                        <input type="text" name="vision_title" class="form-control" 
                               value="<?php echo sanitize($aboutContent['vision_title']); ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Алсын харааны текст</label>
                        <textarea name="vision_text" class="form-control" rows="4"><?php echo sanitize($aboutContent['vision_text']); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Values -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-gem"></i> Үнэт зүйлс</h3>
            <div class="form-check" style="margin: 0;">
                <input type="checkbox" name="show_values" id="show_values" value="1" 
                       <?php echo $aboutContent['show_values'] ? 'checked' : ''; ?>>
                <label for="show_values">Харуулах</label>
            </div>
        </div>
        <div class="content-section-body">
            <?php
            $availableIcons = [
                'fas fa-heart' => 'Зүрх',
                'fas fa-star' => 'Од',
                'fas fa-gem' => 'Эрдэнийн чулуу',
                'fas fa-handshake' => 'Гар барих',
                'fas fa-leaf' => 'Навч',
                'fas fa-shield-alt' => 'Бамбай',
                'fas fa-award' => 'Шагнал',
                'fas fa-check-circle' => 'Тэмдэглэгээ',
                'fas fa-globe' => 'Дэлхий',
                'fas fa-users' => 'Хүмүүс',
                'fas fa-lightbulb' => 'Гэрэл',
                'fas fa-rocket' => 'Пуужин',
                'fas fa-thumbs-up' => 'Тааллаа',
                'fas fa-crown' => 'Титэм',
                'fas fa-medal' => 'Медаль',
                'fas fa-balance-scale' => 'Жин',
                'fas fa-compass' => 'Луужин',
                'fas fa-mountain' => 'Уул',
                'fas fa-sun' => 'Нар',
                'fas fa-smile' => 'Инээмсэглэл',
            ];
            ?>
            <div id="values-container">
                <?php foreach ($aboutContent['values'] as $i => $value): ?>
                <div class="item-card">
                    <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                    <div class="grid" style="grid-template-columns: 200px 1fr 1fr; gap: 16px;">
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Icon</label>
                            <div class="icon-select-wrapper">
                                <select name="values[<?php echo $i; ?>][icon]" class="form-control icon-select" onchange="updateIconPreview(this)">
                                    <?php foreach ($availableIcons as $iconClass => $iconName): ?>
                                        <option value="<?php echo $iconClass; ?>" <?php echo $value['icon'] === $iconClass ? 'selected' : ''; ?>>
                                            <?php echo $iconName; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="icon-preview"><i class="<?php echo sanitize($value['icon']); ?>"></i></span>
                            </div>
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Гарчиг</label>
                            <input type="text" name="values[<?php echo $i; ?>][title]" class="form-control" 
                                   value="<?php echo sanitize($value['title']); ?>">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Тайлбар</label>
                            <input type="text" name="values[<?php echo $i; ?>][description]" class="form-control" 
                                   value="<?php echo sanitize($value['description']); ?>">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline" onclick="addValue()">
                <i class="fas fa-plus"></i> Үнэт зүйл нэмэх
            </button>
        </div>
    </div>
    
    <!-- Team -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-users"></i> Манай баг</h3>
            <div class="form-check" style="margin: 0;">
                <input type="checkbox" name="show_team" id="show_team" value="1" 
                       <?php echo $aboutContent['show_team'] ? 'checked' : ''; ?>>
                <label for="show_team">Харуулах</label>
            </div>
        </div>
        <div class="content-section-body">
            <div id="team-container">
                <?php foreach ($aboutContent['team'] as $i => $member): ?>
                <div class="item-card">
                    <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
                    <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Нэр</label>
                            <input type="text" name="team[<?php echo $i; ?>][name]" class="form-control" 
                                   value="<?php echo sanitize($member['name']); ?>">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Албан тушаал</label>
                            <input type="text" name="team[<?php echo $i; ?>][position]" class="form-control" 
                                   value="<?php echo sanitize($member['position']); ?>">
                        </div>
                        <div class="form-group" style="margin: 0;">
                            <label class="form-label">Зураг URL (хоосон = автомат)</label>
                            <input type="text" name="team[<?php echo $i; ?>][image]" class="form-control" 
                                   value="<?php echo sanitize($member['image']); ?>" placeholder="https://...">
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <button type="button" class="btn btn-outline" onclick="addTeamMember()">
                <i class="fas fa-plus"></i> Багийн гишүүн нэмэх
            </button>
        </div>
    </div>
    
    <!-- CTA -->
    <div class="content-section">
        <div class="content-section-header">
            <h3><i class="fas fa-bullhorn"></i> Дуудлага (CTA) хэсэг</h3>
            <div class="form-check" style="margin: 0;">
                <input type="checkbox" name="show_cta" id="show_cta" value="1" 
                       <?php echo $aboutContent['show_cta'] ? 'checked' : ''; ?>>
                <label for="show_cta">Харуулах</label>
            </div>
        </div>
    </div>
    
    <button type="submit" class="btn btn-primary btn-lg w-full">
        <i class="fas fa-save"></i> Бүх өөрчлөлтийг хадгалах
    </button>
</form>

<script>
let valueIndex = <?php echo count($aboutContent['values']); ?>;
let teamIndex = <?php echo count($aboutContent['team']); ?>;

const iconOptions = [
    { value: 'fas fa-heart', label: 'Зүрх' },
    { value: 'fas fa-star', label: 'Од' },
    { value: 'fas fa-gem', label: 'Эрдэнийн чулуу' },
    { value: 'fas fa-handshake', label: 'Гар барих' },
    { value: 'fas fa-leaf', label: 'Навч' },
    { value: 'fas fa-shield-alt', label: 'Бамбай' },
    { value: 'fas fa-award', label: 'Шагнал' },
    { value: 'fas fa-check-circle', label: 'Тэмдэглэгээ' },
    { value: 'fas fa-globe', label: 'Дэлхий' },
    { value: 'fas fa-users', label: 'Хүмүүс' },
    { value: 'fas fa-lightbulb', label: 'Гэрэл' },
    { value: 'fas fa-rocket', label: 'Пуужин' },
    { value: 'fas fa-thumbs-up', label: 'Тааллаа' },
    { value: 'fas fa-crown', label: 'Титэм' },
    { value: 'fas fa-medal', label: 'Медаль' },
    { value: 'fas fa-balance-scale', label: 'Жин' },
    { value: 'fas fa-compass', label: 'Луужин' },
    { value: 'fas fa-mountain', label: 'Уул' },
    { value: 'fas fa-sun', label: 'Нар' },
    { value: 'fas fa-smile', label: 'Инээмсэглэл' },
];

function updateIconPreview(selectEl) {
    const iconClass = selectEl.value;
    const preview = selectEl.closest('.icon-select-wrapper').querySelector('.icon-preview i');
    if (preview) {
        preview.className = iconClass;
    }
}

function addValue() {
    const container = document.getElementById('values-container');
    let optionsHtml = iconOptions.map(icon => 
        `<option value="${icon.value}">${icon.label}</option>`
    ).join('');
    
    const html = `
        <div class="item-card">
            <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            <div class="grid" style="grid-template-columns: 200px 1fr 1fr; gap: 16px;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Icon</label>
                    <div class="icon-select-wrapper">
                        <select name="values[${valueIndex}][icon]" class="form-control icon-select" onchange="updateIconPreview(this)">
                            ${optionsHtml}
                        </select>
                        <span class="icon-preview"><i class="fas fa-heart"></i></span>
                    </div>
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Гарчиг</label>
                    <input type="text" name="values[${valueIndex}][title]" class="form-control">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Тайлбар</label>
                    <input type="text" name="values[${valueIndex}][description]" class="form-control">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    valueIndex++;
}

function addTeamMember() {
    const container = document.getElementById('team-container');
    const html = `
        <div class="item-card">
            <button type="button" class="remove-btn" onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>
            <div class="grid" style="grid-template-columns: 1fr 1fr 1fr; gap: 16px;">
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Нэр</label>
                    <input type="text" name="team[${teamIndex}][name]" class="form-control">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Албан тушаал</label>
                    <input type="text" name="team[${teamIndex}][position]" class="form-control">
                </div>
                <div class="form-group" style="margin: 0;">
                    <label class="form-label">Зураг URL</label>
                    <input type="text" name="team[${teamIndex}][image]" class="form-control" placeholder="https://...">
                </div>
            </div>
        </div>
    `;
    container.insertAdjacentHTML('beforeend', html);
    teamIndex++;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


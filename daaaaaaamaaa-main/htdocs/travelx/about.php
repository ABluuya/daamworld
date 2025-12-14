<?php
/**
 * Da.am World - About Page
 */

require_once __DIR__ . '/includes/database.php';

$page_title = 'Бидний тухай';
$page_description = 'Da.am World Mongolia - Монголын хамгийн сайн аяллын компани';

// Get about page content from database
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
        ['name' => 'Ганболд Т.', 'position' => 'Аяллын менежер', 'image' => ''],
        ['name' => 'Оюунчимэг Н.', 'position' => 'Захиалгын менежер', 'image' => ''],
    ],
    'show_team' => true,
    'show_values' => true,
    'show_cta' => true,
];

$aboutContent = array_merge($defaults, $aboutContent);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Hero -->
<section style="background: linear-gradient(135deg, var(--primary), #E69500); padding: 80px 0; color: white;">
    <div class="container text-center">
        <h1 style="color: white; font-size: 3rem;"><?php echo sanitize($aboutContent['hero_title']); ?></h1>
        <p style="opacity: 0.9; font-size: 1.25rem; max-width: 600px; margin: 0 auto;">
            <?php echo sanitize($aboutContent['hero_subtitle']); ?>
        </p>
    </div>
</section>

<!-- Story -->
<section class="section">
    <div class="container">
        <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 60px; align-items: center;">
            <div>
                <h2><?php echo sanitize($aboutContent['story_title']); ?></h2>
                <?php 
                $paragraphs = explode("\n\n", $aboutContent['story_text']);
                foreach ($paragraphs as $p): 
                    if (trim($p)):
                ?>
                    <p><?php echo nl2br(sanitize($p)); ?></p>
                <?php 
                    endif;
                endforeach; 
                ?>
                
                <div class="flex gap-4 mt-4">
                    <?php if (!empty($aboutContent['stat1_number'])): ?>
                    <div>
                        <h3 style="color: var(--primary); margin: 0;"><?php echo sanitize($aboutContent['stat1_number']); ?></h3>
                        <span class="text-muted"><?php echo sanitize($aboutContent['stat1_label']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($aboutContent['stat2_number'])): ?>
                    <div>
                        <h3 style="color: var(--primary); margin: 0;"><?php echo sanitize($aboutContent['stat2_number']); ?></h3>
                        <span class="text-muted"><?php echo sanitize($aboutContent['stat2_label']); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($aboutContent['stat3_number'])): ?>
                    <div>
                        <h3 style="color: var(--primary); margin: 0;"><?php echo sanitize($aboutContent['stat3_number']); ?></h3>
                        <span class="text-muted"><?php echo sanitize($aboutContent['stat3_label']); ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div>
                <img src="https://images.unsplash.com/photo-1596401057633-54a8fe8ef647?w=600" 
                     alt="Mongolia" 
                     style="border-radius: var(--radius-lg); box-shadow: var(--shadow-lg);">
            </div>
        </div>
    </div>
</section>

<!-- Mission & Vision -->
<section class="section" style="background: var(--bg-light);">
    <div class="container">
        <div class="grid grid-2" style="gap: 40px;">
            <div class="card" style="padding: 40px;">
                <div style="width: 60px; height: 60px; background: rgba(255,165,0,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                    <i class="fas fa-bullseye fa-2x" style="color: var(--primary);"></i>
                </div>
                <h3><?php echo sanitize($aboutContent['mission_title']); ?></h3>
                <p><?php echo nl2br(sanitize($aboutContent['mission_text'])); ?></p>
            </div>
            
            <div class="card" style="padding: 40px;">
                <div style="width: 60px; height: 60px; background: rgba(255,165,0,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin-bottom: 20px;">
                    <i class="fas fa-eye fa-2x" style="color: var(--primary);"></i>
                </div>
                <h3><?php echo sanitize($aboutContent['vision_title']); ?></h3>
                <p><?php echo nl2br(sanitize($aboutContent['vision_text'])); ?></p>
            </div>
        </div>
    </div>
</section>

<!-- Values -->
<?php if (!empty($aboutContent['show_values']) && !empty($aboutContent['values'])): ?>
<section class="section">
    <div class="container">
        <div class="section-header">
            <h2>Бидний үнэт зүйлс</h2>
            <p>Da.am World-ийн үйл ажиллагааг удирдан чиглүүлдэг үндсэн зарчмууд</p>
        </div>
        
        <div class="grid grid-<?php echo min(count($aboutContent['values']), 4); ?>">
            <?php foreach ($aboutContent['values'] as $value): ?>
            <div class="text-center">
                <div style="width: 80px; height: 80px; background: rgba(255,165,0,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px;">
                    <i class="<?php echo sanitize($value['icon']); ?> fa-2x" style="color: var(--primary);"></i>
                </div>
                <h4><?php echo sanitize($value['title']); ?></h4>
                <p class="text-muted"><?php echo sanitize($value['description']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Team -->
<?php if (!empty($aboutContent['show_team']) && !empty($aboutContent['team'])): ?>
<section class="section" style="background: var(--bg-light);">
    <div class="container">
        <div class="section-header">
            <h2>Манай баг</h2>
            <p>Туршлагатай, мэргэжлийн багийн гишүүд</p>
        </div>
        
        <div class="grid grid-<?php echo min(count($aboutContent['team']), 4); ?>">
            <?php foreach ($aboutContent['team'] as $i => $member): ?>
            <div class="card text-center" style="padding: 30px;">
                <?php 
                $imgSrc = !empty($member['image']) 
                    ? $member['image'] 
                    : 'https://i.pravatar.cc/150?img=' . (($i % 20) + 1);
                ?>
                <img src="<?php echo sanitize($imgSrc); ?>" alt="<?php echo sanitize($member['name']); ?>" 
                     style="width: 100px; height: 100px; border-radius: 50%; margin: 0 auto 16px; object-fit: cover;">
                <h4 style="margin-bottom: 4px;"><?php echo sanitize($member['name']); ?></h4>
                <p class="text-muted" style="margin-bottom: 12px;"><?php echo sanitize($member['position']); ?></p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- CTA -->
<?php if (!empty($aboutContent['show_cta'])): ?>
<section class="section" style="background: linear-gradient(135deg, var(--text-dark), #1a1a2e); color: white;">
    <div class="container text-center">
        <h2 style="color: white;">Бидэнтэй хамтран ажиллах уу?</h2>
        <p style="color: rgba(255,255,255,0.8); max-width: 600px; margin: 0 auto 30px;">
            Та аялалын компани, зочид буудал, тээврийн компани эсвэл хөтөч бол 
            бидэнтэй хамтран ажиллах боломжтой.
        </p>
        <a href="<?php echo SITE_URL; ?>/contact.php" class="btn btn-primary btn-lg">
            <i class="fas fa-envelope"></i> Холбогдох
        </a>
    </div>
</section>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

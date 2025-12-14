<?php
/**
 * Da.am World Admin - Site Settings
 */

require_once __DIR__ . '/../includes/auth.php';
Auth::requireAdmin();

if ($_SESSION['user_role'] !== ROLE_ADMIN) {
    redirect(SITE_URL . '/admin/');
}

$page_title = 'Тохиргоо';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    foreach ($_POST['settings'] as $key => $value) {
        $existing = db()->fetchOne("SELECT id FROM site_settings WHERE setting_key = ?", [$key]);
        
        if ($existing) {
            db()->update('site_settings', ['setting_value' => $value], 'setting_key = ?', [$key]);
        } else {
            db()->insert('site_settings', [
                'setting_key' => $key,
                'setting_value' => $value,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
    
    Auth::logAction($_SESSION['user_id'], 'update_settings', 'site_settings', null);
    
    $_SESSION['flash_message'] = 'Тохиргоо амжилттай хадгалагдлаа';
    $_SESSION['flash_type'] = 'success';
    redirect('settings.php');
}

// Get current settings
$settingsRaw = db()->fetchAll("SELECT * FROM site_settings");
$settings = [];
foreach ($settingsRaw as $s) {
    $settings[$s['setting_key']] = $s['setting_value'];
}

require_once __DIR__ . '/includes/header.php';
?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
    
    <div class="grid" style="grid-template-columns: 1fr 1fr; gap: 24px;">
        <!-- General Settings -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Ерөнхий тохиргоо</h3>
            </div>
            <div class="form-card-body">
                <div class="form-group">
                    <label class="form-label">Сайтын нэр</label>
                    <input type="text" name="settings[site_name]" class="form-control"
                           value="<?php echo sanitize($settings['site_name'] ?? 'Da.am World Mongolia'); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Уриа үг</label>
                    <input type="text" name="settings[site_tagline]" class="form-control"
                           value="<?php echo sanitize($settings['site_tagline'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Үндсэн өнгө</label>
                    <input type="color" name="settings[primary_color]" class="form-control" style="width: 100px; height: 40px;"
                           value="<?php echo $settings['primary_color'] ?? '#FFA500'; ?>">
                </div>
            </div>
        </div>
        
        <!-- Contact Settings -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Холбоо барих</h3>
            </div>
            <div class="form-card-body">
                <div class="form-group">
                    <label class="form-label">Имэйл</label>
                    <input type="email" name="settings[contact_email]" class="form-control"
                           value="<?php echo sanitize($settings['contact_email'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Утас</label>
                    <input type="text" name="settings[contact_phone]" class="form-control"
                           value="<?php echo sanitize($settings['contact_phone'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Хаяг</label>
                    <textarea name="settings[contact_address]" class="form-control" rows="2"><?php echo sanitize($settings['contact_address'] ?? ''); ?></textarea>
                </div>
            </div>
        </div>
        
        <!-- Social Links -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Сошиал хаягууд</h3>
            </div>
            <div class="form-card-body">
                <div class="form-group">
                    <label class="form-label"><i class="fab fa-facebook"></i> Facebook</label>
                    <input type="url" name="settings[facebook_url]" class="form-control"
                           value="<?php echo sanitize($settings['facebook_url'] ?? ''); ?>"
                           placeholder="https://facebook.com/...">
                </div>
                
                <div class="form-group">
                    <label class="form-label"><i class="fab fa-instagram"></i> Instagram</label>
                    <input type="url" name="settings[instagram_url]" class="form-control"
                           value="<?php echo sanitize($settings['instagram_url'] ?? ''); ?>"
                           placeholder="https://instagram.com/...">
                </div>
                
                <div class="form-group">
                    <label class="form-label"><i class="fab fa-twitter"></i> Twitter</label>
                    <input type="url" name="settings[twitter_url]" class="form-control"
                           value="<?php echo sanitize($settings['twitter_url'] ?? ''); ?>"
                           placeholder="https://twitter.com/...">
                </div>
            </div>
        </div>
        
        <!-- Integrations -->
        <div class="form-card">
            <div class="form-card-header">
                <h3>Интеграци</h3>
            </div>
            <div class="form-card-body">
                <div class="form-group">
                    <label class="form-label">Google Analytics ID</label>
                    <input type="text" name="settings[google_analytics_id]" class="form-control"
                           value="<?php echo sanitize($settings['google_analytics_id'] ?? ''); ?>"
                           placeholder="G-XXXXXXXXXX">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Google Maps API Key</label>
                    <input type="text" name="settings[google_maps_api_key]" class="form-control"
                           value="<?php echo sanitize($settings['google_maps_api_key'] ?? ''); ?>">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Stripe Public Key</label>
                    <input type="text" name="settings[stripe_public_key]" class="form-control"
                           value="<?php echo sanitize($settings['stripe_public_key'] ?? ''); ?>"
                           placeholder="pk_live_...">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Stripe Secret Key</label>
                    <input type="password" name="settings[stripe_secret_key]" class="form-control"
                           value="<?php echo sanitize($settings['stripe_secret_key'] ?? ''); ?>"
                           placeholder="sk_live_...">
                </div>
            </div>
        </div>
    </div>
    
    <div class="form-card mt-4">
        <div class="form-card-footer">
            <button type="submit" class="btn btn-primary">
                <i class="fas fa-save"></i> Хадгалах
            </button>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


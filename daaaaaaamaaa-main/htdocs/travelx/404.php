<?php
/**
 * da.amworld - 404 Not Found Page
 */

require_once __DIR__ . '/includes/config.php';

$page_title = 'Хуудас олдсонгүй';

http_response_code(404);

require_once __DIR__ . '/includes/header.php';
?>

<section class="section" style="min-height: calc(100vh - 300px); display: flex; align-items: center;">
    <div class="container text-center">
        <div style="max-width: 500px; margin: 0 auto;">
            <h1 style="font-size: 8rem; color: var(--primary); margin: 0; line-height: 1;">404</h1>
            <h2>Хуудас олдсонгүй</h2>
            <p class="text-muted mb-4">
                Уучлаарай, таны хайсан хуудас олдсонгүй. 
                Хаяг буруу байж магадгүй эсвэл хуудас устгагдсан байж болно.
            </p>
            
            <div class="flex gap-3 justify-center">
                <a href="<?php echo SITE_URL; ?>" class="btn btn-primary">
                    <i class="fas fa-home"></i> Нүүр хуудас
                </a>
                <a href="<?php echo SITE_URL; ?>/tours.php" class="btn btn-outline">
                    <i class="fas fa-route"></i> Аяллууд
                </a>
            </div>
            
            <div class="mt-5">
                <p class="text-muted">Тусламж хэрэгтэй бол:</p>
                <a href="<?php echo SITE_URL; ?>/contact.php">Бидэнтэй холбогдох</a>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/includes/footer.php'; ?>


    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <!-- Brand -->
                <div class="footer-brand">
                    <a href="<?php echo SITE_URL; ?>" class="logo">
                        <span>Da.am </span>World
                    </a>
                    <p>Монголын хамгийн сайн аяллуудыг санал болгож, таны дараагийн адал явдлыг бүтээхэд туслана.</p>
                    <div class="footer-social">
                        <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                        <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                        <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <!-- Quick Links -->
                <div class="footer-column">
                    <h4>Түргэн холбоос</h4>
                    <ul>
                        <li><a href="<?php echo SITE_URL; ?>/destinations.php">Газар нутаг</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/tours.php">Аяллууд</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/blog.php">Блог</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/about.php">Бидний тухай</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php">Холбоо барих</a></li>
                    </ul>
                </div>
                
                <!-- Contact -->
                <div class="footer-column">
                    <h4>Холбоо барих</h4>
                    <ul>
                        <li><i class="fas fa-map-marker-alt"></i> Улаанбаатар, Сүхбаатар дүүрэг</li>
                        <li><i class="fas fa-phone"></i> +976 7700-0000</li>
                        <li><i class="fas fa-envelope"></i> info@da.amworld.travel</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Da.am World Mongolia. Бүх эрх хуулиар хамгаалагдсан.</p>
            </div>
        </div>
    </footer>
    
    <!-- Scripts -->
    <script src="<?php echo ASSETS_URL; ?>/js/main.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php foreach ($extra_js as $js): ?>
            <script src="<?php echo $js; ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>


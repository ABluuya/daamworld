-- Da.am World Database Schema
-- MySQL Database for Travel Portal

CREATE DATABASE IF NOT EXISTS travelx_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelx_db;

-- =====================================================
-- USERS TABLE
-- =====================================================
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    avatar VARCHAR(255),
    role ENUM('admin', 'editor', 'user') DEFAULT 'user',
    is_active TINYINT(1) DEFAULT 1,
    email_verified_at DATETIME,
    last_login DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB;

-- =====================================================
-- DESTINATIONS TABLE
-- =====================================================
CREATE TABLE destinations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    name_en VARCHAR(200),
    slug VARCHAR(200) NOT NULL UNIQUE,
    region VARCHAR(100),
    summary TEXT,
    description LONGTEXT,
    featured_image VARCHAR(255),
    gallery JSON,
    latitude DECIMAL(10, 8),
    longitude DECIMAL(11, 8),
    seo_title VARCHAR(200),
    seo_description TEXT,
    seo_keywords VARCHAR(255),
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_slug (slug),
    INDEX idx_region (region),
    INDEX idx_featured (is_featured),
    FULLTEXT idx_search (name, name_en, summary, description)
) ENGINE=InnoDB;

-- =====================================================
-- TOURS TABLE
-- =====================================================
CREATE TABLE tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(200) NOT NULL,
    title_en VARCHAR(200),
    slug VARCHAR(200) NOT NULL UNIQUE,
    destination_id INT,
    duration_days INT NOT NULL DEFAULT 1,
    price INT NOT NULL COMMENT 'Price in MNT',
    sale_price INT,
    currency VARCHAR(3) DEFAULT 'MNT',
    capacity INT DEFAULT 20,
    min_guests INT DEFAULT 1,
    summary TEXT,
    description LONGTEXT,
    itinerary JSON COMMENT 'Day by day itinerary',
    included JSON COMMENT 'What is included',
    excluded JSON COMMENT 'What is not included',
    featured_image VARCHAR(255),
    gallery JSON,
    schedule JSON COMMENT 'Available dates',
    cancellation_policy TEXT,
    difficulty_level ENUM('easy', 'moderate', 'hard') DEFAULT 'easy',
    category VARCHAR(50),
    tags JSON,
    seo_title VARCHAR(200),
    seo_description TEXT,
    is_featured TINYINT(1) DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    view_count INT DEFAULT 0,
    rating_avg DECIMAL(2,1) DEFAULT 0,
    review_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (destination_id) REFERENCES destinations(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_destination (destination_id),
    INDEX idx_price (price),
    INDEX idx_featured (is_featured),
    FULLTEXT idx_search (title, title_en, summary, description)
) ENGINE=InnoDB;

-- =====================================================
-- BOOKINGS TABLE
-- =====================================================
CREATE TABLE bookings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    booking_code VARCHAR(20) NOT NULL UNIQUE,
    user_id INT,
    tour_id INT NOT NULL,
    tour_date DATE NOT NULL,
    guests_adult INT DEFAULT 1,
    guests_child INT DEFAULT 0,
    guest_name VARCHAR(100) NOT NULL,
    guest_email VARCHAR(255) NOT NULL,
    guest_phone VARCHAR(20),
    special_requests TEXT,
    subtotal INT NOT NULL,
    discount_amount INT DEFAULT 0,
    coupon_id INT,
    total_amount INT NOT NULL,
    currency VARCHAR(3) DEFAULT 'MNT',
    status ENUM('pending', 'confirmed', 'cancelled', 'refunded', 'completed') DEFAULT 'pending',
    payment_status ENUM('unpaid', 'paid', 'refunded') DEFAULT 'unpaid',
    payment_method VARCHAR(50),
    payment_reference VARCHAR(100),
    confirmed_at DATETIME,
    cancelled_at DATETIME,
    cancellation_reason TEXT,
    notes TEXT COMMENT 'Admin notes',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE,
    INDEX idx_code (booking_code),
    INDEX idx_user (user_id),
    INDEX idx_tour (tour_id),
    INDEX idx_status (status),
    INDEX idx_date (tour_date)
) ENGINE=InnoDB;

-- =====================================================
-- BLOG POSTS TABLE
-- =====================================================
CREATE TABLE blog_posts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    title_en VARCHAR(255),
    slug VARCHAR(255) NOT NULL UNIQUE,
    excerpt TEXT,
    content LONGTEXT,
    featured_image VARCHAR(255),
    author_id INT,
    category VARCHAR(100),
    tags JSON,
    seo_title VARCHAR(200),
    seo_description TEXT,
    is_published TINYINT(1) DEFAULT 0,
    published_at DATETIME,
    view_count INT DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_slug (slug),
    INDEX idx_published (is_published, published_at),
    FULLTEXT idx_search (title, title_en, excerpt, content)
) ENGINE=InnoDB;

-- =====================================================
-- REVIEWS TABLE
-- =====================================================
CREATE TABLE reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tour_id INT NOT NULL,
    user_id INT,
    booking_id INT,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255),
    rating TINYINT NOT NULL CHECK (rating >= 1 AND rating <= 5),
    title VARCHAR(200),
    content TEXT,
    is_approved TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE SET NULL,
    INDEX idx_tour (tour_id),
    INDEX idx_approved (is_approved)
) ENGINE=InnoDB;

-- =====================================================
-- COUPONS TABLE
-- =====================================================
CREATE TABLE coupons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(255),
    discount_type ENUM('percentage', 'fixed') NOT NULL,
    discount_amount INT NOT NULL,
    min_order_amount INT DEFAULT 0,
    max_discount_amount INT,
    valid_from DATETIME,
    valid_to DATETIME,
    usage_limit INT,
    usage_count INT DEFAULT 0,
    is_active TINYINT(1) DEFAULT 1,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_code (code),
    INDEX idx_valid (valid_from, valid_to, is_active)
) ENGINE=InnoDB;

-- =====================================================
-- SAVED TOURS (Wishlist)
-- =====================================================
CREATE TABLE saved_tours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    tour_id INT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (tour_id) REFERENCES tours(id) ON DELETE CASCADE,
    UNIQUE KEY unique_save (user_id, tour_id)
) ENGINE=InnoDB;

-- =====================================================
-- CONTACT MESSAGES
-- =====================================================
CREATE TABLE contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(20),
    subject VARCHAR(200),
    message TEXT NOT NULL,
    is_read TINYINT(1) DEFAULT 0,
    replied_at DATETIME,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_read (is_read)
) ENGINE=InnoDB;

-- =====================================================
-- SITE SETTINGS
-- =====================================================
CREATE TABLE site_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    setting_key VARCHAR(100) NOT NULL UNIQUE,
    setting_value TEXT,
    setting_type VARCHAR(20) DEFAULT 'text',
    setting_group VARCHAR(50) DEFAULT 'general',
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_key (setting_key),
    INDEX idx_group (setting_group)
) ENGINE=InnoDB;

-- =====================================================
-- AUDIT LOGS
-- =====================================================
CREATE TABLE audit_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    action VARCHAR(100) NOT NULL,
    model VARCHAR(50),
    model_id INT,
    details JSON,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_model (model, model_id),
    INDEX idx_created (created_at)
) ENGINE=InnoDB;

-- =====================================================
-- NEWSLETTER SUBSCRIBERS
-- =====================================================
CREATE TABLE newsletter_subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    is_active TINYINT(1) DEFAULT 1,
    subscribed_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    unsubscribed_at DATETIME,
    INDEX idx_email (email)
) ENGINE=InnoDB;

-- =====================================================
-- INSERT DEFAULT DATA
-- =====================================================

-- Default Admin User (password: admin123)
INSERT INTO users (name, email, password_hash, role, is_active, email_verified_at) VALUES
('Admin', 'admin@travelx.mn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1, NOW()),
('Editor', 'editor@travelx.mn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'editor', 1, NOW());

-- Default Site Settings
INSERT INTO site_settings (setting_key, setting_value, setting_type, setting_group) VALUES
('site_name', 'TravelX Mongolia', 'text', 'general'),
('site_tagline', 'Монголын хамгийн сайн аяллууд', 'text', 'general'),
('contact_email', 'info@travelx.mn', 'email', 'contact'),
('contact_phone', '+976 7700-0000', 'text', 'contact'),
('contact_address', 'Улаанбаатар хот, Сүхбаатар дүүрэг', 'textarea', 'contact'),
('facebook_url', 'https://facebook.com/travelx', 'url', 'social'),
('instagram_url', 'https://instagram.com/travelx', 'url', 'social'),
('twitter_url', '', 'url', 'social'),
('primary_color', '#FFA500', 'color', 'design'),
('google_analytics_id', '', 'text', 'analytics'),
('google_maps_api_key', '', 'text', 'integrations');

-- Sample Destinations
INSERT INTO destinations (name, name_en, slug, region, summary, description, is_featured, is_active) VALUES
('Хөвсгөл нуур', 'Khuvsgul Lake', 'khuvsgul-lake', 'Хөвсгөл', 'Монголын хамгийн том цэнгэг устай нуур', 'Хөвсгөл нуур нь Монгол улсын хойд хэсэгт, Хөвсгөл аймагт байрладаг. Энэ нь Азийн хамгийн том цэнгэг устай нуур бөгөөд дэлхийн цэнгэг усны нөөцийн 0.4%-ийг эзэлдэг.', 1, 1),
('Говь хайрхан', 'Gobi Desert', 'gobi-desert', 'Өмнөговь', 'Монголын алдарт говийн бүс нутаг', 'Говь нь дэлхийн хамгийн том, алдартай цөлүүдийн нэг юм. Энд тэмээн нуруу, элсэн манхан, баялаг амьтны аймаг оршдог.', 1, 1),
('Тэрэлж', 'Terelj National Park', 'terelj', 'Төв', 'Улаанбаатараас ойрхон байгалийн үзэсгэлэнт газар', 'Тэрэлжийн байгалийн цогцолборт газар нь нийслэлээс 80 км зайд оршдог бөгөөд уулархаг байгаль, сонирхолтой чулуун хадны тогтоц, морь унах, аялал жуулчлалын үйлчилгээгээрээ алдартай.', 1, 1),
('Орхоны хөндий', 'Orkhon Valley', 'orkhon-valley', 'Өвөрхангай', 'ЮНЕСКО-гийн дэлхийн өвийн газар', 'Орхоны хөндий нь Монголын эртний түүх соёлын төв байсан бөгөөд одоо ЮНЕСКО-гийн дэлхийн өвийн газраар бүртгэгдсэн.', 1, 1),
('Хустайн нуруу', 'Hustai National Park', 'hustai', 'Төв', 'Тахь адууны нутаг', 'Хустайн Нуруу нь устаж үгүй болсон Монгол тахь адууг дахин нутагшуулсан газар юм.', 0, 1);

-- Sample Tours
INSERT INTO tours (title, title_en, slug, destination_id, duration_days, price, sale_price, capacity, summary, description, difficulty_level, category, is_featured, is_active) VALUES
('Хөвсгөл нуурын 5 хоногийн аялал', 'Khuvsgul Lake 5-Day Tour', 'khuvsgul-5-day-tour', 1, 5, 850000, 750000, 12, 'Хөвсгөл нуурын эргээр морь унах, загасчлах, байгаль судлах аялал', 'Энэхүү аялалаар та Хөвсгөл нуурын үзэсгэлэнт байгальтай танилцаж, нүүдэлчин ард түмний соёлыг мэдрэх боломжтой. Морь унах, загасчлах, уулын аялал хийх зэрэг олон үйл ажиллагаа хүлээж байна.', 'moderate', 'adventure', 1, 1),
('Говийн 7 хоногийн адал явдал', 'Gobi 7-Day Adventure', 'gobi-7-day-adventure', 2, 7, 1200000, NULL, 10, 'Говийн цөлийн гайхамшигт газруудаар аялах', 'Говийн аялалаар та Хонгорын элс, Ёлын ам, Баянзаг зэрэг алдартай газруудыг үзнэ. Тэмээ унах, од харах, нүүдэлчдийн амьдралтай танилцах боломжтой.', 'moderate', 'adventure', 1, 1),
('Тэрэлжийн 2 хоногийн аялал', 'Terelj 2-Day Trip', 'terelj-2-day-trip', 3, 2, 280000, NULL, 20, 'Улаанбаатараас ойрхон богино аялал', 'Тэрэлжийн аялал нь цаг хугацаа хязгаарлагдмал хүмүүст тохиромжтой. Морь унах, гэрт хонох, байгалийн үзэсгэлэнг сонирхох боломжтой.', 'easy', 'nature', 1, 1),
('Орхоны хөндийн соёлын аялал', 'Orkhon Valley Cultural Tour', 'orkhon-valley-cultural-tour', 4, 4, 650000, 580000, 15, 'Монголын эртний түүхтэй танилцах', 'ЮНЕСКО-гийн дэлхийн өвийн газраар зорчиж, Монголын эзэнт гүрний түүхтэй танилцах аялал.', 'easy', 'cultural', 1, 1),
('Хустай-Тахь үзэх аялал', 'Hustai Takhi Watching Tour', 'hustai-day-trip', 5, 1, 150000, NULL, 25, 'Зэрлэг тахь адуу үзэх өдрийн аялал', 'Улаанбаатараас 2 цагийн зайд оршдог Хустайн нуруунд зэрлэг тахь адуу, бусад зэрлэг амьтдыг ажиглах боломжтой.', 'easy', 'wildlife', 0, 1);

-- Sample Blog Posts
INSERT INTO blog_posts (title, title_en, slug, excerpt, content, author_id, category, is_published, published_at) VALUES
('Монголд аялахад бэлтгэх арга', 'How to Prepare for Mongolia Trip', 'mongolia-travel-preparation', 'Монголд анх удаа аялах гэж буй хүмүүст зориулсан зөвлөмж', 'Монголд аялахад бэлтгэхдээ юу анхаарах вэ? Энэ нийтлэлд бид танд хэрэгтэй бүх зөвлөмжийг өгөх болно...', 1, 'tips', 1, NOW()),
('Говийн шилдэг 5 газар', 'Top 5 Places in Gobi Desert', 'top-5-gobi-places', 'Говийн хамгийн үзэсгэлэнт газрууд', 'Говь цөл нь олон гайхамшигтай газруудыг багтаадаг. Эндээс та заавал очих ёстой 5 газрыг танилцуулъя...', 1, 'destinations', 1, NOW()),
('Хөвсгөл нуурын түүх', 'History of Khuvsgul Lake', 'khuvsgul-lake-history', 'Далай ээжийн тухай сонирхолтой баримтууд', 'Хөвсгөл нуур нь Монголчуудын сүнслэг байгаль орчин. Энэ нуурын түүх, домог үлгэрийг танд хүргэе...', 1, 'history', 1, NOW());

-- Sample Coupons
INSERT INTO coupons (code, description, discount_type, discount_amount, min_order_amount, valid_from, valid_to, usage_limit, is_active) VALUES
('WELCOME10', 'Шинэ хэрэглэгчдэд 10% хөнгөлөлт', 'percentage', 10, 200000, NOW(), DATE_ADD(NOW(), INTERVAL 3 MONTH), 100, 1),
('SUMMER2024', 'Зуны аялалд 50,000₮ хөнгөлөлт', 'fixed', 50000, 500000, NOW(), DATE_ADD(NOW(), INTERVAL 6 MONTH), 50, 1);


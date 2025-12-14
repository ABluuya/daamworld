#  Mongolia - Аяллын Портал

TravelX нь Монгол орны аяллын үйлчилгээг санал болгох, захиалга авах, удирдах бүрэн хэмжээний веб систем юм.

## 🚀 Онцлогууд

### Нийтийн хуудас (Public Site)
- **Нүүр хуудас**: Hero section, хайлтын форм, онцлох газрууд, аяллууд
- **Газар нутаг**: Бүс нутгаар шүүх, хайх боломжтой
- **Аяллууд**: Категори, үнэ, хугацаагаар шүүх, эрэмбэлэх
- **Аяллын дэлгэрэнгүй**: Галерей, хөтөлбөр, үнэлгээ, захиалга
- **Захиалга**: Multi-step booking flow (сонголт → мэдээлэл → хөнгөлөлт → төлбөр → баталгаа)
- **Блог**: Нийтлэлүүд, ангилал, хайлт
- **Холбоо барих**: Мессеж илгээх форм

### Админ Панел
- **Dashboard**: Өнөөдрийн захиалга, орлого, статистик
- **Газар нутаг CRUD**: Нэмэх, засах, устгах, шүүх
- **Аяллууд CRUD**: Нэмэх, засах, устгах, үнэ тохируулах, хөтөлбөр
- **Захиалгууд**: Төлөв өөрчлөх, хайх, CSV экспорт
- **Хэрэглэгчид**: Жагсаалт, роль, идэвхжүүлэх/хаах
- **Тохиргоо**: Сайтын тохиргоо, сошиал хаяг, интеграци
- **Audit Logs**: Бүх үйлдлийн бүртгэл

### Аюулгүй байдал
- CSRF токен бүх формд
- Password hashing (bcrypt)
- Роль-суурилсан нэвтрэлт (Admin, Editor, User)
- XSS хамгаалалт (htmlspecialchars)
- SQL Injection хамгаалалт (PDO prepared statements)

## 📋 Шаардлага

- PHP 7.4+ (8.0+ recommended)
- MySQL 5.7+ / MariaDB 10.3+
- Apache with mod_rewrite
- XAMPP, WAMP, эсвэл LAMP

## ⚡ Суулгах

### 1. Файлуудыг хуулах
```bash
# XAMPP ашиглаж байгаа бол:
C:\xampp\htdocs\travelx\
```

### 2. Өгөгдлийн сан үүсгэх

phpMyAdmin эсвэл MySQL command line ашиглан:

```sql
-- database/schema.sql файлыг импортлох
source C:/xampp/htdocs/travelx/database/schema.sql
```

Эсвэл phpMyAdmin-д SQL tab руу орж `database/schema.sql` файлын агуулгыг paste хийх.

### 3. Тохиргоо

`includes/config.php` файлд өгөгдлийн сангийн мэдээллийг тохируулах:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'travelx_db');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 4. Apache тохиргоо (заавал биш)

`.htaccess` файл үүсгэх (SEO-friendly URLs-д):

```apache
RewriteEngine On
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^tour/([^/]+)$ tour.php?slug=$1 [L,QSA]
RewriteRule ^destination/([^/]+)$ destination.php?slug=$1 [L,QSA]
```

### 5. Эхлүүлэх

Browser дээр нээх:
- **Сайт**: http://localhost/travelx/
- **Админ**: http://localhost/travelx/admin/

## 🔐 Анхдагч Нэвтрэлт

| Роль | Имэйл | Нууц үг |
|------|-------|---------|
| Admin | admin@travelx.mn | password |
| Editor | editor@travelx.mn | password |

⚠️ **Анхааруулга**: Нууц үгийг нэн даруй солино уу!

## 📁 Төслийн бүтэц

```
travelx/
├── admin/                 # Админ панел
│   ├── includes/         # Admin header, footer
│   ├── index.php         # Dashboard
│   ├── tours.php         # Tours list
│   ├── tour-edit.php     # Tour create/edit
│   ├── destinations.php  # Destinations list
│   ├── destination-edit.php
│   ├── bookings.php      # Bookings list
│   ├── users.php         # Users list
│   ├── settings.php      # Site settings
│   └── login.php         # Admin login
├── api/                   # API endpoints
│   ├── newsletter.php
│   └── review.php
├── assets/               # Static files
│   ├── css/
│   │   ├── style.css    # Main styles
│   │   └── admin.css    # Admin styles
│   ├── js/
│   │   ├── main.js      # Main JavaScript
│   │   └── admin.js     # Admin JavaScript
│   └── images/
├── database/
│   └── schema.sql       # Database schema + seed data
├── includes/            # Core PHP files
│   ├── config.php       # Configuration
│   ├── database.php     # Database class
│   ├── auth.php         # Authentication
│   ├── header.php       # Site header
│   └── footer.php       # Site footer
├── uploads/             # User uploads
│   ├── destinations/
│   ├── tours/
│   └── blog/
├── index.php            # Homepage
├── tours.php            # Tours listing
├── tour.php             # Tour detail
├── destinations.php     # Destinations listing
├── destination.php      # Destination detail
├── booking.php          # Booking flow
├── blog.php             # Blog listing
├── contact.php          # Contact page
├── login.php            # User login
├── register.php         # User registration
├── logout.php           # Logout
├── 404.php              # 404 page
└── README.md            # This file
```

## 🎨 Дизайн

### Өнгө
- **Primary**: `#FFA500` (Orange)
- **Secondary**: `#FFFFFF` (White)
- **Text Dark**: `#222222`
- **Text Light**: `#666666`

### Фонт
- **Heading**: Poppins
- **Body**: Inter

## 🛠 Хөгжүүлэлт

### Шинэ хуудас нэмэх

1. `includes/header.php`, `includes/footer.php` ашиглах
2. `includes/database.php` ашиглан DB-тэй холбогдох

```php
<?php
require_once __DIR__ . '/includes/database.php';

$page_title = 'Хуудасны нэр';

// Өгөгдөл татах
$data = db()->fetchAll("SELECT * FROM table WHERE condition = ?", [$param]);

require_once __DIR__ . '/includes/header.php';
?>

<!-- Агуулга энд -->

<?php require_once __DIR__ . '/includes/footer.php'; ?>
```

### API endpoint нэмэх

`api/` фолдерт шинэ PHP файл үүсгэх:

```php
<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../includes/database.php';

// Handle request
echo json_encode(['success' => true, 'data' => $data]);
```

## 📧 Имэйл тохиргоо (заавал биш)

`includes/config.php` файлд:

```php
// SendGrid / SMTP тохиргоо
define('MAIL_HOST', 'smtp.sendgrid.net');
define('MAIL_PORT', 587);
define('MAIL_USER', 'apikey');
define('MAIL_PASS', 'your-sendgrid-api-key');
```

## 🔄 Шинэчлэлт

### v1.0.0
- Анхны хувилбар
- Нийтийн хуудсууд
- Админ панел
- Захиалгын систем
- Хэрэглэгчийн нэвтрэлт

## 📝 Todo / Ирээдүйн боломжууд

- [ ] Stripe интеграци
- [ ] QPay интеграци  
- [ ] i18n (Монгол / English)
- [ ] Email notifications
- [ ] Map clustering
- [ ] CSV import/export
- [ ] REST API
- [ ] Mobile app

## 🤝 Хувь нэмэр

Pull request-үүдийг хүлээн авч байна.

## 📄 Лиценз

MIT License

---

**DA.am world Mongolia** - Монголын хамгийн сайн аяллууд


<?php
require_once __DIR__ . '/config.php';

$adminPassword = 'Admin.2026!';

$tables = [
    "CREATE TABLE IF NOT EXISTS `admin_users` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `username` VARCHAR(100) NOT NULL UNIQUE,
        `password_hash` VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `site_content` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `page` VARCHAR(100) NOT NULL,
        `section` VARCHAR(100) NOT NULL,
        `field_key` VARCHAR(100) NOT NULL,
        `lang` ENUM('tr','en','both') DEFAULT 'tr',
        `value` LONGTEXT,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_content` (`page`, `section`, `field_key`, `lang`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `site_images` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `page` VARCHAR(100) NOT NULL,
        `section` VARCHAR(100) NOT NULL,
        `image_key` VARCHAR(100) NOT NULL,
        `file_path` VARCHAR(500),
        `alt_text` VARCHAR(255),
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_image` (`page`, `section`, `image_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `speakers` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(200) NOT NULL,
        `role_tr` VARCHAR(200),
        `role_en` VARCHAR(200),
        `affiliation_tr` VARCHAR(300),
        `affiliation_en` VARCHAR(300),
        `talk_title` TEXT,
        `badge_type` ENUM('keynote','invited','panelist') DEFAULT 'keynote',
        `initials` VARCHAR(5),
        `photo_path` VARCHAR(500),
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `news_items` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `title_tr` VARCHAR(400) NOT NULL,
        `title_en` VARCHAR(400),
        `body_tr` LONGTEXT,
        `body_en` LONGTEXT,
        `image_path` VARCHAR(500),
        `category_tr` VARCHAR(100) DEFAULT 'Duyuru',
        `category_en` VARCHAR(100) DEFAULT 'Announcement',
        `news_date` DATE,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `important_dates` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `date_tr` VARCHAR(100),
        `date_en` VARCHAR(100),
        `title_tr` VARCHAR(300),
        `title_en` VARCHAR(300),
        `desc_tr` TEXT,
        `desc_en` TEXT,
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `partners` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `name` VARCHAR(200) NOT NULL,
        `logo_path` VARCHAR(500),
        `website_url` VARCHAR(500),
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

$errors = [];
$success = [];

try {
    $pdo = db();

    foreach ($tables as $sql) {
        $pdo->exec($sql);
        $success[] = 'Tablo oluşturuldu';
    }

    $stmt = $pdo->prepare("SELECT id FROM admin_users WHERE username = 'admin'");
    $stmt->execute();
    if (!$stmt->fetch()) {
        $hash = password_hash($adminPassword, PASSWORD_BCRYPT, ['cost' => 12]);
        $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES ('admin', ?)")->execute([$hash]);
        $success[] = "Admin kullanıcısı oluşturuldu → kullanıcı: <strong>admin</strong> / şifre: <strong>{$adminPassword}</strong>";
    } else {
        $success[] = 'Admin kullanıcısı zaten mevcut';
    }

    $seedContent = [
        ['index','hero','title','tr','Sinemanın Çok Disiplinli Buluşması'],
        ['index','hero','title','en','The Multidisciplinary Meeting of Cinema'],
        ['index','hero','subtitle','tr','Film Araştırmaları Derneği tarafından düzenlenen, sinema tarihinden dijital teknolojilere, endüstriyel politikalardan kültürel dönüşümlere kadar sinemayı uluslararası bir bakış açısıyla tartışmaya açan akademik platform.'],
        ['index','hero','subtitle','en','An academic platform organized by the Film Studies Association, opening cinema to international debate — from film history to digital technologies, from industrial policies to cultural transformations.'],
        ['index','hero','eyebrow','tr','5. Sempozyum · 4-5 Kasım 2026'],
        ['index','hero','eyebrow','en','5th Symposium · November 4–5, 2026'],
        ['index','hero','date','tr','4-5 Kasım 2026'],
        ['index','hero','date','en','November 4–5, 2026'],
        ['index','hero','venue','tr','Sakarya Üniversitesi'],
        ['index','hero','venue','en','Sakarya University'],
        ['index','stats','stat1_number','both','5.'],
        ['index','stats','stat1_label','tr','Sempozyum'],
        ['index','stats','stat1_label','en','Symposium'],
        ['index','stats','stat2_number','both','2'],
        ['index','stats','stat2_label','tr','Gün Yoğun Program'],
        ['index','stats','stat2_label','en','Days Intensive Program'],
        ['index','stats','stat3_number','both','12+'],
        ['index','stats','stat3_label','tr','Ana Konu Alanı'],
        ['index','stats','stat3_label','en','Main Topic Areas'],
        ['index','stats','stat4_number','both','40+'],
        ['index','stats','stat4_label','tr','Akademisyen & Konuşmacı'],
        ['index','stats','stat4_label','en','Academics & Speakers'],
        ['global','footer','copyright','tr','© 2026 Uluslararası Film Araştırmaları Sempozyumu. Tüm hakları saklıdır.'],
        ['global','footer','copyright','en','© 2026 International Film Studies Symposium. All rights reserved.'],
        ['global','footer','org','both','Film Araştırmaları Derneği · Sakarya Üniversitesi'],
    ];

    $ins = $pdo->prepare("INSERT IGNORE INTO site_content (page, section, field_key, lang, value) VALUES (?,?,?,?,?)");
    foreach ($seedContent as $row) {
        $ins->execute($row);
    }
    $success[] = 'Temel içerik verisi yüklendi';

    $seedDates = [
        ['1 Haziran 2026','June 1, 2026','Bildiri Çağrısı','Call for Papers','Özet ve tam metin bildiri çağrısının açılışı. Başvuru sistemi aktif hale gelir.','Opening of the call for abstract and full-text papers. Application system becomes active.',1],
        ['15 Eylül 2026','September 15, 2026','Son Bildiri Gönderim','Paper Submission Deadline','Bildiri özetleri için son gönderim tarihi. Bu tarihten sonra başvuru kabul edilmez.','Deadline for abstract submissions. No applications accepted after this date.',2],
        ['1 Ekim 2026','October 1, 2026','Kabul Bildirimi','Acceptance Notification','Hakem değerlendirmesi sonuçlarının duyurulması ve kabul mektuplarının gönderimi.','Announcement of peer review results and dispatch of acceptance letters.',3],
        ['15 Ekim 2026','October 15, 2026','Tam Metin Son Gönderim','Full-Text Submission Deadline','Kabul edilen bildirilerin tam metinlerinin sisteme yüklenmesi için son tarih.','Deadline for uploading the full texts of accepted papers.',4],
        ['20 Ekim 2026','October 20, 2026','Son Kayıt Tarihi','Registration Deadline','Sertifikalı katılım için kayıt ücretlerinin yatırılması ve kayıt formunun doldurulması için son gün.','Last day for paying registration fees and completing the registration form for certified participation.',5],
        ['4-5 Kasım 2026','November 4–5, 2026','Sempozyum Günleri','Symposium Days','Sakarya Üniversitesi İletişim Fakültesi ev sahipliğinde gerçekleştirilecek oturumlar.','Sessions hosted by Sakarya University Faculty of Communication.',6],
    ];
    $insDate = $pdo->prepare("INSERT IGNORE INTO important_dates (date_tr,date_en,title_tr,title_en,desc_tr,desc_en,sort_order) VALUES (?,?,?,?,?,?,?)");
    foreach ($seedDates as $d) {
        $insDate->execute($d);
    }

    $seedSpeakers = [
        ['Prof. Dr. Ahmet Yılmaz','Keynote Konuşmacı','Keynote Speaker','Ankara Üniversitesi, İletişim Fakültesi','Ankara University, Faculty of Communication','"Türk Sinemasında Modernleşme Söylemleri: 1960–1990 Arası Dönüşüm"','keynote','AY',1,1],
        ['Dr. Maria Kowalski','Keynote Konuşmacı','Keynote Speaker','Varşova Üniversitesi, Film Araştırmaları','University of Warsaw, Film Studies','"Transnational Cinema: Identity Politics in Post-Communist European Film"','keynote','MK',2,1],
        ['Prof. Selin Erdoğan','Keynote Konuşmacı','Keynote Speaker','İstanbul Bilgi Üniversitesi','İstanbul Bilgi University','"Dijital Platform Çağında Bağımsız Türk Sineması: Fırsatlar ve Kısıtlar"','keynote','SE',3,1],
        ['Dr. James Abrams','Davetli Konuşmacı','Invited Speaker','NYU Tisch School, Cinema Studies','NYU Tisch School, Cinema Studies','"Sound and Nation: Music in Middle Eastern Cinema Traditions"','invited','JA',4,1],
    ];
    $insSp = $pdo->prepare("INSERT IGNORE INTO speakers (name,role_tr,role_en,affiliation_tr,affiliation_en,talk_title,badge_type,initials,sort_order,is_active) VALUES (?,?,?,?,?,?,?,?,?,?)");
    foreach ($seedSpeakers as $sp) {
        $insSp->execute($sp);
    }

    $success[] = 'Seed verileri yüklendi (tarihler, konuşmacılar)';

} catch (PDOException $e) {
    $errors[] = 'DB Hatası: ' . $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8">
<title>Kurulum — TFS Admin</title>
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; display: flex; align-items: center; justify-content: center; min-height: 100vh; padding: 2rem; }
  .card { background: #1e293b; border-radius: 16px; padding: 2.5rem; max-width: 640px; width: 100%; border: 1px solid #334155; }
  h1 { font-size: 1.5rem; margin-bottom: 1.5rem; color: #f8fafc; }
  .msg { padding: .75rem 1rem; border-radius: 8px; margin-bottom: .75rem; font-size: .9rem; }
  .msg.ok { background: #064e3b; color: #6ee7b7; border: 1px solid #065f46; }
  .msg.err { background: #7f1d1d; color: #fca5a5; border: 1px solid #991b1b; }
  .warn { background: #78350f; color: #fcd34d; border: 1px solid #92400e; padding: 1rem; border-radius: 8px; margin-top: 1.5rem; font-size: .875rem; line-height: 1.6; }
  a.btn { display: inline-block; margin-top: 1.5rem; padding: .75rem 1.5rem; background: #6366f1; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 600; }
</style>
</head>
<body>
<div class="card">
  <h1>🚀 TFS Admin — Kurulum</h1>
  <?php foreach ($success as $s): ?>
    <div class="msg ok">✓ <?= $s ?></div>
  <?php endforeach; ?>
  <?php foreach ($errors as $e): ?>
    <div class="msg err">✗ <?= h($e) ?></div>
  <?php endforeach; ?>
  <?php if (empty($errors)): ?>
    <div class="warn">
      ⚠️ <strong>Güvenlik:</strong> Bu scripti kullandıktan sonra sunucudan <code>admin/setup.php</code> dosyasını silin!
    </div>
    <a href="index.php" class="btn">Admin Paneline Git →</a>
  <?php endif; ?>
</div>
</body>
</html>

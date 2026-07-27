<?php
require_once __DIR__ . '/../admin/config.php';

$pdo = db();

$newTables = [
    "CREATE TABLE IF NOT EXISTS `committee_members` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `committee_type` ENUM('duzenleme','bilim') NOT NULL DEFAULT 'duzenleme',
        `is_chair` TINYINT(1) DEFAULT 0,
        `name` VARCHAR(300) NOT NULL,
        `role` VARCHAR(400),
        `country` VARCHAR(100),
        `photo_path` VARCHAR(500),
        `initials` VARCHAR(5),
        `email` VARCHAR(200),
        `orcid_url` VARCHAR(300),
        `ror_url` VARCHAR(300),
        `yok_url` VARCHAR(300),
        `website_url` VARCHAR(300),
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `program_images` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `file_path` VARCHAR(500) NOT NULL,
        `caption_tr` VARCHAR(200),
        `caption_en` VARCHAR(200),
        `sort_order` INT DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `archive_books` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `year` INT,
        `title_tr` VARCHAR(400),
        `title_en` VARCHAR(400),
        `description_tr` TEXT,
        `description_en` TEXT,
        `cover_image` VARCHAR(500),
        `download_url` VARCHAR(500),
        `isbn` VARCHAR(50),
        `is_active` TINYINT(1) DEFAULT 1,
        `sort_order` INT DEFAULT 0,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `page_sections` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `page` VARCHAR(100) NOT NULL,
        `section_key` VARCHAR(100) NOT NULL,
        `title_tr` VARCHAR(300),
        `title_en` VARCHAR(300),
        `content_tr` LONGTEXT,
        `content_en` LONGTEXT,
        `image_path` VARCHAR(500),
        `extra_json` JSON,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY `unique_section` (`page`, `section_key`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `program_days` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `day_date` DATE NOT NULL,
        `label_tr` VARCHAR(200) DEFAULT NULL,
        `label_en` VARCHAR(200) DEFAULT NULL,
        `sort_order` INT DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `idx_day_active` (`is_active`, `sort_order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",

    "CREATE TABLE IF NOT EXISTS `program_sessions` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `day_id` INT NOT NULL,
        `start_time` TIME DEFAULT NULL,
        `end_time` TIME DEFAULT NULL,
        `title_tr` VARCHAR(300) NOT NULL,
        `title_en` VARCHAR(300) DEFAULT NULL,
        `session_type` ENUM('keynote','panel','break','lunch','registration','online','other') NOT NULL DEFAULT 'other',
        `room` VARCHAR(100) DEFAULT NULL,
        `chair_tr` VARCHAR(200) DEFAULT NULL,
        `chair_en` VARCHAR(200) DEFAULT NULL,
        `presenters_tr` TEXT,
        `presenters_en` TEXT,
        `description_tr` TEXT,
        `description_en` TEXT,
        `sort_order` INT DEFAULT 0,
        `is_active` TINYINT(1) DEFAULT 1,
        `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        KEY `idx_session_day` (`day_id`, `is_active`, `sort_order`),
        CONSTRAINT `fk_session_day` FOREIGN KEY (`day_id`) REFERENCES `program_days`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
];

$errors = []; $success = [];

foreach ($newTables as $sql) {
    try { $pdo->exec($sql); $success[] = 'Tablo oluşturuldu'; }
    catch (PDOException $e) { $errors[] = $e->getMessage(); }
}

$seedSections = [
    ['amac-kapsam','aim','AMAÇ','AIM',
        'Film Araştırmaları Derneği\'nin ilkini 2022 yılında hayata geçirdiği sempozyum, T.C. Kültür ve Turizm Bakanlığı Sinema Genel Müdürlüğü\'nün katkılarıyla kısa sürede önemli bir ulusal bilimsel buluşma noktasına dönüştü.',
        'The symposium, first organized by the Film Studies Association in 2022, quickly became a major national scientific gathering with the support of the General Directorate of Cinema of the Turkish Ministry of Culture and Tourism.',NULL],
    ['amac-kapsam','scope','KAPSAM','SCOPE',
        'Sakarya Üniversitesi İletişim Fakültesi Radyo TV Sinema Bölümü\'nün ev sahipliğinde 4-5 Kasım 2026 tarihlerinde gerçekleştirilecek 5. Uluslararası Film Araştırmaları Sempozyumu; sinema tarihinden pedagojisine, ulusötesi yaklaşımlardan dijital teknolojilere kadar geniş bir perspektifle sinemayı ele alıyor.',
        'Hosted by the Radio TV Cinema Department of Sakarya University Faculty of Communication on November 4–5, 2026, the 5th International Film Studies Symposium addresses cinema from a broad perspective — from film history to pedagogy, from transnational approaches to digital technologies.',NULL],
    ['basvuru-sartlari','general','Başvuru Şartları','Submission Guidelines',
        'Sempozyuma bildiri göndermek isteyen akademisyenler bu şartları dikkate almalıdır.',
        'Academics wishing to submit papers to the symposium should take these conditions into account.',NULL],
    ['degerlendirme-sureci','process','Değerlendirme Süreci','Review Process',
        'Tüm bildiri özetleri çift-kör hakem değerlendirmesine tabi tutulacaktır.',
        'All paper abstracts will be subject to double-blind peer review.',NULL],
    ['hakem-kilavuzu','guide','Hakem Kılavuzu','Reviewer Guide',
        'Hakemler, değerlendirme sürecini adil ve nesnel biçimde yürütmekle yükümlüdür.',
        'Reviewers are responsible for conducting the review process fairly and objectively.',NULL],
    ['kayit','info','Kayıt Bilgileri','Registration Information',
        'Sempozyuma katılım için kayıt ücretleri ve ödeme bilgileri aşağıda yer almaktadır.',
        'Registration fees and payment information for symposium participation are provided below.',NULL],
    ['sunum-metin-yayini','presentation','Sunum Kuralları','Presentation Rules',
        'Sunumlar 15+5 dakika olarak planlanmıştır (15 dakika sunum, 5 dakika soru-cevap).',
        'Presentations are scheduled as 15+5 minutes (15 minutes presentation, 5 minutes Q&A).',NULL],
    ['gizlilik-bildirimi','privacy','Gizlilik Bildirimi','Privacy Notice',
        'Bu gizlilik bildirimi, kişisel verilerinizin nasıl işlendiğini açıklamaktadır.',
        'This privacy notice explains how your personal data is processed.',NULL],
    ['program','intro','Program Açıklaması','Programme Introduction',
        '5. Uluslararası Film Araştırmaları Sempozyumu, 4-5 Kasım 2026 tarihlerinde Sakarya Üniversitesi Kültür ve Kongre Merkezi\'nde iki gün sürecek yoğun bir programla gerçekleştirilecektir.',
        'The 5th International Film Studies Symposium will take place on November 4–5, 2026 at Sakarya University Culture and Convention Centre with an intensive two-day programme.',NULL],
    ['iletisim','contact','İletişim Bilgileri','Contact Information',
        'Sempozyumla ilgili sorularınız için aşağıdaki iletişim bilgilerini kullanabilirsiniz.',
        'You can use the contact information below for questions about the symposium.',NULL],
];

$ins = $pdo->prepare("INSERT IGNORE INTO page_sections (page,section_key,title_tr,title_en,content_tr,content_en,image_path) VALUES (?,?,?,?,?,?,?)");
foreach ($seedSections as $s) { $ins->execute($s); }

$seedCommittee = [
    ['duzenleme',1,'Doç. Dr. Serhat Yetimova','Sakarya Üniversitesi / Radyo TV Sinema / Türkiye','SY','serhaty@sakarya.edu.tr','https://orcid.org/0000-0001-5674-0284','https://ror.org/04ttnw109','https://akademik.yok.gov.tr/AkademikArama/view/viewAuthor.jsp','assets/img/people/serhat-yetimova.jpg',1],
    ['duzenleme',0,'Prof. Dr. Aytekin Can','Radyo Televizyon ve Sinema, Selçuk Üniversitesi / Türkiye','AC','aytekcan@selcuk.edu.tr','https://orcid.org/0000-0002-7620-3766','https://ror.org/045hgrm75','https://akademik.yok.gov.tr/AkademikArama/view/viewAuthor.jsp','assets/img/people/aytekin-can.jpg',2],
    ['duzenleme',0,'Prof. Dr. Mehmet Öztürk','Marmara Üniversitesi / Radyo TV Sinema / Türkiye','MÖ','mozturk@marmara.edu.tr','https://orcid.org/0000-0003-2026-492X','https://ror.org/02kswqa67','https://akademik.yok.gov.tr/AkademikArama/view/viewAuthor.jsp','assets/img/people/mehmet-ozturk.jpg',3],
    ['bilim',0,'Doç. Dr. Serhat Yetimova','Sakarya Üniversitesi / Radyo TV Sinema / Türkiye','SY','serhaty@sakarya.edu.tr','https://orcid.org/0000-0001-5674-0284','https://ror.org/04ttnw109','https://akademik.yok.gov.tr/AkademikArama/view/viewAuthor.jsp','assets/img/people/serhat-yetimova.jpg',1],
];

$insCm = $pdo->prepare("INSERT IGNORE INTO committee_members (committee_type,is_chair,name,role,initials,email,orcid_url,ror_url,yok_url,photo_path,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
foreach ($seedCommittee as $cm) { $insCm->execute($cm); }

$success[] = 'Genişletilmiş tablolar ve seed veriler oluşturuldu';
header('Content-Type: application/json; charset=UTF-8');
echo json_encode(['ok' => true, 'success' => $success, 'errors' => $errors]);

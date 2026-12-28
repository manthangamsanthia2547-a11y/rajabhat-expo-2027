<?php
declare(strict_types=1);

// ใช้เวลาไทยทั้งเว็บ ไม่ขึ้นกับค่าของเซิร์ฟเวอร์ (ฝั่งฐานข้อมูลตั้งไว้ใน db())
date_default_timezone_set('Asia/Bangkok');

/**
 * ชั้นเชื่อมต่อฐานข้อมูล (PDO / MySQL-MariaDB)
 * อ่านค่าจาก config/db.local.php (ไม่ขึ้น Git) ถ้าไม่มีไฟล์หรือเชื่อมต่อไม่ได้
 * db() จะคืน null และเว็บจะใช้ข้อมูลจากไฟล์ JSON แทน (ไม่พัง)
 */

function db_config(): ?array
{
    static $cfg = false;
    if ($cfg === false) {
        $file = __DIR__ . '/../config/db.local.php';
        $loaded = is_file($file) ? require $file : null;
        $cfg = is_array($loaded) ? $loaded : null;
    }
    return $cfg;
}

function db(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $cfg = db_config();
    if ($cfg === null || !extension_loaded('pdo_mysql')) {
        return $pdo = null;
    }
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'] ?? '127.0.0.1',
            (int) ($cfg['port'] ?? 3306),
            $cfg['name'] ?? '',
            $cfg['charset'] ?? 'utf8mb4'
        );
        $pdo = new PDO($dsn, (string) ($cfg['user'] ?? ''), (string) ($cfg['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (Throwable $e) {
        error_log('[expo] DB connect failed: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $pdo = db();
    if ($pdo === null) {
        throw new RuntimeException('Database unavailable');
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_row(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = [])
{
    $v = db_query($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

const DB_SCHEMA_VERSION = '17';

/** แบบฟอร์มลงทะเบียนตามลำดับการ์ดเดิม (ต้องตรงกับ registration_card_types()) */
const REGISTRATION_FORM_CODES = ['presenter', 'individual', 'group', 'booth'];

/**
 * คอลัมน์ที่เพิ่มหลังสร้างตารางครั้งแรก: สถานะเผยแพร่ + เนื้อหา 3 ภาษา (ไทยเป็นค่าหลัก, en/zh เว้นว่างได้)
 * @return array<string, array<string, string>> ตาราง => [คอลัมน์ => ชนิด]
 */
function db_extra_columns(): array
{
    $pub = ['published' => 'TINYINT(1) NOT NULL DEFAULT 1'];
    $tr = static function (array $defs): array {
        $out = [];
        foreach ($defs as $col => $type) {
            foreach (['en', 'zh'] as $l) {
                $out[$col . '_' . $l] = $type;
            }
        }
        return $out;
    };
    $v = 'VARCHAR(500) NOT NULL DEFAULT \'\'';
    $t = 'TEXT NULL';
    return [
        // v14: image_alt = คำอธิบายรูปสำหรับผู้พิการทางสายตา (ว่าง = ใช้ชื่อรายการ), รูปของกิจกรรม
        'news'      => $pub + $tr(['title' => $v, 'description' => $t]) + $tr(['body' => 'MEDIUMTEXT NULL']) + ['image_alt' => $v],
        'speakers'  => $pub + ['image_alt' => $v] + $tr(['name' => $v, 'position' => $v, 'organization' => $v, 'topic' => $t, 'bio' => $t]),
        'documents' => $pub + $tr(['title' => $v, 'description' => $t]),
        'events'    => $pub + $tr(['title' => $v, 'venue' => $t, 'host' => $v, 'description' => $t]) + ['image' => $v, 'image_alt' => $v],
        // v14: แบบฟอร์มที่ผูกกับการ์ดลงทะเบียน (ไม่ขึ้นกับลำดับการ์ด), ไฟล์ที่อัปผ่านหน้าคลังไฟล์ (ระบบไม่ลบเอง)
        'content_items' => ['code' => 'VARCHAR(40) NOT NULL DEFAULT \'\''],
        'files'     => ['in_library' => 'TINYINT(1) NOT NULL DEFAULT 0'],
        // v7: ลิงก์และภาพมือถือของแบนเนอร์, ชื่อหมวดหมู่ข่าวภาษาอังกฤษ/จีน
        'banners'   => ['link_url' => $v, 'image_mobile' => $v],
        'news_categories' => $tr(['name' => 'VARCHAR(100) NOT NULL DEFAULT \'\'']),
        // v8: วิดีโอหลายแพลตฟอร์ม (ลิงก์เก็บในคอลัมน์ youtube เดิม) + คำอธิบาย
        'videos'    => ['platform' => 'VARCHAR(20) NOT NULL DEFAULT \'youtube\'', 'description' => $t] + $tr(['description' => $t]),
        // v9: นับการใส่รหัสผิดต่อบัญชี (เก็บเป็น hash ของชื่อผู้ใช้)
        'login_attempts' => ['account' => 'CHAR(64) NOT NULL DEFAULT \'\''],
        // v11: ประเภทผู้เข้าร่วมที่ผู้สมัครเลือก แยกจากรูปแบบลงทะเบียนเดิม
        'event_registrations' => ['participant_category' => 'VARCHAR(60) NOT NULL DEFAULT \'\''],
    ];
}

/** ตารางที่เพิ่มหลังเวอร์ชันแรก: หมวดหมู่ข่าว, แบนเนอร์, วิดีโอ YouTube, ตั้งค่าเว็บไซต์ (v4), ไฮไลต์/ประเภทลงทะเบียน/ประเด็นวิจัย (v5), สถิติ (v6), คลังไฟล์ */
function db_extra_tables(): array
{
    $tail = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        'news_categories' => "CREATE TABLE IF NOT EXISTS news_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(100) NOT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_name (name)) $tail",
        'banners' => "CREATE TABLE IF NOT EXISTS banners (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            title_en VARCHAR(500) NOT NULL DEFAULT '',
            title_zh VARCHAR(500) NOT NULL DEFAULT '',
            image VARCHAR(500) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
        'videos' => "CREATE TABLE IF NOT EXISTS videos (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(500) NOT NULL,
            title_en VARCHAR(500) NOT NULL DEFAULT '',
            title_zh VARCHAR(500) NOT NULL DEFAULT '',
            youtube VARCHAR(255) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
        'site_settings' => "CREATE TABLE IF NOT EXISTS site_settings (
            k VARCHAR(80) NOT NULL PRIMARY KEY,
            v TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) $tail",
        'content_items' => "CREATE TABLE IF NOT EXISTS content_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            type VARCHAR(30) NOT NULL,
            title VARCHAR(300) NOT NULL,
            title_en VARCHAR(300) NOT NULL DEFAULT '',
            title_zh VARCHAR(300) NOT NULL DEFAULT '',
            description TEXT NULL,
            description_en TEXT NULL,
            description_zh TEXT NULL,
            url VARCHAR(500) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_type_sort (type, sort_order)) $tail",
        'stat_items' => "CREATE TABLE IF NOT EXISTS stat_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            label VARCHAR(200) NOT NULL,
            label_en VARCHAR(200) NOT NULL DEFAULT '',
            label_zh VARCHAR(200) NOT NULL DEFAULT '',
            value VARCHAR(40) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
        'stat_groups' => "CREATE TABLE IF NOT EXISTS stat_groups (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(200) NOT NULL,
            title_en VARCHAR(200) NOT NULL DEFAULT '',
            title_zh VARCHAR(200) NOT NULL DEFAULT '',
            items TEXT NULL,
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
        'files' => "CREATE TABLE IF NOT EXISTS files (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(255) NOT NULL DEFAULT '',
            path VARCHAR(255) NOT NULL,
            mime VARCHAR(100) NOT NULL DEFAULT '',
            size INT UNSIGNED NOT NULL DEFAULT 0,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_created (created_at)) $tail",
        // v9: ประวัติการใช้งานของแอดมิน (admin/audit.php)
        'admin_log' => "CREATE TABLE IF NOT EXISTS admin_log (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            admin VARCHAR(60) NOT NULL DEFAULT '',
            ip VARCHAR(45) NOT NULL DEFAULT '',
            action VARCHAR(20) NOT NULL,
            entity VARCHAR(40) NOT NULL DEFAULT '',
            item_id INT UNSIGNED NULL,
            label VARCHAR(200) NOT NULL DEFAULT '',
            detail VARCHAR(300) NOT NULL DEFAULT '',
            before_data MEDIUMTEXT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_item (entity, item_id),
            KEY idx_created (created_at)) $tail",
        'event_registrations' => "CREATE TABLE IF NOT EXISTS event_registrations (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            registration_mode VARCHAR(20) NOT NULL DEFAULT 'individual',
            auth_provider VARCHAR(20) NOT NULL,
            provider_subject VARCHAR(191) NULL,
            email VARCHAR(190) NOT NULL,
            email_verified TINYINT(1) NOT NULL DEFAULT 0,
            password_hash VARCHAR(255) NULL,
            title_code VARCHAR(30) NOT NULL DEFAULT '',
            first_name_th VARCHAR(100) NOT NULL,
            last_name_th VARCHAR(100) NOT NULL,
            first_name_en VARCHAR(100) NOT NULL,
            last_name_en VARCHAR(100) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            participant_type VARCHAR(30) NOT NULL,
            participant_category VARCHAR(60) NOT NULL DEFAULT '',
            member_type VARCHAR(60) NOT NULL DEFAULT '',
            attendance_day VARCHAR(20) NOT NULL,
            organization VARCHAR(255) NOT NULL DEFAULT '',
            province VARCHAR(100) NOT NULL DEFAULT '',
            privacy_policy_hash CHAR(64) NOT NULL,
            privacy_policy_locale VARCHAR(8) NOT NULL DEFAULT 'th',
            privacy_policy_text MEDIUMTEXT NOT NULL,
            privacy_acknowledged_at DATETIME NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_registration_email (email),
            UNIQUE KEY uq_registration_provider_subject (auth_provider, provider_subject),
            KEY idx_registration_type (participant_type),
            KEY idx_registration_created (created_at)) $tail",
        'event_registration_members' => "CREATE TABLE IF NOT EXISTS event_registration_members (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            registration_id BIGINT UNSIGNED NOT NULL,
            title_code VARCHAR(30) NOT NULL DEFAULT '',
            full_name VARCHAR(150) NOT NULL,
            level VARCHAR(60) NOT NULL DEFAULT '',
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_registration_members (registration_id),
            CONSTRAINT fk_registration_members_parent FOREIGN KEY (registration_id) REFERENCES event_registrations(id) ON DELETE CASCADE) $tail",
        'member_login_attempts' => "CREATE TABLE IF NOT EXISTS member_login_attempts (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ip VARCHAR(45) NOT NULL,
            account_key CHAR(64) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_member_login_ip_created (ip, created_at),
            KEY idx_member_login_account_created (account_key, created_at)) $tail",
        'event_registration_rate_limits' => "CREATE TABLE IF NOT EXISTS event_registration_rate_limits (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ip_hash CHAR(64) NOT NULL,
            stage VARCHAR(12) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_reg_rate_ip_stage_created (ip_hash, stage, created_at)) $tail",
        // v15: เมนูหลักของเว็บ · page = ชื่อหน้าในเว็บ ('home' = หน้าแรก) หรือ 'url' = ใช้ลิงก์ในคอลัมน์ url
        'menu_items' => "CREATE TABLE IF NOT EXISTS menu_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            title_en VARCHAR(100) NOT NULL DEFAULT '',
            title_zh VARCHAR(100) NOT NULL DEFAULT '',
            page VARCHAR(40) NOT NULL DEFAULT 'url',
            url VARCHAR(500) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
        // v15: เนื้อหาหน้า "เกี่ยวกับงาน" แยกตาม section (lib/about.php)
        'about_items' => "CREATE TABLE IF NOT EXISTS about_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            section VARCHAR(20) NOT NULL,
            code VARCHAR(20) NOT NULL DEFAULT '',
            title VARCHAR(500) NOT NULL DEFAULT '',
            title_en VARCHAR(500) NOT NULL DEFAULT '',
            title_zh VARCHAR(500) NOT NULL DEFAULT '',
            subtitle VARCHAR(500) NOT NULL DEFAULT '',
            subtitle_en VARCHAR(500) NOT NULL DEFAULT '',
            subtitle_zh VARCHAR(500) NOT NULL DEFAULT '',
            value VARCHAR(100) NOT NULL DEFAULT '',
            value_en VARCHAR(100) NOT NULL DEFAULT '',
            value_zh VARCHAR(100) NOT NULL DEFAULT '',
            theme VARCHAR(500) NOT NULL DEFAULT '',
            theme_en VARCHAR(500) NOT NULL DEFAULT '',
            theme_zh VARCHAR(500) NOT NULL DEFAULT '',
            description TEXT NULL,
            description_en TEXT NULL,
            description_zh TEXT NULL,
            items TEXT NULL,
            items_en TEXT NULL,
            items_zh TEXT NULL,
            note TEXT NULL,
            note_en TEXT NULL,
            note_zh TEXT NULL,
            amount INT NOT NULL DEFAULT 0,
            style VARCHAR(20) NOT NULL DEFAULT '',
            image VARCHAR(500) NOT NULL DEFAULT '',
            image_alt VARCHAR(500) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_section_sort (section, sort_order)) $tail",
        // v16: ช่องทางติดต่อพร้อม QR Code ที่ส่วนท้ายเว็บ
        'contact_channels' => "CREATE TABLE IF NOT EXISTS contact_channels (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(100) NOT NULL,
            title_en VARCHAR(100) NOT NULL DEFAULT '',
            title_zh VARCHAR(100) NOT NULL DEFAULT '',
            url VARCHAR(500) NOT NULL DEFAULT '',
            image VARCHAR(500) NOT NULL DEFAULT '',
            image_alt VARCHAR(500) NOT NULL DEFAULT '',
            published TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            KEY idx_sort (sort_order)) $tail",
    ];
}

/** ข้อมูลตั้งต้น: หมวดหมู่จากข่าวเดิม + แบนเนอร์ 4 ภาพที่หน้าแรกใช้อยู่ (ทำเฉพาะตารางที่ยังว่าง) */
function db_seed_extra(): void
{
    if ((int) db_value('SELECT COUNT(*) FROM news_categories') === 0) {
        db_query("INSERT INTO news_categories (name, sort_order)
                  SELECT category, ROW_NUMBER() OVER (ORDER BY MIN(id)) - 1 FROM news WHERE category <> '' GROUP BY category");
    }
    if ((int) db_value('SELECT COUNT(*) FROM banners') === 0) {
        $defaults = [
            ['assets/media/banners/hero-banner.jpg', 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — 13–16 กุมภาพันธ์ 2570 ณ จังหวัดนครราชสีมา', 'Rajabhat Expo 2027 — 13–16 February 2027 in Nakhon Ratchasima'],
            ['assets/media/banners/hero-banner-3.jpg', 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — นิทรรศการ นโยบาย ตลาดสร้างสรรค์ และศิลปวัฒนธรรมท้องถิ่น', 'Rajabhat Expo 2027 — Exhibitions, Policy, Creative Market, and Cultural Heritage'],
            ['assets/media/banners/hero-banner-4.jpg', 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — พลังวิจัย เทคโนโลยี AI และนวัตกรรมเพื่ออนาคตไทย', 'Rajabhat Expo 2027 — Research Power, AI Technology, and Innovation for Thailand'],
        ];
        foreach ($defaults as $i => [$img, $th, $en]) {
            db_query('INSERT INTO banners (title, title_en, image, sort_order) VALUES (?, ?, ?, ?)', [$th, $en, $img, $i]);
        }
    }
}

/**
 * v5: ไฮไลต์หน้าแรก, ประเภทการลงทะเบียน, ประเด็นวิจัย — ย้ายจาก expo_data.json + ข้อความอังกฤษเดิมในโค้ด
 * ทำเฉพาะกลุ่มที่ยังไม่มีข้อมูล (ไม่เขียนทับสิ่งที่แอดมินแก้ไว้)
 */
function db_seed_content_items(): void
{
    require_once __DIR__ . '/../data/expo_data.php';   // ค่าตั้งต้นภาษาอังกฤษ (*_DEFAULT)
    $raw = @file_get_contents(__DIR__ . '/../data/expo_data.json');
    $json = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    $groups = [
        'highlight'    => [$json['highlights'] ?? [], HI_EN_TITLES_DEFAULT, HI_EN_DESCS_DEFAULT],
        'registration' => [$json['registration'] ?? [], REG_EN_TITLES_DEFAULT, REG_EN_DESCS_DEFAULT],
        'theme'        => [$json['themes'] ?? [], [], []],
    ];
    foreach ($groups as $type => [$items, $enT, $enD]) {
        if ((int) db_value('SELECT COUNT(*) FROM content_items WHERE type = ?', [$type]) > 0) {
            continue;
        }
        foreach (array_values($items) as $i => $it) {
            db_query(
                'INSERT INTO content_items (type, title, title_en, description, description_en, url, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$type, mb_substr((string) ($it['title'] ?? ''), 0, 300), mb_substr((string) ($enT[$i] ?? ''), 0, 300),
                    (string) ($it['desc'] ?? ''), (string) ($enD[$i] ?? ''), mb_substr((string) ($it['url'] ?? ''), 0, 500), $i]
            );
        }
    }
}

/** v6: สถิติจาก expo_data.json (ถ้ามี) — ทำเฉพาะเมื่อตารางยังว่าง */
/** v7: ชื่อหมวดหมู่ภาษาอังกฤษจาก CAT_EN_MAP เดิม (เติมเฉพาะช่องที่ยังว่าง ไม่ทับค่าที่แอดมินแก้แล้ว) */
function db_seed_category_names(): void
{
    require_once dirname(__DIR__) . '/data/expo_data.php';
    foreach (CAT_EN_MAP as $th => $en) {
        db_query("UPDATE news_categories SET name_en = ? WHERE name = ? AND name_en = ''", [$en, $th]);
    }
}

function db_seed_stats(): void
{
    $raw = @file_get_contents(__DIR__ . '/../data/expo_data.json');
    $json = is_string($raw) ? (json_decode($raw, true) ?: []) : [];
    if ((int) db_value('SELECT COUNT(*) FROM stat_items') === 0) {
        foreach (array_values($json['stats'] ?? []) as $i => $x) {
            db_query('INSERT INTO stat_items (label, value, sort_order) VALUES (?, ?, ?)', [mb_substr((string) ($x['label'] ?? ''), 0, 200), mb_substr((string) ($x['value'] ?? ''), 0, 40), $i]);
        }
    }
    if ((int) db_value('SELECT COUNT(*) FROM stat_groups') === 0) {
        foreach (array_values($json['statGroups'] ?? []) as $i => $g) {
            $rows = [];
            foreach ($g['rows'] ?? [] as $r) {
                $rows[] = [mb_substr((string) ($r[0] ?? ''), 0, 200), (int) preg_replace('/\D/', '', (string) ($r[1] ?? '0'))];
            }
            db_query('INSERT INTO stat_groups (title, items, sort_order) VALUES (?, ?, ?)', [mb_substr((string) ($g['title'] ?? ''), 0, 200), json_encode($rows, JSON_UNESCAPED_UNICODE), $i]);
        }
    }
}

/** v14: ผูกการ์ดลงทะเบียนเดิมกับแบบฟอร์มตามลำดับเดิม (นับการ์ดที่ซ่อนด้วย) — ทำครั้งเดียว ไม่ทับค่าที่แอดมินเลือกแล้ว */
function db_seed_registration_codes(): void
{
    if ((int) db_value("SELECT COUNT(*) FROM content_items WHERE type = 'registration' AND code <> ''") > 0) {
        return;
    }
    foreach (db_all("SELECT id FROM content_items WHERE type = 'registration' ORDER BY sort_order ASC, id ASC") as $i => $r) {
        if (isset(REGISTRATION_FORM_CODES[$i])) {
            db_query('UPDATE content_items SET code = ?, updated_at = updated_at WHERE id = ?', [REGISTRATION_FORM_CODES[$i], $r['id']]);
        }
    }
}

/** v14: ไฟล์ที่อัปผ่านหน้าคลังไฟล์ (ดูจากประวัติ) หรืออัปก่อนมีประวัติ ถือเป็นไฟล์ในคลัง ระบบไม่ลบเอง */
function db_mark_library_files(): void
{
    db_query("UPDATE files f SET f.in_library = 1 WHERE f.in_library = 0 AND (
        EXISTS (SELECT 1 FROM admin_log l WHERE l.action = 'upload' AND l.detail = f.path)
        OR f.created_at < COALESCE((SELECT MIN(m.created_at) FROM admin_log m), NOW()))");
}

/** v15: เมนูและหน้าเกี่ยวกับงานจากค่าเดิมในโค้ด — ทำครั้งเดียว ถ้าแอดมินลบหมดภายหลังจะไม่เติมกลับ */
function db_seed_menu_about(): void
{
    require_once __DIR__ . '/../config/site.php';
    require_once __DIR__ . '/../data/event_info.php';
    require_once __DIR__ . '/about.php';
    $pdo = db();
    db_value("SELECT GET_LOCK('expo_seed_v15', 10)");   // กันสองคนเปิดเว็บพร้อมกันแล้วเติมซ้ำ
    $pdo->beginTransaction();
    try {
        if ((int) db_value('SELECT COUNT(*) FROM menu_items') === 0) {
            foreach (array_slice(NAV_ITEMS, 0, NAV_MENU_COUNT) as $i => [$page, $th, $en]) {
                db_query('INSERT INTO menu_items (title, title_en, page, sort_order) VALUES (?, ?, ?, ?)', [$th, $en, $page === '' ? 'home' : $page, $i]);
            }
        }
        if ((int) db_value('SELECT COUNT(*) FROM about_items') === 0) {
            $next = [];
            foreach (about_default_rows() as $r) {
                $r['sort_order'] = $next[$r['section']] = ($next[$r['section']] ?? -1) + 1;
                db_query('INSERT INTO about_items (' . implode(', ', array_keys($r)) . ') VALUES (' . implode(', ', array_fill(0, count($r), '?')) . ')', array_values($r));
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    } finally {
        db_value("SELECT RELEASE_LOCK('expo_seed_v15')");
    }
}

/** v17: หัวข้อ "เกี่ยวกับงาน" และ "วัตถุประสงค์" — ทำครั้งเดียว ถ้าแอดมินลบภายหลังจะไม่เติมกลับ */
function db_seed_about_texts(): void
{
    require_once __DIR__ . '/about.php';
    $pdo = db();
    db_value("SELECT GET_LOCK('expo_seed_v17', 10)");   // กันสองคนเปิดเว็บพร้อมกันแล้วเติมซ้ำ
    try {
        if ((int) db_value("SELECT v FROM site_meta WHERE k = 'schema_ver'") >= 17 || (int) db_value("SELECT COUNT(*) FROM about_items WHERE section = 'text'") > 0) {
            return;
        }
        $pdo->beginTransaction();
        foreach (about_default_texts() as $i => $r) {
            db_query('INSERT INTO about_items (section, title, description, sort_order) VALUES (?, ?, ?, ?)', [$r['section'], $r['title'], $r['description'], $i]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    } finally {
        db_value("SELECT RELEASE_LOCK('expo_seed_v17')");
    }
}

/** เพิ่มคอลัมน์/ตารางที่ยังไม่มี (ปลอดภัยถ้าเรียกซ้ำ) แล้วบันทึกเวอร์ชันใน site_meta */
function db_ensure_schema(): void
{
    foreach (db_extra_tables() as $ddl) {
        db_query($ddl);
    }
    foreach (db_extra_columns() as $table => $cols) {
        $have = array_column(db_all("SHOW COLUMNS FROM `$table`"), 'Field');
        foreach ($cols as $col => $type) {
            if (!in_array($col, $have, true)) {
                db_query("ALTER TABLE `$table` ADD COLUMN `$col` $type");
            }
        }
    }
    db_seed_extra();
    db_seed_content_items();
    db_seed_stats();
    db_seed_category_names();
    db_seed_registration_codes();
    if ((int) db_value("SELECT v FROM site_meta WHERE k = 'schema_ver'") < 14) {
        db_mark_library_files();
    }
    if ((int) db_value("SELECT v FROM site_meta WHERE k = 'schema_ver'") < 15) {
        db_seed_menu_about();
    }
    if ((int) db_value("SELECT v FROM site_meta WHERE k = 'schema_ver'") < 17) {
        db_seed_about_texts();
    }
    db_query("REPLACE INTO site_meta (k, v) VALUES ('schema_ver', ?)", [DB_SCHEMA_VERSION]);
}

/** เนื้อหาถูก import เข้า DB แล้วหรือยัง (seed.php ตั้ง flag นี้) */
function db_content_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (db() === null) {
        return $ready = false;
    }
    try {
        $meta = array_column(db_all("SELECT k, v FROM site_meta WHERE k IN ('content_seeded', 'schema_ver')"), 'v', 'k');
        if (($meta['content_seeded'] ?? '') === '1' && ($meta['schema_ver'] ?? '') !== DB_SCHEMA_VERSION) {
            db_ensure_schema();
        }
        return $ready = (($meta['content_seeded'] ?? '') === '1');
    } catch (Throwable $e) {
        error_log('[expo] db_content_ready: ' . $e->getMessage());
        return $ready = false;
    }
}

<?php
declare(strict_types=1);

const OFFICIAL_BASE = 'https://regionalresearchexpo14.nrru.ac.th';

/**
 * Hero Banner Slides (ผู้ดูแลสามารถเพิ่ม ลบ หรือสลับลำดับภาพได้ที่นี่โดยไม่ต้องแก้ JavaScript)
 */
const HERO_BANNERS = [
    [
        'src'       => 'assets/media/banners/hero-banner.jpg',
        'mobileSrc' => '',
        'altTH'     => 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — 13–16 กุมภาพันธ์ 2570 ณ จังหวัดนครราชสีมา',
        'altEN'     => 'Rajabhat Expo 2027 — 13–16 February 2027 in Nakhon Ratchasima',
    ],
    [
        'src'       => 'assets/media/banners/hero-banner-2.jpg',
        'mobileSrc' => '',
        'altTH'     => 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — เชื่อมโยง 3 พื้นที่จัดงาน NRRU เซ็นทรัล โคราช และลานอนุสาวรีย์ท้าวสุรนารี',
        'altEN'     => 'Rajabhat Expo 2027 — Connecting NRRU, Central Korat, and Thao Suranari Monument',
    ],
    [
        'src'       => 'assets/media/banners/hero-banner-3.jpg',
        'mobileSrc' => '',
        'altTH'     => 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — นิทรรศการ นโยบาย ตลาดสร้างสรรค์ และศิลปวัฒนธรรมท้องถิ่น',
        'altEN'     => 'Rajabhat Expo 2027 — Exhibitions, Policy, Creative Market, and Cultural Heritage',
    ],
    [
        'src'       => 'assets/media/banners/hero-banner-4.jpg',
        'mobileSrc' => '',
        'altTH'     => 'ราชภัฏเพื่อแผ่นดิน Rajabhat Expo 2027 — พลังวิจัย เทคโนโลยี AI และนวัตกรรมเพื่ออนาคตไทย',
        'altEN'     => 'Rajabhat Expo 2027 — Research Power, AI Technology, and Innovation for Thailand',
    ],
];

/**
 * ข้อความภาษาอังกฤษตั้งต้นของไฮไลต์/ประเภทการลงทะเบียน (ใช้ตอน seed และเมื่อใช้ DB ไม่ได้)
 * ค่าคงที่ HI_EN_* / REG_EN_* ที่หน้าเว็บใช้ ถูกกำหนดใน expo_data() จากข้อมูลในหลังบ้าน
 */
const HI_EN_TITLES_DEFAULT = [
    'Opening & Keynote',
    'Research & Innovation Exhibition',
    'Community Engagement',
    'Youth & Learning',
    'Closing & Awards',
    'Special Events',
];

const HI_EN_DESCS_DEFAULT = [
    'Opening and keynote addresses from national and international leaders.',
    'Research from across Isan and the Innovation Pavilion.',
    'Isan wisdom for the future and the Research Clinic.',
    'Project competitions, VR and creative media.',
    'Young Scientist Award and MOU signing.',
    'Networking Night and Cultural Showcase.',
];

const REG_EN_TITLES_DEFAULT = [
    'Competition',
    'Individual Attendees',
    'Group Attendees',
    'Exhibitors',
];

const REG_EN_DESCS_DEFAULT = [
    'For school and university students entering science project or research poster competitions.',
    'Attend the exhibitions, seminars and activities as an individual visitor.',
    'For teachers or coordinators registering multiple students or members together.',
    'For organizations and institutions booking a booth to present research and innovation.',
];

const CAT_EN_MAP = [
    'ทั่วไป'       => 'General',
    'ประชาสัมพันธ์' => 'Public relations',
    'ประกาศ'       => 'Announcements',
    'กิจกรรม'      => 'Activities',
    'ประชุมเสวนา'  => 'Conference',
    'พิธีการ'      => 'Ceremony',
    'นิทรรศการ'    => 'Exhibition',
    'กำหนดการ'     => 'Schedule',
    'แบบฟอร์ม'     => 'Forms',
    'ข้อมูลการจัดงาน' => 'Event info',
];

function expo_data(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $path = __DIR__ . '/expo_data.json';
    $raw = is_file($path) ? file_get_contents($path) : false;
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    $cache = is_array($decoded) ? $decoded : [];

    // ถ้า import เนื้อหาเข้าฐานข้อมูลแล้ว ให้ DB เป็นแหล่งข้อมูลหลัก (ผิดพลาดเมื่อไรก็ถอยกลับใช้ JSON)
    if (function_exists('db_content_ready') && db_content_ready()) {
        try {
            $cache = array_replace($cache, db_content_arrays());
        } catch (Throwable $e) {
            error_log('[expo] load content from DB failed: ' . $e->getMessage());
        }
    }
    expo_define_en_labels($cache);
    unset($cache['_en']);
    return $cache;
}

/**
 * กำหนดค่าคงที่ภาษาอังกฤษที่ includes/components.php ใช้ (เรียงตามลำดับรายการเดียวกับ expo_data())
 * HI_EN_TITLES: เว้นว่างได้ (หน้าเว็บจะไม่แสดงบรรทัดภาษาอังกฤษ) · ที่เหลือใช้ภาษาไทยแทนเมื่อไม่ได้กรอก
 */
function expo_define_en_labels(array $data): void
{
    if (defined('HI_EN_TITLES')) {
        return;
    }
    $en = $data['_en'] ?? [];
    $hi = $en['highlights'] ?? null;
    $rg = $en['registration'] ?? null;
    define('HI_EN_TITLES', $hi !== null ? array_column($hi, 0) : HI_EN_TITLES_DEFAULT);
    define('HI_EN_DESCS', $hi !== null ? array_column($hi, 1) : HI_EN_DESCS_DEFAULT);
    define('REG_EN_TITLES', $rg !== null ? array_column($rg, 0) : REG_EN_TITLES_DEFAULT);
    define('REG_EN_DESCS', $rg !== null ? array_column($rg, 1) : REG_EN_DESCS_DEFAULT);
}

function resolve_media(?string $src): string
{
    if ($src === null || trim($src) === '') {
        return '';
    }
    if (str_starts_with($src, '/media/source/')) {
        return 'assets/media/source/' . substr($src, strlen('/media/source/'));
    }
    if (str_starts_with($src, '/media/')) {
        return 'assets/media/' . substr($src, strlen('/media/'));
    }
    return $src;
}

function official_url(string $path): string
{
    return OFFICIAL_BASE . '/' . ltrim($path, '/');
}

/**
 * ชื่อหมวดหมู่ตามภาษาที่เลือก: ชื่อที่แอดมินตั้งใน "หมวดหมู่ข่าว" ก่อน
 * ถ้าว่าง → ภาษาอังกฤษใช้ CAT_EN_MAP, ภาษาจีนใช้ภาษาไทย
 */
function cat_label(string $th): string
{
    global $lang;
    $lg = in_array($lang ?? '', ['en', 'zh'], true) ? $lang : 'th';
    if ($lg === 'th' || $th === '') {
        return $th;
    }
    $names = function_exists('db_category_names') ? db_category_names() : [];
    $v = $names[$th][$lg] ?? '';
    if ($v !== '') {
        return $v;
    }
    return $lg === 'en' ? (CAT_EN_MAP[$th] ?? $th) : $th;
}

function day_label(int $day): string
{
    if ($day <= 0) {
        return t('ตลอดงาน', 'Throughout the Expo');
    }
    // เดือน/ปีมาจาก "ตั้งค่าเว็บไซต์" (lib/settings.php)
    $th = function_exists('setting') ? setting('event_month') : 'กุมภาพันธ์ 2570';
    $en = function_exists('setting') ? setting('event_month', 'en') : 'February 2027';
    return t("{$day} {$th}", "{$day} {$en}");
}

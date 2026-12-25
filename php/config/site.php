<?php
declare(strict_types=1);

/** ค่าเริ่มต้น — ค่าจริงของ SITE กำหนดใน index.php จาก "ตั้งค่าเว็บไซต์" ในหลังบ้าน (lib/settings.php) */
const SITE_DEFAULTS = [
    'titleTH' => 'ราชภัฏเพื่อแผ่นดิน · Rajabhat Expo 2027',
    'titleEN' => 'Rajabhat Expo 2027',
    'dateTH'  => '13–16 กุมภาพันธ์ 2570',
    'dateEN'  => '13–16 February 2027',
];

const MEDIA = [
    'heroBanner'   => 'assets/media/banners/hero-banner.jpg',
    'pageHeaderBg' => 'assets/media/covers/cover-about.jpg',
    'logoNrru'     => 'assets/media/brand/logo_nrru.webp',
    'logoExpo'     => 'assets/media/brand/logo_rajabhat_expo_2027.png',
    'logoRajabhatU' => 'assets/media/brand/logo_rajabhat_university.png',
    'favicon'      => 'assets/favicon.png',
];

const PAGE_COVERS = [
    'schedule'      => 'assets/media/banners/hero-banner-2.jpg',
    'exhibition'    => 'assets/media/banners/hero-banner-4.jpg',
    'conference'    => 'assets/media/source/news_0543d2856894.webp',
    'speakers'      => 'assets/media/covers/cover-speakers-bright.jpg',
    'documents'     => 'assets/media/source/news_2446dfd196c0.webp',
    'certificates'  => 'assets/media/source/news_3dec2b65399e.webp',
    'news'          => 'assets/media/banners/hero-banner-3.jpg',
    'about'         => 'assets/media/banners/hero-banner.jpg',
    'login'         => 'assets/media/source/news_4e328c789552.webp',
    'profile'       => 'assets/media/source/news_4e328c789552.webp',
    'register'      => 'assets/media/source/news_5b85ec9bb528.webp',
    'statistics'    => 'assets/media/source/news_6085fb8ffa79.webp',
    'design-system' => 'assets/media/source/news_65955b40033a.webp',
];

const NAV_ITEMS = [
    ['', 'หน้าแรก', 'Home'],
    ['about', 'เกี่ยวกับงาน', 'About'],
    ['schedule', 'กำหนดการ', 'Schedule'],
    ['exhibition', 'นิทรรศการ', 'Exhibition'],
    ['conference', 'ประชุมเสวนา', 'Conference'],
    ['speakers', 'วิทยากร', 'Speakers'],
    ['documents', 'เอกสาร', 'Documents'],
    ['certificates', 'ใบประกาศนียบัตร', 'Certificates'],
    ['news', 'ข่าวสาร', 'News'],
    ['login', 'เข้าสู่ระบบ', 'Login'],
    ['profile', 'โปรไฟล์', 'Profile'],
    ['register', 'ลงทะเบียน', 'Register'],
    ['statistics', 'สถิติผู้เข้าร่วมงาน', 'Event Statistics'],
    ['contact', 'ติดต่อเรา', 'Contact'],
];

/** จำนวนรายการแรกของ NAV_ITEMS ที่เป็นเมนูตั้งต้น (เมนูจริงอยู่ในตาราง menu_items ดู site_menu()) */
const NAV_MENU_COUNT = 12;

const WRAP_CLASS  = 'mx-auto w-full max-w-[1376px] px-5 sm:px-8 lg:px-12';
const FIELD_CLASS = 'field-soft';
const PANEL_CLASS = 'card-soft';

// th (ค่าเริ่มต้น) | en | zh — zh ใช้กับเนื้อหาจากแอดมิน ส่วนข้อความ UI ของเว็บยังเป็นภาษาไทย
$lang = (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'zh'], true)) ? $_GET['lang'] : 'th';
$isEn = ($lang === 'en');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function t(string $th, string $en): string
{
    global $isEn;
    return $isEn ? $en : $th;
}

function page_url(string $page = '', array $extra = []): string
{
    global $lang;
    $params = [];
    if ($page !== '') {
        $params['page'] = $page;
    }
    foreach ($extra as $k => $v) {
        if ($v !== '' && $v !== null) {
            $params[$k] = $v;
        }
    }
    if ($lang !== 'th' && !array_key_exists('lang', $params)) {
        $params['lang'] = $lang;
    }
    $query = http_build_query($params);
    return $query !== '' ? 'index.php?' . $query : 'index.php';
}

function lang_url(string $targetLang): string
{
    $params = $_GET;
    if ($targetLang === 'en') {
        $params['lang'] = 'en';
    } else {
        unset($params['lang']);
    }
    $query = http_build_query($params);
    return $query !== '' ? 'index.php?' . $query : 'index.php';
}

function find_nav_item(string $page): ?array
{
    foreach (NAV_ITEMS as $item) {
        if ($item[0] === $page) {
            return $item;
        }
    }
    return null;
}

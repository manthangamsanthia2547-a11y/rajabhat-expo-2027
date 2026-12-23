<?php
declare(strict_types=1);

require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/data/expo_data.php';
require_once __DIR__ . '/lib/request.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/content.php';
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/tracking.php';
require_once __DIR__ . '/lib/contact.php';
require_once __DIR__ . '/lib/richtext.php';
require_once __DIR__ . '/lib/settings.php';
require_once __DIR__ . '/data/event_info.php';
require_once __DIR__ . '/includes/icons.php';
require_once __DIR__ . '/includes/thai_patterns.php';
require_once __DIR__ . '/includes/components.php';
require_once __DIR__ . '/lib/queries.php';
require_once __DIR__ . '/includes/page_layout.php';

// ชื่องาน/วันงานจาก "ตั้งค่าเว็บไซต์" (ถ้าใช้ DB ไม่ได้ ใช้ SITE_DEFAULTS)
define('SITE', array_replace(SITE_DEFAULTS, site_info()));

$page = query_str('page');

$routes = [
    ''              => __DIR__ . '/pages/home.php',
    'schedule'      => __DIR__ . '/pages/events.php',
    'exhibition'    => __DIR__ . '/pages/events.php',
    'conference'    => __DIR__ . '/pages/events.php',
    'speakers'      => __DIR__ . '/pages/speakers.php',
    'documents'     => __DIR__ . '/pages/documents.php',
    'certificates'  => __DIR__ . '/pages/service.php',
    'news'          => __DIR__ . '/pages/news.php',
    'about'         => __DIR__ . '/pages/about.php',
    'login'         => __DIR__ . '/pages/service.php',
    'register'      => __DIR__ . '/pages/register.php',
    'register-form' => __DIR__ . '/pages/register_form.php',
    'register-success' => __DIR__ . '/pages/register_success.php',
    'statistics'    => __DIR__ . '/pages/statistics.php',
    'contact'       => __DIR__ . '/pages/contact.php',
    'design-system' => __DIR__ . '/pages/design-system.php',
];

// หน้าที่ไม่มีอยู่จริง: ตอบ 404 และแสดงหน้า "ไม่พบหน้า" แทนการพาไปหน้าแรกเงียบ ๆ
if ($page === 'home' || $page === 'index') {
    $page = '';
}
$notFound = !array_key_exists($page, $routes);
if ($notFound) {
    http_response_code(404);
    $page = 'not-found';
    $routes['not-found'] = __DIR__ . '/pages/not_found.php';
}

// ฟอร์มติดต่อ: ต้องจัดการ POST/redirect ก่อนที่ header.php จะเริ่มส่ง HTML
$contactResult = null;
if ($page === 'contact') {
    secure_session_start('expo_site');
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        $contactResult = contact_submit();
        if ($contactResult['ok']) {
            header('Location: ' . page_url('contact', ['sent' => '1']));
            exit;
        }
    }
}

if (!$notFound) {
    track_page_view($page);
    if ($page === 'news') {
        track_news_view(query_int('id'));   // ยอดเข้าชมข่าวนับจากคนเปิดอ่านจริง
    }
}

require __DIR__ . '/includes/header.php';
require $routes[$page];
require __DIR__ . '/includes/footer.php';

<?php
declare(strict_types=1);

require_once __DIR__ . '/config/site.php';
require_once __DIR__ . '/data/expo_data.php';
require_once __DIR__ . '/lib/request.php';
require_once __DIR__ . '/lib/assets.php';
require_once __DIR__ . '/lib/db.php';
require_once __DIR__ . '/lib/content.php';
require_once __DIR__ . '/lib/security.php';
require_once __DIR__ . '/lib/consent.php';
require_once __DIR__ . '/lib/tracking.php';
require_once __DIR__ . '/lib/contact.php';
require_once __DIR__ . '/lib/richtext.php';
require_once __DIR__ . '/lib/settings.php';
require_once __DIR__ . '/lib/page_texts.php';
require_once __DIR__ . '/lib/registration.php';
require_once __DIR__ . '/lib/member_auth.php';
require_once __DIR__ . '/lib/member_profile.php';
require_once __DIR__ . '/lib/checkin.php';
require_once __DIR__ . '/data/event_info.php';
require_once __DIR__ . '/lib/about.php';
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
    'profile'       => __DIR__ . '/pages/profile.php',
    'checkin'       => __DIR__ . '/pages/checkin.php',
    'register'      => __DIR__ . '/pages/register.php',
    'register-start' => __DIR__ . '/pages/register_start.php',
    'register-form' => __DIR__ . '/pages/register_form.php',
    'register-success' => __DIR__ . '/pages/register_success.php',
    'register-oauth' => __DIR__ . '/pages/register_oauth.php',
    'statistics'    => __DIR__ . '/pages/statistics.php',
    'contact'       => __DIR__ . '/pages/contact.php',
    'cookie-policy' => __DIR__ . '/pages/cookie_policy.php',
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

// การลงทะเบียนและสมาชิกใช้ session สำหรับ CSRF, consent, OAuth state/nonce/PKCE และการยืนยันตัวตน
if (in_array($page, ['login', 'profile', 'checkin', 'register-start', 'register-form', 'register-success', 'register-oauth'], true)
    || isset($_COOKIE['expo_site'])) {
    secure_session_start('expo_site');
}
if (session_status() === PHP_SESSION_ACTIVE && (int) ($_SESSION['member_auth']['id'] ?? 0) > 0) {
    $now = time();
    $lastActivity = (int) ($_SESSION['member_auth']['last_activity']
        ?? $_SESSION['member_auth']['authenticated_at']
        ?? $now);
    if ($lastActivity <= 0 || $now - $lastActivity >= MEMBER_AUTH_IDLE_TIMEOUT_SECONDS) {
        unset($_SESSION['member_auth']);
        $_SESSION['member_auth_message'] = 'session_expired';
        session_regenerate_id(true);
    } else {
        $_SESSION['member_auth']['last_activity'] = $now;
    }
}
if (session_status() === PHP_SESSION_ACTIVE && (int) ($_SESSION['member_auth']['id'] ?? 0) > 0
    && in_array($page, ['register', 'register-start', 'register-form', 'register-success', 'register-oauth'], true)) {
    header('Location: ' . page_url('profile'));
    exit;
}
if ($page === 'profile') {
    $profileAccount = member_auth_current_user();
    if ($profileAccount === null) {
        if (!in_array($_SESSION['member_auth_message'] ?? '', ['unavailable', 'session_expired'], true)) {
            $_SESSION['member_auth_message'] = 'profile_requires_login';
        }
        header('Location: ' . page_url('login'));
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        member_profile_save($profileAccount);
    }
} elseif ($page === 'checkin') {
    $checkinAccount = member_auth_current_user();
    if ($checkinAccount === null) {
        $pendingCode = query_str('code');
        if ($pendingCode !== '') {
            $_SESSION['pending_checkin_code'] = mb_substr($pendingCode, 0, 64, 'UTF-8');
        }
        if (!in_array($_SESSION['member_auth_message'] ?? '', ['unavailable', 'session_expired'], true)) {
            $_SESSION['member_auth_message'] = 'checkin_requires_login';
        }
        header('Location: ' . page_url('login'));
        exit;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        if (!csrf_valid()) {
            $_SESSION['checkin_result'] = [
                'ok' => false,
                'status' => 'invalid',
                'activity' => null,
                'message' => t('คำขอหมดอายุหรือไม่ถูกต้อง กรุณาลองใหม่', 'Request expired or invalid. Please try again.'),
            ];
        } else {
            try {
                $method = post_str('method') === 'qr' ? 'qr' : 'manual';
                $_SESSION['checkin_result'] = checkin_record($checkinAccount, post_str('code'), $method);
            } catch (Throwable $e) {
                error_log('[expo] checkin failed: ' . $e->getMessage());
                $_SESSION['checkin_result'] = [
                    'ok' => false,
                    'status' => 'error',
                    'activity' => null,
                    'message' => t('ระบบเช็กอินยังไม่พร้อม กรุณาลองใหม่ภายหลัง', 'Check-in is temporarily unavailable. Please try again later.'),
                ];
            }
        }
        header('Location: ' . page_url('checkin'));
        exit;
    }
    $qrCodeParam = query_str('code');
    if ($qrCodeParam !== '') {
        try {
            $_SESSION['checkin_result'] = checkin_record($checkinAccount, $qrCodeParam, 'qr');
        } catch (Throwable $e) {
            error_log('[expo] checkin GET failed: ' . $e->getMessage());
            $_SESSION['checkin_result'] = [
                'ok' => false,
                'status' => 'error',
                'activity' => null,
                'message' => t('ระบบเช็กอินยังไม่พร้อม กรุณาลองใหม่ภายหลัง', 'Check-in is temporarily unavailable. Please try again later.'),
            ];
        }
        header('Location: ' . page_url('checkin'));
        exit;
    }
} elseif ($page === 'login' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET'
    && member_auth_current_user() !== null) {
    header('Location: ' . page_url('profile'));
    exit;
}
if ($page === 'login' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    member_auth_handle_post();
}
if ($page === 'register-start' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        registration_start_from_post();
    } catch (Throwable $e) {
        error_log('[expo] registration start failed: ' . $e->getMessage());
        registration_notice_set('เริ่มขั้นตอนลงทะเบียนไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
        registration_redirect_start(1, query_str('lang'));
    }
}
if ($page === 'register-oauth' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    try {
        if (member_auth_oauth_pending()) {
            member_auth_oauth_callback();
        }
        registration_oauth_callback();
    } catch (Throwable $e) {
        error_log('[expo] OAuth callback failed: ' . $e->getMessage());
        if (member_auth_oauth_pending()) {
            member_auth_oauth_redirect('oauth_unavailable');
        }
        $flow = registration_flow();
        $cardIndex = (int) ($flow['card_index'] ?? 1);
        $lang = (string) ($flow['lang'] ?? '');
        unset($_SESSION['registration_oauth'], $_SESSION['registration_flow'], $_SESSION['registration_identity']);
        registration_notice_set('ยืนยันตัวตนไม่สำเร็จ กรุณาเริ่มใหม่หรือลองสร้างบัญชีเอง');
        registration_redirect_start($cardIndex, $lang);
    }
}
if ($page === 'register-form' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $flow = registration_flow();
    $cardIndex = query_int('type', -1);
    if ($flow === null || (int) ($flow['card_index'] ?? -2) !== $cardIndex) {
        registration_redirect_start(array_key_exists($cardIndex, registration_card_types()) ? $cardIndex : 1, query_str('lang'));
    }
    if (!hash_equals((string) ($flow['policy_hash'] ?? ''), registration_policy_hash())) {
        unset($_SESSION['registration_flow'], $_SESSION['registration_identity']);
        registration_notice_set('นโยบายมีการปรับปรุง กรุณาอ่านและรับทราบฉบับปัจจุบันอีกครั้ง');
        registration_redirect_start($cardIndex, (string) ($flow['lang'] ?? ''));
    }
}
if ($page === 'register-success' && ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    registration_submit();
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

consent_drop_analytics_cookies();
if (!$notFound) {
    track_page_view($page);
    if ($page === 'news') {
        track_news_view(query_int('id'));   // ยอดเข้าชมข่าวนับจากคนเปิดอ่านจริง
    }
}

require __DIR__ . '/includes/header.php';
require $routes[$page];
require __DIR__ . '/includes/footer.php';

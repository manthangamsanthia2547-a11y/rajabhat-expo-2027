<?php
declare(strict_types=1);

/** @var string $page  มาจาก index.php */
/** @var string $lang  มาจาก config/site.php */
/** @var bool   $isEn  มาจาก config/site.php */

// Security headers สำหรับหน้าเว็บสาธารณะ (ต้องส่งก่อน HTML)
if (!headers_sent()) {
    header('X-Frame-Options: SAMEORIGIN');
    // script-src 'self': ห้ามใช้ <script> ในหน้า และ onclick/onchange ให้ใส่ JS ใน assets/js/ แทน
    header('Content-Security-Policy: ' . implode('; ', [
        "default-src 'self'",
        "script-src 'self'",
        "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com",
        "font-src 'self' data: https://fonts.gstatic.com",
        "img-src 'self' data: http: https:",
        "media-src 'self'",
        "connect-src 'self'",
        'frame-src https://www.youtube.com https://www.youtube-nocookie.com https://www.facebook.com https://www.tiktok.com https://player.vimeo.com',
        "form-action 'self' https://accounts.google.com",
        "frame-ancestors 'self'",
        "base-uri 'self'",
        "object-src 'none'",
    ]));
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=' . ($page === 'checkin' ? '(self)' : '()') . ', microphone=(), geolocation=()');
}

$navItem = find_nav_item($page);
$pageTitle = ($page === 'not-found'
    ? t('ไม่พบหน้าที่ต้องการ', 'Page not found')
    : ($page === 'cookie-policy' ? t('นโยบายคุกกี้', 'Cookie Policy') : ($navItem ? t($navItem[1], $navItem[2]) : 'Design System'))) . ' | Rajabhat Expo 2027';

$langSwitchHtml = '<div class="lang-switch-shell ml-2 flex shrink-0 items-center gap-0.5 rounded-full p-1" aria-label="' . e(t('ภาษา', 'Language')) . '">'
    . '<a href="' . e(lang_url('th')) . '" title="ภาษาไทย" aria-current="' . (!$isEn ? 'true' : 'false') . '" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-full px-3 text-[13px] font-bold transition-all duration-200 ' . (!$isEn ? 'lang-pill-active' : 'text-[#061b4d]/75 hover:text-[#061b4d]') . '">TH</a>'
    . '<a href="' . e(lang_url('en')) . '" title="English" aria-current="' . ($isEn ? 'true' : 'false') . '" class="inline-flex min-h-9 min-w-9 items-center justify-center rounded-full px-3 text-[13px] font-bold transition-all duration-200 ' . ($isEn ? 'lang-pill-active' : 'text-[#061b4d]/75 hover:text-[#061b4d]') . '">EN</a>'
    . '</div>';

$desktopLinksHtml = '';
$memberSignedIn = session_status() === PHP_SESSION_ACTIVE
    && (int) ($_SESSION['member_auth']['id'] ?? 0) > 0;
foreach (site_menu() as ['page' => $id, 'label' => $menuLabel, 'href' => $menuHref, 'external' => $menuExternal]) {
    if (($memberSignedIn && in_array($id, ['login', 'register'], true))
        || ($id === 'profile' && !$memberSignedIn)) {
        continue;
    }
    // หน้าย่อยของการลงทะเบียน (register-start, register-form, ...) ให้เมนูลงทะเบียนค้างไว้ด้วย
    $active = ($page === $id) || ($id === 'register' && str_starts_with($page, 'register-'));
    $aria = ($active ? ' aria-current="' . ($page === $id ? 'page' : 'true') . '"' : '') . ($menuExternal ? ' target="_blank" rel="noopener"' : '');
    if ($id === 'profile') {
        $profileLabel = $menuLabel;
        $cls = 'nav-link-item inline-flex size-10 items-center justify-center rounded-full border border-[#d6ad68]/50 text-[#061b4d] transition-colors hover:border-[#d6ad68] hover:bg-[#faf7f5] '
            . ($active ? 'nav-link-active' : '');
        $aria .= ' aria-label="' . e($profileLabel) . '" title="' . e($profileLabel) . '"';
        $labelHtml = render_icon('user', 19) . '<span class="sr-only">' . e($profileLabel) . '</span>';
    } else {
        $cls = 'nav-link-item flex min-h-11 items-center rounded-full px-3.5 text-[14.5px] font-semibold whitespace-nowrap '
            . ($active ? 'nav-link-active' : '');
        $labelHtml = e($menuLabel);
    }
    $desktopLinksHtml .= '<a href="' . e($menuHref) . '"' . $aria . ' class="' . $cls . '">' . $labelHtml . '</a>';
}
?><!doctype html>
<html lang="<?= e($lang) ?>"<?= ($mascotScale = mascot_scale()) !== 1.0 ? ' style="--mascot-scale:' . $mascotScale . '"' : '' ?>>
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($pageTitle) ?></title>
  <link rel="icon" type="image/png" href="<?= e(asset_url(MEDIA['favicon'])) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/style.css')) ?>">
<?php
  // Theme CSS is split by topic in assets/css/theme/. Files load in filename order
  // (01-, 02-, ...) and that order matters: later files override earlier ones.
  $themeCss = glob(dirname(__DIR__) . '/assets/css/theme/*.css') ?: [];
  sort($themeCss, SORT_STRING);
  foreach ($themeCss as $cssFile): ?>
  <link rel="stylesheet" href="<?= e(asset_url('assets/css/theme/' . basename($cssFile))) ?>">
<?php endforeach; ?>
<?php if (($coversCss = page_covers_css()) !== ''): /* รูปแบนเนอร์หัวหน้าที่เปลี่ยนจากหลังบ้าน */ ?>
  <style><?= $coversCss ?></style>
<?php endif; ?>
  <?php /* no defer: applies saved text size/contrast before the page is drawn */ ?>
  <script src="<?= e(asset_url('assets/js/a11y-init.js')) ?>"></script>
</head>
<body class="bg-pearl text-[#061b4d]">
  <div id="page-loader" class="page-loader-bar" aria-hidden="true"></div>
  <?php require __DIR__ . '/consent.php'; ?>
  <header class="header-bar sticky top-0 z-30 px-3 py-2.5 sm:px-6 lg:px-8">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:rounded-full focus:bg-[#061b4d] focus:px-4 focus:py-2.5 focus:text-white">
      <?= e(t('ข้ามไปยังเนื้อหา', 'Skip to content')) ?>
    </a>
    <div class="mx-auto flex max-w-[1520px] items-center justify-center">
      <div class="nav-pill-shell border-gradient-gold flex items-center gap-2.5 rounded-full px-5 py-2">
        <a aria-label="<?= e(t('หน้าแรก', 'Home')) ?>" href="<?= e(page_url('')) ?>" class="inline-flex shrink-0 items-center gap-2.5 rounded-full py-1 pr-3 pl-1.5 text-base font-bold text-[#061b4d] transition-colors duration-200 hover:text-[#0b2f83] xl:pr-4">
          <?= render_img(MEDIA['logoRajabhatU'], t('มหาวิทยาลัยราชภัฏ', 'Rajabhat University'), 'header-logo-seal', true) ?>
          <span class="header-logo-divider" aria-hidden="true"></span>
          <?= render_img(MEDIA['logoExpo'], 'Rajabhat Expo 2027 · ราชภัฏเพื่อแผ่นดิน', 'header-logo-expo', true) ?>
        </a>

        <nav aria-label="<?= e(t('เมนูหลัก', 'Main navigation')) ?>" class="hidden items-center gap-1 xl:flex">
          <?= $desktopLinksHtml ?>
          <?= $langSwitchHtml ?>
        </nav>

        <button
          id="mobile-menu-btn"
          type="button"
          class="grid size-10 place-items-center rounded-full border border-[#d6ad68]/40 bg-[#faf7f5] text-[#061b4d] transition-all duration-200 hover:border-[#d6ad68] active:scale-95 xl:hidden"
          aria-expanded="false"
          aria-controls="mobile-nav"
          aria-label="<?= e(t('เปิดเมนู', 'Open menu')) ?>"
        >
          <span id="mobile-icon-open"><?= render_icon('menu', 20) ?></span>
          <span id="mobile-icon-close" class="hidden"><?= render_icon('close', 20) ?></span>
        </button>
      </div>
    </div>

    <nav
      id="mobile-nav"
      aria-label="<?= e(t('เมนูหลัก', 'Main navigation')) ?>"
      class="mx-auto mt-2.5 hidden max-h-[75vh] max-w-[1440px] overflow-auto rounded-[22px] border border-[#d6ad68]/35 bg-white p-4 shadow-[0_18px_40px_-10px_rgba(6, 27, 77,0.18)] xl:hidden"
    >
      <div class="grid grid-cols-2 gap-1.5">
        <?= $desktopLinksHtml ?>
        <div class="col-span-2 mt-2 flex items-center justify-between border-t border-[#d6ad68]/25 pt-3">
          <span class="text-xs font-semibold text-[#425175]"><?= e(t('เลือกภาษา', 'Language')) ?></span>
          <?= $langSwitchHtml ?>
        </div>
      </div>
    </nav>
  </header>
  <main id="main" tabindex="-1">

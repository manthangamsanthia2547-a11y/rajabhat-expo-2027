<?php
declare(strict_types=1);

/**
 * True for links to the previous event's website (regionalresearchexpo14).
 * The new site must not send visitors there, so pages hide these links.
 */
function is_legacy_url(string $url): bool
{
    $host = strtolower((string) parse_url(trim($url), PHP_URL_HOST));
    return $host !== '' && str_contains($host, 'regionalresearchexpo14');
}

function matches_query(string $q, string ...$haystacks): bool
{
    $q = trim($q);
    if ($q === '') {
        return true;
    }
    // เลขไทยกับเลขอารบิกค้นหาเจอกันได้ (เนื้อหาเดิมบางส่วนเป็นเลขไทย)
    $q = thai_digits($q);
    $joined = thai_digits(implode(' ', $haystacks));
    if (function_exists('mb_stripos')) {
        return mb_stripos($joined, $q, 0, 'UTF-8') !== false;
    }
    return stripos($joined, $q) !== false;
}

function render_btn(
    string $href,
    string $label,
    string $variant = 'primary',
    string $icon = 'arrow',
    string $size = 'md',
    bool $pill = false
): string {
    $radius = $pill
        ? 'rounded-full'
        : (($variant === 'gold' || $variant === 'primary')
            ? ($size === 'lg' ? 'rounded-[22px]' : 'rounded-[20px]')
            : ($size === 'lg' ? 'rounded-[20px]' : 'rounded-[18px]'));

    $sizingMap = [
        'sm' => 'min-h-[42px] px-5 py-2 text-sm',
        'md' => 'min-h-[46px] px-6 py-2.5 text-sm',
        'lg' => 'min-h-[54px] px-8 py-3.5 text-[15px]',
    ];
    $styleMap = [
        'primary' => 'btn-primary',
        'dark'    => 'btn-dark',
        'gold'    => 'btn-gold',
        'light'   => 'btn-light',
        'outline' => 'btn-outline',
        'white'   => 'btn-white',
    ];

    $sizing = $sizingMap[$size] ?? $sizingMap['md'];
    $style  = $styleMap[$variant] ?? $styleMap['primary'];
    $iconHtml = $icon !== '' ? render_icon($icon, $size === 'lg' ? 18 : 17) : '';
    $isExt = str_starts_with($href, 'http://') || str_starts_with($href, 'https://');
    $extAttrs = $isExt ? ' target="_blank" rel="noopener"' : '';

    return '<a href="' . e($href) . '"' . $extAttrs . ' class="btn-soft ' . $radius . ' ' . $sizing . ' ' . $style . '">'
        . e($label) . $iconHtml . '</a>';
}

function render_img(?string $src, string $alt = '', string $className = '', bool $eager = false): string
{
    $resolved = resolve_media($src);
    if ($resolved === '') {
        return '<div class="flex min-h-20 flex-col items-center justify-center gap-2 bg-[#faf7f5] px-3 text-center text-xs font-medium text-[#425175] ' . e($className) . '">'
            . render_icon('photo', 22)
            . '<span>' . e(t('พื้นที่สำหรับรูปภาพ', 'Image placeholder')) . '</span>'
            . '</div>';
    }
    $loading = $eager ? 'eager' : 'lazy';
    return '<img src="' . e($resolved) . '" alt="' . e($alt) . '" loading="' . $loading . '" class="' . e($className) . '">';
}

function render_section_head(string $title, string $kicker, string $rightHtml = '', bool $center = false): string
{
    $outer = 'mb-7 ' . ($center ? 'text-center' : 'flex flex-wrap items-end justify-between gap-4');
    $kickerClass = 'kicker-gold mb-2 flex items-center gap-2.5 text-sm font-bold tracking-[.14em] uppercase ' . ($center ? 'justify-center' : '');

    return '<div class="' . $outer . '">'
        . '<div>'
        . '<div class="' . $kickerClass . '"><span class="text-gold-champagne">' . render_diamond(15) . '</span>' . e($kicker) . ($center ? '<span class="text-gold-champagne">' . render_diamond(15) . '</span>' : '') . '</div>'
        . '<h2 class="text-imperial text-[clamp(1.65rem,3vw,2.5rem)] leading-tight font-extrabold">' . e($title) . '</h2>'
        . '</div>'
        . $rightHtml
        . '</div>';
}

function render_search_field(string $value = ''): string
{
    return '<label class="text-royal-ink block min-w-0 flex-1 text-sm font-bold">'
        . '<span class="mb-1.5 block">' . e(t('ค้นหา', 'Search')) . '</span>'
        . '<span class="search-field-wrap relative block">'
        . '<span class="search-field-icon text-lavender pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2">' . render_icon('search', 18) . '</span>'
        . '<input type="search" name="q" value="' . e($value) . '" placeholder="' . e(t('พิมพ์คำค้นแล้วกด Enter…', 'Enter a keyword…')) . '" class="' . FIELD_CLASS . ' search-field-input pl-11">'
        . '<kbd class="search-kbd" aria-hidden="true" title="' . e(t('กด / เพื่อค้นหา', 'Press / to search')) . '">/</kbd>'
        . '<button type="button" class="search-clear" aria-label="' . e(t('ล้างคำค้น', 'Clear search')) . '" tabindex="-1">&times;</button>'
        . '</span>'
        . '</label>';
}

function render_select_field(array $options, string $selected = ''): string
{
    $opts = '<option value="">' . e(t('ทั้งหมด', 'All categories')) . '</option>';
    foreach ($options as $opt) {
        $sel = ($opt === $selected) ? ' selected' : '';
        $opts .= '<option value="' . e($opt) . '"' . $sel . '>' . e(cat_label($opt)) . '</option>';
    }
    return '<label class="block min-w-0 text-sm font-bold text-[#061b4d]">'
        . '<span class="mb-1.5 block">' . e(t('หมวดหมู่', 'Category')) . '</span>'
        . '<select name="cat" data-auto-submit class="' . FIELD_CLASS . ' filter-select sm:min-w-[190px]">' . $opts . '</select>'
        . '</label>';
}

function render_empty_state(bool $noData = false): string
{
    if ($noData) {
        return '<div role="status" class="' . PANEL_CLASS . ' coming-soon-state">'
            . '<span class="highlight-medallion highlight-medallion-sm">' . render_icon('cal', 20) . '</span>'
            . '<p class="coming-soon-title">' . e(t('ข้อมูลจะประกาศเร็ว ๆ นี้', 'Coming soon')) . '</p>'
            . '<p class="coming-soon-desc">' . e(t('ทีมงานกำลังเตรียมข้อมูลของงาน Rajabhat Expo 2027 โปรดติดตามอีกครั้ง', 'We are preparing the Rajabhat Expo 2027 details. Please check back soon.')) . '</p>'
            . '</div>';
    }
    return '<p role="status" class="' . PANEL_CLASS . ' p-6 text-sm text-[#425175]">'
        . e(t('ไม่พบรายการที่ตรงกับคำค้นหา ลองปรับคำค้นหรือตัวกรองใหม่อีกครั้ง', 'No matching items found. Try adjusting your search or filter.'))
        . '</p>';
}

function render_highlights(bool $about = false): string
{
    global $isEn, $lang;
    $data = expo_data();
    $items = $about ? ($data['activities'] ?? []) : ($data['highlights'] ?? []);
    $icons = ['mic', 'flask', 'people', 'grad', 'trophy', 'star'];

    $html = '<div class="highlights-grid">';
    foreach ($items as $i => $item) {
        $icon = $icons[$i % count($icons)];
        $enTitle = HI_EN_TITLES[$i] ?? '';
        $enDesc  = $about ? ($item['desc'] ?? '') : (HI_EN_DESCS[$i] ?? ($item['desc'] ?? ''));

        // มีลิงก์ = กดได้ทั้งการ์ด (ลิงก์อยู่ที่หัวข้อ แล้วขยายพื้นที่กดด้วย CSS) · หน้าในเว็บคงภาษาที่ผู้ชมเลือก
        $title = e(t($item['title'] ?? '', $enTitle ?: ($item['title'] ?? '')));
        $url = (string) ($item['url'] ?? '');
        if ($url !== '') {
            $external = (bool) preg_match('#^https?://#i', $url);
            if ($lang !== 'th' && str_starts_with($url, 'index.php') && !str_contains($url, 'lang=')) {
                $url .= (str_contains($url, '?') ? '&' : '?') . 'lang=' . $lang;
            }
            $title = '<a class="highlight-link" href="' . e($url) . '"' . ($external ? ' target="_blank" rel="noopener noreferrer"' : '') . '>' . $title . '</a>';
        }

        $html .= '<div class="' . PANEL_CLASS . ' card-soft-hover highlight-card">'
            . '<span class="highlight-medallion">' . render_icon($icon, 24) . '</span>'
            . '<h3 class="text-royal-ink text-[18.5px] leading-snug font-bold">' . $title . '</h3>'
            . (!$about && !$isEn && $enTitle !== '' ? '<p class="highlight-en-label">' . e($enTitle) . '</p>' : '')
            . '<div class="highlight-diamond-rule" aria-hidden="true"><span></span><svg width="10" height="10" viewBox="0 0 10 10" fill="none"><path d="M5 0.8L9.2 5L5 9.2L0.8 5Z" stroke="#d6ad68" stroke-width="1" fill="#fffaf0"/></svg><span></span></div>'
            . '<p class="highlight-desc">' . e(t($item['desc'] ?? '', $enDesc)) . '</p>'
            . '</div>';
    }
    return $html . '</div>';
}

function render_news_card(array $item): string
{
    $id = (string) ($item['id'] ?? '');
    $url = page_url('news', ['id' => $id]);
    $catRaw = (string) ($item['cat'] ?? 'ทั่วไป');
    $cat = cat_label($catRaw);
    $dateRaw = (string) ($item['date'] ?? '');
    // Keep compact date on the pill (strip time if long)
    $dateShort = preg_replace('/\s+\d{2}:\d{2}\s*น\.?$/u', '', $dateRaw) ?: $dateRaw;
    $title = (string) ($item['title'] ?? '');
    $desc = (string) ($item['desc'] ?? '');
    $imgSrc = resolve_media($item['img'] ?? '');   // ข่าวที่ไม่มีรูป: ไม่ใส่รูปอื่นแทน

    $catIconMap = [
        'ประชาสัมพันธ์' => 'mic',
        'นิทรรศการ'    => 'star',
        'กิจกรรม'       => 'trophy',
        'ประชุมเสวนา'  => 'grad',
        'ประกาศ'       => 'file',
        'พิธีการ'      => 'people',
        'ทั่วไป'       => 'star',
    ];
    $catIcon = $catIconMap[$catRaw] ?? 'star';

    return '<article class="' . PANEL_CLASS . ' card-soft-hover news-card group flex min-w-0 flex-col overflow-hidden">'
        . ($imgSrc !== ''
            ? '<a href="' . e($url) . '" class="media-zoom-frame relative block overflow-hidden bg-[#f0f1f4]">'
                . render_img($imgSrc, (string) ($item['alt'] ?? $title), 'news-thumb-img')
                . '<span class="news-date-pill">' . render_icon('cal', 13) . '<span>' . e($dateShort) . '</span></span>'
                . '</a>'
            : '')
        . '<div class="flex flex-1 flex-col p-5">'
        . ($imgSrc === '' && $dateShort !== '' ? '<p class="text-muted-plum mb-2 flex items-center gap-1.5 text-sm font-bold">' . render_icon('cal', 14) . e($dateShort) . '</p>' : '')
        . '<h3 class="text-royal-ink text-[17px] leading-snug font-bold"><a class="transition-colors duration-200 hover:text-[#2b4990]" href="' . e($url) . '">' . e($title) . '</a></h3>'
        . '<p class="highlight-desc mt-2 line-clamp-2 text-[13.5px]">' . e($desc) . '</p>'
        . '<div class="news-card-footer mt-auto flex items-center justify-between gap-2 pt-3.5">'
        . '<span class="news-cat-label inline-flex items-center gap-1.5 text-xs font-semibold">' . render_icon($catIcon, 15) . '<span>' . e($cat) . '</span></span>'
        . '<a href="' . e($url) . '" aria-label="' . e(t('อ่านเพิ่มเติม: ', 'Read more: ') . $title) . '" class="news-arrow-circle">' . render_icon('arrow', 15) . '</a>'
        . '</div></div></article>';
}

function render_registration_grid(): string
{
    $data = expo_data();
    $items = $data['registration'] ?? [];
    $icons = ['trophy', 'grad', 'people', 'flask'];

    $html = '<div class="reg-grid">';
    foreach ($items as $i => $r) {
        $url = trim((string) ($r['url'] ?? ''));
        $slot = array_key_exists('slot', $r) ? $r['slot'] : $i;   // แบบฟอร์มที่ผูกกับการ์ด ไม่ใช่ลำดับการ์ด
        $isOpen = ($url !== '' && $slot !== null);
        $badgeCls = $isOpen ? 'badge-gold-soft badge-open' : 'badge-closed';
        $statusText = $isOpen
            ? t('เปิดรับสมัคร', 'Registration open')
            : t('เต็มแล้ว · ปิดรับสมัคร', 'Full · Registration closed');

        $html .= '<article class="' . PANEL_CLASS . ' card-soft-hover flex flex-col items-center p-6 text-center">'
            . '<span class="highlight-medallion">' . render_icon($icons[($slot ?? $i) % count($icons)], 23) . '</span>'
            . '<h3 class="text-royal-ink text-lg font-bold">' . e(t($r['title'] ?? '', REG_EN_TITLES[$i] ?? ($r['title'] ?? ''))) . '</h3>'
            . '<div class="highlight-diamond-rule" aria-hidden="true"><span></span><svg width="10" height="10" viewBox="0 0 10 10" fill="none"><path d="M5 0.8L9.2 5L5 9.2L0.8 5Z" stroke="#d6ad68" stroke-width="1" fill="#fffaf0"/></svg><span></span></div>'
            . '<p class="highlight-desc mb-5">' . e(t($r['desc'] ?? '', REG_EN_DESCS[$i] ?? ($r['desc'] ?? ''))) . '</p>'
            . '<div class="mt-auto w-full">'
            . '<span class="inline-block rounded-full px-3.5 py-1 text-xs font-bold ' . $badgeCls . '">' . e($statusText) . '</span>'
            . ($isOpen ? '<div class="mt-3.5">' . render_btn(page_url('register-start', ['type' => (string) $slot]), t('ไปยังระบบลงทะเบียน', 'Go to registration form'), 'outline', 'arrow') . '</div>' : '')
            . '</div></article>';
    }
    return $html . '</div>';
}

function render_stats_band(): string
{
    $data = expo_data();
    $stats = $data['stats'] ?? [];
    if (empty($stats)) {
        return '';
    }
    $bandItems = [
        ['value' => $stats[0]['value'] ?? '', 'th' => $stats[0]['label'] ?? 'ผู้ลงทะเบียนทั้งหมด', 'en' => 'Total registrations'],
        ['value' => $stats[1]['value'] ?? '',    'th' => $stats[1]['label'] ?? 'นำเสนองานวิจัย',     'en' => 'Research presenters'],
        ['value' => $stats[2]['value'] ?? '', 'th' => $stats[2]['label'] ?? 'ผู้เข้าร่วมงาน',       'en' => 'Attendees'],
        ['value' => $stats[3]['value'] ?? '',    'th' => $stats[3]['label'] ?? 'ผลงานที่อนุมัติแล้ว',  'en' => 'Approved submissions'],
    ];

    $cards = '';
    foreach ($bandItems as $x) {
        $cards .= '<div class="stat-glass-card rounded-[18px] px-5 py-4 backdrop-blur-[2px]">'
            . '<div class="font-display text-gold-soft text-4xl">' . e($x['value']) . '</div>'
            . '<p class="text-pearl mt-2 text-sm">' . e(t($x['th'], $x['en'])) . '</p>'
            . '</div>';
    }

    return '<section class="bg-royal-band thai-lattice-royal relative overflow-hidden py-13 text-white">'
        . render_kanok_corners('gold', true)
        . render_weave('top-0 right-0 w-[400px] text-gold-champagne opacity-20')
        . '<div class="' . WRAP_CLASS . ' relative z-10">'
        . '<div class="mb-7 flex flex-wrap items-center justify-between gap-3">'
        . '<div><p class="text-gold-champagne mb-1 text-sm font-bold tracking-widest uppercase">Event Statistics</p>'
        . '<h2 class="text-2xl font-bold text-white">' . e(t('สถิติผู้เข้าร่วมงาน', 'Registration Statistics')) . '</h2></div>'
        . render_btn(page_url('statistics'), t('ดูสถิติทั้งหมด', 'View full statistics'), 'light')
        . '</div>'
        . '<div class="stats-grid">' . $cards . '</div>'
        . '</div></section>';
}

function render_content_list(array $items): string
{
    $html = '<div class="' . PANEL_CLASS . ' divide-gold-soft">';
    foreach ($items as $i => $x) {
        $num = str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT);
        $html .= '<article class="flex gap-4 p-5">'
            . '<span class="font-display text-gold-champagne text-xl font-bold">' . $num . '</span>'
            . '<div>'
            . '<h3 class="text-royal-ink font-bold">' . e($x['title'] ?? '') . '</h3>'
            . '<p class="highlight-desc mt-1 whitespace-pre-line">' . e($x['desc'] ?? '') . '</p>'
            . '</div></article>';
    }
    return $html . '</div>';
}

/** เบอร์โทร อีเมล ฯลฯ จากตั้งค่าเว็บไซต์ › ข้อมูลติดต่อ · ช่องที่ไม่ได้กรอกไม่แสดง ($c = site_contact()) */
function render_contact_lines(array $c, string $className): string
{
    $rows = [];
    foreach (array_filter(array_map('trim', explode(',', $c['contact_phone']))) as $tel) {
        $rows[] = [t('โทร.', 'Tel.') . ' ' . $tel, 'tel:' . preg_replace('/[^\d+]/', '', $tel)];
    }
    if ($c['contact_email'] !== '') {
        $rows[] = [$c['contact_email'], 'mailto:' . $c['contact_email']];
    }
    foreach (['contact_facebook' => 'Facebook', 'contact_line' => 'LINE', 'contact_website' => t('เว็บไซต์หน่วยงาน', 'Website'), 'map_url' => t('แผนที่', 'Map')] as $k => $label) {
        if ($c[$k] !== '') {
            $rows[] = [$label, $c[$k]];
        }
    }
    $h = '';
    foreach ($rows as [$label, $href]) {
        $h .= '<li><a href="' . e($href) . '"' . (str_starts_with($href, 'http') ? ' target="_blank" rel="noopener"' : '') . '>' . e($label) . '</a></li>';
    }
    if ($c['office_hours'] !== '') {
        $h .= '<li>' . e($c['office_hours']) . '</li>';
    }
    return $h !== '' ? '<ul class="' . e($className) . '">' . $h . '</ul>' : '';
}

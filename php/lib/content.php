<?php
declare(strict_types=1);

/**
 * แปลงข้อมูลจากฐานข้อมูลให้อยู่ในรูปแบบเดียวกับ expo_data.json
 * หน้า pages/*.php และ lib/queries.php จึงไม่ต้องรู้ว่าข้อมูลมาจาก DB หรือ JSON
 */

function content_decode_list(?string $json): array
{
    if ($json === null || trim($json) === '') {
        return [];
    }
    $d = json_decode($json, true);
    return is_array($d) ? $d : [];
}

/** ภาษาของเนื้อหาที่ผู้เข้าชมเลือก: th | en | zh */
function content_lang(): string
{
    $l = $_GET['lang'] ?? '';
    return is_string($l) && in_array($l, ['en', 'zh'], true) ? $l : 'th';
}

/** ค่าในภาษาที่เลือก ถ้าเว้นว่างใช้ภาษาไทย */
function content_pick(array $r, string $col, string $lang): string
{
    if ($lang !== 'th') {
        $v = (string) ($r[$col . '_' . $lang] ?? '');
        if (trim($v) !== '') {
            return $v;
        }
    }
    return (string) ($r[$col] ?? '');
}

/** คำอธิบายรูป (alt): ใช้ที่แอดมินกรอก ถ้าว่างหรือเป็นภาษาอื่นใช้ชื่อรายการในภาษานั้น */
function content_alt(array $r, string $titleCol, string $lang): string
{
    $alt = $lang === 'th' ? trim((string) ($r['image_alt'] ?? '')) : '';
    return $alt !== '' ? $alt : content_pick($r, $titleCol, $lang);
}

/** ข้อความย่อจากเนื้อหาข่าว (ตัด HTML และช่องว่างซ้ำ) ใช้บนการ์ดข่าวแทนคำอธิบายสั้นที่ต้องกรอกเอง */
function news_excerpt(string $body, int $len = 160): string
{
    $text = preg_replace('/<(br|\/p|\/div|\/li|\/h[1-6])\b[^>]*>/i', ' ', $body) ?? $body;
    $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    return mb_strlen($text) > $len ? rtrim(mb_substr($text, 0, $len)) . '…' : $text;
}

/** @return array<string, array> คีย์ที่ DB เป็นเจ้าของ: news, speakers, docs, schedule, exhibition, conference */
function db_content_arrays(): array
{
    $out = [];
    $lg = content_lang();

    $news = [];
    foreach (db_all('SELECT * FROM news WHERE published = 1 ORDER BY sort_order ASC, id DESC') as $r) {
        $body = content_pick($r, 'body', $lg);
        $news[] = [
            'id'     => (string) $r['id'],
            'url'    => $r['url'],
            'title'  => content_pick($r, 'title', $lg),
            'desc'   => news_excerpt($body),   // ไม่ใช้คอลัมน์ description แล้ว (ข้อมูลเดิมยังเก็บไว้)
            'cat'    => $r['category'],
            'date'   => $r['date_label'],
            'views'  => (string) $r['views'],
            'img'    => $r['image'],
            'alt'    => content_alt($r, 'title', $lg),
            'body'   => $body,
            'links'  => content_decode_list($r['links']),
            'images' => content_decode_list($r['images']),
        ];
    }
    $out['news'] = $news;

    $speakers = [];
    foreach (db_all('SELECT * FROM speakers WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $speakers[(int) $r['id']] = [
            'name'  => content_pick($r, 'name', $lg),
            'pos'   => content_pick($r, 'position', $lg),
            'org'   => content_pick($r, 'organization', $lg),
            'topic' => content_pick($r, 'topic', $lg),
            'bio'   => content_pick($r, 'bio', $lg),
            'img'   => $r['image'],
            'alt'   => content_alt($r, 'name', $lg),
        ];
    }
    $out['speakers'] = $speakers;

    $docs = [];
    foreach (db_all('SELECT * FROM documents WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $docs[] = [
            'title' => content_pick($r, 'title', $lg),
            'desc'  => content_pick($r, 'description', $lg),
            'meta'  => $r['meta'],
            'url'   => $r['url'],
            'cat'   => $r['category'],
        ];
    }
    $out['docs'] = $docs;

    foreach (['schedule', 'exhibition', 'conference'] as $type) {
        $out[$type] = [];
    }
    foreach (db_all('SELECT * FROM events WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $type = (string) $r['type'];
        $out[$type][] = [
            'day'   => (int) $r['day'],
            'time'  => $r['time_text'],
            'title' => content_pick($r, 'title', $lg),
            'cat'   => $r['category'],
            'venue' => content_pick($r, 'venue', $lg),
            'host'  => content_pick($r, 'host', $lg),
            'desc'  => content_pick($r, 'description', $lg),
            'img'   => resolve_media((string) ($r['image'] ?? '')) !== '' ? (string) $r['image'] : ($type === 'exhibition' && (string) ($r['image'] ?? '') !== '' ? EXHIBITION_POSTER : ''),
            'alt'   => content_alt($r, 'title', $lg),
        ];
    }
    $videos = [];
    foreach (db_all('SELECT * FROM videos WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
        $video = video_parse((string) ($r['platform'] ?? 'youtube'), (string) $r['youtube']);
        if ($video !== null) {
            // youtube = รหัสวิดีโอ ('' ถ้าเป็นแพลตฟอร์มอื่น) · embed = URL สำหรับ iframe ('' = เปิดเป็นลิงก์เท่านั้น)
            $videos[] = ['title' => content_pick($r, 'title', $lg), 'desc' => content_pick($r, 'description', $lg), 'platform' => $r['platform'] ?? 'youtube',
                'youtube' => youtube_id($video['url']), 'url' => $video['url'], 'embed' => $video['embed']];
        }
    }
    $out['videos'] = $videos;

    // ไฮไลต์หน้าแรก / ประเภทการลงทะเบียน / ประเด็นวิจัย (content_items, schema v5)
    // แยก try ไว้: ถ้าตารางนี้มีปัญหา เนื้อหาส่วนอื่นยังมาจาก DB และส่วนนี้ใช้ JSON เดิม
    try {
        $groups = ['highlight' => 'highlights', 'registration' => 'registration', 'theme' => 'themes'];
        $lists = array_fill_keys(array_values($groups), []);
        $en = ['highlights' => [], 'registration' => []];
        foreach (db_all('SELECT * FROM content_items WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
            $key = $groups[$r['type']] ?? null;
            if ($key === null) {
                continue;
            }
            $item = ['title' => content_pick($r, 'title', $lg), 'desc' => content_pick($r, 'description', $lg)];
            if ($key === 'highlights') {
                $item['url'] = trim((string) $r['url']);   // กดการ์ดแล้วไปที่ ('' = ไม่มีลิงก์)
            } elseif ($key === 'registration') {
                $item['url'] = (string) $r['url'];
                // หมายเลขแบบฟอร์มที่ผูกกับการ์ดนี้ (null = ยังไม่ได้เลือกแบบฟอร์ม) ไม่เปลี่ยนตามลำดับหรือการซ่อนการ์ด
                $slot = array_search((string) ($r['code'] ?? ''), REGISTRATION_FORM_CODES, true);
                $item['slot'] = $slot === false ? null : $slot;
            }
            $lists[$key][] = $item;
            if ($key === 'highlights') {
                // ชื่อภาษาอังกฤษว่างได้ (ไม่แสดงบรรทัดรอง) · คำอธิบายใช้ภาษาไทยแทน
                $en[$key][] = [trim((string) $r['title_en']), content_pick($r, 'description', 'en')];
            } elseif ($key === 'registration') {
                $en[$key][] = [content_pick($r, 'title', 'en'), content_pick($r, 'description', 'en')];
            }
        }
        $out += $lists;
        $out['_en'] = $en;
    } catch (Throwable $e) {
        error_log('[expo] content_items: ' . $e->getMessage());
    }

    // สถิติ (stat_items / stat_groups, schema v6) — รูปแบบเดียวกับ stats / statGroups ใน JSON เดิม
    try {
        $stats = [];
        foreach (db_all('SELECT * FROM stat_items WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
            $stats[] = ['value' => (string) $r['value'], 'label' => content_pick($r, 'label', $lg)];
        }
        $groups = [];
        foreach (db_all('SELECT * FROM stat_groups WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
            $rows = [];
            foreach (content_decode_list($r['items']) as $row) {
                if (is_array($row) && isset($row[0], $row[1])) {
                    $rows[] = [(string) $row[0], (string) (int) $row[1]];
                }
            }
            $groups[] = ['title' => content_pick($r, 'title', $lg), 'rows' => $rows];
        }
        $out['stats'] = $stats;
        $out['statGroups'] = $groups;
    } catch (Throwable $e) {
        error_log('[expo] stats: ' . $e->getMessage());
    }
    return $out;
}

/** รหัสวิดีโอ YouTube จากลิงก์ (watch?v= / youtu.be / embed / shorts) หรือ '' ถ้าไม่ใช่ลิงก์ YouTube */
function youtube_id(string $url): string
{
    $url = trim($url);
    if (!preg_match('#^https?://(?:www\.|m\.)?(?:youtube\.com|youtube-nocookie\.com|youtu\.be)/#i', $url)) {
        return '';
    }
    if (preg_match('#(?:[?&]v=|youtu\.be/|/embed/|/shorts/|/live/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])#', $url, $m)) {
        return $m[1];
    }
    return '';
}

/**
 * สไลด์แบนเนอร์หน้าแรก: จากแอดมิน (เฉพาะที่แสดง) — ถ้าไม่มี/ใช้ DB ไม่ได้ ใช้ HERO_BANNERS เดิม
 * @return array<int, array{src: string, mobileSrc: string, altTH: string, altEN: string}>
 */
/**
 * ชื่อหมวดหมู่ข่าวแต่ละภาษาที่แอดมินตั้งไว้ (schema v7) — [ชื่อไทย => ['en' => ..., 'zh' => ...]]
 * DB ใช้ไม่ได้ → [] (cat_label() จะใช้ CAT_EN_MAP แทน)
 */
function db_category_names(): array
{
    static $map = null;
    if ($map !== null) {
        return $map;
    }
    $map = [];
    if (db_content_ready()) {
        try {
            foreach (db_all('SELECT name, name_en, name_zh FROM news_categories') as $r) {
                $map[(string) $r['name']] = ['en' => trim((string) $r['name_en']), 'zh' => trim((string) $r['name_zh'])];
            }
        } catch (Throwable $e) {
            error_log('[expo] category names: ' . $e->getMessage());
        }
    }
    return $map;
}

function site_banners(): array
{
    if (db_content_ready()) {
        try {
            $lg = content_lang();
            $slides = [];
            foreach (db_all('SELECT * FROM banners WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
                if (resolve_media((string) $r['image']) === '') {
                    continue;   // ไม่มีรูปหรือไฟล์หาย · ถ้าหายทุกรูปใช้ HERO_BANNERS ด้านล่าง
                }
                // คำอธิบายภาพ (alt) ไม่บังคับ: ถ้าว่างใช้ชื่องาน
                $site = defined('SITE') ? SITE : SITE_DEFAULTS;
                $altTH = content_pick($r, 'title', $lg);
                $altEN = trim((string) $r['title_en']) !== '' ? (string) $r['title_en'] : (string) $r['title'];
                $slides[] = [
                    'src'       => resolve_media((string) $r['image']),
                    'mobileSrc' => '',   // ภาพเดียวใช้ทุกขนาดจอ (ไม่ใช้ image_mobile แล้ว)
                    'url'       => trim((string) ($r['link_url'] ?? '')),   // ลิงก์เมื่อคลิกสไลด์ ('' = ไม่มีลิงก์)
                    'altTH'     => $altTH !== '' ? $altTH : (string) ($site['titleTH'] ?? ''),
                    'altEN'     => $altEN !== '' ? $altEN : (string) ($site['titleEN'] ?? ''),
                ];
            }
            if ($slides !== []) {
                return $slides;
            }
        } catch (Throwable $e) {
            error_log('[expo] site_banners: ' . $e->getMessage());
        }
    }
    return HERO_BANNERS;
}

/**
 * เมนูหลักของเว็บ (แก้ที่หลังบ้าน เมนู "เมนูเว็บไซต์") — ใช้ฐานข้อมูลไม่ได้ให้ใช้ NAV_ITEMS
 * @return list<array{page: ?string, label: string, href: string, external: bool}> page = null คือลิงก์ที่ใส่เอง
 */
function site_menu(): array
{
    $lg = content_lang();
    if (db_content_ready()) {
        try {
            $out = [];
            foreach (db_all('SELECT * FROM menu_items WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
                $label = content_pick($r, 'title', $lg);
                if ($r['page'] !== 'url') {
                    $page = $r['page'] === 'home' ? '' : (string) $r['page'];
                    $out[] = ['page' => $page, 'label' => $label, 'href' => page_url($page), 'external' => false];
                    continue;
                }
                $href = trim((string) $r['url']);
                if ($href === '') {
                    continue;
                }
                // ลิงก์หน้าในเว็บนี้: คงภาษาที่ผู้ชมเลือกไว้
                if ($lg !== 'th' && str_starts_with($href, 'index.php') && !str_contains($href, 'lang=')) {
                    $href .= (str_contains($href, '?') ? '&' : '?') . 'lang=' . $lg;
                }
                $out[] = ['page' => null, 'label' => $label, 'href' => $href, 'external' => (bool) preg_match('#^https?://#i', $href)];
            }
            return $out;
        } catch (Throwable $e) {
            error_log('[expo] site_menu: ' . $e->getMessage());
        }
    }
    return array_map(
        static fn (array $i): array => ['page' => $i[0], 'label' => t($i[1], $i[2]), 'href' => page_url($i[0]), 'external' => false],
        array_slice(NAV_ITEMS, 0, NAV_MENU_COUNT)
    );
}

/**
 * ช่องทางติดต่อที่มี QR Code สำหรับส่วนท้ายเว็บ (แก้ที่หลังบ้าน เมนู "ช่องทางติดต่อ (QR)")
 * @return list<array{title: string, url: string, image: string, alt: string}>
 */
function site_channels(): array
{
    if (!db_content_ready()) {
        return [];
    }
    $lg = content_lang();
    $out = [];
    try {
        foreach (db_all('SELECT * FROM contact_channels WHERE published = 1 ORDER BY sort_order ASC, id ASC') as $r) {
            $image = resolve_media((string) $r['image']);
            if ($image === '' || (!preg_match('#^https?://#i', $image) && !is_file(dirname(__DIR__) . '/' . ltrim($image, '/')))) {
                continue;   // ไม่มีไฟล์รูป: ไม่แสดงกรอบ QR ว่าง
            }
            $title = content_pick($r, 'title', $lg);
            $alt = $lg === 'th' ? trim((string) $r['image_alt']) : '';
            $out[] = ['title' => $title, 'url' => trim((string) $r['url']), 'image' => $image, 'alt' => $alt !== '' ? $alt : 'QR Code ' . $title];
        }
    } catch (Throwable $e) {
        error_log('[expo] site_channels: ' . $e->getMessage());
    }
    return $out;
}

/** แพลตฟอร์มวิดีโอ: key => [ชื่อ, ตัวอย่างลิงก์] */
const VIDEO_PLATFORMS = [
    'youtube'  => ['YouTube', 'https://www.youtube.com/watch?v=...'],
    'facebook' => ['Facebook', 'https://www.facebook.com/.../videos/...'],
    'tiktok'   => ['TikTok', 'https://www.tiktok.com/@.../video/...'],
    'vimeo'    => ['Vimeo', 'https://vimeo.com/...'],
];

/**
 * ตรวจลิงก์วิดีโอว่าตรงกับแพลตฟอร์มที่เลือก
 * @return ?array{url: string, embed: string} null = ลิงก์ไม่ถูกต้อง
 */
function video_parse(string $platform, string $url): ?array
{
    $url = trim($url);
    if (!preg_match('#^https?://[^\s<>"\'\\\\]+$#i', $url)) {
        return null;
    }
    switch ($platform) {
        case 'youtube':
            $id = youtube_id($url);
            return $id === '' ? null : ['url' => 'https://www.youtube.com/watch?v=' . $id, 'embed' => 'https://www.youtube-nocookie.com/embed/' . $id];
        case 'facebook':
            $ok = preg_match('#^https?://(?:(?:www|m|web)\.)?facebook\.com/(?:[^?\#]+/videos/|watch/?\?|reel/|share/[vr]/|video\.php\?)#i', $url)
                || preg_match('#^https?://fb\.watch/\w#i', $url);
            return $ok ? ['url' => $url, 'embed' => 'https://www.facebook.com/plugins/video.php?href=' . rawurlencode($url)] : null;
        case 'tiktok':
            if (preg_match('#^https?://(?:(?:www|m)\.)?tiktok\.com/(@[\w.-]+)/video/(\d+)#i', $url, $m)) {
                return ['url' => "https://www.tiktok.com/{$m[1]}/video/{$m[2]}", 'embed' => 'https://www.tiktok.com/embed/v2/' . $m[2]];
            }
            // ลิงก์ย่อจากแอป ไม่มีรหัสวิดีโอ เปิดเป็นลิงก์ได้อย่างเดียว
            return preg_match('#^https?://(?:(?:vt|vm)\.tiktok\.com/\w|(?:www\.)?tiktok\.com/t/\w)#i', $url) ? ['url' => $url, 'embed' => ''] : null;
        case 'vimeo':
            return preg_match('#^https?://(?:www\.|player\.)?vimeo\.com/(?:video/)?(\d+)#i', $url, $m)
                ? ['url' => 'https://vimeo.com/' . $m[1], 'embed' => 'https://player.vimeo.com/video/' . $m[1]] : null;
    }
    return null;
}

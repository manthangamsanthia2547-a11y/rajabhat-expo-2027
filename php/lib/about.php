<?php
declare(strict_types=1);

/**
 * หน้า "เกี่ยวกับงาน": อ่านจากตาราง about_items (แก้ที่หลังบ้าน เมนู "เกี่ยวกับงาน")
 * ถ้าใช้ฐานข้อมูลไม่ได้ ใช้ข้อความตั้งต้นใน data/event_info.php ผ่านตัวแปลงชุดเดียวกัน
 *
 * section = ส่วนของหน้า · แถวใน section 'head' คือหัวข้อของแต่ละบล็อก (code บอกว่าบล็อกไหน)
 * ซ่อนแถว head = ซ่อนทั้งบล็อกนั้น
 */

const ABOUT_ZONE_COLORS = ['#f08a24', '#1f6fd1', '#6b2fb3', '#0c8a3e', '#d9a520', '#6b4226', '#123d8c', '#139a94'];
const ABOUT_VENUE_TONES = ['purple', 'orchid', 'plum'];
const ABOUT_ICONS       = ['arrow', 'search', 'star', 'photo', 'mic', 'people'];

/**
 * แถวตั้งต้นจากข้อความเดิมของหน้า ใช้ทั้งตอนสร้างตารางครั้งแรกและตอนใช้ฐานข้อมูลไม่ได้
 * @return list<array<string, mixed>>
 */
function about_default_rows(): array
{
    $d = event_info_defaults();
    $rows = [];
    // $text: คอลัมน์ => [ไทย, อังกฤษ] · $plain: คอลัมน์ที่ไม่แปลภาษา
    $add = static function (string $section, array $text, array $plain = []) use (&$rows): void {
        $r = ['section' => $section];
        foreach ($text as $col => $pair) {
            $r[$col] = (string) ($pair[0] ?? '');
            $r[$col . '_en'] = (string) ($pair[1] ?? '');
        }
        $rows[] = $r + $plain;
    };
    $lines = static fn (array $pairs): array => [
        implode("\n", array_column($pairs, 0)),
        implode("\n", array_column($pairs, 1)),
    ];
    $hall = $d['hall'];
    $map = $d['researchMap'];

    $ov = $d['overview'];
    $add('head', ['title' => ['ภาพรวมการจัดงาน', 'Event Overview'], 'subtitle' => $ov['concept'], 'theme' => $ov['tagline'], 'description' => $ov['desc'], 'note' => $ov['motto']], ['code' => 'intro', 'image' => $d['images']['overview']]);
    $add('head', ['title' => ['3 พื้นที่จัดงาน', 'Three Venues']], ['code' => 'venues']);
    $add('head', ['title' => $d['flow']['title'], 'description' => $d['flow']['desc']], ['code' => 'flow']);
    $add('head', ['title' => ['ระบบเชื่อมทั้ง 3 พื้นที่', 'Connecting all three venues']], ['code' => 'connect']);
    $add('head', ['title' => ['7 Pavilion ที่ควรอยู่ครบ ณ NRRU', 'The 7 Pavilions at NRRU']], ['code' => 'pavilions']);
    $add('head', ['title' => ['ผังการจัดนิทรรศการ ณ หอประชุมราชภัฏรังสฤษฏ์', 'Exhibition Layout — Rajabhat Rangsarit Auditorium'], 'value' => $hall['dates'], 'note' => $hall['walkways'][0]], ['code' => 'hall', 'image' => $d['images']['floorPlan']]);
    $add('head', ['title' => ['บูธนิทรรศการ (รวมบูธมาตรฐาน 80 บูธ + พื้นที่พิเศษ)', 'Exhibition booths (80 standard booths + special areas)'], 'note' => $hall['note']], ['code' => 'booths', 'image' => $d['images']['boothPlan']]);
    $add('head', ['title' => ['พื้นที่พิเศษ', 'Special areas']], ['code' => 'special']);
    $add('head', ['title' => ['พื้นที่จัดงาน ณ เซ็นทรัล โคราช', 'Central Korat Areas']], ['code' => 'central']);
    $add('head', ['title' => ['ทางเข้า–ออก ศูนย์การค้าเซ็นทรัล โคราช', 'Central Korat entrances']], ['code' => 'entrances']);
    $add('head', ['title' => ['พื้นที่จัดการแสดงศิลปวัฒนธรรม ลานอนุสาวรีย์ท้าวสุรนารี', 'Cultural Performance Area — Thao Suranari Monument']], ['code' => 'monument', 'image' => $d['monument']['img']]);
    $add('head', ['title' => ['จุดสำคัญในพื้นที่', 'Key spots']], ['code' => 'spots']);
    $add('head', ['title' => ['ตลาดเดินเดิ่น', 'Doen Doen walking market']], ['code' => 'markets']);
    $add('head', ['title' => $map['title'], 'description' => $map['tagline']], ['code' => 'research']);
    $add('head', ['title' => $map['example']['title']], ['code' => 'example']);
    $add('head', ['title' => $d['teachers']['title'], 'description' => $d['teachers']['desc']], ['code' => 'teachers']);
    $add('head', ['title' => ['กิจกรรมเพิ่มเติม', 'Additional Events']], ['code' => 'extras']);

    foreach (about_default_texts() as $x) {
        $rows[] = $x;
    }
    foreach ($d['facts'] as $x) {
        $add('fact', ['title' => $x['label'], 'value' => $x['value']]);
    }
    foreach ($d['venues'] as $x) {
        $add('venue', ['title' => $x['name'], 'subtitle' => $x['role'], 'value' => $x['hours'], 'theme' => $x['theme'], 'description' => $x['desc'], 'items' => $lines($x['activities']), 'note' => $x['note']], ['style' => $x['tone']]);
    }
    foreach ($d['flow']['steps'] as [$name, $time]) {
        $add('step', ['title' => [$name, '']], ['value' => $time]);
    }
    foreach ($d['connect'] as $x) {
        $add('connect', ['title' => $x['title'], 'description' => $x['desc']], ['style' => $x['icon']]);
    }
    foreach ($d['pavilions'] as $x) {
        $add('pavilion', ['title' => $x]);
    }
    foreach ($hall['capacity'] as $x) {
        $add('capacity', ['title' => $x['label'], 'value' => $x['value']]);
    }
    foreach ($hall['zones'] as $x) {
        $add('zone', ['title' => $x['name']], ['value' => $x['size'], 'amount' => (int) $x['area'], 'style' => $x['color']]);
    }
    foreach ($hall['booths'] as $x) {
        $add('booth', ['title' => $x['name']], ['value' => $x['code'], 'subtitle' => $x['range'], 'amount' => (int) $x['count']]);
    }
    foreach ($hall['special'] as $x) {
        $add('special', ['title' => $x]);
    }
    foreach ($d['central']['parts'] as $x) {
        $add('part', ['title' => $x['title'], 'value' => $x['area'], 'description' => $x['desc'], 'items' => $lines($x['tags'])], ['image' => $x['img']]);
    }
    foreach ($d['central']['entrances'] as $x) {
        $add('entrance', ['title' => $x]);
    }
    foreach ($d['monument']['spots'] as $x) {
        $add('spot', ['title' => $x]);
    }
    foreach ($d['monument']['markets'] as $x) {
        $add('market', ['title' => $x]);
    }
    foreach ($map['themes'] as $x) {
        $add('research', ['title' => $x['name'], 'description' => $x['keys'], 'note' => $x['result']]);
    }
    foreach ($map['example']['steps'] as $x) {
        $add('example', ['title' => $x]);
    }
    foreach ($d['teachers']['items'] as $x) {
        $add('teacher', ['title' => $x['title'], 'description' => $x['desc']]);
    }
    foreach ($d['extras'] as $x) {
        $add('extra', ['title' => $x['title'], 'value' => $x['date'], 'theme' => $x['time'], 'subtitle' => $x['place']]);
    }
    return $rows;
}

/** หัวข้อและเนื้อหาตั้งต้น (ส่วน 'text') @return list<array<string, string>> */
function about_default_texts(): array
{
    return array_map(static fn (array $x): array => ['section' => 'text'] + $x, require __DIR__ . '/../data/about_texts.php');
}

/** แถวที่แสดงบนเว็บ (เฉพาะที่ตั้งเป็น "แสดง") */
function about_rows(): array
{
    if (db_content_ready()) {
        try {
            return db_all('SELECT * FROM about_items WHERE published = 1 ORDER BY sort_order ASC, id ASC');
        } catch (Throwable $e) {
            error_log('[expo] about_rows: ' . $e->getMessage());
        }
    }
    return about_default_rows();
}

/**
 * ข้อมูลหน้าเกี่ยวกับงานในภาษาที่ผู้ชมเลือก (ช่องภาษาอื่นที่ว่างใช้ภาษาไทย)
 * 'heads' มีเฉพาะบล็อกที่แสดง ส่วน key อื่นเป็นรายการของแต่ละบล็อก
 * ข้อความเป็นคู่ [ข้อความ, ข้อความ] เพื่อให้ใช้กับ tr() ได้เหมือนเดิม
 */
function event_info(): array
{
    static $info = null;
    if ($info !== null) {
        return $info;
    }
    $lg = content_lang();
    $by = [];
    $heads = [];
    foreach (about_rows() as $r) {
        $p = static function (string $col) use ($r, $lg): array {
            $v = content_pick($r, $col, $lg);
            return [$v, $v];
        };
        $img = trim((string) ($r['image'] ?? ''));
        $x = [
            'title' => $p('title'), 'subtitle' => $p('subtitle'), 'value' => $p('value'), 'theme' => $p('theme'),
            'desc'  => $p('description'), 'note' => $p('note'),
            'items' => array_map(
                static fn (string $s): array => [$s, $s],
                array_values(array_filter(array_map('trim', explode("\n", $p('items')[0])), static fn (string $s): bool => $s !== ''))
            ),
            'amount' => (int) ($r['amount'] ?? 0),
            'style'  => (string) ($r['style'] ?? ''),
            'img'    => $img !== '' ? resolve_media($img) : '',
            'alt'    => $lg === 'th' ? trim((string) ($r['image_alt'] ?? '')) : '',
        ];
        if ($r['section'] === 'head') {
            $heads[(string) ($r['code'] ?? '')] = $x;
        } else {
            $by[(string) $r['section']][] = $x;
        }
    }
    $list = static fn (string $section): array => $by[$section] ?? [];
    // รายการที่เพิ่มใหม่ไม่ต้องเลือกสี/ไอคอนเอง ระบบวนให้ตามลำดับ
    $styled = static function (string $section, array $cycle) use ($list): array {
        $out = $list($section);
        foreach ($out as $i => $x) {
            if ($x['style'] === '') {
                $out[$i]['style'] = $cycle[$i % count($cycle)];
            }
        }
        return $out;
    };
    $venues = [];
    foreach ($styled('venue', ABOUT_VENUE_TONES) as $i => $x) {
        $venues[] = [
            'no' => (string) ($i + 1), 'name' => $x['title'], 'role' => $x['subtitle'], 'theme' => $x['theme'], 'hours' => $x['value'],
            'desc' => $x['desc'], 'activities' => $x['items'], 'note' => $x['note'], 'tone' => $x['style'],
            'title' => $x['title'], 'img' => $x['img'], 'alt' => $x['alt'],
        ];
    }
    return $info = [
        'heads'     => $heads,
        'texts'     => $list('text'),   // desc เป็น HTML ที่กรองแล้ว แสดงด้วย render_rich_body()
        'facts'     => $list('fact'),
        'venues'    => $venues,
        'steps'     => $list('step'),
        'connect'   => $styled('connect', ABOUT_ICONS),
        'pavilions' => $list('pavilion'),
        'capacity'  => $list('capacity'),
        'zones'     => $styled('zone', ABOUT_ZONE_COLORS),
        'booths'    => $list('booth'),
        'special'   => $list('special'),
        'parts'     => $list('part'),
        'entrances' => $list('entrance'),
        'spots'     => $list('spot'),
        'markets'   => $list('market'),
        'research'  => $list('research'),
        'example'   => $list('example'),
        'teachers'  => $list('teacher'),
        'extras'    => $list('extra'),
    ];
}

<?php
declare(strict_types=1);

/**
 * ตั้งค่าเว็บไซต์ (ตาราง site_settings แบบ key-value) — แก้ได้ที่หลังบ้าน เมนู "ตั้งค่าเว็บไซต์"
 * ถ้ายังไม่มีตารางหรือยังไม่เคยบันทึก ใช้ค่าเริ่มต้นในไฟล์นี้ (ตรงกับข้อความเดิมของหน้าเว็บ)
 * ฟิลด์หลายภาษาเก็บเป็นคีย์แยก: key (ไทย), key_en, key_zh
 */

/**
 * นิยามฟิลด์: key => [ป้ายกำกับ, ชนิด, ความยาวสูงสุด, จำเป็น, หลายภาษา, ค่าเริ่มต้น [th, en], คำแนะนำ]
 * ชนิด: text | textarea | url (https เท่านั้น) | link (https หรือ path ภายในเว็บ) | email | phone | date (YYYY-MM-DD)
 */
const SETTINGS_GROUPS = [
    'event' => [
        'label'  => 'ข้อมูลการจัดงาน',
        'icon'   => 'calendar',
        'fields' => [
            'site_title'  => ['ชื่องาน', 'text', 200, true, true, ['ราชภัฏเพื่อแผ่นดิน · Rajabhat Expo 2027', 'Rajabhat Expo 2027'], 'แสดงที่ส่วนท้ายเว็บไซต์'],
            'event_start' => ['วันเริ่มงาน', 'date', 10, true, false, ['2027-02-13', ''], ''],
            'event_end'   => ['วันสิ้นสุดงาน', 'date', 10, true, false, ['2027-02-16', ''], 'ระบบเขียนข้อความวันงานภาษาไทยและอังกฤษ และตัวเลือกวันของกิจกรรมให้เอง'],
        ],
    ],
    'venue' => [
        'label'  => 'สถานที่จัดงาน',
        'icon'   => 'building',
        'fields' => [
            'venue_name'    => ['ชื่อสถานที่', 'text', 200, false, true, ['หอประชุมราชภัฏรังสฤษฏ์', 'Rajabhat Rangsarit Auditorium'], ''],
            'venue_org'     => ['หน่วยงาน', 'text', 200, false, true, ['มหาวิทยาลัยราชภัฏนครราชสีมา (NRRU)', 'Nakhon Ratchasima Rajabhat University'], ''],
            'venue_address' => ['ที่อยู่', 'textarea', 500, false, true, ['', ''], ''],
            'map_url'       => ['ลิงก์แผนที่ (Google Maps)', 'url', 500, false, false, ['', ''], 'ต้องขึ้นต้นด้วย https://'],
        ],
    ],
    'contact' => [
        'label'  => 'ข้อมูลติดต่อ',
        'icon'   => 'mail',
        'fields' => [
            'contact_phone'    => ['เบอร์โทรศัพท์', 'phone', 60, false, false, ['', ''], 'ใส่ได้หลายเบอร์ คั่นด้วยจุลภาค เช่น 044-009-009, 081-234-5678'],
            'contact_email'    => ['อีเมล', 'email', 190, false, false, ['', ''], ''],
            'contact_facebook' => ['Facebook', 'url', 500, false, false, ['', ''], 'ลิงก์เพจ เช่น https://www.facebook.com/...'],
            'contact_line'     => ['LINE Official Account', 'url', 500, false, false, ['', ''], 'ลิงก์ เช่น https://lin.ee/...'],
            'contact_website'  => ['เว็บไซต์หน่วยงาน', 'url', 500, false, false, ['', ''], ''],
            'office_hours'     => ['เวลาทำการ', 'text', 200, false, true, ['', ''], 'เช่น จันทร์–ศุกร์ 08.30–16.30 น.'],
        ],
    ],
    'footer' => [
        'label'  => 'ส่วนท้ายเว็บไซต์และลิงก์',
        'icon'   => 'file',
        'fields' => [
            'footer_tagline' => ['คำโปรยส่วนท้าย', 'textarea', 500, false, true, ['Research Synergy · พลังวิจัย ภูมิปัญญาอีสาน เชื่อมต่ออนาคตไทยด้วยวิจัยและนวัตกรรม', 'Research Synergy · Harnessing research and Isan wisdom to connect Thailand’s future through innovation'], ''],
            'copyright'      => ['ข้อความลิขสิทธิ์', 'text', 200, false, false, ['© 2027 Rajabhat Expo · NRRU', ''], ''],
            'booth_map_url'  => ['ลิงก์แผนผังบูธนิทรรศการ', 'link', 500, false, false, ['index.php?page=news&id=32', ''], 'ปุ่ม "แผนผังบูธนิทรรศการ" ในหน้านิทรรศการ ใส่ลิงก์ https:// หรือหน้าในเว็บ เช่น index.php?page=news&id=32'],
        ],
    ],
];

/** ค่าที่ระบบสร้างจากวันเริ่ม–สิ้นสุดตอนบันทึก (ค่าเริ่มต้นตรงกับ event_start/event_end) */
const SETTINGS_DERIVED = [
    'event_dates'    => '13–16 กุมภาพันธ์ 2570',
    'event_dates_en' => '13–16 February 2027',
    'event_month'    => 'กุมภาพันธ์ 2570',
    'event_month_en' => 'February 2027',
    'event_days'     => '13, 14, 15, 16',
];

/**
 * วันเริ่ม–สิ้นสุด (YYYY-MM-DD) → ข้อความวันงานและรายการวัน
 * กิจกรรมเก็บเฉพาะเลขวันที่ งานจึงต้องอยู่ในเดือนเดียวกัน
 * @return array{0: array<string, string>, 1: ?string} [ค่า, ข้อผิดพลาด]
 */
function settings_derive_dates(string $start, string $end): array
{
    $th = [1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    $en = [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    if ($end < $start) {
        return [[], 'วันสิ้นสุดงานต้องไม่ก่อนวันเริ่มงาน'];
    }
    if (substr($start, 0, 7) !== substr($end, 0, 7)) {
        return [[], 'วันเริ่มและวันสิ้นสุดงานต้องอยู่ในเดือนเดียวกัน'];
    }
    [$y, $m, $d1] = array_map('intval', explode('-', $start));
    $d2 = (int) substr($end, 8, 2);
    if ($d2 - $d1 >= 15) {
        return [[], 'จัดงานได้ไม่เกิน 15 วัน'];
    }
    $range = $d1 === $d2 ? (string) $d1 : "{$d1}–{$d2}";
    $monthTh = $th[$m] . ' ' . ($y + 543);
    $monthEn = $en[$m] . ' ' . $y;
    return [[
        'event_dates'    => "$range $monthTh",
        'event_dates_en' => "$range $monthEn",
        'event_month'    => $monthTh,
        'event_month_en' => $monthEn,
        'event_days'     => implode(', ', range($d1, $d2)),
    ], null];
}

/** @return array<string, array> นิยามฟิลด์ทั้งหมดแบบแบน key => def */
function settings_fields(): array
{
    $out = [];
    foreach (SETTINGS_GROUPS as $g) {
        $out += $g['fields'];
    }
    return $out;
}

/** ค่าเริ่มต้นของทุกคีย์ (รวม _en) */
function settings_defaults(): array
{
    $out = SETTINGS_DERIVED;
    foreach (settings_fields() as $key => $f) {
        $out[$key] = (string) $f[5][0];
        if ($f[4]) {
            $out[$key . '_en'] = (string) $f[5][1];
            $out[$key . '_zh'] = '';
        }
    }
    return $out;
}

/** ค่าทั้งหมดจาก DB (เฉพาะคีย์ที่เคยบันทึก) — ถ้าใช้ DB ไม่ได้คืน [] */
function settings_stored(bool $refresh = false): array
{
    static $cache = null;
    if ($cache !== null && !$refresh) {
        return $cache;
    }
    $cache = [];
    if (function_exists('db_content_ready') && db() !== null) {
        db_content_ready();   // ให้ migration สร้างตารางก่อน (ถ้ายังไม่มี)
        try {
            $cache = array_column(db_all('SELECT k, v FROM site_settings'), 'v', 'k');
        } catch (Throwable $e) {
            error_log('[expo] settings: ' . $e->getMessage());
        }
    }
    return $cache;
}

/** ค่าเดียวตามภาษา: th | en | zh — ภาษาอื่นที่เว้นว่างใช้ภาษาไทยแทน */
function setting(string $key, string $lang = 'th'): string
{
    $stored = settings_stored();
    $defaults = settings_defaults();
    $get = static fn (string $k): string => array_key_exists($k, $stored) ? (string) $stored[$k] : (string) ($defaults[$k] ?? '');
    if ($lang !== 'th') {
        $v = $get($key . '_' . $lang);
        if (trim($v) !== '') {
            return $v;
        }
    }
    return $get($key);
}

/** ค่าในภาษาที่ผู้เข้าชมเลือกอยู่ */
function setting_local(string $key): string
{
    return setting($key, function_exists('content_lang') ? content_lang() : 'th');
}

/** ค่าสำหรับค่าคงที่ SITE ที่หน้าเว็บใช้ (titleTH/titleEN/dateTH/dateEN) */
function site_info(): array
{
    return [
        'titleTH' => setting('site_title'),
        'titleEN' => setting('site_title', 'en'),
        'dateTH'  => setting('event_dates'),
        'dateEN'  => setting('event_dates', 'en'),
    ];
}

/**
 * ข้อมูลติดต่อและสถานที่ ตามภาษาที่เลือก — สำหรับให้หน้าเว็บ (footer / หน้าติดต่อ) นำไปแสดง
 * ค่าที่ไม่ได้กรอกเป็น '' ให้หน้าเว็บซ่อนบรรทัดนั้น
 * @return array<string, string>
 */
function site_contact(): array
{
    $keys = ['venue_name', 'venue_org', 'venue_address', 'map_url', 'contact_phone', 'contact_email',
        'contact_facebook', 'contact_line', 'contact_website', 'office_hours', 'footer_tagline', 'copyright', 'booth_map_url'];
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = setting_local($k);
    }
    return $out;
}

/** วันที่จัดงานจากการตั้งค่า เช่น [13, 14, 15, 16] */
function event_day_list(): array
{
    return settings_parse_days(setting('event_days')) ?? [];
}

/** "13, 14,15" → [13, 14, 15] หรือ null ถ้ารูปแบบไม่ถูกต้อง */
function settings_parse_days(string $raw): ?array
{
    $days = [];
    foreach (preg_split('/[\s,]+/', trim($raw), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $p) {
        if (!preg_match('/^\d{1,2}$/', $p) || (int) $p < 1 || (int) $p > 31) {
            return null;
        }
        $days[(int) $p] = (int) $p;
    }
    if ($days === [] || count($days) > 15) {
        return null;
    }
    sort($days);
    return array_values($days);
}

/**
 * ตรวจค่าจากฟอร์มตั้งค่า
 * @return array{0: array<string, string>, 1: array<string, string>} [ค่าที่จะบันทึก, ข้อผิดพลาดรายฟิลด์]
 */
function settings_from_post(array $post): array
{
    $vals = [];
    $errors = [];
    foreach (settings_fields() as $key => [$label, $type, $max, $required, $i18n]) {
        $keys = $i18n ? [$key => '', $key . '_en' => ' (English)', $key . '_zh' => ' (中文)'] : [$key => ''];
        foreach ($keys as $k => $suffix) {
            $v = clean_text($post[$k] ?? '', $max, $type === 'textarea');
            $err = null;
            if ($required && $suffix === '' && $v === '') {
                $err = "กรุณากรอก$label";
            } elseif ($v !== '') {
                switch ($type) {
                    case 'url':
                        if (!preg_match('#^https://[^\s<>"\']+$#i', $v)) {
                            $err = "$label ต้องเป็นลิงก์ที่ขึ้นต้นด้วย https://";
                        }
                        break;
                    case 'link':
                        if (!preg_match('#^https://[^\s<>"\']+$#i', $v)
                            && !(preg_match('#^[A-Za-z0-9_./?=&%-]+$#', $v) && !str_contains($v, '..') && !str_starts_with($v, '//'))) {
                            $err = "$label ต้องขึ้นต้นด้วย https:// หรือเป็นหน้าภายในเว็บ เช่น index.php?page=news";
                        }
                        break;
                    case 'email':
                        if (filter_var($v, FILTER_VALIDATE_EMAIL) === false) {
                            $err = "รูปแบบ{$label}ไม่ถูกต้อง เช่น name@example.com";
                        }
                        break;
                    case 'phone':
                        foreach (array_map('trim', explode(',', $v)) as $num) {
                            $digits = preg_replace('/\D/', '', $num);
                            if (!preg_match('/^[0-9+\-\s().]+$/', $num) || strlen((string) $digits) < 9 || strlen((string) $digits) > 12) {
                                $err = "$label ไม่ถูกต้อง ($num) แต่ละเบอร์ต้องมีตัวเลข 9–12 หลัก";
                                break;
                            }
                        }
                        break;
                    case 'date':
                        if (!preg_match('/^(20\d{2})-(\d{2})-(\d{2})$/', $v, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                            $err = "กรุณาเลือก{$label}จากปฏิทิน";
                        }
                        break;
                }
            }
            if ($err !== null) {
                $errors[$k] = $err;
            }
            $vals[$k] = $v;
        }
    }
    if (!isset($errors['event_start']) && !isset($errors['event_end'])) {
        [$derived, $err] = settings_derive_dates($vals['event_start'], $vals['event_end']);
        if ($err !== null) {
            $errors['event_end'] = $err;
        }
        $vals += $derived;
    }
    return [$vals, $errors];
}

/** บันทึกค่าตั้งค่าทั้งหมด (upsert) */
function settings_save(array $vals): void
{
    $pdo = db();
    if ($pdo === null) {
        throw new RuntimeException('database unavailable');
    }
    $pdo->beginTransaction();
    try {
        foreach ($vals as $k => $v) {
            db_query('INSERT INTO site_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    settings_stored(true);
}

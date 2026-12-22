<?php
declare(strict_types=1);

/**
 * นิยามเนื้อหาที่แอดมินจัดการได้ — ชื่อตาราง/คอลัมน์ทั้งหมดมาจากไฟล์นี้เท่านั้น (ไม่รับจากผู้ใช้)
 * type ของฟิลด์: text | textarea | number | url | image | links | lines
 */

const ADMIN_ENTITIES = [
    'news' => [
        'label'     => 'ข่าวสาร',
        'icon'      => 'news',
        'singular'  => 'ข่าว',
        'sub'       => 'จัดการข่าวประชาสัมพันธ์ของเว็บไซต์',
        'search'    => 'title',
        'table'     => 'news',
        'manual_id' => true,
        'new_order' => 'top',
        'order_by'  => 'sort_order ASC, id DESC',
        'columns'   => [['image', 'ภาพปก', 'thumb'], ['title', 'หัวข้อ', 'text'], ['category', 'หมวดหมู่', 'text'], ['views', 'เข้าชม', 'views'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['news', 'id'],
        'i18n'      => ['title', 'description', 'body'],
        'fields'    => [
            ['title',       'หัวข้อข่าว',                 'text',     500, true],
            ['description', 'คำอธิบายสั้น',               'textarea', 1000, false],
            ['category',    'หมวดหมู่',                   'text',     100, false],
            ['date_label',  'วันที่ (ข้อความที่แสดง)',     'text',     80,  false],
            ['views',       'ยอดเข้าชม',                  'number',   0,   false],
            ['image',       'รูปหน้าปก (path หรือ URL)',   'image',    500, false],
            ['body',        'เนื้อหาข่าว',                 'rich',     60000, false],
            ['url',         'ลิงก์ข่าวต้นทาง',             'url',      500, false],
            ['links',       'ลิงก์แนบ (บรรทัดละ 1 ลิงก์ รูปแบบ ชื่อ|URL)', 'links', 2000, false],
            ['images',      'รูปเพิ่มเติม (บรรทัดละ 1 URL)', 'lines',   2000, false],
            ['sort_order',  'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
        ],
    ],
    'speakers' => [
        'label'     => 'วิทยากร',
        'icon'      => 'mic',
        'singular'  => 'วิทยากร',
        'sub'       => 'จัดการรายชื่อและประวัติวิทยากร',
        'search'    => 'name',
        'table'     => 'speakers',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['image', 'รูป', 'thumb'], ['name', 'ชื่อ', 'text'], ['organization', 'หน่วยงาน', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['speakers', 'id'],
        'i18n'      => ['name', 'position', 'organization', 'topic', 'bio'],
        'fields'    => [
            ['name',         'ชื่อ-สกุล',       'text',     255, true],
            ['position',     'ตำแหน่ง',          'text',     255, false],
            ['organization', 'หน่วยงาน',         'text',     255, false],
            ['topic',        'หัวข้อบรรยาย',     'textarea', 1000, false],
            ['bio',          'ประวัติ',           'textarea', 5000, false],
            ['image',        'รูป (path หรือ URL)', 'image',  500, false],
            ['sort_order',   'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
        ],
    ],
    'documents' => [
        'label'     => 'เอกสาร',
        'icon'      => 'file',
        'singular'  => 'เอกสาร',
        'sub'       => 'จัดการเอกสาร แบบฟอร์ม และลิงก์ดาวน์โหลด',
        'search'    => 'title',
        'table'     => 'documents',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'หัวข้อ', 'text'], ['category', 'หมวดหมู่', 'text'], ['meta', 'ไฟล์', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['documents', null],
        'i18n'      => ['title', 'description'],
        'fields'    => [
            ['title',       'ชื่อเอกสาร',                'text',     600, true],
            ['description', 'คำอธิบาย',                  'textarea', 1000, false],
            ['meta',        'ข้อมูลไฟล์ (เช่น PDF · 3 MB)', 'text',   255, false],
            ['url',         'ลิงก์ดาวน์โหลด',             'url',      500, true],
            ['category',    'หมวดหมู่',                   'text',     100, false],
            ['sort_order',  'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
        ],
    ],
    'schedule'   => ['label' => 'กำหนดการ',    'icon' => 'calendar', 'singular' => 'กิจกรรม', 'sub' => 'จัดการกำหนดการกิจกรรมตลอดการจัดงาน',  'type' => 'schedule',   'table' => 'events'],
    'exhibition' => ['label' => 'นิทรรศการ',   'icon' => 'building', 'singular' => 'รายการนิทรรศการ', 'sub' => 'จัดการรายการนิทรรศการ', 'type' => 'exhibition', 'table' => 'events'],
    'conference' => ['label' => 'ประชุมเสวนา', 'icon' => 'chat',     'singular' => 'หัวข้อเสวนา', 'sub' => 'จัดการหัวข้อประชุมและเสวนา',     'type' => 'conference', 'table' => 'events'],
];

/** ฟิลด์ร่วมของ events (กำหนดการ/นิทรรศการ/ประชุมเสวนา) */
function admin_entity(string $key): ?array
{
    $e = ADMIN_ENTITIES[$key] ?? null;
    if ($e === null) {
        return null;
    }
    if (($e['table'] ?? '') === 'events') {
        $e += [
            'new_order' => 'bottom',
            'order_by'  => 'sort_order ASC, id ASC',
            'search'    => 'title',
            'columns'   => [['day', 'วัน', 'day'], ['time_text', 'เวลา', 'text'], ['title', 'หัวข้อ', 'text'], ['category', 'หมวดหมู่', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
            'preview'   => [null, null],
            'i18n'      => ['title', 'venue', 'host', 'description'],
            'fields'    => [
                ['day',         'วันที่จัดงาน (20, 21, 22 หรือ 0 = ทุกวัน)', 'number', 0, false],
                ['time_text',   'เวลา (เช่น 09.00 – 10.00)', 'text',     60,  false],
                ['title',       'ชื่อกิจกรรม',               'text',     600, true],
                ['category',    'หมวดหมู่',                   'text',     100, false],
                ['venue',       'สถานที่ / รายละเอียด',       'textarea', 2000, false],
                ['host',        'ผู้ดำเนินรายการ',            'text',     255, false],
                ['description', 'คำอธิบาย',                   'textarea', 3000, false],
                ['sort_order',  'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
            ],
        ];
    }
    return admin_expand_i18n($e);
}

/**
 * เติมฟิลด์ภาษา en/zh ให้ทุกคอลัมน์ใน 'i18n' และฟิลด์สถานะเผยแพร่
 * รูปแบบฟิลด์ที่เติม: [คอลัมน์, ป้ายกำกับ, ชนิด, ความยาวสูงสุด, จำเป็น, ป้ายกำกับฐาน, ภาษา]
 */
function admin_expand_i18n(array $e): array
{
    $base = $e['i18n'] ?? [];
    $fields = [];
    foreach ($e['fields'] as $f) {
        $fields[] = $f;
        if (in_array($f[0], $base, true)) {
            foreach (['en' => 'English', 'zh' => '中文'] as $l => $name) {
                $fields[] = [$f[0] . '_' . $l, $f[1] . ' (' . $name . ')', $f[2], $f[3], false, $f[1], $l];
            }
        }
    }
    $fields[] = ['published', 'สถานะการเผยแพร่', 'switch', 0, false];
    $e['fields'] = $fields;
    return $e;
}

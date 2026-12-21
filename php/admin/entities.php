<?php
declare(strict_types=1);

/**
 * นิยามเนื้อหาที่แอดมินจัดการได้ — ชื่อตาราง/คอลัมน์ทั้งหมดมาจากไฟล์นี้เท่านั้น (ไม่รับจากผู้ใช้)
 * type ของฟิลด์: text | textarea | number | url | image | links | lines
 */

const ADMIN_ENTITIES = [
    'news' => [
        'label'     => 'ข่าวสาร',
        'table'     => 'news',
        'manual_id' => true,
        'new_order' => 'top',
        'order_by'  => 'sort_order ASC, id DESC',
        'list'      => ['id' => 'ID', 'title' => 'หัวข้อ', 'category' => 'หมวด', 'date_label' => 'วันที่'],
        'fields'    => [
            ['title',       'หัวข้อข่าว',                 'text',     500, true],
            ['description', 'คำอธิบายสั้น',               'textarea', 1000, false],
            ['category',    'หมวดหมู่',                   'text',     100, false],
            ['date_label',  'วันที่ (ข้อความที่แสดง)',     'text',     80,  false],
            ['views',       'ยอดเข้าชม',                  'number',   0,   false],
            ['image',       'รูปหน้าปก (path หรือ URL)',   'image',    500, false],
            ['body',        'เนื้อหาข่าว',                 'textarea', 20000, false],
            ['url',         'ลิงก์ข่าวต้นทาง',             'url',      500, false],
            ['links',       'ลิงก์แนบ (บรรทัดละ 1 ลิงก์ รูปแบบ ชื่อ|URL)', 'links', 2000, false],
            ['images',      'รูปเพิ่มเติม (บรรทัดละ 1 URL)', 'lines',   2000, false],
            ['sort_order',  'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
        ],
    ],
    'speakers' => [
        'label'     => 'วิทยากร',
        'table'     => 'speakers',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'list'      => ['id' => 'ID', 'name' => 'ชื่อ', 'organization' => 'หน่วยงาน'],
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
        'table'     => 'documents',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'list'      => ['id' => 'ID', 'title' => 'ชื่อเอกสาร', 'category' => 'หมวด'],
        'fields'    => [
            ['title',       'ชื่อเอกสาร',                'text',     600, true],
            ['description', 'คำอธิบาย',                  'textarea', 1000, false],
            ['meta',        'ข้อมูลไฟล์ (เช่น PDF · 3 MB)', 'text',   255, false],
            ['url',         'ลิงก์ดาวน์โหลด',             'url',      500, true],
            ['category',    'หมวดหมู่',                   'text',     100, false],
            ['sort_order',  'ลำดับ (เลขน้อยแสดงก่อน เว้นว่างเพื่อให้ระบบจัดให้)', 'number', 0, false],
        ],
    ],
    'schedule'   => ['label' => 'กำหนดการ',   'type' => 'schedule']   + ['table' => 'events'],
    'exhibition' => ['label' => 'นิทรรศการ',  'type' => 'exhibition'] + ['table' => 'events'],
    'conference' => ['label' => 'ประชุมเสวนา', 'type' => 'conference'] + ['table' => 'events'],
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
            'list'      => ['id' => 'ID', 'day' => 'วัน', 'time_text' => 'เวลา', 'title' => 'กิจกรรม'],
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
    return $e;
}

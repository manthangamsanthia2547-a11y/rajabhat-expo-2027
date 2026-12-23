<?php
declare(strict_types=1);

/**
 * นิยามเนื้อหาที่แอดมินจัดการได้ — ชื่อตาราง/คอลัมน์ทั้งหมดมาจากไฟล์นี้เท่านั้น (ไม่รับจากผู้ใช้)
 * type ของฟิลด์ (ดู field_from_post ใน app.php): text | textarea | number | url | link (https หรือหน้าในเว็บ)
 *   | rich | category (เลือกจากหมวดหมู่ข่าว) | category_free (พิมพ์หรือเลือกจากค่าที่มีอยู่) | eventday
 *   | upload_image | upload_file | youtube | statvalue | statrows | switch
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
            ['category',    'หมวดหมู่',                   'category', 100, false],
            ['views',       'ยอดเข้าชม',                  'number',   0,   false],
            ['image',       'รูปหน้าปก',                  'upload_image', 500, false],
            ['body',        'เนื้อหาข่าว',                 'rich',     60000, false],
            ['url',         'ลิงก์ข่าวต้นทาง',             'url',      500, false],
        ],
    ],
    'categories' => [
        'label'        => 'หมวดหมู่ข่าว',
        'icon'         => 'tag',
        'singular'     => 'หมวดหมู่',
        'sub'          => 'จัดการหมวดหมู่ที่ใช้จัดกลุ่มข่าว (เลือกได้ในหน้าเพิ่มข่าว) · ชื่อภาษาอังกฤษ/จีนใช้แสดงบนเว็บไซต์ภาษานั้น',
        'search'       => ['name', 'name_en', 'name_zh'],
        'table'        => 'news_categories',
        'new_order'    => 'bottom',
        'order_by'     => 'sort_order ASC, id ASC',
        'no_published' => true,
        'columns'      => [['name', 'ชื่อหมวดหมู่', 'text'], ['name_en', 'English', 'text'], ['name_zh', '中文', 'text'], ['updated_at', 'อัปเดต', 'date']],
        'preview'      => [null, null],
        'i18n'         => ['name'],
        'fields'       => [
            ['name', 'ชื่อหมวดหมู่', 'text', 100, true],
        ],
    ],
    'banners' => [
        'label'     => 'แบนเนอร์',
        'icon'      => 'image',
        'singular'  => 'แบนเนอร์',
        'sub'       => 'ภาพสไลด์หน้าแรกของเว็บไซต์ (ภาพจอคอมแนะนำ 1920×700 px · ภาพมือถือแนะนำ 1080×1350 px)',
        'search'    => ['title', 'link_url'],
        'table'     => 'banners',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['image', 'ภาพ', 'thumb'], ['title', 'คำอธิบายภาพ', 'text'], ['link_url', 'ลิงก์', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title'],
        'fields'    => [
            ['title',        'คำอธิบายภาพ (alt)',             'text',         500, true],
            ['image',        'ภาพแบนเนอร์ (จอคอมพิวเตอร์)',     'upload_image', 500, true],
            ['image_mobile', 'ภาพสำหรับมือถือ (ไม่บังคับ)',      'upload_image', 500, false],
            ['link_url',     'ลิงก์เมื่อคลิกแบนเนอร์ (ไม่บังคับ)', 'link',         500, false],
        ],
    ],
    'highlights' => [
        'label'     => 'ไฮไลต์หน้าแรก',
        'icon'      => 'star',
        'singular'  => 'ไฮไลต์',
        'sub'       => 'การ์ด "กิจกรรมภายในงาน" บนหน้าแรก (หน้าเว็บแสดงตามลำดับในตารางนี้)',
        'search'    => ['title', 'description'],
        'table'     => 'content_items',
        'type'      => 'highlight',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'หัวข้อ', 'text'], ['description', 'คำอธิบาย', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title', 'description'],
        'fields'    => [
            ['title',       'หัวข้อ',   'text',     300, true],
            ['description', 'คำอธิบาย', 'textarea', 1000, false],
        ],
    ],
    'registrations' => [
        'label'     => 'ประเภทการลงทะเบียน',
        'icon'      => 'ticket',
        'singular'  => 'ประเภทการลงทะเบียน',
        'sub'       => 'การ์ดประเภทการลงทะเบียนบนหน้าแรกและหน้าลงทะเบียน · ลำดับที่ 1–4 ผูกกับตัวเลือกในแบบฟอร์มลงทะเบียน',
        'search'    => ['title', 'description'],
        'table'     => 'content_items',
        'type'      => 'registration',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'ประเภท', 'text'], ['url', 'สถานะรับสมัคร', 'open'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['register', null],
        'i18n'      => ['title', 'description'],
        'fields'    => [
            ['title',       'ชื่อประเภท', 'text',     300, true],
            ['description', 'คำอธิบาย',   'textarea', 1000, false],
            ['url',         'ลิงก์ระบบลงทะเบียน (เว้นว่าง = ปิดรับสมัคร)', 'url', 500, false],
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
            ['image',        'รูปวิทยากร',        'upload_image', 500, false],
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
            ['meta',        'ข้อมูลไฟล์ (เว้นว่าง = ระบบใส่ชนิดและขนาดไฟล์ให้)', 'text', 255, false],
            ['url',         'ไฟล์เอกสาร',                 'upload_file', 500, true],
            ['category',    'หมวดหมู่',                   'category_free', 100, false],
        ],
    ],
    'schedule'   => ['label' => 'กำหนดการ',    'icon' => 'calendar', 'singular' => 'กิจกรรม', 'sub' => 'จัดการกำหนดการกิจกรรมตลอดการจัดงาน',  'type' => 'schedule',   'table' => 'events'],
    'exhibition' => ['label' => 'นิทรรศการ',   'icon' => 'building', 'singular' => 'รายการนิทรรศการ', 'sub' => 'จัดการรายการนิทรรศการ', 'type' => 'exhibition', 'table' => 'events'],
    'themes' => [
        'label'     => 'ประเด็นวิจัย',
        'icon'      => 'flask',
        'singular'  => 'ประเด็นวิจัย',
        'sub'       => 'รายการ "กลุ่มประเด็นวิจัย" ในหน้านิทรรศการ',
        'search'    => ['title', 'description'],
        'table'     => 'content_items',
        'type'      => 'theme',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'หัวข้อ', 'text'], ['description', 'คำอธิบาย', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['exhibition', null],
        'i18n'      => ['title', 'description'],
        'fields'    => [
            ['title',       'หัวข้อ',   'text',     300, true],
            ['description', 'คำอธิบาย', 'textarea', 1000, false],
        ],
    ],
    'conference' => ['label' => 'ประชุมเสวนา', 'icon' => 'chat',     'singular' => 'หัวข้อเสวนา', 'sub' => 'จัดการหัวข้อประชุมและเสวนา',     'type' => 'conference', 'table' => 'events'],
    'stats' => [
        'label'     => 'ตัวเลขสถิติ',
        'icon'      => 'chart',
        'singular'  => 'ตัวเลขสถิติ',
        'sub'       => 'ตัวเลขสรุปในแถบสถิติหน้าแรก (แสดง 4 รายการแรก) และหน้าสถิติ',
        'search'    => ['label', 'value'],
        'table'     => 'stat_items',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['label', 'หัวข้อ', 'text'], ['value', 'ตัวเลข', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['statistics', null],
        'i18n'      => ['label'],
        'fields'    => [
            ['label', 'หัวข้อ', 'text',      200, true],
            ['value', 'ตัวเลข', 'statvalue', 40,  true],
        ],
    ],
    'statgroups' => [
        'label'     => 'กลุ่มสถิติ',
        'icon'      => 'chart',
        'singular'  => 'กลุ่มสถิติ',
        'sub'       => 'ตารางและกราฟแท่งแยกตามกลุ่มในหน้าสถิติ',
        'search'    => 'title',
        'table'     => 'stat_groups',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'ชื่อกลุ่ม', 'text'], ['items', 'รายการ', 'rows'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => ['statistics', null],
        'i18n'      => ['title'],
        'fields'    => [
            ['title', 'ชื่อกลุ่ม',                'text',     200,  true],
            ['items', 'รายการในกลุ่ม', 'statrows', 6000, true],
        ],
    ],
    'videos' => [
        'label'     => 'วิดีโอ YouTube',
        'icon'      => 'video',
        'singular'  => 'วิดีโอ',
        'sub'       => 'จัดการวิดีโอ YouTube ของงาน',
        'search'    => 'title',
        'table'     => 'videos',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['youtube', 'ตัวอย่าง', 'yt'], ['title', 'ชื่อวิดีโอ', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title'],
        'fields'    => [
            ['title',   'ชื่อวิดีโอ',       'text',    500, true],
            ['youtube', 'ลิงก์ YouTube',    'youtube', 255, true],
        ],
    ],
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
                ['day',         'วันที่จัดงาน',              'eventday', 0, false],
                ['time_text',   'เวลา (เช่น 09.00 – 10.00)', 'text',     60,  false],
                ['title',       'ชื่อกิจกรรม',               'text',     600, true],
                ['category',    'หมวดหมู่',                   'category_free', 100, false],
                ['venue',       'สถานที่ / รายละเอียด',       'textarea', 2000, false],
                ['host',        'ผู้ดำเนินรายการ',            'text',     255, false],
                ['description', 'คำอธิบาย',                   'textarea', 3000, false],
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
    if (empty($e['no_published'])) {
        $fields[] = ['published', 'สถานะการเผยแพร่', 'switch', 0, false];
    }
    $e['fields'] = $fields;
    return $e;
}

<?php
declare(strict_types=1);

/**
 * นิยามเนื้อหาที่แอดมินจัดการได้ — ชื่อตาราง/คอลัมน์ทั้งหมดมาจากไฟล์นี้เท่านั้น (ไม่รับจากผู้ใช้)
 * type ของฟิลด์ (ดู field_from_post ใน app.php): text | textarea | number | url | link (https หรือหน้าในเว็บ)
 *   | rich | category (เลือกจากหมวดหมู่ข่าว) | category_free (พิมพ์หรือเลือกจากค่าที่มีอยู่) | eventday
 *   | upload_image | alt (คำอธิบายรูป ไม่บังคับ) | upload_file | youtube | statvalue | statrows | switch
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
        // คำอธิบายบนการ์ดข่าวตัดจากเนื้อหาให้อัตโนมัติ (news_excerpt) · ยอดเข้าชมนับจากคนเปิดอ่านจริง (track_news_view)
        'i18n'      => ['title', 'body'],
        'fields'    => [
            ['title',       'หัวข้อข่าว',                 'text',     500, true],
            ['category',    'หมวดหมู่',                   'category', 100, false],
            ['image',       'รูปหน้าปก',                  'upload_image', 500, false],
            ['image_alt',   'คำอธิบายรูป',                'alt',          300, false],
            ['body',        'เนื้อหาข่าว',                 'rich',     60000, false],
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
        'sub'       => 'ภาพสไลด์หน้าแรกของเว็บไซต์ (แนะนำ 1920×700 px · ภาพปรับขนาดตามจอคอมและมือถือให้เอง)',
        'search'    => ['link_url'],
        'table'     => 'banners',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['image', 'ภาพ', 'thumb'], ['link_url', 'ลิงก์', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        // คำอธิบายรูป (alt) เก็บในคอลัมน์ title ว่าง = ใช้ชื่องาน (site_banners) · ไม่มีภาพมือถือแยก (ภาพเดียว responsive)
        'fields'    => [
            ['image',        'ภาพแบนเนอร์',                    'upload_image', 500, true],
            ['title',   'คำอธิบายรูป',                'alt',          300, false],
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
        'sub'       => 'การ์ดประเภทการลงทะเบียนบนหน้าแรกและหน้าลงทะเบียน · เลื่อนลำดับหรือซ่อนการ์ดได้ แต่ละการ์ดเปิดแบบฟอร์มที่เลือกไว้เสมอ',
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
            ['code',        'แบบฟอร์มที่เปิด', 'select', ['individual' => 'ผู้เข้าร่วม (รายบุคคล)', 'group' => 'ผู้เข้าร่วม (แบบกลุ่ม)', 'presenter' => 'ผู้นำเสนอผลงาน / ผู้ประกวด', 'booth' => 'ผู้จัดบูธ / นิทรรศการ'], true],
            ['url',         'สถานะรับสมัคร', 'openclose', 500, true],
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
            ['image_alt',   'คำอธิบายรูป',                'alt',          300, false],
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
            ['url',         'ไฟล์เอกสาร',                 'upload_file', 500, true],
            ['category',    'หมวดหมู่',                   'category_free', 100, false],
        ],
    ],
    // กำหนดการ / นิทรรศการ / ประชุมเสวนา รวมเป็นเมนูเดียว เลือกประเภทจาก dropdown (ตาราง events คอลัมน์ type)
    'events' => [
        'label'        => 'กิจกรรม',
        'icon'         => 'calendar',
        'singular'     => 'กิจกรรม',
        'sub'          => 'กำหนดการ นิทรรศการ และประชุมเสวนา รวมไว้ที่เดียว · เลือกประเภทด้านล่างเพื่อกรองหรือจัดลำดับ',
        'table'        => 'events',
        'type_field'   => 'type',
        'type_options' => ['schedule' => 'กำหนดการ', 'exhibition' => 'นิทรรศการ', 'conference' => 'ประชุมเสวนา'],
        // หมวดหมู่ที่ใส่ให้เมื่อเว้นว่าง (ใช้เป็นป้ายและตัวกรองบนหน้าเว็บ)
        'type_default_cat' => ['schedule' => 'ทั่วไป', 'exhibition' => 'นิทรรศการ', 'conference' => 'ประชุมเสวนา'],
        'top_fields'   => ['type', 'day', 'time_text'],
        'new_order'    => 'bottom',
        'order_by'     => "FIELD(type, 'schedule', 'exhibition', 'conference'), sort_order ASC, id ASC",
        'search'       => ['title', 'venue'],
        'columns'      => [['image', 'รูป', 'thumb'], ['type', 'ประเภท', 'opt'], ['day', 'วัน', 'day'], ['time_text', 'เวลา', 'time'], ['title', 'หัวข้อ', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'      => [null, null],
        'i18n'         => ['title', 'venue', 'description'],
        'fields'       => [
            ['type',        'ประเภท',                'select',    ['schedule' => 'กำหนดการ', 'exhibition' => 'นิทรรศการ', 'conference' => 'ประชุมเสวนา'], true],
            ['day',         'วันที่จัดงาน',            'eventday',  0,   false],
            ['time_text',   'เวลา',                  'timerange', 60,  false],
            ['title',       'ชื่อกิจกรรม',             'text',      600, true],
            ['venue',       'สถานที่',                'text',      500, false],
            ['description', 'รายละเอียด',             'textarea',  2000, false],
            ['image',       'รูปกิจกรรม',              'upload_image', 500, false],
            ['image_alt',   'คำอธิบายรูป',                'alt',          300, false],
        ],
    ],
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
        'label'     => 'วิดีโอ',
        'icon'      => 'video',
        'singular'  => 'วิดีโอ',
        'sub'       => 'วิดีโอจาก YouTube, Facebook, TikTok และ Vimeo',
        'search'    => 'title',
        'table'     => 'videos',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['youtube', 'ตัวอย่าง', 'yt'], ['platform', 'แพลตฟอร์ม', 'opt'], ['title', 'ชื่อวิดีโอ', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title', 'description'],
        'top_fields' => ['platform', 'youtube'],
        'top_title' => ['video', 'ลิงก์วิดีโอ'],
        'fields'    => [
            ['platform',    'แพลตฟอร์ม',   'select',   ['youtube' => 'YouTube', 'facebook' => 'Facebook', 'tiktok' => 'TikTok', 'vimeo' => 'Vimeo'], true],
            ['youtube',     'ลิงก์วิดีโอ',  'video',    255, true],
            ['title',       'ชื่อวิดีโอ',    'text',     500, true],
            ['description', 'คำอธิบาย',    'textarea', 2000, false],
        ],
    ],
];

/** เมนูเดิมที่รวมเป็น "กิจกรรม" แล้ว: ลิงก์เก่า e=schedule ฯลฯ พาไปหน้ารายการที่กรองประเภทนั้น */
const ADMIN_ENTITY_ALIASES = ['schedule' => ['events', 'schedule'], 'exhibition' => ['events', 'exhibition'], 'conference' => ['events', 'conference']];

function admin_entity(string $key): ?array
{
    $e = ADMIN_ENTITIES[$key] ?? null;
    return $e === null ? null : admin_expand_i18n($e);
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

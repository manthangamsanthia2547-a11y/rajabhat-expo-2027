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
        'columns'   => [['title', 'หัวข้อ', 'text'], ['description', 'คำอธิบาย', 'text'], ['url', 'ลิงก์', 'link'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title', 'description'],
        'fields'    => [
            ['title',       'หัวข้อ',   'text',     300, true],
            ['description', 'คำอธิบาย', 'textarea', 1000, false],
            ['url',         'กดการ์ดแล้วไปที่ (ไม่บังคับ)', 'link', 500, false],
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
        // มีรูปแล้วเว้นช่องอื่นได้ทั้งหมด (ตรวจใน index.php a=save)
        'image_only'   => true,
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
            ['title',       'ชื่อกิจกรรม',             'text',      600, false],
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
    'menu' => [
        'label'     => 'เมนูเว็บไซต์',
        'icon'      => 'menu',
        'singular'  => 'เมนู',
        'sub'       => 'เมนูด้านบนของเว็บไซต์ · "เข้าสู่ระบบ" กับ "ลงทะเบียน" แสดงเฉพาะคนที่ยังไม่ login ส่วน "โปรไฟล์" แสดงเฉพาะคนที่ login แล้ว',
        'search'    => ['title', 'title_en', 'title_zh'],
        'table'     => 'menu_items',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['title', 'ชื่อเมนู', 'text'], ['page', 'ไปที่', 'opt'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title'],
        'fields'    => [
            ['title', 'ชื่อเมนู', 'text', 100, true],
            ['page',  'ไปที่หน้า', 'select', [
                'home' => 'หน้าแรก', 'about' => 'เกี่ยวกับงาน', 'schedule' => 'กำหนดการ', 'exhibition' => 'นิทรรศการ', 'conference' => 'ประชุมเสวนา',
                'speakers' => 'วิทยากร', 'documents' => 'เอกสาร', 'certificates' => 'ใบประกาศนียบัตร', 'news' => 'ข่าวสาร', 'login' => 'เข้าสู่ระบบ',
                'profile' => 'โปรไฟล์', 'register' => 'ลงทะเบียน', 'statistics' => 'สถิติผู้เข้าร่วมงาน', 'contact' => 'ติดต่อเรา', 'url' => 'ลิงก์อื่น (วางเอง)',
            ], true],
            ['url',   'ลิงก์', 'link', 500, false],
        ],
    ],
    'channels' => [
        'label'     => 'ช่องทางติดต่อ (QR)',
        'icon'      => 'qr',
        'singular'  => 'ช่องทาง',
        'sub'       => 'QR Code ในส่วนท้ายเว็บ เช่น LINE, Facebook · ผู้ชมกดที่ QR เพื่อดูภาพขยาย',
        'search'    => ['title', 'title_en', 'title_zh'],
        'table'     => 'contact_channels',
        'new_order' => 'bottom',
        'order_by'  => 'sort_order ASC, id ASC',
        'columns'   => [['image', 'QR Code', 'thumb'], ['title', 'ชื่อช่องทาง', 'text'], ['url', 'ลิงก์', 'link'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'   => [null, null],
        'i18n'      => ['title'],
        'fields'    => [
            ['title',     'ชื่อช่องทาง',         'text',         100, true],
            ['image',     'รูป QR Code',       'upload_image', 500, true],
            ['image_alt', 'คำอธิบายรูป',        'alt',          300, false],
            ['url',       'ลิงก์ (ไม่บังคับ)',    'url',          500, false],
        ],
    ],
    // หน้าเกี่ยวกับงาน: เลือกส่วนจาก dropdown แล้วฟอร์มแสดงเฉพาะช่องที่ส่วนนั้นใช้ (forms)
    'about' => [
        'label'        => 'เกี่ยวกับงาน',
        'icon'         => 'building',
        'singular'     => 'รายการ',
        'sub'          => 'เนื้อหาหน้า "เกี่ยวกับงาน" · เลือกส่วนที่ต้องการแก้ด้านล่าง · ซ่อนหัวข้อ = ซ่อนทั้งส่วนนั้นจากหน้าเว็บ',
        'table'        => 'about_items',
        'type_field'   => 'section',
        'type_options' => [
            'text' => 'หัวข้อและเนื้อหา (เพิ่มได้ไม่จำกัด)',
            'head' => 'หัวข้อและรูปของแต่ละส่วน', 'fact' => 'ตัวเลขเด่น', 'venue' => 'พื้นที่จัดงาน', 'step' => 'ลำดับการเที่ยวงาน', 'connect' => 'ระบบเชื่อมพื้นที่',
            'pavilion' => 'Pavilion', 'capacity' => 'ขนาดหอประชุม', 'zone' => 'โซนนิทรรศการ', 'booth' => 'บูธ', 'special' => 'พื้นที่พิเศษ',
            'part' => 'พื้นที่เซ็นทรัล', 'entrance' => 'ทางเข้า–ออกเซ็นทรัล', 'spot' => 'จุดสำคัญลานย่าโม', 'market' => 'ตลาดเดินเดิ่น',
            'research' => 'แผนที่ราชภัฏวิจัย', 'example' => 'ตัวอย่างการเชื่อมโยง', 'teacher' => 'ครูของแผ่นดิน', 'extra' => 'กิจกรรมเพิ่มเติม',
        ],
        'type_fixed'   => ['head'],   // แก้และซ่อนได้ แต่เพิ่ม ลบ หรือเลื่อนลำดับไม่ได้ (ตำแหน่งอยู่ในหน้าเว็บ)
        'new_order'    => 'bottom',
        'order_by'     => 'sort_order ASC, id ASC',
        'search'       => ['title', 'title_en', 'title_zh'],
        'columns'      => [['title', 'หัวข้อ', 'text'], ['published', 'สถานะ', 'status'], ['updated_at', 'อัปเดต', 'date']],
        'preview'      => ['about', 'id'],
        'i18n'         => ['title'],
        'fields'       => [['title', 'หัวข้อ', 'text', 500, true]],
        // ส่วนเหล่านี้มีช่องรูปต่อท้ายเสมอ แม้ใน forms ไม่ได้ระบุ (admin_entity_form)
        'image_forms'  => ['head', 'venue', 'connect', 'pavilion', 'booth', 'research', 'teacher', 'extra'],
        // ส่วน => [ช่องที่แปล 3 ภาษา, ช่องอื่น] · 'head-<code>' = หัวข้อที่มีช่องมากกว่าชื่อ
        'forms'        => [
            'text'           => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'เนื้อหา', 'rich', 20000, false]], [['image', 'รูปประกอบ (ไม่บังคับ)', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'head'           => [[['title', 'หัวข้อ', 'text', 500, true]], []],
            'head-intro'     => [[
                ['title', 'หัวข้อ', 'text', 500, true], ['subtitle', 'ข้อความใต้ชื่อหน้า', 'text', 500, false], ['theme', 'คำโปรย', 'text', 500, false],
                ['description', 'รายละเอียดงาน', 'textarea', 3000, false], ['note', 'ข้อความปิดท้าย', 'text', 500, false],
            ], [['image', 'รูปภาพรวม', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'head-flow'      => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'คำอธิบาย', 'textarea', 2000, false]], []],
            'head-hall'      => [[['title', 'หัวข้อ', 'text', 500, true], ['value', 'วันที่จัดแสดง', 'text', 100, false], ['note', 'หมายเหตุใต้ตาราง', 'text', 500, false]], [['image', 'รูปแผนผัง', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'head-booths'    => [[['title', 'หัวข้อ', 'text', 500, true], ['note', 'หมายเหตุ', 'text', 500, false]], [['image', 'รูปผังบูธ', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'head-monument'  => [[['title', 'หัวข้อ', 'text', 500, true]], [['image', 'รูปแผนที่', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'head-research'  => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'คำอธิบาย', 'textarea', 2000, false]], []],
            'head-teachers'  => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'คำอธิบาย', 'textarea', 2000, false]], []],
            'fact'     => [[['value', 'ตัวเลข', 'text', 100, true], ['title', 'คำอธิบายใต้ตัวเลข', 'text', 500, true]], []],
            'venue'    => [[
                ['title', 'ชื่อพื้นที่', 'text', 500, true], ['subtitle', 'บทบาทของพื้นที่', 'text', 500, false], ['value', 'เวลาเปิด', 'text', 100, false], ['theme', 'ธีม', 'text', 500, false],
                ['description', 'รายละเอียด', 'textarea', 2000, false], ['items', 'กิจกรรมที่แนะนำ (บรรทัดละ 1 ข้อ)', 'textarea', 5000, false], ['note', 'หมายเหตุ', 'text', 500, false],
            ], []],
            'step'     => [[['title', 'ชื่อพื้นที่', 'text', 500, true]], [['value', 'เวลา', 'text', 100, false]]],
            'connect'  => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'คำอธิบาย', 'textarea', 1000, false]], []],
            'pavilion' => [[['title', 'ชื่อ Pavilion', 'text', 500, true]], []],
            'capacity' => [[['value', 'ตัวเลข', 'text', 100, true], ['title', 'คำอธิบายใต้ตัวเลข', 'text', 500, true]], []],
            'zone'     => [[['title', 'ชื่อโซน', 'text', 500, true]], [['value', 'ขนาด (ม.) เช่น 15 × 10', 'text', 100, false], ['amount', 'พื้นที่ (ตร.ม.)', 'number', 0, false]]],
            'booth'    => [[['title', 'ชื่อกลุ่มบูธ', 'text', 500, true]], [['value', 'รหัสโซน เช่น A', 'text', 10, true], ['subtitle', 'หมายเลขบูธ เช่น A1–A20', 'text', 100, false], ['amount', 'จำนวนบูธ', 'number', 0, false]]],
            'special'  => [[['title', 'ชื่อพื้นที่', 'text', 500, true]], []],
            'part'     => [[
                ['title', 'ชื่อพื้นที่', 'text', 500, true], ['value', 'ขนาดพื้นที่', 'text', 100, false], ['description', 'รายละเอียด', 'textarea', 2000, false], ['items', 'รายการ (บรรทัดละ 1 ข้อ)', 'textarea', 3000, false],
            ], [['image', 'รูปภาพ', 'upload_image', 500, false], ['image_alt', 'คำอธิบายรูป', 'alt', 300, false]]],
            'entrance' => [[['title', 'ชื่อทางเข้า–ออก', 'text', 500, true]], []],
            'spot'     => [[['title', 'ชื่อจุด', 'text', 500, true]], []],
            'market'   => [[['title', 'ชื่อตลาดและที่ตั้ง', 'text', 500, true]], []],
            'research' => [[['title', 'ชื่อประเด็น', 'text', 500, true], ['description', 'คำสำคัญ', 'textarea', 1000, false], ['note', 'ผลที่ได้', 'text', 500, false]], []],
            'example'  => [[['title', 'ชื่อขั้นตอน', 'text', 500, true]], []],
            'teacher'  => [[['title', 'หัวข้อ', 'text', 500, true], ['description', 'รายละเอียด', 'textarea', 2000, false]], []],
            'extra'    => [[['title', 'ชื่อกิจกรรม', 'text', 500, true], ['value', 'วันที่', 'text', 100, false], ['theme', 'เวลา', 'text', 100, false], ['subtitle', 'สถานที่หรือรายละเอียด', 'text', 500, false]], []],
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

/** ฟอร์มของรายการที่ช่องต่างกันตามประเภท (มี 'forms'): คืนนิยามที่เหลือเฉพาะช่องของประเภทนั้น */
function admin_entity_form(string $key, string $type, string $code = ''): array
{
    $e = ADMIN_ENTITIES[$key];
    [$translated, $plain] = $e['forms'][$type . '-' . $code] ?? $e['forms'][$type];
    if (in_array($type, $e['image_forms'] ?? [], true) && !in_array('image', array_column($plain, 0), true)) {
        $plain[] = ['image', 'รูปประกอบ (ไม่บังคับ)', 'upload_image', 500, false];
        $plain[] = ['image_alt', 'คำอธิบายรูป', 'alt', 300, false];
    }
    $e['i18n'] = array_column($translated, 0);
    $e['fields'] = array_merge($translated, $plain);
    $e['top_fields'] = [];
    return admin_expand_i18n($e);
}

/** ประเภทที่ห้ามเพิ่ม ลบ และเลื่อนลำดับ */
function admin_type_fixed(array $ent, string $type): bool
{
    return in_array($type, $ent['type_fixed'] ?? [], true);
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

/** ตัวเลือกหน้าในเว็บของช่องลิงก์ (ชุดเดียวกับหน้าเมนู) · admin.js ใส่ค่าที่เลือกลงช่อง $for และซ่อนช่องนั้นเมื่อไม่ได้เลือก "ลิงก์อื่น" */
function link_page_select(string $for, string $label, string $val): string
{
    $pages = array_column(ADMIN_ENTITIES['menu']['fields'], 3, 0)['page'];
    unset($pages['url']);
    $opts = ['' => 'ไม่มีลิงก์ (กดไม่ได้)'];
    foreach ($pages as $page => $name) {
        $opts['index.php' . ($page === 'home' ? '' : '?page=' . $page)] = $name;
    }
    $h = '<select class="pubsel" data-link-for="' . e($for) . '" aria-label="' . e($label) . '" hidden>';
    foreach ($opts as $v => $name) {
        $h .= '<option value="' . e((string) $v) . '"' . ((string) $v === $val ? ' selected' : '') . '>' . e($name) . '</option>';
    }
    return $h . '<option value="other"' . (isset($opts[$val]) ? '' : ' selected') . '>ลิงก์อื่น (วางเอง)</option></select>';
}

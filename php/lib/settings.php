<?php
declare(strict_types=1);

/**
 * ตั้งค่าเว็บไซต์ (ตาราง site_settings แบบ key-value) — แก้ได้ที่หลังบ้าน เมนู "ตั้งค่าเว็บไซต์"
 * ถ้ายังไม่มีตารางหรือยังไม่เคยบันทึก ใช้ค่าเริ่มต้นในไฟล์นี้ (ตรงกับข้อความเดิมของหน้าเว็บ)
 * ฟิลด์หลายภาษาเก็บเป็นคีย์แยก: key (ไทย), key_en, key_zh
 */

/**
 * นิยามฟิลด์: key => [ป้ายกำกับ, ชนิด, ความยาวสูงสุด, จำเป็น, หลายภาษา, ค่าเริ่มต้น [th, en], คำแนะนำ]
 * ชนิด: text | textarea | image (ไฟล์ที่อัปผ่านหลังบ้าน) | url (https เท่านั้น) | link (https หรือ path ภายในเว็บ) | email | phone | date (YYYY-MM-DD) | switch ('1' เปิด, '0' ปิด)
 */
const PRIVACY_POLICY_DEFAULT_TH = <<<'THAI'
ประกาศความเป็นส่วนตัวสำหรับการลงทะเบียน Rajabhat Expo 2027
ฉบับร่างสำหรับตรวจสอบและแก้ไขก่อนเผยแพร่จริง

1. ผู้ควบคุมข้อมูลส่วนบุคคล
ผู้ควบคุมข้อมูลคือ [ระบุชื่อหน่วยงาน/นิติบุคคลผู้จัดงาน] ที่อยู่ [ระบุที่อยู่] ติดต่อ [ระบุอีเมลและโทรศัพท์] และเจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO) ติดต่อ [ระบุชื่อหรือหน่วยงานและช่องทางติดต่อ หรือระบุสถานะตามจริง]

2. วัตถุประสงค์และฐานกฎหมาย
ใช้ข้อมูลเพื่อรับและจัดการการลงทะเบียน ติดต่อแจ้งข้อมูลที่เกี่ยวกับงาน ตรวจสอบประเภทและวันที่เข้าร่วม จัดเตรียมการให้บริการ ออกหลักฐานหรือใบประกาศนียบัตรเมื่อเกี่ยวข้อง และดูแลความปลอดภัยของระบบ ทั้งนี้ผู้ควบคุมข้อมูลต้องระบุฐานกฎหมายที่ใช้สำหรับแต่ละวัตถุประสงค์ให้ชัดเจน [เช่น การดำเนินการตามคำขอก่อนเข้าทำสัญญา/สัญญา หน้าที่ตามกฎหมาย หรือประโยชน์โดยชอบด้วยกฎหมาย ตามข้อเท็จจริงและการประเมินของผู้ควบคุมข้อมูล]

3. ประเภทข้อมูลที่เก็บรวบรวม
ข้อมูลระบุตัวบุคคล ได้แก่ คำนำหน้า ชื่อและนามสกุลภาษาไทยและภาษาอังกฤษ; ข้อมูลติดต่อ ได้แก่ อีเมลและโทรศัพท์; ข้อมูลการเข้าร่วม ได้แก่ ประเภทผู้เข้าร่วม วันที่เข้าร่วม สังกัด/หน่วยงาน จังหวัด และข้อมูลสมาชิกในกรณีสมัครแบบกลุ่ม; ข้อมูลบัญชี ได้แก่ ตัวระบุจาก Google และข้อมูลโปรไฟล์ที่ Google ส่งกลับมา (ถ้ามี) หรือรหัสผ่านที่จัดเก็บในรูปแบบแฮชสำหรับผู้สร้างบัญชีเอง ข้อมูลจาก Google ใช้เพื่อช่วยกรอกแบบฟอร์มเท่านั้นและผู้สมัครตรวจสอบหรือแก้ไขได้

4. ความจำเป็นของข้อมูลและผลเมื่อไม่ให้ข้อมูล
ข้อมูลที่ทำเครื่องหมาย * ในแบบฟอร์มจำเป็นต่อการสร้างบัญชีและดำเนินการลงทะเบียน หากไม่ให้ข้อมูลดังกล่าว ผู้จัดงานอาจไม่สามารถสร้างบัญชี รับลงทะเบียน ติดต่อ หรือให้บริการที่เกี่ยวข้องได้ ข้อมูลที่ไม่ทำเครื่องหมาย * เป็นข้อมูลทางเลือก และการไม่ให้ข้อมูลดังกล่าวไม่ควรทำให้ไม่สามารถลงทะเบียนได้ เว้นแต่ผู้จัดงานจะแจ้งเหตุจำเป็นไว้โดยชัดแจ้ง

5. ระยะเวลาเก็บรักษา
เก็บข้อมูลเท่าที่จำเป็นตามวัตถุประสงค์และระยะเวลาที่ผู้ควบคุมข้อมูลกำหนด รวมถึงระยะเวลาที่กฎหมายกำหนดหรือจำเป็นต่อการใช้สิทธิเรียกร้อง เมื่อพ้นกำหนดจะลบ ทำลาย หรือทำให้ไม่สามารถระบุตัวบุคคลได้ โปรดระบุระยะเวลาหรือหลักเกณฑ์ที่แน่นอนก่อนเผยแพร่: [ระบุระยะเวลาเก็บรักษาและวิธีจัดการเมื่อครบกำหนด]

6. ผู้รับข้อมูล
อาจเปิดเผยข้อมูลเท่าที่จำเป็นแก่บุคลากรหรือหน่วยงานที่รับผิดชอบการจัดงาน และผู้ให้บริการระบบ/เทคโนโลยีที่ดำเนินการแทนผู้จัดงาน โปรดระบุประเภทผู้รับ วัตถุประสงค์ และผู้ประมวลผลข้อมูลที่เกี่ยวข้องให้ตรงกับการใช้งานจริง: [ระบุประเภทผู้รับข้อมูล]

7. การใช้บริการ Google
หากเลือกลงทะเบียนผ่าน Google เว็บไซต์จะรับข้อมูลโปรไฟล์ที่ Google ส่งกลับมาและผ่านการตรวจสอบแล้วเท่าที่มี เช่น อีเมลหรือชื่อบางส่วน เพื่อช่วยกรอกแบบฟอร์ม ผู้สมัครต้องตรวจสอบและแก้ไขข้อมูลก่อนส่ง ข้อมูลที่ Google ไม่ส่งมา เช่น คำนำหน้า ชื่อภาษาไทย เบอร์โทรศัพท์ ประเภทผู้เข้าร่วม หรือสังกัด จะไม่ถูกคาดเดา เว็บไซต์จัดเก็บตัวระบุบัญชี Google เพื่อป้องกันการสร้างบัญชีซ้ำและรองรับการยืนยันตัวตน

8. การส่งหรือโอนข้อมูลไปต่างประเทศ
[ระบุว่ามีการส่งหรือโอนข้อมูลไปต่างประเทศหรือไม่ ประเทศปลายทาง ประเภทผู้รับ และมาตรการคุ้มครองที่ใช้ หรือระบุว่าไม่มีเมื่อได้ตรวจสอบแล้ว]

9. สิทธิของเจ้าของข้อมูล
ท่านอาจใช้สิทธิตามกฎหมาย เช่น ขอเข้าถึงหรือรับสำเนา ขอแก้ไข คัดค้าน ขอให้ลบหรือระงับการใช้ข้อมูล ถอนความยินยอมเมื่อการประมวลผลอาศัยความยินยอม และร้องเรียน ทั้งนี้สิทธิและข้อยกเว้นเป็นไปตามกฎหมาย ส่งคำขอได้ที่ [ระบุช่องทางและผู้รับผิดชอบคำขอใช้สิทธิ]

ก่อนเปิดรับลงทะเบียน ผู้ดูแลระบบและผู้ควบคุมข้อมูลควรแทนที่ข้อความในวงเล็บเหลี่ยมด้วยข้อมูลจริง ตรวจฐานกฎหมาย ระยะเวลาเก็บรักษา ประเภทผู้รับ และช่องทางใช้สิทธิให้ครบถ้วน
THAI;

const PRIVACY_POLICY_DEFAULT_EN = <<<'ENGLISH'
Rajabhat Expo 2027 Registration Privacy Notice
Draft for review and completion before publication

1. Data controller
The controller is [enter the name of the event-organizing entity], at [enter address]. Contact: [enter email and telephone]. Data Protection Officer (DPO): [enter the DPO/team and contact channel, or state the verified status accurately].

2. Purposes and legal bases
Data is used to receive and manage registrations, contact registrants about the event, confirm participation type and dates, arrange related services, issue evidence or certificates where relevant, and protect the system. The controller must specify the legal basis for each purpose based on the actual processing: [enter the applicable basis, such as steps requested before a contract, contract, legal obligation, or legitimate interests, as assessed by the controller].

3. Categories of data
Identity data: title and Thai and English given and family names. Contact data: email and telephone. Participation data: participant type, attendance date, affiliation/organization, province, and group-member details for group registrations. Account data: a Google account identifier and profile claims returned by Google, if any, or a password stored as a hash for a self-created account. Google data is used to prefill the form only; registrants can review and edit it.

4. Required data and consequences of not providing it
Fields marked * are required to create an account and process the registration. Without them, the organizer may be unable to create the account, accept the registration, contact the registrant, or provide related services. Unmarked fields are optional and should not prevent registration unless a specific necessity is clearly explained.

5. Retention
Data is retained only as needed for the stated purposes and for the period set by the controller, including any period required by law or needed to establish or exercise legal claims. It will then be deleted, destroyed, or de-identified. Complete before publication: [enter the exact retention period or criteria and disposal method].

6. Recipients
Data may be disclosed as necessary to event staff and service/technology providers acting for the organizer. Complete before publication: [identify recipient categories, purposes, and relevant processors based on actual operations].

7. Google sign-in
If a registrant selects Google, the website receives only profile claims actually returned and validated by Google, such as an email or parts of a name, to help prefill the form. Registrants must review and correct the details before submission. The website will not infer unavailable details such as title, Thai name, telephone, participant type, or affiliation. A Google account identifier is retained to prevent duplicate accounts and support authentication.

8. International transfers
[State whether data is transferred internationally; if so, identify destination countries, recipient categories, and safeguards. State that no transfer occurs only after verification.]

9. Data-subject rights
You may exercise rights under applicable law, including requesting access or a copy, correction, objection, erasure or restriction, withdrawing consent where processing relies on consent, and lodging a complaint. Rights and exceptions are subject to law. Send requests to [enter the request channel and responsible contact].

Before registration opens, the controller and administrator should replace all bracketed text with verified details and confirm the legal bases, retention, recipients, and rights-request channel.
ENGLISH;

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
        'fields' => [],   // มีได้หลายที่ — ดู VENUE_FIELDS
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
    'mascot' => [
        'label'  => 'มาสคอต',
        'icon'   => 'image',
        'fields' => [
            'mascot_show'  => ['แสดงมาสคอตและข้อความ', 'switch', 1, false, false, ['1', ''], 'ปิดแล้วมาสคอตที่มุมจอและข้อความหายไปพร้อมกันทุกหน้า · แก้ข้อความได้ที่ หน้าเว็บ › ส่วนที่แสดงทุกหน้า · มีผลเมื่อกด "บันทึกการตั้งค่า"'],
            'mascot_image' => ['รูปมาสคอต', 'image', 500, false, false, ['', ''], 'แนะนำรูป PNG หรือ WebP พื้นหลังโปร่งใส แนวตั้ง · ใช้ทั้งมุมจอและหน้า "ไม่พบหน้าที่ต้องการ"'],
            'mascot_size'  => ['ขนาดมาสคอต', 'percent', 3, false, false, ['100', ''], 'กด − หรือ + เพื่อย่อหรือขยายมาสคอตที่มุมจอ · 100% คือขนาดปกติ · มีผลเมื่อกด "บันทึกการตั้งค่า"'],
        ],
    ],
    'privacy' => [
        'label'  => 'ความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล',
        'icon'   => 'lock',
        'fields' => [
            'privacy_policy' => ['ประกาศความเป็นส่วนตัวในการลงทะเบียน', 'textarea', 14000, true, true, [PRIVACY_POLICY_DEFAULT_TH, PRIVACY_POLICY_DEFAULT_EN], 'ข้อความนี้จะแสดงก่อนเริ่มลงทะเบียน แก้ไขได้ทั้งภาษาไทยและอังกฤษ โปรดตรวจและแทนที่ข้อความในวงเล็บเหลี่ยมก่อนเปิดรับสมัคร'],
        ],
    ],
    'footer' => [
        'label'  => 'ส่วนท้ายเว็บไซต์และลิงก์',
        'icon'   => 'file',
        'fields' => [
            'footer_tagline' => ['คำโปรยส่วนท้าย', 'textarea', 500, false, true, ['Research Synergy · พลังวิจัย ภูมิปัญญาอีสาน เชื่อมต่ออนาคตไทยด้วยวิจัยและนวัตกรรม', 'Research Synergy · Harnessing research and Isan wisdom to connect Thailand’s future through innovation'], ''],
            'copyright'      => ['ข้อความลิขสิทธิ์', 'text', 200, false, false, ['© 2027 Rajabhat Expo · NRRU', ''], ''],
            'booth_map_url'  => ['ลิงก์แผนผังบูธนิทรรศการ', 'link', 500, false, false, ['', ''], 'ปุ่ม "แผนผังบูธนิทรรศการ" ในหน้านิทรรศการ เว้นว่าง = ไม่แสดงปุ่ม · ใส่ลิงก์ https:// หรือหน้าในเว็บ เช่น index.php?page=news&id=32'],
        ],
    ],
];

/**
 * ฟิลด์ของสถานที่จัดงาน 1 แห่ง (รูปแบบเดียวกับ SETTINGS_GROUPS) — เพิ่มได้หลายแห่ง
 * เก็บเป็น JSON ในคีย์ venues · แห่งแรกคือสถานที่หลัก และคัดลอกลงคีย์ venue_* และ map_url ให้ site_contact()
 */
const VENUE_FIELDS = [
    'name'    => ['ชื่อสถานที่', 'text', 200, true, true, ['', ''], ''],
    'org'     => ['หน่วยงาน', 'text', 200, false, true, ['', ''], ''],
    'address' => ['ที่อยู่', 'textarea', 500, false, true, ['', ''], ''],
    'map_url' => ['ลิงก์แผนที่ (Google Maps)', 'url', 500, false, false, ['', ''], 'ต้องขึ้นต้นด้วย https://'],
];
const VENUES_MAX = 20;

/** ค่าที่ระบบสร้างจากวันเริ่ม–สิ้นสุดตอนบันทึก (ค่าเริ่มต้นตรงกับ event_start/event_end) */
const SETTINGS_DERIVED = [
    'event_dates'    => '13–16 กุมภาพันธ์ 2570',
    'event_dates_en' => '13–16 February 2027',
    'event_month'    => 'กุมภาพันธ์ 2570',
    'event_month_en' => 'February 2027',
    'event_days'     => '13, 14, 15, 16',
    // คัดลอกจากสถานที่แห่งแรก
    'venue_name'       => 'หอประชุมราชภัฏรังสฤษฏ์',
    'venue_name_en'    => 'Rajabhat Rangsarit Auditorium',
    'venue_name_zh'    => '',
    'venue_org'        => 'มหาวิทยาลัยราชภัฏนครราชสีมา (NRRU)',
    'venue_org_en'     => 'Nakhon Ratchasima Rajabhat University',
    'venue_org_zh'     => '',
    'venue_address'    => '',
    'venue_address_en' => '',
    'venue_address_zh' => '',
    'map_url'          => '',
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

/** รูปมาสคอตที่มากับเว็บ ใช้เมื่อยังไม่ได้อัปรูปใหม่ */
const MASCOT_DEFAULT = 'assets/media/brand/mascot.webp';

const MASCOT_SIZE_MIN = 50;
const MASCOT_SIZE_MAX = 200;

/** แสดงมาสคอตที่มุมจอพร้อมข้อความหรือไม่ */
function mascot_visible(): bool
{
    return setting('mascot_show') !== '0';
}

/** ขนาดมาสคอตที่มุมจอเทียบกับขนาดปกติ (1.0) */
function mascot_scale(): float
{
    $v = (int) setting('mascot_size');
    return $v < MASCOT_SIZE_MIN || $v > MASCOT_SIZE_MAX ? 1.0 : $v / 100;
}

/** รูปมาสคอตที่ใช้อยู่ พร้อมขนาดจริงของรูป @return array{src: string, w: int, h: int} */
function site_mascot(): array
{
    $root = dirname(__DIR__) . '/';
    $src = setting('mascot_image');
    $size = $src !== '' && is_file($root . $src) ? @getimagesize($root . $src) : false;
    return $size !== false
        ? ['src' => $src, 'w' => (int) $size[0], 'h' => (int) $size[1]]
        : ['src' => MASCOT_DEFAULT, 'w' => 480, 'h' => 640];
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

/** คีย์ทั้งหมดของสถานที่ 1 แห่ง => คีย์เดี่ยวของสถานที่หลักใน site_settings */
function venue_keys(): array
{
    $out = [];
    foreach (VENUE_FIELDS as $k => $f) {
        foreach ($f[4] ? ['', '_en', '_zh'] : [''] as $suf) {
            $out[$k . $suf] = ($k === 'map_url' ? 'map_url' : 'venue_' . $k) . $suf;
        }
    }
    return $out;
}

/**
 * สถานที่จัดงานทั้งหมด (ทุกภาษา) เรียงตามที่กรอก — ถ้ายังไม่เคยบันทึกแบบหลายแห่ง ใช้สถานที่เดี่ยวเดิม
 * @return list<array<string, string>>
 */
function settings_venues(): array
{
    $stored = settings_stored();
    $keys = venue_keys();
    if (isset($stored['venues'])) {
        $list = json_decode((string) $stored['venues'], true);
        $out = [];
        foreach (is_array($list) ? $list : [] as $v) {
            if (is_array($v)) {
                $out[] = array_map(static fn (string $k): string => (string) ($v[$k] ?? ''), array_combine(array_keys($keys), array_keys($keys)));
            }
        }
        return $out;
    }
    $one = array_map(static fn (string $flat): string => setting($flat), $keys);
    return trim(implode('', $one)) === '' ? [] : [$one];
}

/**
 * สถานที่จัดงานทั้งหมดตามภาษาที่เลือก — สำหรับให้หน้าเว็บวนแสดง (ภาษาอื่นที่เว้นว่างใช้ภาษาไทย)
 * @return list<array{name: string, org: string, address: string, map_url: string}>
 */
function site_venues(): array
{
    $lang = function_exists('content_lang') ? content_lang() : 'th';
    $out = [];
    foreach (settings_venues() as $v) {
        $row = [];
        foreach (array_keys(VENUE_FIELDS) as $k) {
            $t = $lang !== 'th' ? trim($v[$k . '_' . $lang] ?? '') : '';
            $row[$k] = $t !== '' ? $t : $v[$k];
        }
        $out[] = $row;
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
 * ตรวจสถานที่จัดงานจากฟอร์ม venues[ลำดับ][ฟิลด์] — แถวที่ว่างทุกช่องถูกตัดทิ้ง
 * คีย์ข้อผิดพลาดคือ venues_{ตำแหน่ง}_{ฟิลด์} (ตำแหน่งนับตามที่ส่งมา)
 * @return array{0: array<string, string>, 1: array<string, string>}
 */
function venues_from_post(mixed $raw): array
{
    $rows = is_array($raw) ? array_values($raw) : [];
    if (count($rows) > VENUES_MAX) {
        return [[], ['venues' => 'เพิ่มสถานที่ได้ไม่เกิน ' . VENUES_MAX . ' แห่ง']];
    }
    $list = [];
    $errors = [];
    foreach ($rows as $i => $row) {
        $v = [];
        foreach (VENUE_FIELDS as $k => $f) {
            foreach ($f[4] ? ['', '_en', '_zh'] : [''] as $suf) {
                $v[$k . $suf] = clean_text(is_array($row) ? ($row[$k . $suf] ?? '') : '', $f[2], $f[1] === 'textarea');
            }
        }
        if (implode('', $v) === '') {
            continue;
        }
        if ($v['name'] === '') {
            $errors["venues_{$i}_name"] = 'กรุณากรอกชื่อสถานที่';
        }
        if ($v['map_url'] !== '' && !preg_match('#^https://[^\s<>"\']+$#i', $v['map_url'])) {
            $errors["venues_{$i}_map_url"] = 'ลิงก์แผนที่ต้องขึ้นต้นด้วย https://';
        }
        $list[] = $v;
    }
    $json = (string) json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (strlen($json) > 60000) {   // คอลัมน์ v เป็น TEXT (64 KB)
        $errors['venues'] = 'ข้อมูลสถานที่ยาวเกินไป กรุณาย่อข้อความหรือลดจำนวนสถานที่';
    }
    $vals = ['venues' => $json];
    foreach (venue_keys() as $k => $flat) {
        $vals[$flat] = $list[0][$k] ?? '';
    }
    return [$vals, $errors];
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
            if ($type === 'switch') {
                $v = $v === '1' ? '1' : '0';   // checkbox ที่ปิดอยู่ไม่ถูกส่งมากับฟอร์ม
            } elseif ($required && $suffix === '' && $v === '') {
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
                    case 'image':
                        if (!preg_match('#^uploads/\d{4}/\d{2}/[a-f0-9]{16}\.(?:jpg|png|webp)$#', $v)) {
                            $err = "$label ไม่ถูกต้อง";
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
                    case 'percent':
                        if (!preg_match('/^\d{1,3}$/', $v) || (int) $v < MASCOT_SIZE_MIN || (int) $v > MASCOT_SIZE_MAX) {
                            $err = "$label ต้องเป็นตัวเลข " . MASCOT_SIZE_MIN . '–' . MASCOT_SIZE_MAX;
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
    [$venueVals, $venueErrs] = venues_from_post($post['venues'] ?? []);
    $vals += $venueVals;
    $errors += $venueErrs;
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

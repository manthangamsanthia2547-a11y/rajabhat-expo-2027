<?php
declare(strict_types=1);

/**
 * ข้อความบนหน้าเว็บที่แก้ได้จากแอดมิน › แก้ไขหน้าเว็บ
 * หน้าเว็บเรียก pt('คีย์') · ค่าที่แก้เก็บใน site_settings ชื่อ pt_<คีย์> และ pt_<คีย์>_en
 * ข้อความที่ยังไม่เคยแก้ใช้ค่าตั้งต้นในไฟล์นี้
 *
 * หน้า => [label, url (ค่า page), icon, fields: คีย์ => [ป้ายกำกับ, text|textarea, เว้นว่างเพื่อซ่อนได้, ไทย, อังกฤษ]]
 */
const PAGE_TEXTS = [
    'home' => [
        'label'  => 'หน้าแรก',
        'url'    => '',
        'icon'   => 'home',
        'fields' => [
            'home_btn_register' => ['ปุ่มสีทองบนแบนเนอร์', 'text', false, 'ลงทะเบียนเข้าร่วมงาน ฟรี!', 'Register for Free'],
            'home_btn_about' => ['ปุ่มสีขาวบนแบนเนอร์', 'text', false, 'เกี่ยวกับงาน', 'About the Expo'],
            'home_hl_title' => ['หัวข้อส่วนไฮไลต์', 'text', false, 'กิจกรรมภายในงาน', 'Event Highlights'],
            'home_news_title' => ['หัวข้อส่วนข่าว', 'text', false, 'ข่าวสารประชาสัมพันธ์', 'News & Updates'],
            'home_news_intro' => ['คำอธิบายใต้หัวข้อข่าว', 'textarea', true, 'ติดตามข่าวสาร กิจกรรม และความเคลื่อนไหวล่าสุดของงาน Rajabhat Expo 2027', 'Follow the latest news, activities, and updates from Rajabhat Expo 2027.'],
            'home_news_btn' => ['ปุ่มดูข่าว', 'text', false, 'ดูข่าวทั้งหมด', 'All news'],
            'home_reg_title' => ['หัวข้อส่วนลงทะเบียน', 'text', false, 'ร่วมเป็นส่วนหนึ่งของงาน', 'Be part of the Expo'],
            'home_reg_btn' => ['ปุ่มส่วนลงทะเบียน', 'text', false, 'ทุกประเภทการลงทะเบียน', 'All registration types'],
        ],
    ],
    'about' => [
        'label'  => 'เกี่ยวกับงาน',
        'url'    => 'about',
        'icon'   => 'building',
        'fields' => [
        ],
    ],
    'schedule' => [
        'label'  => 'กำหนดการ',
        'url'    => 'schedule',
        'icon'   => 'calendar',
        'fields' => [
            'schedule_desc' => ['คำอธิบายใต้ชื่อหน้า (ต่อท้ายด้วยวันจัดงานให้เอง)', 'textarea', true, 'กำหนดการกิจกรรมตลอดการจัดงาน', 'The full programme'],
        ],
    ],
    'exhibition' => [
        'label'  => 'นิทรรศการ',
        'url'    => 'exhibition',
        'icon'   => 'image',
        'fields' => [
            'exhibition_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'นิทรรศการผลงานวิจัยและนวัตกรรมจากทั่วภาคอีสาน', 'Research and innovation from across Isan'],
            'exhibition_info' => ['หัวข้อกล่องข้อมูล', 'text', false, 'ข้อมูลการเข้าชม', 'Plan your visit'],
            'exhibition_btn_register' => ['ปุ่มลงทะเบียน', 'text', false, 'ลงทะเบียนเข้าร่วมงาน', 'Register to attend'],
            'exhibition_btn_schedule' => ['ปุ่มกำหนดการ', 'text', false, 'ดูกำหนดการ', 'View schedule'],
        ],
    ],
    'conference' => [
        'label'  => 'ประชุมเสวนา',
        'url'    => 'conference',
        'icon'   => 'mic',
        'fields' => [
            'conference_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'เวทีเสวนาวิชาการโดยผู้ทรงคุณวุฒิระดับประเทศ', 'Conference and seminar sessions'],
        ],
    ],
    'speakers' => [
        'label'  => 'วิทยากร',
        'url'    => 'speakers',
        'icon'   => 'mic',
        'fields' => [
            'speakers_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'ผู้ทรงคุณวุฒิและวิทยากรในงาน Rajabhat Expo 2027', 'Speakers at Rajabhat Expo 2027.'],
            'speakers_search' => ['ข้อความเหนือช่องค้นหา', 'text', false, 'ค้นหาวิทยากรตามชื่อ หน่วยงาน หรือหัวข้อบรรยาย', 'Search speakers by name, organization, or topic'],
            'speakers_detail' => ['คำอธิบายในหน้าประวัติวิทยากร', 'textarea', true, 'ประวัติและหัวข้อบรรยายของวิทยากรผู้ทรงคุณวุฒิ', 'Speaker biography and session topic.'],
        ],
    ],
    'documents' => [
        'label'  => 'เอกสาร',
        'url'    => 'documents',
        'icon'   => 'file',
        'fields' => [
            'documents_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'เอกสาร แบบฟอร์ม และประกาศที่เกี่ยวข้องกับการจัดงาน', 'Programme, maps, notices, forms and official downloads.'],
            'documents_search' => ['ข้อความเหนือช่องค้นหา', 'text', false, 'ดาวน์โหลดเอกสาร แบบฟอร์ม และประกาศทางการ', 'Official documents, forms, and announcements'],
        ],
    ],
    'news' => [
        'label'  => 'ข่าวสาร',
        'url'    => 'news',
        'icon'   => 'news',
        'fields' => [
            'news_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'ติดตามข่าวสาร ประกาศ และความเคลื่อนไหวจากงานมหกรรม', 'Official announcements and event updates.'],
            'news_search' => ['ข้อความเหนือช่องค้นหา', 'text', false, 'ข่าวสารและประกาศของงาน Rajabhat Expo 2027', 'Rajabhat Expo 2027 news and announcements'],
        ],
    ],
    'statistics' => [
        'label'  => 'สถิติ',
        'url'    => 'statistics',
        'icon'   => 'chart',
        'fields' => [
        ],
    ],
    'register' => [
        'label'  => 'ลงทะเบียน',
        'url'    => 'register',
        'icon'   => 'ticket',
        'fields' => [
            'register_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'เลือกประเภทการเข้าร่วมงาน แล้วกดไปยังแบบฟอร์มลงทะเบียน', 'Choose how you want to take part, then open the registration form.'],
            'register_kicker' => ['ข้อความเล็กเหนือหัวข้อประเภท', 'text', false, 'ประเภทการลงทะเบียน', 'Registration types'],
            'register_title' => ['หัวข้อประเภทการลงทะเบียน', 'text', false, 'รูปแบบการเข้าร่วมงาน', 'Ways to take part'],
            'register_steps_kicker' => ['ข้อความเล็กเหนือหัวข้อขั้นตอน', 'text', false, 'ขั้นตอนการลงทะเบียน', 'How to register'],
            'register_steps_title' => ['หัวข้อขั้นตอน', 'text', false, 'ลงทะเบียนง่าย ๆ ใน 3 ขั้นตอน', 'Register in 3 easy steps'],
            'register_step1' => ['ขั้นตอนที่ 1', 'text', false, 'เลือกประเภทการลงทะเบียน', 'Choose a registration type'],
            'register_step1_desc' => ['ขั้นตอนที่ 1 · รายละเอียด', 'textarea', false, 'ดูรายละเอียดแต่ละประเภท แล้วเลือกประเภทที่ตรงกับคุณ', 'Review the types and pick the one that fits you.'],
            'register_step2' => ['ขั้นตอนที่ 2', 'text', false, 'กรอกแบบฟอร์มลงทะเบียน', 'Fill in the form'],
            'register_step2_desc' => ['ขั้นตอนที่ 2 · รายละเอียด', 'textarea', false, 'กรอกข้อมูลในแบบฟอร์ม แล้วกดยืนยันการลงทะเบียน', 'Complete the form and confirm your registration.'],
            'register_step3' => ['ขั้นตอนที่ 3', 'text', false, 'ตรวจสอบและเข้าร่วมงาน', 'Check and attend'],
            'register_step3_desc' => ['ขั้นตอนที่ 3 · รายละเอียด', 'textarea', false, 'เข้าสู่ระบบสมาชิกเพื่อตรวจสอบสถานะ แล้วมาร่วมงานตามวันที่กำหนด', 'Sign in to the member portal to check your status, then join us on the event days.'],
        ],
    ],
    'register-start' => [
        'label'  => 'เลือกวิธีลงทะเบียน',
        'url'    => 'register-start',
        'icon'   => 'ticket',
        'fields' => [
            'regstart_title' => ['ชื่อหน้า', 'text', false, 'เลือกวิธีลงทะเบียน', 'Choose how to register'],
            'regstart_notice' => ['หัวข้อกล่องประกาศ', 'text', false, 'อ่านประกาศก่อนลงทะเบียน', 'Review the privacy notice'],
            'regstart_policy_title' => ['ชื่อประกาศความเป็นส่วนตัว', 'text', false, 'ประกาศความเป็นส่วนตัวสำหรับการลงทะเบียน', 'Registration privacy notice'],
            'regstart_policy_note' => ['หมายเหตุใต้ประกาศ', 'textarea', false, 'โปรดอ่านประกาศฉบับนี้ก่อนเลือกวิธีลงทะเบียน เนื้อหาแก้ไขได้โดยผู้ดูแลระบบ', 'Please read this notice before choosing a registration method. The administrator can edit its contents.'],
            'regstart_google_title' => ['หัวข้อสมัครด้วย Google', 'text', false, 'สมัครด้วยบัญชี Google', 'Continue with Google'],
            'regstart_google_desc' => ['คำอธิบายสมัครด้วย Google', 'textarea', false, 'ใช้ข้อมูลโปรไฟล์ Google เพื่อช่วยกรอกแบบฟอร์ม', 'Use available Google profile details to prefill the form'],
            'regstart_google_off' => ['ข้อความเมื่อยังไม่เปิดใช้ Google', 'textarea', false, 'ยังไม่เปิดให้ใช้บัญชี Google ในขณะนี้ กรุณาใช้อีเมลและรหัสผ่านแทน', 'Google sign-in is not available yet. Please use an email and password instead.'],
            'regstart_create_title' => ['หัวข้อสร้างบัญชีเอง', 'text', false, 'สร้างบัญชีด้วยตนเอง', 'Create an account'],
            'regstart_create_desc' => ['คำอธิบายสร้างบัญชีเอง', 'textarea', false, 'กรอกข้อมูลด้วยตนเองและตั้งรหัสผ่านในขั้นตอนถัดไป', 'Enter your details and set a password on the next step'],
        ],
    ],
    'login' => [
        'label'  => 'เข้าสู่ระบบ',
        'url'    => 'login',
        'icon'   => 'users',
        'fields' => [
            'login_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'เข้าสู่ระบบด้วย Google หรืออีเมลและรหัสผ่านของบัญชีที่สร้างเอง', 'Sign in with Google or the email and password for a self-created account.'],
            'login_title' => ['หัวข้อกล่องเข้าสู่ระบบ', 'text', false, 'ระบบสมาชิก', 'Member portal'],
            'login_card_desc' => ['คำอธิบายในกล่อง', 'textarea', true, 'เลือก Google ที่ใช้ลงทะเบียน หรือเข้าสู่ระบบด้วยอีเมลและรหัสผ่านหากเลือกสร้างบัญชีเอง', 'Choose the Google account used at registration, or use email and password if you created an account yourself.'],
            'login_google_off' => ['ข้อความเมื่อยังไม่เปิดใช้ Google', 'textarea', false, 'ยังไม่เปิดให้ใช้บัญชี Google ในขณะนี้ กรุณาใช้อีเมลและรหัสผ่านแทน', 'Google sign-in is not available yet. Please use an email and password instead.'],
            'login_note_title' => ['หัวข้อหมายเหตุ', 'text', false, 'สำหรับบัญชี Google', 'For Google accounts'],
            'login_note' => ['หมายเหตุ', 'textarea', false, 'ต้องเข้าสู่ระบบด้วย Google เดียวกับที่ใช้ลงทะเบียน ระบบจะไม่สร้างหรือเชื่อมบัญชีจากอีเมลให้อัตโนมัติ', 'Sign in with the same Google account used at registration. Accounts are not created or linked automatically by email.'],
            'login_steps_title' => ['หัวข้อขั้นตอน', 'text', false, 'เข้าใช้งานระบบสมาชิกใน 3 ขั้นตอน', 'Member access in 3 steps'],
            'login_step1' => ['ขั้นตอนที่ 1', 'text', false, 'ลงทะเบียนเข้าร่วมงาน', 'Register for the event'],
            'login_step1_desc' => ['ขั้นตอนที่ 1 · รายละเอียด', 'textarea', false, 'สมัครผ่านหน้าลงทะเบียน เลือกประเภทที่ต้องการเข้าร่วม', 'Sign up on the registration page and choose your participation type.'],
            'login_step2' => ['ขั้นตอนที่ 2', 'text', false, 'เข้าสู่ระบบ', 'Sign in'],
            'login_step2_desc' => ['ขั้นตอนที่ 2 · รายละเอียด', 'textarea', false, 'เลือก Google ที่ใช้ลงทะเบียน หรือกรอกอีเมลและรหัสผ่านของบัญชีที่สร้างเอง', 'Use the Google account you registered with, or the email and password for a self-created account.'],
            'login_step3' => ['ขั้นตอนที่ 3', 'text', false, 'ตรวจสอบข้อมูล', 'Review your details'],
            'login_step3_desc' => ['ขั้นตอนที่ 3 · รายละเอียด', 'textarea', false, 'ดูข้อมูลการลงทะเบียนที่บันทึกไว้ หากต้องการแก้ไขโปรดติดต่อฝ่ายลงทะเบียน', 'Review your saved registration details. Contact the registration desk to request a correction.'],
            'login_help' => ['ข้อความช่วยเหลือ', 'textarea', false, 'หากจำอีเมลหรือรหัสผ่านที่ตั้งไว้ไม่ได้ โปรดติดต่อฝ่ายลงทะเบียนของงาน', 'Can\'t remember your email or password? Contact the registration desk.'],
        ],
    ],
    'certificates' => [
        'label'  => 'ใบประกาศนียบัตร',
        'url'    => 'certificates',
        'icon'   => 'file',
        'fields' => [
            'cert_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'ค้นหาใบประกาศนียบัตรด้วยชื่อหรือนามสกุลบางส่วน', 'Find your certificate by entering part of your first or last name.'],
            'cert_title' => ['หัวข้อกล่องค้นหา', 'text', false, 'ค้นหาด้วยชื่อ–นามสกุล', 'Search by name'],
            'cert_note_title' => ['หัวข้อแจ้งเวลาเปิดบริการ', 'text', false, 'เปิดให้บริการหลังจบงาน', 'Available after the event'],
            'cert_note' => ['รายละเอียดเวลาเปิดบริการ', 'textarea', false, 'ค้นหา ดาวน์โหลด และพิมพ์ใบประกาศนียบัตรได้ที่หน้านี้', 'Search, download and print your certificate on this page.'],
            'cert_none' => ['ข้อความเมื่อค้นหาไม่พบ', 'textarea', false, 'ใบประกาศนียบัตรของ Rajabhat Expo 2027 จะเปิดให้ค้นหาและดาวน์โหลดหลังจบงาน หากมีข้อสงสัยโปรดติดต่อฝ่ายลงทะเบียนของงาน', 'Rajabhat Expo 2027 certificates will be available to search and download after the event. For questions, please contact the registration desk.'],
            'cert_steps_title' => ['หัวข้อขั้นตอน', 'text', false, 'รับใบประกาศนียบัตรใน 3 ขั้นตอน', 'Get your certificate in 3 steps'],
            'cert_step1' => ['ขั้นตอนที่ 1', 'text', false, 'พิมพ์ชื่อหรือนามสกุล', 'Type a first or last name'],
            'cert_step1_desc' => ['ขั้นตอนที่ 1 · รายละเอียด', 'textarea', false, 'ใช้ชื่อตามที่ลงทะเบียนไว้ พิมพ์เพียงบางส่วนก็ค้นหาได้', 'Use the name you registered with; part of it is enough.'],
            'cert_step2' => ['ขั้นตอนที่ 2', 'text', false, 'ตรวจสอบรายชื่อ', 'Check the results'],
            'cert_step2_desc' => ['ขั้นตอนที่ 2 · รายละเอียด', 'textarea', false, 'เลือกรายชื่อที่ตรงกับชื่อ–นามสกุลและกิจกรรมที่ลงทะเบียนไว้', 'Pick the entry that matches your name and registered activity.'],
            'cert_step3' => ['ขั้นตอนที่ 3', 'text', false, 'ดาวน์โหลดหรือพิมพ์', 'Download or print'],
            'cert_step3_desc' => ['ขั้นตอนที่ 3 · รายละเอียด', 'textarea', false, 'เลือกใบประกาศนียบัตรของคุณ แล้วดาวน์โหลดหรือสั่งพิมพ์ได้ทันที', 'Pick your certificate, then download or print it.'],
            'cert_help' => ['ข้อความช่วยเหลือ', 'textarea', false, 'หากค้นหาไม่พบ ลองพิมพ์เฉพาะชื่อหรือเฉพาะนามสกุล หรือติดต่อฝ่ายลงทะเบียนของงาน', 'If nothing is found, try only the first or last name, or contact the registration desk.'],
        ],
    ],
    'contact' => [
        'label'  => 'ติดต่อเรา',
        'url'    => 'contact',
        'icon'   => 'mail',
        'fields' => [
            'contact_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'ส่งคำถามหรือข้อเสนอแนะถึงทีมจัดงาน', 'Send a question or feedback to the organising team.'],
            'contact_form_title' => ['หัวข้อแบบฟอร์ม', 'text', false, 'ส่งข้อความถึงทีมงาน', 'Message the team'],
            'contact_sent_title' => ['หัวข้อเมื่อส่งสำเร็จ', 'text', false, 'ส่งข้อความเรียบร้อยแล้ว', 'Message sent'],
            'contact_sent' => ['ข้อความเมื่อส่งสำเร็จ', 'textarea', false, 'ขอบคุณที่ติดต่อเรา ทีมงานได้รับข้อความของคุณแล้ว', 'Thank you for contacting us. The team has received your message.'],
        ],
    ],
    'cookie-policy' => [
        'label'  => 'นโยบายคุกกี้',
        'url'    => 'cookie-policy',
        'icon'   => 'shield',
        'fields' => [
            'cookie_desc' => ['คำอธิบายใต้ชื่อหน้า', 'textarea', true, 'เว็บนี้เก็บอะไร และคุณเลือกอะไรได้บ้าง', 'What we store and what you can choose.'],
            'cookie_what_title' => ['หัวข้อ 1', 'text', false, 'คุกกี้คืออะไร', 'What cookies are'],
            'cookie_what' => ['เนื้อหา 1', 'textarea', false, 'คุกกี้คือข้อมูลขนาดเล็กที่เว็บไซต์เก็บไว้ในเบราว์เซอร์ เพื่อจำสิ่งที่จำเป็นระหว่างการใช้งาน เว็บไซต์นี้ไม่ใช้คุกกี้โฆษณา', 'Cookies are small pieces of data a website stores in your browser to remember things while you use it. This website does not use advertising cookies.'],
            'cookie_need_title' => ['หัวข้อ 2', 'text', false, 'คุกกี้ที่จำเป็น', 'Necessary cookies'],
            'cookie_need' => ['เนื้อหา 2', 'textarea', false, 'ทำให้เว็บไซต์ทำงานได้และปลอดภัย จึงปิดไม่ได้', 'These keep the site working and secure, so they cannot be turned off.'],
            'cookie_stat_title' => ['หัวข้อ 3', 'text', false, 'คุกกี้วิเคราะห์', 'Analytics cookies'],
            'cookie_stat' => ['เนื้อหา 3', 'textarea', false, 'ใช้เมื่อคุณกดยอมรับเท่านั้น ถ้าปฏิเสธ เว็บจะไม่ตั้งคุกกี้นี้ และลบของเดิมออกเมื่อคุณเปิดหน้าถัดไป', 'Used only if you accept. If you reject, we do not set this cookie, and any existing one is removed when you open the next page.'],
            'cookie_count_title' => ['หัวข้อ 4', 'text', false, 'การนับผู้เข้าชมโดยไม่ใช้คุกกี้', 'Visitor counts without cookies'],
            'cookie_count' => ['เนื้อหา 4', 'textarea', false, 'เว็บนับจำนวนครั้งที่เปิดแต่ละหน้าเป็นยอดรวมรายวัน ไม่เก็บหมายเลข IP และไม่ระบุว่าใครเป็นผู้เปิด', 'We count how many times each page is opened as a daily total. No IP address is kept with it and it does not identify you.'],
            'cookie_ext_title' => ['หัวข้อ 5', 'text', false, 'บริการภายนอก', 'Other services'],
            'cookie_ext' => ['เนื้อหา 5', 'textarea', false, 'เว็บโหลดแบบอักษรจาก Google Fonts และถ้าคุณเลือกเข้าสู่ระบบด้วย Google จะไปที่หน้าของ Google ซึ่งใช้คุกกี้ตามนโยบายของ Google เอง', 'The site loads fonts from Google Fonts. If you choose to sign in with Google, you go to Google’s own page, which uses cookies under Google’s policy.'],
            'cookie_change_title' => ['หัวข้อ 6', 'text', false, 'เปลี่ยนตัวเลือกของคุณ', 'Change your choice'],
            'cookie_change' => ['เนื้อหา 6', 'textarea', false, 'เปลี่ยนได้ทุกเมื่อจากปุ่มนี้หรือลิงก์ "ตั้งค่าคุกกี้" ท้ายเว็บ หรือลบคุกกี้จากการตั้งค่าของเบราว์เซอร์', 'Use this button or the “Cookie settings” link in the footer at any time, or delete cookies in your browser settings.'],
        ],
    ],
    'common' => [
        'label'  => 'ส่วนที่แสดงทุกหน้า',
        'url'    => '',
        'icon'   => 'menu',
        'fields' => [
            'footer_contact' => ['ท้ายเว็บ: ข้อความใต้ "ติดต่อเรา"', 'textarea', true, 'มีคำถามเกี่ยวกับงาน ส่งข้อความถึงทีมงานได้ที่หน้าติดต่อเรา', 'Questions about the expo? Send the team a message.'],
            'footer_contact_link' => ['ท้ายเว็บ: ลิงก์ติดต่อ', 'text', false, 'ติดต่อทีมงาน', 'Contact the team'],
            'mascot_hello' => ['มาสคอต: คำทักทาย', 'text', false, 'สวัสดีครับ 👋', 'Hello! 👋'],
            'mascot_text' => ['มาสคอต: ข้อความต้อนรับ', 'text', false, 'ยินดีต้อนรับสู่ Rajabhat Expo 2027', 'Welcome to Rajabhat Expo 2027'],
            'mascot_cta' => ['มาสคอต: ปุ่ม', 'text', false, 'ลงทะเบียนเลย →', 'Register now →'],
        ],
    ],
];

/**
 * หน้าที่เปลี่ยนรูปแบนเนอร์หัวหน้าได้จากหลังบ้าน => รูปเดิมของเว็บ (ใช้แสดงตัวอย่าง ตัวจริงกำหนดใน CSS)
 * รูปที่อัปเก็บใน site_settings ชื่อ cover_<หน้า>
 */
const PAGE_BANNER_IMAGES = [
    'about'        => 'assets/media/covers/cover-about-hall.jpg',
    'schedule'     => 'assets/media/covers/cover-schedule-purple.jpg',
    'exhibition'   => 'assets/media/covers/cover-exhibition-purple.jpg',
    'conference'   => 'assets/media/covers/cover-conference-purple.jpg',
    'speakers'     => 'assets/media/covers/cover-speakers.jpg',
    'documents'    => 'assets/media/covers/cover-documents.jpg',
    'news'         => 'assets/media/covers/cover-news.jpg',
    'statistics'   => 'assets/media/covers/cover-statistics-chart.jpg',
    'register'     => 'assets/media/covers/cover-register.jpg',
    'login'        => 'assets/media/covers/cover-login.jpg',
    'certificates' => 'assets/media/covers/cover-certificates.jpg',
    'contact'      => 'assets/media/covers/cover-contact-calendar.jpg',
];

/** รูปแบนเนอร์หัวหน้าที่แอดมินอัปไว้ · '' = ใช้รูปเดิมของเว็บ (รวมกรณีไฟล์หาย) */
function page_cover(string $page): string
{
    $src = isset(PAGE_BANNER_IMAGES[$page]) ? (string) (settings_stored()['cover_' . $page] ?? '') : '';
    return preg_match('#^uploads/[\w/.-]+$#', $src) && is_file(dirname(__DIR__) . '/' . $src) ? $src : '';
}

/** บันทึกรูปแบนเนอร์หัวหน้า · '' = กลับไปใช้รูปเดิมของเว็บ */
function page_cover_save(string $page, string $src): void
{
    if ($src === '') {
        db_query('DELETE FROM site_settings WHERE k = ?', ['cover_' . $page]);
    } else {
        db_query('INSERT INTO site_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', ['cover_' . $page, $src]);
    }
    settings_stored(true);
}

/** CSS ของรูปแบนเนอร์ที่แอดมินเปลี่ยน (header.php ใส่ต่อท้าย CSS ของธีม) · url ต้องเริ่มจากรากเว็บเพราะตัวแปรถูกใช้ในไฟล์ CSS */
function page_covers_css(): string
{
    $base = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
    $css = '';
    foreach (array_keys(PAGE_BANNER_IMAGES) as $page) {
        $src = page_cover($page);
        if ($src !== '') {
            $css .= str_repeat('.page-header-banner', 4) . '.page-header-' . $page
                . '{--page-cover:url("' . implode('/', array_map('rawurlencode', explode('/', $base . $src))) . '");background-position:center,center,right center}';
        }
    }
    return $css;
}

/** นิยามของทุกข้อความ (คีย์ => field) */
function page_text_fields(): array
{
    static $all = null;
    return $all ??= array_merge(...array_values(array_column(PAGE_TEXTS, 'fields')));
}

/** ข้อความที่ใช้อยู่ @return array{0: string, 1: string} [ไทย, อังกฤษ] */
function page_text_pair(string $key): array
{
    [, , , $th, $en] = page_text_fields()[$key] ?? ['', '', false, '', ''];
    $stored = settings_stored();
    return array_key_exists('pt_' . $key, $stored)
        ? [(string) $stored['pt_' . $key], (string) ($stored['pt_' . $key . '_en'] ?? '')]
        : [$th, $en];
}

/** ข้อความตามภาษาที่ผู้เข้าชมเลือก (อังกฤษเว้นว่าง = ใช้ภาษาไทย) */
function pt(string $key): string
{
    [$th, $en] = page_text_pair($key);
    return t($th, $en !== '' ? $en : $th);
}

/**
 * บันทึกข้อความของหน้าหนึ่งจากฟอร์มแอดมิน
 * ช่องที่ซ่อนไม่ได้แล้วเว้นว่าง หรือเหมือนข้อความเดิม = กลับไปใช้ค่าตั้งต้น
 * @return list<string> ป้ายกำกับของช่องที่เปลี่ยน
 */
function page_texts_save(string $page, array $post): array
{
    $pdo = db();
    if ($pdo === null) {
        throw new RuntimeException('database unavailable');
    }
    $changed = [];
    $pdo->beginTransaction();
    try {
        foreach (PAGE_TEXTS[$page]['fields'] as $key => [$label, $type, $canHide, $dTh, $dEn]) {
            if (!is_string($post[$key] ?? null)) {
                continue;   // ฟอร์มไม่ได้ส่งช่องนี้มา: ไม่แตะค่าเดิม
            }
            $multi = $type === 'textarea';
            $th = clean_text($post[$key], page_text_max($type), $multi);
            $en = clean_text($post[$key . '_en'] ?? '', page_text_max($type), $multi);
            if ($th === '' && !$canHide) {
                [$th, $en] = [$dTh, $dEn];
            }
            if ([$th, $en] === page_text_pair($key)) {
                continue;
            }
            $changed[] = $label;
            if ($th === $dTh && $en === $dEn) {
                db_query('DELETE FROM site_settings WHERE k IN (?, ?)', ['pt_' . $key, 'pt_' . $key . '_en']);
                continue;
            }
            foreach (['pt_' . $key => $th, 'pt_' . $key . '_en' => $en] as $k => $v) {
                db_query('INSERT INTO site_settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)', [$k, $v]);
            }
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
    settings_stored(true);
    return $changed;
}

function page_text_max(string $type): int
{
    return $type === 'textarea' ? 1500 : 200;
}

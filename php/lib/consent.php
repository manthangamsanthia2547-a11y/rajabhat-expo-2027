<?php
declare(strict_types=1);

/**
 * ความยินยอมเรื่องคุกกี้ของผู้ชมเว็บ
 * คุกกี้ expo_consent = "1.a1" (ยอมรับคุกกี้วิเคราะห์) หรือ "1.a0" (ใช้เฉพาะที่จำเป็น) — ตั้งโดย assets/js/cookie-consent.js
 * ตัวเลขหน้าคือเวอร์ชัน: ถ้าเพิ่มประเภทคุกกี้ ให้เพิ่มเลขทั้งที่นี่และในไฟล์ JS เพื่อถามผู้ชมใหม่
 */
const CONSENT_COOKIE = 'expo_consent';

/** true/false = ผู้ชมเลือกแล้ว · null = ยังไม่ได้เลือก */
function consent_analytics_choice(): ?bool
{
    $v = $_COOKIE[CONSENT_COOKIE] ?? null;
    return is_string($v) && preg_match('/^1\.a([01])$/D', $v, $m) ? $m[1] === '1' : null;
}

/** ใช้คุกกี้วิเคราะห์ได้เมื่อผู้ชมกดยอมรับแล้วเท่านั้น */
function consent_analytics(): bool
{
    return consent_analytics_choice() === true;
}

/** ไม่ยินยอมหรือถอนความยินยอม: ลบคุกกี้วิเคราะห์ที่ค้างอยู่ (เป็น HttpOnly จึงต้องลบจากฝั่ง server) — เรียกก่อนส่ง HTML */
function consent_drop_analytics_cookies(): void
{
    if (!isset($_COOKIE['expo_nv']) || consent_analytics()) {
        return;
    }
    unset($_COOKIE['expo_nv']);
    setcookie('expo_nv', '', [
        'expires' => 1, 'path' => '/', 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Lax',
    ]);
}

/** คุกกี้และข้อมูลในเบราว์เซอร์ที่เว็บใช้จริง (แสดงในหน้านโยบายคุกกี้) — แก้ที่นี่เมื่อโค้ดเปลี่ยน */
function consent_storage_list(): array
{
    return [
        'necessary' => [
            ['expo_consent', t('จำตัวเลือกคุกกี้ของคุณ', 'Remembers your cookie choice'), t('180 วัน', '180 days')],
            ['expo_site', t('ใช้กับการลงทะเบียน เข้าสู่ระบบ และฟอร์มติดต่อ รวมถึงป้องกันการปลอมส่งฟอร์ม', 'Keeps registration, sign-in and the contact form working and protects them against forged requests'), t('จนกว่าจะปิดเบราว์เซอร์', 'Until you close the browser')],
            ['expo_a11y', t('จำค่าเมนูช่วยการเข้าถึง เช่น ขนาดตัวอักษร (เก็บในเบราว์เซอร์ ไม่ส่งมาที่เว็บ)', 'Remembers your accessibility settings, such as text size (stored in your browser, never sent to us)'), t('จนกว่าคุณจะกดคืนค่าเดิม', 'Until you reset it')],
            ['mascotGreeted', t('จำว่ามาสคอตทักทายแล้ว จะได้ไม่ทักซ้ำ (เก็บในเบราว์เซอร์ ไม่ส่งมาที่เว็บ)', 'Remembers that the mascot has greeted you (stored in your browser, never sent to us)'), t('จนกว่าจะปิดแท็บ', 'Until you close the tab')],
        ],
        'analytics' => [
            ['expo_nv', t('จำว่าคุณเปิดอ่านข่าวใดแล้ว เพื่อไม่นับยอดเข้าชมซ้ำ', 'Remembers which news you opened so a view is not counted twice'), t('6 ชั่วโมง', '6 hours')],
        ],
    ];
}

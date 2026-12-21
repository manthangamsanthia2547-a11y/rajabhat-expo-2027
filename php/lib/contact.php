<?php
declare(strict_types=1);

/**
 * ฟอร์มติดต่อ: ตรวจข้อมูล + กันสแปม (CSRF, honeypot, จำกัดจำนวนต่อ IP) แล้วบันทึกลง DB
 * @return array{ok: bool, errors: string[], old: array}
 */
function contact_submit(): array
{
    $old = [
        'name'    => clean_text($_POST['name'] ?? '', 150),
        'email'   => clean_text($_POST['email'] ?? '', 190),
        'phone'   => clean_text($_POST['phone'] ?? '', 40),
        'subject' => clean_text($_POST['subject'] ?? '', 200),
        'message' => clean_text($_POST['message'] ?? '', 3000, true),
    ];
    $errors = [];

    if (!csrf_valid()) {
        return ['ok' => false, 'errors' => [t('แบบฟอร์มหมดอายุ กรุณาลองใหม่อีกครั้ง', 'The form expired. Please try again.')], 'old' => $old];
    }
    // honeypot: ช่องที่คนจริงไม่เห็น บอทมักกรอก — ทำเป็นสำเร็จเพื่อไม่ให้บอทรู้ตัว
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        return ['ok' => true, 'errors' => [], 'old' => []];
    }
    if (db() === null) {
        return ['ok' => false, 'errors' => [t('ระบบยังไม่พร้อมรับข้อความ กรุณาลองใหม่ภายหลัง', 'The system cannot accept messages right now. Please try again later.')], 'old' => $old];
    }

    if (mb_strlen($old['name']) < 2) {
        $errors[] = t('กรุณากรอกชื่อ', 'Please enter your name.');
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = t('อีเมลไม่ถูกต้อง', 'The email address is not valid.');
    }
    if ($old['phone'] !== '' && !preg_match('/^[0-9+\-\s()]{6,40}$/', $old['phone'])) {
        $errors[] = t('เบอร์โทรไม่ถูกต้อง', 'The phone number is not valid.');
    }
    if (mb_strlen($old['message']) < 10) {
        $errors[] = t('กรุณากรอกข้อความอย่างน้อย 10 ตัวอักษร', 'Please write at least 10 characters.');
    }

    $ip = client_ip();
    try {
        $recent = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE ip = ? AND created_at > (NOW() - INTERVAL 1 HOUR)', [$ip]);
        if ($recent >= 5) {
            $errors[] = t('ส่งข้อความบ่อยเกินไป กรุณารอสักครู่', 'Too many messages. Please wait a while.');
        }
        if ($errors === []) {
            db_query(
                'INSERT INTO contact_messages (name, email, phone, subject, message, ip) VALUES (?,?,?,?,?,?)',
                [$old['name'], $old['email'], $old['phone'], $old['subject'], $old['message'], $ip]
            );
            return ['ok' => true, 'errors' => [], 'old' => []];
        }
    } catch (Throwable $e) {
        error_log('[expo] contact_submit: ' . $e->getMessage());
        $errors[] = t('บันทึกข้อความไม่สำเร็จ กรุณาลองใหม่', 'Could not save your message. Please try again.');
    }
    return ['ok' => false, 'errors' => $errors, 'old' => $old];
}

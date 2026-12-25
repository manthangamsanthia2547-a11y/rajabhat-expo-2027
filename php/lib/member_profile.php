<?php
declare(strict_types=1);

/**
 * สมาชิกแก้ไขข้อมูลของตัวเองที่หน้าโปรไฟล์ (หน้าเว็บ: pages/profile.php, pages/profile_form.php)
 * แก้ไม่ได้: อีเมล (ใช้เข้าสู่ระบบ และยังไม่มีการยืนยันอีเมล) และรูปแบบการลงทะเบียน (ผูกกับแบบฟอร์มที่สมัคร)
 */

/** ช่องในฟอร์ม => [คอลัมน์ใน event_registrations, ความยาวสูงสุด] — แก้ได้เฉพาะช่องในรายการนี้ */
const MEMBER_PROFILE_FIELDS = [
    'title'                => ['title_code', 30],
    'first_name_th'        => ['first_name_th', 100],
    'last_name_th'         => ['last_name_th', 100],
    'first_name_en'        => ['first_name_en', 100],
    'last_name_en'         => ['last_name_en', 100],
    'phone'                => ['phone', 30],
    'participant_category' => ['participant_category', 60],
    'day'                  => ['attendance_day', 20],
    'org'                  => ['organization', 255],
    'province'             => ['province', 100],
];

/** ค่าที่แสดงในฟอร์ม: ที่กรอกค้างไว้ตอนบันทึกไม่ผ่าน หรือค่าที่บันทึกอยู่ */
function member_profile_form_values(array $account, array $old): array
{
    $values = [];
    foreach (MEMBER_PROFILE_FIELDS as $field => [$column]) {
        $values[$field] = is_string($old[$field] ?? null) ? $old[$field] : (string) ($account[$column] ?? '');
    }
    $values['title'] = registration_title_label($values['title']);
    return $values;
}

/** บันทึกข้อมูลที่สมาชิกแก้เอง · $account มาจาก member_auth_current_user() เท่านั้น จึงแก้ได้แค่แถวของตัวเอง */
function member_profile_save(array $account): never
{
    $fail = static function (array $errors, array $old): never {
        $_SESSION['member_profile_errors'] = $errors;
        $_SESSION['member_profile_old'] = $old;
        header('Location: ' . page_url('profile', ['edit' => '1']));
        exit;
    };
    if (!csrf_valid()) {
        $fail(['คำขอหมดอายุหรือไม่ถูกต้อง กรุณาตรวจสอบข้อมูลแล้วบันทึกอีกครั้ง'], []);
    }

    $values = [];
    foreach (MEMBER_PROFILE_FIELDS as $field => [, $max]) {
        $values[$field] = clean_text($_POST[$field] ?? '', $max);
    }
    $errors = registration_person_errors($values, ($account['registration_mode'] ?? '') === 'group');
    if ($errors !== []) {
        $fail($errors, $values);
    }

    // บัญชีเดิมบางส่วนเก็บคำนำหน้าเป็นรหัส เช่น mr: ถ้าไม่ได้แก้ ให้คงรหัสไว้ เพื่อให้ยังแสดงตามภาษาของหน้าได้
    $titleCode = (string) ($account['title_code'] ?? '');
    $save = $values;
    if ($save['title'] === registration_title_label($titleCode)) {
        $save['title'] = $titleCode;
    }

    try {
        $set = implode(', ', array_map(static fn (array $f): string => $f[0] . ' = ?', MEMBER_PROFILE_FIELDS));
        db_query("UPDATE event_registrations SET $set WHERE id = ?", [...array_values($save), (int) $account['id']]);
    } catch (Throwable $e) {
        error_log('[expo] member profile update failed: ' . $e->getMessage());
        $fail(['บันทึกข้อมูลไม่สำเร็จ กรุณาลองใหม่อีกครั้งหรือติดต่อผู้ดูแลระบบ'], $values);
    }
    $_SESSION['member_auth_message'] = 'profile_updated';
    header('Location: ' . page_url('profile'));
    exit;
}

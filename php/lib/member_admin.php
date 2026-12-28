<?php
declare(strict_types=1);

/**
 * แอดมินจัดการสมาชิกที่ลงทะเบียน (หน้าจอ: admin/members.php) — ผู้เรียกต้องตรวจสิทธิ์แอดมินและ CSRF ก่อน
 * กฎตรวจข้อมูลใช้ชุดเดียวกับตอนสมัคร: registration_person_errors()
 */

/** ช่องในฟอร์ม => [คอลัมน์ใน event_registrations, ความยาวสูงสุด, ชื่อช่อง] — แก้ได้เฉพาะช่องในรายการนี้ */
const MEMBER_ADMIN_FIELDS = [
    'title'                => ['title_code', 30, 'คำนำหน้า'],
    'first_name_th'        => ['first_name_th', 100, 'ชื่อภาษาไทย'],
    'last_name_th'         => ['last_name_th', 100, 'นามสกุลภาษาไทย'],
    'first_name_en'        => ['first_name_en', 100, 'ชื่อภาษาอังกฤษ'],
    'last_name_en'         => ['last_name_en', 100, 'นามสกุลภาษาอังกฤษ'],
    'email'                => ['email', 190, 'อีเมล'],
    'phone'                => ['phone', 30, 'เบอร์โทรศัพท์'],
    'org'                  => ['organization', 255, 'หน่วยงาน/สถานศึกษา'],
    'province'             => ['province', 100, 'จังหวัด'],
    'type'                 => ['participant_type', 30, 'รูปแบบการลงทะเบียน'],
    'participant_category' => ['participant_category', 60, 'ประเภทผู้เข้าร่วม'],
    'member_type'          => ['member_type', 60, 'ประเภทสมาชิกในกลุ่ม'],
    'day'                  => ['attendance_day', 20, 'วันที่เข้าร่วม'],
];

/** ไม่รวม password_hash และเนื้อหานโยบาย เพื่อไม่ให้หลุดไปถึงหน้าจอ */
const MEMBER_ADMIN_COLUMNS = 'id, registration_mode, auth_provider, email, email_verified, title_code, first_name_th, last_name_th, first_name_en, last_name_en, phone, participant_type, participant_category, member_type, attendance_day, organization, province, privacy_acknowledged_at, created_at';

/** @return array<string, string> */
function member_admin_types(): array
{
    $types = [];
    foreach (registration_card_types() as $code) {
        $types[$code] = registration_type_label($code);
    }
    return $types;
}

/** รูปแบบที่เปลี่ยนไปได้: แบบกลุ่มมีรายชื่อสมาชิกผูกอยู่ จึงสลับกับแบบอื่นไม่ได้ @return array<string, string> */
function member_admin_type_choices(array $member): array
{
    $types = member_admin_types();
    return ($member['registration_mode'] ?? '') === 'group'
        ? ['group' => $types['group']]
        : array_diff_key($types, ['group' => '']);
}

/** @return array<string, string> */
function member_admin_group_types(): array
{
    return ['student' => 'นักเรียน', 'university' => 'นิสิต / นักศึกษา', 'teacher' => 'ครู / อาจารย์', 'general' => 'บุคคลทั่วไป'];
}

/** ชื่อเต็มภาษาไทยสำหรับแสดงผล */
function member_admin_name(array $member): string
{
    return trim(registration_title_label((string) $member['title_code']) . $member['first_name_th'] . ' ' . $member['last_name_th']);
}

/** @return array<string, int> รูปแบบ => จำนวน */
function member_admin_counts(): array
{
    return array_map('intval', array_column(db_all('SELECT participant_type AS t, COUNT(*) AS n FROM event_registrations GROUP BY participant_type'), 'n', 't'));
}

/** @return array{rows: array, total: int, page: int, pages: int, offset: int} */
function member_admin_list(string $q, string $type, int $page, int $perPage): array
{
    $where = [];
    $params = [];
    if ($type !== '') {
        $where[] = 'r.participant_type = ?';
        $params[] = $type;
    }
    if ($q !== '') {
        $like = '%' . addcslashes($q, '\\%_') . '%';
        $or = [
            "CONCAT(r.first_name_th, ' ', r.last_name_th) LIKE ?",
            "CONCAT(r.first_name_en, ' ', r.last_name_en) LIKE ?",
            'r.email LIKE ?', 'r.phone LIKE ?', 'r.organization LIKE ?',
            'EXISTS (SELECT 1 FROM event_registration_members m WHERE m.registration_id = r.id AND m.full_name LIKE ?)',
        ];
        array_push($params, ...array_fill(0, count($or), $like));
        // เบอร์โทรบางคนกรอกมีขีดหรือเว้นวรรค: พิมพ์แบบไหนก็ต้องหาเจอ
        $digits = preg_replace('/\D/', '', $q) ?? '';
        if (strlen($digits) >= 4 && preg_match('/^[0-9+() .-]+$/', $q)) {
            $or[] = "REPLACE(REPLACE(REPLACE(r.phone, '-', ''), ' ', ''), '.', '') LIKE ?";
            $params[] = '%' . $digits . '%';
        }
        $where[] = '(' . implode(' OR ', $or) . ')';
    }
    $sql = ' FROM event_registrations r' . ($where !== [] ? ' WHERE ' . implode(' AND ', $where) : '');
    $total = (int) db_value('SELECT COUNT(*)' . $sql, $params);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $perPage;
    $rows = db_all(
        'SELECT r.id, r.registration_mode, r.title_code, r.first_name_th, r.last_name_th, r.email, r.phone, r.organization, r.participant_type, r.created_at,'
        . ' (SELECT COUNT(*) FROM event_registration_members m WHERE m.registration_id = r.id) AS group_size'
        . $sql . " ORDER BY r.id DESC LIMIT $perPage OFFSET $offset",
        $params
    );
    return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'offset' => $offset];
}

function member_admin_get(int $id): ?array
{
    return $id > 0 ? db_row('SELECT ' . MEMBER_ADMIN_COLUMNS . ' FROM event_registrations WHERE id = ?', [$id]) : null;
}

/** ค่าที่บันทึกอยู่ ในชื่อช่องของฟอร์ม @return array<string, string> */
function member_admin_values(array $member): array
{
    $values = [];
    foreach (MEMBER_ADMIN_FIELDS as $field => [$column]) {
        $values[$field] = (string) ($member[$column] ?? '');
    }
    $values['title'] = registration_title_label($values['title']);
    return $values;
}

/** @return array<string, string> ค่าจากฟอร์มที่ทำความสะอาดแล้ว (ยังไม่ตรวจ) */
function member_admin_input(array $post): array
{
    $values = [];
    foreach (MEMBER_ADMIN_FIELDS as $field => [, $max]) {
        $values[$field] = clean_text($post[$field] ?? '', $max);
    }
    $values['email'] = mb_strtolower($values['email'], 'UTF-8');
    return $values;
}

/**
 * ตรวจและบันทึกข้อมูลสมาชิก
 *
 * @param array<string, string> $values จาก member_admin_input()
 * @return array{errors: array<string, string>, changed: list<string>} changed = ชื่อช่องที่เปลี่ยน
 */
function member_admin_save(array $member, array $values): array
{
    $isGroup = ($member['registration_mode'] ?? '') === 'group';
    $errors = registration_person_errors($values, $isGroup);
    if (!isset(member_admin_type_choices($member)[$values['type']])) {
        $errors['type'] = 'กรุณาเลือกรูปแบบการลงทะเบียน';
    }
    if (!$isGroup) {
        $values['member_type'] = (string) $member['member_type'];
    } elseif (!isset(member_admin_group_types()[$values['member_type']])) {
        $errors['member_type'] = 'กรุณาเลือกประเภทสมาชิกในกลุ่ม';
    }
    if ($errors !== []) {
        return ['errors' => $errors, 'changed' => []];
    }

    $set = [];
    $changed = [];
    foreach (member_admin_values($member) as $field => $now) {
        if ($values[$field] !== $now) {   // ช่องที่ไม่ได้แก้ไม่ถูกเขียน คำนำหน้าแบบรหัสเดิม เช่น mr จึงคงอยู่
            $set[MEMBER_ADMIN_FIELDS[$field][0]] = $values[$field];
            $changed[] = MEMBER_ADMIN_FIELDS[$field][2];
        }
    }
    if ($set === []) {
        return ['errors' => [], 'changed' => []];
    }
    if (isset($set['email']) && $set['email'] !== mb_strtolower((string) $member['email'], 'UTF-8')) {
        $set['email_verified'] = 0;   // อีเมลใหม่ยังไม่มีใครยืนยัน
    }
    try {
        db_query(
            'UPDATE event_registrations SET ' . implode(', ', array_map(static fn (string $c): string => "$c = ?", array_keys($set))) . ' WHERE id = ?',
            [...array_values($set), (int) $member['id']]
        );
    } catch (PDOException $e) {
        if ((string) $e->getCode() === '23000') {
            return ['errors' => ['email' => 'อีเมลนี้มีสมาชิกคนอื่นใช้อยู่แล้ว'], 'changed' => []];
        }
        throw $e;
    }
    return ['errors' => [], 'changed' => $changed];
}

/**
 * ตั้งรหัสผ่านใหม่ให้สมาชิกที่สมัครด้วยอีเมล · อุปกรณ์ที่ login ค้างอยู่จะหลุดเอง (ดู member_auth_current_user)
 *
 * @return string|null ข้อความผิดพลาด หรือ null ถ้าสำเร็จ
 */
function member_admin_set_password(array $member, string $password, string $confirm): ?string
{
    if (($member['auth_provider'] ?? '') !== 'create') {
        return 'สมาชิกคนนี้เข้าสู่ระบบด้วย Google จึงไม่มีรหัสผ่านในระบบนี้';
    }
    if (mb_strlen($password, 'UTF-8') < 12 || strlen($password) > 72) {
        return 'รหัสผ่านต้องมีอย่างน้อย 12 ตัวอักษร และไม่ยาวเกินไป (ภาษาอังกฤษไม่เกิน 72 ตัว)';
    }
    if (!hash_equals($password, $confirm)) {
        return 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
    }
    db_query("UPDATE event_registrations SET password_hash = ? WHERE id = ? AND auth_provider = 'create'", [password_hash($password, PASSWORD_DEFAULT), (int) $member['id']]);
    member_admin_unlock((string) $member['email']);
    return null;
}

/** ลบสมาชิก รายชื่อในกลุ่มถูกลบตามด้วย (ON DELETE CASCADE) */
function member_admin_delete(array $member): void
{
    checkin_ensure_schema();
    db_query('DELETE FROM event_checkins WHERE registration_id = ?', [(int) $member['id']]);
    db_query('DELETE FROM event_registrations WHERE id = ?', [(int) $member['id']]);
    member_admin_unlock((string) $member['email']);
}

/** ล้างจำนวนครั้งที่ใส่รหัสผิด ให้ login ด้วยรหัสใหม่ได้ทันที */
function member_admin_unlock(string $email): void
{
    db_query('DELETE FROM member_login_attempts WHERE account_key = ?', [member_auth_account_key($email)]);
}

<?php
declare(strict_types=1);

/**
 * ระบบเช็กอินเข้าร่วมกิจกรรมด้วย QR Code + เกณฑ์ผ่านงานและเกียรติบัตร
 * - แยกเกณฑ์จำนวนกิจกรรมขั้นต่ำ + กิจกรรมบังคับตามประเภทผู้เข้าร่วม (presenter / individual / booth)
 * - ไม่รวมผู้สมัครแบบกลุ่ม (group)
 */

/** ประเภทผู้เข้าร่วมที่รองรับระบบเช็กอินกิจกรรม */
function checkin_participant_types(): array
{
    return [
        'individual' => t('ผู้เข้าร่วม (รายบุคคล)', 'Participant (individual)'),
        'presenter'  => t('ผู้นำเสนอผลงาน / ผู้ประกวด', 'Presenter / competitor'),
        'booth'      => t('ผู้จัดบูธ / นิทรรศการ', 'Booth / exhibitor'),
    ];
}

function checkin_type_supported(string $type): bool
{
    return array_key_exists($type, checkin_participant_types());
}

/** @return string[] ตัวเลือกสถานที่จัดกิจกรรม (ดึงจากช่อง "หน่วยงาน" ของสถานที่จัดงานในตั้งค่าเว็บไซต์) */
function checkin_venue_options(): array
{
    $out = [];
    if (function_exists('settings_venues')) {
        foreach (settings_venues() as $v) {
            $label = trim((string) ($v['org'] ?? ''));
            if ($label === '') {
                $label = trim((string) ($v['name'] ?? ''));
            }
            if ($label !== '' && !in_array($label, $out, true)) {
                $out[] = $label;
            }
        }
    }
    if ($out === []) {
        return [
            'มหาวิทยาลัยราชภัฏนครราชสีมา',
            'เซ็นทรัลโคราช',
            'อนุสาวรีย์ท้าวสุรนารี',
        ];
    }
    return $out;
}

function checkin_format_datetime(string $mysqlDate): string
{
    $ts = strtotime($mysqlDate);
    if (!$ts) {
        return '';
    }
    $lang = function_exists('content_lang') ? content_lang() : 'th';
    if ($lang === 'en') {
        return date('j M Y, H:i', $ts);
    }
    $months = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    return (int) date('j', $ts) . ' ' . $months[(int) date('n', $ts)] . ' ' . ((int) date('Y', $ts) + 543) . ' ' . date('H:i', $ts) . ' น.';
}

function checkin_activity_place(array $activity): string
{
    $parts = array_filter([
        trim((string) ($activity['venue'] ?? '')),
        trim((string) ($activity['location'] ?? '')),
    ], static fn (string $s): bool => $s !== '');
    return implode(' · ', $parts);
}

/** สร้างตารางที่จำเป็นแบบ idempotent */
function checkin_ensure_schema(): void
{
    if (db() === null) {
        throw new RuntimeException('database unavailable');
    }
    registration_ensure_schema();
    $tail = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    db_query("CREATE TABLE IF NOT EXISTS event_activities (
        id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        code VARCHAR(64) NOT NULL,
        short_code VARCHAR(16) NOT NULL,
        title VARCHAR(200) NOT NULL,
        description VARCHAR(500) NOT NULL DEFAULT '',
        venue VARCHAR(150) NOT NULL DEFAULT '',
        location VARCHAR(200) NOT NULL DEFAULT '',
        mandatory_types VARCHAR(100) NOT NULL DEFAULT '',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        sort_order INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_activity_code (code),
        UNIQUE KEY uq_activity_short_code (short_code),
        KEY idx_activity_active_sort (is_active, sort_order, id)
    ) $tail");
    $cols = array_column(db_all('SHOW COLUMNS FROM event_activities'), 'Field');
    if (!in_array('venue', $cols, true)) {
        db_query("ALTER TABLE event_activities ADD COLUMN venue VARCHAR(150) NOT NULL DEFAULT '' AFTER description");
    }

    db_query("CREATE TABLE IF NOT EXISTS event_checkins (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        registration_id BIGINT UNSIGNED NOT NULL,
        activity_id INT UNSIGNED NOT NULL,
        method VARCHAR(20) NOT NULL DEFAULT 'qr',
        checked_in_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY uq_checkin_reg_act (registration_id, activity_id),
        KEY idx_checkin_activity (activity_id),
        KEY idx_checkin_reg (registration_id)
    ) $tail");

    db_query("CREATE TABLE IF NOT EXISTS event_checkin_criteria (
        participant_type VARCHAR(30) NOT NULL PRIMARY KEY,
        min_activities TINYINT UNSIGNED NOT NULL DEFAULT 0,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) $tail");
}

function checkin_default_min_for(string $type): int
{
    return match ($type) {
        'presenter'  => 2,
        'booth'      => 1,
        default      => 3,
    };
}

/** @return array<string, int> */
function checkin_criteria(): array
{
    $out = [];
    foreach (array_keys(checkin_participant_types()) as $type) {
        $out[$type] = checkin_default_min_for($type);
    }
    if (db() === null) {
        return $out;
    }
    checkin_ensure_schema();
    foreach (db_all('SELECT participant_type, min_activities FROM event_checkin_criteria') as $row) {
        $t = (string) ($row['participant_type'] ?? '');
        if (array_key_exists($t, $out)) {
            $out[$t] = max(0, min(99, (int) ($row['min_activities'] ?? 0)));
        }
    }
    return $out;
}

/** @param array<string, int> $mins */
function checkin_save_criteria(array $mins): void
{
    checkin_ensure_schema();
    foreach (array_keys(checkin_participant_types()) as $type) {
        $val = isset($mins[$type]) ? max(0, min(99, (int) $mins[$type])) : checkin_default_min_for($type);
        db_query(
            'INSERT INTO event_checkin_criteria (participant_type, min_activities) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE min_activities = VALUES(min_activities)',
            [$type, $val]
        );
    }
}

/** @return string[] */
function checkin_parse_mandatory_types(string $raw): array
{
    $allowed = array_keys(checkin_participant_types());
    $parts = array_filter(array_map('trim', explode(',', $raw)), static fn (string $s): bool => $s !== '');
    return array_values(array_intersect($allowed, array_unique($parts)));
}

function checkin_is_mandatory_for(array $activity, string $type): bool
{
    return in_array($type, checkin_parse_mandatory_types((string) ($activity['mandatory_types'] ?? '')), true);
}

function checkin_generate_code(string $prefix = 'ACT'): string
{
    return strtoupper($prefix) . '-' . strtoupper(bin2hex(random_bytes(6)));
}

function checkin_generate_short_code(): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $max = strlen($alphabet) - 1;
    for ($try = 0; $try < 20; $try++) {
        $code = '';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, $max)];
        }
        $exists = db_value('SELECT id FROM event_activities WHERE short_code = ? LIMIT 1', [$code]);
        if ($exists === null || $exists === false) {
            return $code;
        }
    }
    return strtoupper(bin2hex(random_bytes(4)));
}

/** @return array<int, array<string, mixed>> */
function checkin_activities(bool $activeOnly = false): array
{
    checkin_ensure_schema();
    $sql = 'SELECT * FROM event_activities' . ($activeOnly ? ' WHERE is_active = 1' : '') . ' ORDER BY sort_order ASC, id ASC';
    return db_all($sql);
}

function checkin_activity_by_id(int $id): ?array
{
    if ($id <= 0) {
        return null;
    }
    checkin_ensure_schema();
    return db_row('SELECT * FROM event_activities WHERE id = ? LIMIT 1', [$id]);
}

function checkin_activity_by_code(string $input): ?array
{
    $clean = strtoupper(trim($input));
    if ($clean === '' || strlen($clean) > 64) {
        return null;
    }
    checkin_ensure_schema();
    return db_row(
        'SELECT * FROM event_activities WHERE UPPER(code) = ? OR UPPER(short_code) = ? LIMIT 1',
        [$clean, $clean]
    );
}

/**
 * สร้าง/แก้ไขกิจกรรม QR
 * @param array<string, mixed> $data
 * @return array{ok:bool, id:int, error:string}
 */
function checkin_activity_save(int $id, array $data): array
{
    checkin_ensure_schema();
    $title = clean_text($data['title'] ?? '', 200);
    $description = clean_text($data['description'] ?? '', 500);
    $venue = clean_text($data['venue'] ?? '', 150);
    $location = clean_text($data['location'] ?? '', 200);
    $codeRaw = strtoupper(trim(clean_text($data['code'] ?? '', 64)));
    $shortRaw = strtoupper(trim(clean_text($data['short_code'] ?? '', 16)));
    $isActive = !empty($data['is_active']) ? 1 : 0;
    $sortOrder = (int) ($data['sort_order'] ?? 0);

    $mandatoryList = is_array($data['mandatory_types'] ?? null) ? $data['mandatory_types'] : [];
    $mandatoryClean = checkin_parse_mandatory_types(implode(',', array_map('strval', $mandatoryList)));
    $mandatoryStr = implode(',', $mandatoryClean);

    if ($title === '') {
        return ['ok' => false, 'id' => $id, 'error' => 'กรุณากรอกชื่อกิจกรรม'];
    }
    $allowedVenues = checkin_venue_options();
    if ($id > 0) {
        $prevAct = checkin_activity_by_id($id);
        $prevVenue = trim((string) ($prevAct['venue'] ?? ''));
        if ($prevVenue !== '' && !in_array($prevVenue, $allowedVenues, true)) {
            $allowedVenues[] = $prevVenue;
        }
    }
    if (!in_array($venue, $allowedVenues, true)) {
        return ['ok' => false, 'id' => $id, 'error' => 'กรุณาเลือกสถานที่จัดกิจกรรม'];
    }

    // ล็อกรหัส QR (Token) เมื่อแก้ไขรายการเดิม ห้ามเปลี่ยน
    if ($id > 0) {
        $existing = checkin_activity_by_id($id);
        if ($existing === null) {
            return ['ok' => false, 'id' => $id, 'error' => 'ไม่พบกิจกรรมที่ต้องการแก้ไข'];
        }
        $codeRaw = (string) $existing['code'];
    } elseif ($codeRaw === '') {
        $codeRaw = checkin_generate_code();
    } elseif (!preg_match('/^[A-Z0-9_-]{3,64}$/', $codeRaw)) {
        return ['ok' => false, 'id' => $id, 'error' => 'รหัส QR ใช้ได้เฉพาะตัวอักษรภาษาอังกฤษ ตัวเลข ขีดกลาง (-) และขีดล่าง (_) ความยาว 3–64 ตัวอักษร'];
    }
    if ($shortRaw === '') {
        $shortRaw = checkin_generate_short_code();
    } elseif (!preg_match('/^[A-Z0-9]{4,16}$/', $shortRaw)) {
        return ['ok' => false, 'id' => $id, 'error' => 'รหัสสั้นใช้ได้เฉพาะตัวอักษรภาษาอังกฤษและตัวเลข 4–16 ตัวอักษร'];
    }

    $dupCode = db_value('SELECT id FROM event_activities WHERE UPPER(code) = ? AND id <> ? LIMIT 1', [$codeRaw, $id]);
    if ($dupCode !== null && $dupCode !== false) {
        return ['ok' => false, 'id' => $id, 'error' => 'รหัส QR นี้ถูกใช้งานแล้ว กรุณาใช้รหัสอื่น'];
    }
    $dupShort = db_value('SELECT id FROM event_activities WHERE UPPER(short_code) = ? AND id <> ? LIMIT 1', [$shortRaw, $id]);
    if ($dupShort !== null && $dupShort !== false) {
        return ['ok' => false, 'id' => $id, 'error' => 'รหัสสั้นนี้ถูกใช้งานแล้ว กรุณาใช้รหัสอื่น'];
    }

    if ($id > 0) {
        db_query(
            'UPDATE event_activities SET short_code = ?, title = ?, description = ?, venue = ?, location = ?, mandatory_types = ?, is_active = ? WHERE id = ?',
            [$shortRaw, $title, $description, $venue, $location, $mandatoryStr, $isActive, $id]
        );
        return ['ok' => true, 'id' => $id, 'error' => ''];
    }

    $nextSort = (int) db_value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM event_activities');
    db_query(
        'INSERT INTO event_activities (code, short_code, title, description, venue, location, mandatory_types, is_active, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$codeRaw, $shortRaw, $title, $description, $venue, $location, $mandatoryStr, $isActive, $nextSort]
    );
    return ['ok' => true, 'id' => (int) db()->lastInsertId(), 'error' => ''];
}

function checkin_activity_move(int $id, string $dir): bool
{
    checkin_ensure_schema();
    $rows = db_all('SELECT id FROM event_activities ORDER BY sort_order ASC, id ASC');
    $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
    $idx = array_search($id, $ids, true);
    if ($idx === false) {
        return false;
    }
    $target = $dir === 'up' ? $idx - 1 : $idx + 1;
    if (!isset($ids[$target])) {
        return false;
    }
    [$ids[$idx], $ids[$target]] = [$ids[$target], $ids[$idx]];
    foreach ($ids as $pos => $aid) {
        db_query('UPDATE event_activities SET sort_order = ? WHERE id = ?', [$pos, $aid]);
    }
    return true;
}

function checkin_activity_toggle(int $id): bool
{
    checkin_ensure_schema();
    $row = checkin_activity_by_id($id);
    if ($row === null) {
        return false;
    }
    $next = ((int) $row['is_active']) === 1 ? 0 : 1;
    db_query('UPDATE event_activities SET is_active = ? WHERE id = ?', [$next, $id]);
    return true;
}

function checkin_activity_delete(int $id): bool
{
    checkin_ensure_schema();
    if ($id <= 0) {
        return false;
    }
    db_query('DELETE FROM event_checkins WHERE activity_id = ?', [$id]);
    db_query('DELETE FROM event_activities WHERE id = ?', [$id]);
    return true;
}

/** สร้าง URL เต็มสำหรับฝังในป้าย QR Code (ใช้ได้ทั้งจากหน้าเว็บและหลังบ้าน) */
function checkin_activity_qr_url(array $activity): string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '127.0.0.1:8000');
    $scheme = is_https() ? 'https' : 'http';
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
    $baseDir = preg_replace('#/admin(/.*)?$#', '', dirname($script));
    $baseDir = rtrim((string) $baseDir, '/');
    return $scheme . '://' . $host . $baseDir . '/index.php?page=checkin&code=' . rawurlencode((string) ($activity['code'] ?? ''));
}

/**
 * บันทึกการเช็กอินกิจกรรมของผู้เข้าร่วม
 * @return array{ok:bool, status:string, activity:?array, message:string}
 */
function checkin_record(array $account, string $rawCode, string $method = 'qr'): array
{
    $regId = (int) ($account['id'] ?? 0);
    $type = (string) ($account['participant_type'] ?? '');
    if ($regId <= 0) {
        return ['ok' => false, 'status' => 'unauthorized', 'activity' => null, 'message' => t('กรุณาเข้าสู่ระบบก่อนเช็กอิน', 'Please sign in before checking in.')];
    }
    if (!checkin_type_supported($type)) {
        return ['ok' => false, 'status' => 'unsupported_type', 'activity' => null, 'message' => t('ประเภทการลงทะเบียนของคุณไม่เข้าร่วมระบบสะสมกิจกรรม', 'Your registration type is not enrolled in activity check-in.')];
    }

    $code = trim($rawCode);
    // กรณีผู้ใช้สแกน QR ที่ได้เป็น URL เต็มผ่านหน้าเว็บ ให้ดึงค่า query parameter "code" ออกมา
    if (str_contains($code, 'code=')) {
        $parsed = parse_url($code, PHP_URL_QUERY);
        if (is_string($parsed)) {
            parse_str($parsed, $q);
            if (is_string($q['code'] ?? null) && trim($q['code']) !== '') {
                $code = trim($q['code']);
            }
        }
    }

    $activity = checkin_activity_by_code($code);
    if ($activity === null) {
        return ['ok' => false, 'status' => 'invalid', 'activity' => null, 'message' => t('ไม่พบรหัสกิจกรรมนี้ในระบบ กรุณาตรวจสอบ QR Code หรือรหัสอีกครั้ง', 'Activity code not found. Please check the QR code or short code and try again.')];
    }
    if ((int) ($activity['is_active'] ?? 0) !== 1) {
        return ['ok' => false, 'status' => 'inactive', 'activity' => $activity, 'message' => t('กิจกรรมนี้ปิดรับการเช็กอินแล้ว', 'Check-in for this activity is currently closed.')];
    }

    $existing = db_row(
        'SELECT id, checked_in_at FROM event_checkins WHERE registration_id = ? AND activity_id = ? LIMIT 1',
        [$regId, (int) $activity['id']]
    );
    if ($existing !== null) {
        return [
            'ok' => true,
            'status' => 'already',
            'activity' => $activity,
            'message' => t('คุณได้เช็กอินกิจกรรมนี้เรียบร้อยแล้วก่อนหน้านี้', 'You have already checked in to this activity.'),
        ];
    }

    $safeMethod = in_array($method, ['qr', 'manual', 'admin'], true) ? $method : 'qr';
    db_query(
        'INSERT INTO event_checkins (registration_id, activity_id, method) VALUES (?, ?, ?)',
        [$regId, (int) $activity['id'], $safeMethod]
    );
    return [
        'ok' => true,
        'status' => 'checked_in',
        'activity' => $activity,
        'message' => t('เช็กอินกิจกรรมสำเร็จ!', 'Check-in recorded successfully!'),
    ];
}

/**
 * สรุปความคืบหน้าและสิทธิ์รับเกียรติบัตรของสมาชิก 1 คน
 * @return array<string, mixed>
 */
function checkin_member_progress(array $account): array
{
    $regId = (int) ($account['id'] ?? 0);
    $type = (string) ($account['participant_type'] ?? '');
    $supported = checkin_type_supported($type);
    $criteria = checkin_criteria();
    $minRequired = $supported ? ($criteria[$type] ?? 0) : 0;

    if (!$supported || $regId <= 0 || db() === null) {
        return [
            'supported' => false,
            'participant_type' => $type,
            'min_required' => 0,
            'completed_count' => 0,
            'mandatory_total' => 0,
            'mandatory_completed' => 0,
            'mandatory_list' => [],
            'checked_list' => [],
            'activities' => [],
            'passed' => false,
        ];
    }

    checkin_ensure_schema();
    $activities = checkin_activities(false);
    $rows = db_all('SELECT activity_id, method, checked_in_at FROM event_checkins WHERE registration_id = ? ORDER BY checked_in_at DESC', [$regId]);
    $checkedMap = [];
    foreach ($rows as $r) {
        $checkedMap[(int) $r['activity_id']] = $r;
    }

    $mandatoryList = [];
    $checkedList = [];
    $activeList = [];
    $mandatoryCompleted = 0;

    foreach ($activities as $act) {
        $aid = (int) $act['id'];
        $isChecked = isset($checkedMap[$aid]);
        $isMandatory = checkin_is_mandatory_for($act, $type);
        $entry = [
            'id' => $aid,
            'code' => (string) $act['code'],
            'short_code' => (string) $act['short_code'],
            'title' => (string) $act['title'],
            'location' => checkin_activity_place($act),
            'is_active' => (int) $act['is_active'] === 1,
            'is_mandatory' => $isMandatory,
            'checked_in' => $isChecked,
            'checked_in_at' => $isChecked ? (string) $checkedMap[$aid]['checked_in_at'] : '',
        ];
        if ($isChecked) {
            $checkedList[] = $entry;
        }
        if ($entry['is_active']) {
            $activeList[] = $entry;
            if ($isMandatory) {
                $mandatoryList[] = $entry;
                if ($isChecked) {
                    $mandatoryCompleted++;
                }
            }
        }
    }

    $completedCount = count($checkedList);
    $mandatoryTotal = count($mandatoryList);
    $meetsMin = $completedCount >= $minRequired;
    $meetsMandatory = $mandatoryCompleted >= $mandatoryTotal;
    $hasAnyRule = ($minRequired > 0 || $mandatoryTotal > 0);
    $passed = $hasAnyRule && $meetsMin && $meetsMandatory;

    return [
        'supported' => true,
        'participant_type' => $type,
        'min_required' => $minRequired,
        'completed_count' => $completedCount,
        'mandatory_total' => $mandatoryTotal,
        'mandatory_completed' => $mandatoryCompleted,
        'mandatory_list' => $mandatoryList,
        'checked_list' => $checkedList,
        'activities' => $activeList,
        'passed' => $passed,
    ];
}

/** รายการกิจกรรมพร้อมจำนวนผู้เช็กอินสำหรับหน้า Admin */
function checkin_admin_activity_stats(): array
{
    checkin_ensure_schema();
    return db_all(
        'SELECT a.*, COUNT(c.id) AS checkin_count
         FROM event_activities a
         LEFT JOIN event_checkins c ON c.activity_id = a.id
         GROUP BY a.id
         ORDER BY a.sort_order ASC, a.id ASC'
    );
}

/**
 * สรุปรายชื่อผู้เข้าร่วม (ไม่รวม group) พร้อมสถานะผ่านเกณฑ์เกียรติบัตรสำหรับหน้า Admin / Export CSV
 * @return array<int, array<string, mixed>>
 */
function checkin_admin_member_summary(string $typeFilter = '', string $statusFilter = '', string $q = ''): array
{
    checkin_ensure_schema();
    $allowedTypes = array_keys(checkin_participant_types());
    $placeholders = implode(',', array_fill(0, count($allowedTypes), '?'));
    $params = $allowedTypes;
    $where = ["r.participant_type IN ($placeholders)"];

    if ($typeFilter !== '' && checkin_type_supported($typeFilter)) {
        $where[] = 'r.participant_type = ?';
        $params[] = $typeFilter;
    }
    $qTrim = trim($q);
    if ($qTrim !== '') {
        $like = '%' . addcslashes($qTrim, '%_\\') . '%';
        $where[] = "(r.first_name_th LIKE ? OR r.last_name_th LIKE ? OR CONCAT_WS(' ', r.first_name_th, r.last_name_th) LIKE ? OR CONCAT_WS(' ', r.first_name_en, r.last_name_en) LIKE ? OR r.email LIKE ? OR r.organization LIKE ?)";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $members = db_all(
        'SELECT r.id, r.title_code, r.first_name_th, r.last_name_th, r.first_name_en, r.last_name_en,
                r.email, r.organization, r.participant_type, r.participant_category
         FROM event_registrations r
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY r.id DESC',
        $params
    );

    $activities = checkin_activities(true);
    $criteria = checkin_criteria();

    // ดึงการเช็กอินทั้งหมดใน query เดียว
    $checkins = db_all('SELECT registration_id, activity_id, checked_in_at FROM event_checkins');
    $byReg = [];
    foreach ($checkins as $c) {
        $byReg[(int) $c['registration_id']][(int) $c['activity_id']] = (string) $c['checked_in_at'];
    }

    // แยกกิจกรรมบังคับตามประเภท
    $mandatoryByType = [];
    foreach ($allowedTypes as $t) {
        $mandatoryByType[$t] = [];
    }
    foreach ($activities as $act) {
        foreach (checkin_parse_mandatory_types((string) ($act['mandatory_types'] ?? '')) as $t) {
            $mandatoryByType[$t][] = (int) $act['id'];
        }
    }

    $result = [];
    foreach ($members as $m) {
        $rid = (int) $m['id'];
        $type = (string) $m['participant_type'];
        $checkedIds = array_keys($byReg[$rid] ?? []);
        $completed = count($checkedIds);
        $minReq = $criteria[$type] ?? 0;
        $mandIds = $mandatoryByType[$type] ?? [];
        $mandTotal = count($mandIds);
        $mandDone = count(array_intersect($mandIds, $checkedIds));
        $passed = ($minReq > 0 || $mandTotal > 0) && $completed >= $minReq && $mandDone >= $mandTotal;

        if ($statusFilter === 'passed' && !$passed) {
            continue;
        }
        if ($statusFilter === 'pending' && $passed) {
            continue;
        }

        $m['completed_count'] = $completed;
        $m['min_required'] = $minReq;
        $m['mandatory_done'] = $mandDone;
        $m['mandatory_total'] = $mandTotal;
        $m['passed'] = $passed;
        $result[] = $m;
    }
    return $result;
}

/**
 * ดึงข้อมูลสมาชิก 1 คนพร้อมรายการกิจกรรมทั้งหมดและสถานะเช็กอินสำหรับหน้า Admin แก้ไข
 * @return ?array{member:array<string,mixed>, activities:array<int,array<string,mixed>>, progress:array<string,mixed>}
 */
function checkin_admin_member_detail(int $regId): ?array
{
    if ($regId <= 0) {
        return null;
    }
    checkin_ensure_schema();
    $member = db_row(
        'SELECT id, title_code, first_name_th, last_name_th, first_name_en, last_name_en,
                email, organization, participant_type
         FROM event_registrations WHERE id = ? LIMIT 1',
        [$regId]
    );
    if ($member === null || !checkin_type_supported((string) ($member['participant_type'] ?? ''))) {
        return null;
    }
    $type = (string) $member['participant_type'];
    $activities = checkin_activities(false);
    $rows = db_all('SELECT activity_id, method, checked_in_at FROM event_checkins WHERE registration_id = ?', [$regId]);
    $checkedMap = [];
    foreach ($rows as $r) {
        $checkedMap[(int) $r['activity_id']] = $r;
    }

    $list = [];
    foreach ($activities as $act) {
        $aid = (int) $act['id'];
        $isChecked = isset($checkedMap[$aid]);
        $list[] = [
            'id' => $aid,
            'code' => (string) $act['code'],
            'short_code' => (string) $act['short_code'],
            'title' => (string) $act['title'],
            'place' => checkin_activity_place($act),
            'is_active' => (int) $act['is_active'] === 1,
            'is_mandatory' => checkin_is_mandatory_for($act, $type),
            'checked_in' => $isChecked,
            'method' => $isChecked ? (string) ($checkedMap[$aid]['method'] ?? 'qr') : '',
            'checked_in_at' => $isChecked ? (string) ($checkedMap[$aid]['checked_in_at'] ?? '') : '',
        ];
    }

    return [
        'member' => $member,
        'activities' => $list,
        'progress' => checkin_member_progress($member),
    ];
}

/**
 * อัปเดตสถานะการเข้าร่วมกิจกรรมของสมาชิก 1 คนโดยแอดมิน (เพิ่มที่ติ๊ก / ลบที่เอาออก)
 * @param int[] $selectedActivityIds
 * @return array{ok:bool, added:int, removed:int, error:string}
 */
function checkin_admin_set_member_activities(int $regId, array $selectedActivityIds): array
{
    $detail = checkin_admin_member_detail($regId);
    if ($detail === null) {
        return ['ok' => false, 'added' => 0, 'removed' => 0, 'error' => 'ไม่พบสมาชิกหรือประเภทนี้ไม่รองรับการเช็กอิน'];
    }
    $validIds = array_map(static fn (array $a): int => (int) $a['id'], $detail['activities']);
    $wanted = array_values(array_intersect($validIds, array_unique(array_map('intval', $selectedActivityIds))));

    $current = [];
    foreach ($detail['activities'] as $a) {
        if (!empty($a['checked_in'])) {
            $current[] = (int) $a['id'];
        }
    }

    $toAdd = array_values(array_diff($wanted, $current));
    $toRemove = array_values(array_diff($current, $wanted));

    foreach ($toAdd as $aid) {
        db_query(
            'INSERT IGNORE INTO event_checkins (registration_id, activity_id, method) VALUES (?, ?, ?)',
            [$regId, $aid, 'admin']
        );
    }
    foreach ($toRemove as $aid) {
        db_query(
            'DELETE FROM event_checkins WHERE registration_id = ? AND activity_id = ?',
            [$regId, $aid]
        );
    }

    return ['ok' => true, 'added' => count($toAdd), 'removed' => count($toRemove), 'error' => ''];
}

/**
 * สถิติภาพรวมสำหรับแดชบอร์ดเช็กอินกิจกรรมในหน้าหลังบ้าน
 * @return array<string, mixed>
 */
function checkin_admin_dashboard_stats(): array
{
    checkin_ensure_schema();
    $activities = checkin_admin_activity_stats();
    $activeCount = 0;
    $totalCheckins = 0;
    foreach ($activities as $a) {
        if ((int) ($a['is_active'] ?? 0) === 1) {
            $activeCount++;
        }
        $totalCheckins += (int) ($a['checkin_count'] ?? 0);
    }

    $members = checkin_admin_member_summary();
    $uniqueAttendees = 0;
    $passedMembers = 0;
    $byType = [];
    foreach (checkin_participant_types() as $code => $label) {
        $byType[$code] = ['label' => $label, 'total' => 0, 'attended' => 0, 'passed' => 0];
    }
    foreach ($members as $m) {
        $t = (string) ($m['participant_type'] ?? '');
        $attended = ((int) ($m['completed_count'] ?? 0)) > 0;
        $passed = !empty($m['passed']);
        if ($attended) {
            $uniqueAttendees++;
        }
        if ($passed) {
            $passedMembers++;
        }
        if (isset($byType[$t])) {
            $byType[$t]['total']++;
            if ($attended) {
                $byType[$t]['attended']++;
            }
            if ($passed) {
                $byType[$t]['passed']++;
            }
        }
    }

    return [
        'total_activities'  => count($activities),
        'active_activities' => $activeCount,
        'total_checkins'    => $totalCheckins,
        'unique_attendees'  => $uniqueAttendees,
        'eligible_members'  => count($members),
        'passed_members'    => $passedMembers,
        'by_type'           => $byType,
        'activities'        => $activities,
    ];
}

/**
 * รายละเอียดผู้เข้าร่วมกิจกรรม 1 รายการ (ค้นหาและกรองตามประเภทได้)
 * @return ?array<string, mixed>
 */
function checkin_admin_activity_detail(int $activityId, string $typeFilter = '', string $q = ''): ?array
{
    $act = checkin_activity_by_id($activityId);
    if ($act === null) {
        return null;
    }

    $params = [$activityId];
    $where = ['c.activity_id = ?'];
    if ($typeFilter !== '' && checkin_type_supported($typeFilter)) {
        $where[] = 'r.participant_type = ?';
        $params[] = $typeFilter;
    }
    $qTrim = trim($q);
    if ($qTrim !== '') {
        $like = '%' . addcslashes($qTrim, '%_\\') . '%';
        $where[] = "(r.first_name_th LIKE ? OR r.last_name_th LIKE ? OR CONCAT_WS(' ', r.first_name_th, r.last_name_th) LIKE ? OR CONCAT_WS(' ', r.first_name_en, r.last_name_en) LIKE ? OR r.email LIKE ? OR r.organization LIKE ?)";
        array_push($params, $like, $like, $like, $like, $like, $like);
    }

    $attendees = db_all(
        'SELECT c.id AS checkin_id, c.method, c.checked_in_at,
                r.id AS reg_id, r.title_code, r.first_name_th, r.last_name_th, r.first_name_en, r.last_name_en,
                r.email, r.organization, r.participant_type
         FROM event_checkins c
         INNER JOIN event_registrations r ON r.id = c.registration_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY c.checked_in_at DESC, c.id DESC',
        $params
    );

    // ยอดรวมทั้งหมดของกิจกรรมนี้ (ไม่ขึ้นกับตัวกรอง)
    $allRows = db_all(
        'SELECT c.method, r.participant_type
         FROM event_checkins c
         INNER JOIN event_registrations r ON r.id = c.registration_id
         WHERE c.activity_id = ?',
        [$activityId]
    );
    $byType = [];
    foreach (array_keys(checkin_participant_types()) as $code) {
        $byType[$code] = 0;
    }
    $byMethod = ['qr' => 0, 'manual' => 0, 'admin' => 0];
    foreach ($allRows as $row) {
        $pt = (string) ($row['participant_type'] ?? '');
        if (isset($byType[$pt])) {
            $byType[$pt]++;
        }
        $md = (string) ($row['method'] ?? 'qr');
        $byMethod[isset($byMethod[$md]) ? $md : 'qr']++;
    }

    return [
        'activity'       => $act,
        'total_checkins' => count($allRows),
        'by_type'        => $byType,
        'by_method'      => $byMethod,
        'attendees'      => $attendees,
    ];
}

/**
 * ข้อมูลวิเคราะห์แบบละเอียดสำหรับแดชบอร์ดเช็กอินกิจกรรม (รองรับตัวกรองทุกมิติ)
 * @param array<string, mixed> $filters
 * @return array<string, mixed>
 */
function checkin_admin_analytics(array $filters = []): array
{
    checkin_ensure_schema();
    $dateFrom = is_string($filters['date_from'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_from'])
        ? $filters['date_from'] : '';
    $dateTo = is_string($filters['date_to'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters['date_to'])
        ? $filters['date_to'] : '';
    $venue = trim((string) ($filters['venue'] ?? ''));
    $activityId = (int) ($filters['activity_id'] ?? 0);
    $type = trim((string) ($filters['type'] ?? ''));
    $method = trim((string) ($filters['method'] ?? ''));
    $q = trim((string) ($filters['q'] ?? ''));

    $where = ['1=1'];
    $params = [];
    if ($dateFrom !== '') {
        $where[] = 'DATE(c.checked_in_at) >= ?';
        $params[] = $dateFrom;
    }
    if ($dateTo !== '') {
        $where[] = 'DATE(c.checked_in_at) <= ?';
        $params[] = $dateTo;
    }
    if ($venue !== '') {
        $where[] = 'a.venue = ?';
        $params[] = $venue;
    }
    if ($activityId > 0) {
        $where[] = 'c.activity_id = ?';
        $params[] = $activityId;
    }
    $categories = registration_participant_categories();
    if ($type !== '' && array_key_exists($type, $categories)) {
        $where[] = 'r.participant_category = ?';
        $params[] = $type;
    }
    if (in_array($method, ['qr', 'manual', 'admin'], true)) {
        $where[] = 'c.method = ?';
        $params[] = $method;
    }
    if ($q !== '') {
        $like = '%' . addcslashes($q, '%_\\') . '%';
        $where[] = "(r.first_name_th LIKE ? OR r.last_name_th LIKE ? OR CONCAT_WS(' ', r.first_name_th, r.last_name_th) LIKE ? OR CONCAT_WS(' ', r.first_name_en, r.last_name_en) LIKE ? OR r.email LIKE ? OR r.organization LIKE ? OR a.title LIKE ?)";
        array_push($params, $like, $like, $like, $like, $like, $like, $like);
    }

    $records = db_all(
        'SELECT c.id AS checkin_id, c.activity_id, c.method, c.checked_in_at,
                a.title AS activity_title, a.venue AS activity_venue, a.location AS activity_location, a.short_code,
                r.id AS reg_id, r.title_code, r.first_name_th, r.last_name_th, r.first_name_en, r.last_name_en,
                r.email, r.organization, r.participant_type, r.participant_category
         FROM event_checkins c
         INNER JOIN event_activities a ON a.id = c.activity_id
         INNER JOIN event_registrations r ON r.id = c.registration_id
         WHERE ' . implode(' AND ', $where) . '
         ORDER BY c.checked_in_at DESC, c.id DESC',
        $params
    );

    $types = checkin_participant_types();
    $byType = [];
    $byTypeUsers = [];
    foreach (array_keys($types) as $code) {
        $byType[$code] = 0;
        $byTypeUsers[$code] = [];
    }
    $categories = registration_participant_categories();
    $byCategoryUsers = [];
    foreach (array_keys($categories) as $catCode) {
        $byCategoryUsers[$catCode] = [];
    }
    $byCategoryUsers['unspecified'] = [];

    $byMethod = ['qr' => 0, 'manual' => 0, 'admin' => 0];
    $byDayUsers = [];
    $byVenueUsers = [];
    $byAct = [];
    $uniqueRegs = [];

    foreach ($records as $row) {
        $rid = (int) $row['reg_id'];
        $uniqueRegs[$rid] = true;
        $pt = (string) ($row['participant_type'] ?? '');
        if (isset($byType[$pt])) {
            $byType[$pt]++;
            $byTypeUsers[$pt][$rid] = true;
        }
        $pc = trim((string) ($row['participant_category'] ?? ''));
        if ($pc !== '' && isset($byCategoryUsers[$pc])) {
            $byCategoryUsers[$pc][$rid] = true;
        } else {
            $byCategoryUsers['unspecified'][$rid] = true;
        }
        $md = (string) ($row['method'] ?? 'qr');
        $byMethod[isset($byMethod[$md]) ? $md : 'qr']++;

        $vName = trim((string) ($row['activity_venue'] ?? ''));
        if ($vName === '') {
            $vName = 'ไม่ระบุสถานที่';
        }
        $byVenueUsers[$vName][$rid] = true;

        $day = substr((string) ($row['checked_in_at'] ?? ''), 0, 10);
        if ($day !== '') {
            $byDayUsers[$day][$rid] = true;
        }
        $aid = (int) $row['activity_id'];
        if (!isset($byAct[$aid])) {
            $byAct[$aid] = [
                'id'    => $aid,
                'title' => (string) $row['activity_title'],
                'place' => checkin_activity_place(['venue' => $row['activity_venue'], 'location' => $row['activity_location']]),
                'count' => 0,
            ];
        }
        $byAct[$aid]['count']++;
    }

    $byTypeUnique = [];
    foreach ($byTypeUsers as $code => $map) {
        $byTypeUnique[$code] = count($map);
    }

    $byCategoryUnique = [];
    foreach ($byCategoryUsers as $catCode => $map) {
        $byCategoryUnique[$catCode] = count($map);
    }

    $byVenueUnique = [];
    foreach ($byVenueUsers as $vName => $map) {
        $byVenueUnique[$vName] = count($map);
    }
    arsort($byVenueUnique);

    // สร้างจุดกราฟรายวัน (นับจำนวนผู้ใช้ไม่ซ้ำคนต่อวัน)
    $endTs = $dateTo !== '' ? (int) strtotime($dateTo) : time();
    $startTs = $dateFrom !== '' ? (int) strtotime($dateFrom) : strtotime('-6 day', $endTs);
    if ($startTs > $endTs) {
        [$startTs, $endTs] = [$endTs, $startTs];
    }
    $daysSpan = min(90, max(1, (int) round(($endTs - $startTs) / 86400) + 1));
    $trendPoints = [];
    for ($i = 0; $i < $daysSpan; $i++) {
        $ts = strtotime("+$i day", $startTs);
        $dKey = date('Y-m-d', $ts);
        $trendPoints[] = [date('j/n', $ts), isset($byDayUsers[$dKey]) ? count($byDayUsers[$dKey]) : 0];
    }

    // เรียงกิจกรรมตามจำนวนผู้เข้าร่วมมากไปน้อย
    $comparisons = array_values($byAct);
    usort($comparisons, static fn (array $a, array $b): int => $b['count'] <=> $a['count']);

    // ยอดภาพรวมสมาชิกและเกียรติบัตร (กรองตามประเภทผู้ใช้ถ้าเลือก)
    $allMembers = checkin_admin_member_summary();
    if ($type !== '' && array_key_exists($type, $categories)) {
        $allMembers = array_values(array_filter(
            $allMembers,
            static fn (array $m): bool => (string) ($m['participant_category'] ?? '') === $type
        ));
    }
    $passedCount = 0;
    foreach ($allMembers as $m) {
        if (!empty($m['passed'])) {
            $passedCount++;
        }
    }
    $eligibleCount = count($allMembers);
    $uniqueCount = count($uniqueRegs);

    // รายการสถานที่และกิจกรรมสำหรับตัวกรอง (ใช้ชุดเดียวกับหน้าสร้าง QR)
    $allActivities = checkin_activities(false);
    $venueList = checkin_venue_options();

    return [
        'filters'           => compact('dateFrom', 'dateTo', 'venue', 'activityId', 'type', 'method', 'q'),
        'total_checkins'    => count($records),
        'unique_attendees'  => $uniqueCount,
        'not_attended'      => max(0, $eligibleCount - $uniqueCount),
        'eligible_members'  => $eligibleCount,
        'passed_members'    => $passedCount,
        'active_act_count'  => count($comparisons),
        'total_act_count'   => count($allActivities),
        'trend_points'      => $trendPoints,
        'comparisons'       => $comparisons,
        'by_type'           => $byType,
        'by_type_users'     => $byTypeUnique,
        'by_category_users' => $byCategoryUnique,
        'by_venue_users'    => $byVenueUnique,
        'by_method'         => $byMethod,
        'records'           => $records,
        'all_activities'    => $allActivities,
        'all_venues'        => $venueList,
    ];
}

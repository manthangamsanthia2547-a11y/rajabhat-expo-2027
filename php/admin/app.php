<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/site.php';      // e()
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/../data/expo_data.php';   // resolve_media()
require_once __DIR__ . '/entities.php';
require_once __DIR__ . '/../lib/richtext.php';
require_once __DIR__ . '/../lib/upload.php';
require_once __DIR__ . '/../lib/content.php';   // youtube_id()
require_once __DIR__ . '/../lib/settings.php';  // ตั้งค่าเว็บไซต์, event_day_list()
require_once __DIR__ . '/../lib/page_texts.php';   // ข้อความบนหน้าเว็บ pt()
require_once __DIR__ . '/../lib/registration.php';
require_once __DIR__ . '/../lib/member_auth.php';
require_once __DIR__ . '/../lib/member_admin.php';   // สมาชิกที่ลงทะเบียน
require_once __DIR__ . '/../lib/qrcode.php';         // สร้าง QR Code (SVG)
require_once __DIR__ . '/../lib/checkin.php';        // เช็กอินกิจกรรม + เกณฑ์เกียรติบัตร
require_once __DIR__ . '/ui.php';
require_once __DIR__ . '/pages.php';     // แก้ไขหน้าเว็บ (แยกตามหน้า)
require_once __DIR__ . '/schedule_import.php';   // ปุ่มใส่กำหนดการของงาน
require_once __DIR__ . '/audit.php';     // ประวัติการแก้ไข
require_once __DIR__ . '/members.php';   // หน้าสมาชิกที่ลงทะเบียน
require_once __DIR__ . '/checkins.php';  // หน้าจัดการเช็กอินกิจกรรม (QR)

const ADMIN_IDLE_SECONDS   = 1200;  // หมดเวลาถ้าไม่ได้ใช้งาน 20 นาที (ใช้งานต่อเนื่องไม่หลุด)
const ADMIN_MAX_ATTEMPTS   = 5;     // ผิดได้กี่ครั้งต่อ IP
const ADMIN_MAX_ACCOUNT    = 15;    // ผิดได้กี่ครั้งต่อบัญชี รวมทุก IP (เครื่องที่เคย login สำเร็จไม่ติดข้อนี้)
const ADMIN_LOCK_MINUTES   = 15;    // ในช่วงกี่นาที

function admin_boot(): void
{
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    header('X-Robots-Tag: noindex, nofollow');

    $path = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/admin/index.php'))), '/') . '/';
    secure_session_start('expo_admin', $path);
}

function a_url(array $params = []): string
{
    $q = http_build_query($params);
    return 'index.php' . ($q !== '' ? '?' . $q : '');
}

function a_redirect(array $params = []): never
{
    header('Location: ' . a_url($params));
    exit;
}

/**
 * ค่าที่ผูก session กับบัญชีในฐานข้อมูล: เปลี่ยนเมื่อบัญชีถูกลบ/สร้างใหม่ชื่อเดิม (id เปลี่ยน)
 * หรือเมื่อเปลี่ยนรหัสผ่าน (password_hash เปลี่ยน) ทำให้ session เดิมทุกตัวใช้ไม่ได้
 */
function admin_fingerprint(array $row): string
{
    return hash('sha256', $row['id'] . "\0" . $row['username'] . "\0" . $row['password_hash']);
}

/** ผูก session ปัจจุบันกับบัญชี (ใช้หลัง login และหลังเปลี่ยนรหัสผ่าน) */
function admin_session_bind(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int) $row['id'];
    $_SESSION['admin_user'] = $row['username'];
    $_SESSION['admin_fp'] = admin_fingerprint($row);
    $_SESSION['admin_seen'] = time();
    unset($_SESSION['_csrf']);
}

function admin_session_clear(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/** ตรวจ session กับตาราง admins ทุก request คืนชื่อผู้ใช้ หรือ null ถ้าไม่ผ่าน */
function admin_user(): ?string
{
    static $checked = false, $result = null;
    if ($checked) {
        return $result;
    }
    $checked = true;

    $id = $_SESSION['admin_id'] ?? null;
    $fp = $_SESSION['admin_fp'] ?? null;
    if (!is_int($id) || !is_string($fp)) {
        if (isset($_SESSION['admin_user'])) {
            admin_session_clear();   // session รูปแบบเก่า (ก่อนแก้ SEC-01) ต้อง login ใหม่
        }
        return null;
    }
    $now = time();
    if ($now - (int) ($_SESSION['admin_seen'] ?? 0) > ADMIN_IDLE_SECONDS) {
        admin_session_clear();
        return null;
    }
    $row = db_row('SELECT id, username, password_hash FROM admins WHERE id = ?', [$id]);
    if ($row === null || !hash_equals(admin_fingerprint($row), $fp)) {
        admin_session_clear();
        return null;
    }
    $_SESSION['admin_seen'] = $now;
    $_SESSION['admin_user'] = $row['username'];
    $result = $row['username'];
    return $result;
}

/** id ของแอดมินที่ login อยู่ (เรียกหลัง admin_user() ผ่านแล้ว) */
function admin_id(): int
{
    return (int) ($_SESSION['admin_id'] ?? 0);
}

function flash_set(string $type, string $msg): void
{
    $_SESSION['flash'] = [$type, $msg];
}

function flash_get(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($f) ? $f : null;
}

// ---------- เข้าสู่ระบบ ----------

/** ล็อกเมื่อ IP นี้ผิดเกิน หรือบัญชีนี้ถูกเดารหัสจากหลาย IP รวมกันเกิน */
function login_locked(string $ip, string $account, bool $knownDevice): bool
{
    db_query('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    $since = ' AND attempted_at > (NOW() - INTERVAL ' . ADMIN_LOCK_MINUTES . ' MINUTE)';
    if ((int) db_value('SELECT COUNT(*) FROM login_attempts WHERE ip = ?' . $since, [$ip]) >= ADMIN_MAX_ATTEMPTS) {
        return true;
    }
    return !$knownDevice
        && (int) db_value('SELECT COUNT(*) FROM login_attempts WHERE account = ?' . $since, [$account]) >= ADMIN_MAX_ACCOUNT;
}

/**
 * คุกกี้ "เครื่องที่เคย login สำเร็จ": กันคนนอกแกล้งใส่รหัสผิดเพื่อล็อกแอดมินตัวจริง
 * ใช้แทนรหัสผ่านไม่ได้ และใช้ไม่ได้ทันทีเมื่อเปลี่ยนรหัสผ่าน
 */
function admin_device_token(array $row): string
{
    return hash_hmac('sha256', 'expo-device|' . $row['id'], $row['password_hash']);
}

function admin_device_remember(array $row): void
{
    setcookie('expo_dev', admin_device_token($row), [
        'expires'  => time() + 180 * 86400,
        'path'     => session_get_cookie_params()['path'],
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** @return string|null ข้อความผิดพลาด หรือ null ถ้าเข้าสู่ระบบสำเร็จ */
function login_attempt(string $username, string $password): ?string
{
    $ip = client_ip();
    $row = db_row('SELECT id, username, password_hash FROM admins WHERE username = ?', [$username]);
    // ใช้ชื่อจริงจากฐานข้อมูล เพราะ MySQL ถือว่า admin / ADMIN / ádmin เป็นชื่อเดียวกัน (กันเลี่ยงการนับ)
    $account = hash('sha256', mb_strtolower($row['username'] ?? $username, 'UTF-8'));
    $dev = $_COOKIE['expo_dev'] ?? null;
    $knownDevice = $row !== null && is_string($dev) && hash_equals(admin_device_token($row), $dev);
    if (login_locked($ip, $account, $knownDevice)) {
        return 'ลองผิดหลายครั้งเกินไป กรุณารอ ' . ADMIN_LOCK_MINUTES . ' นาทีแล้วลองใหม่';
    }
    // ตรวจรหัสผ่านเสมอ (แม้ไม่พบผู้ใช้) เพื่อให้เวลาตอบสนองใกล้เคียงกัน
    $hash = $row['password_hash'] ?? '$2y$12$WSY2bgDAd2sZFLje7VnRCekkCMSetSkX0b4Z7ANlKYmLFDh/kcrOO';
    $ok = password_verify($password, $hash) && $row !== null;
    if (!$ok) {
        db_query('INSERT INTO login_attempts (ip, account) VALUES (?, ?)', [$ip, $account]);
        return 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $row['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [$row['password_hash'], $row['id']]);
    }
    db_query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    admin_session_bind($row);
    admin_device_remember($row);
    db_query('DELETE FROM admin_log WHERE created_at < (NOW() - INTERVAL ' . AUDIT_KEEP_DAYS . ' DAY)');
    audit_log('login');
    return null;
}

// ---------- แปลงค่าฟอร์ม <-> ฐานข้อมูล ----------

function safe_url_ok(string $v, bool $allowRelative): bool
{
    if ($v === '') {
        return true;
    }
    if (preg_match('#^https?://[^\s<>"\']+$#i', $v)) {
        return true;
    }
    return $allowRelative && (bool) preg_match('#^/?[A-Za-z0-9_./%-][^\s<>"\':]*$#', $v) && !str_contains($v, '..');
}

/**
 * @param array $cur แถวเดิมใน DB (ตอนแก้ไข) ใช้กับฟิลด์ที่ยอมให้คงค่าเดิมไว้ได้
 * @return array{0: mixed, 1: ?string} [ค่าสำหรับ DB, ข้อผิดพลาด]
 */
function field_from_post(array $f, array $post, array $cur = []): array
{
    [$col, $label, $type, $max, $required] = $f;
    $raw = $post[$col] ?? '';
    if (is_string($raw) && in_array($type, ['number', 'eventday', 'rich'], true)) {
        $raw = thai_digits($raw);   // ชนิดอื่นแปลงใน clean_text()
    }
    switch ($type) {
        case 'number':
            $s = is_string($raw) ? trim($raw) : '';
            if ($s === '') {
                return [null, null];   // ปล่อยให้ระบบกำหนด (sort_order) หรือใช้ 0
            }
            if (!preg_match('/^-?\d{1,9}$/', $s)) {
                return [null, "$label ต้องเป็นตัวเลข"];
            }
            return [(int) $s, null];
        case 'eventday':
            // วันที่ต้องเป็น 0 (ตลอดงาน) หรือวันในตั้งค่า "วันที่จัดงาน" — ค่าเดิมของรายการนี้คงไว้ได้แม้อยู่นอกช่วง
            $s = is_string($raw) ? trim($raw) : '';
            $allowed = array_merge([0], event_day_list());
            if (isset($cur[$col])) {
                $allowed[] = (int) $cur[$col];
            }
            if (!preg_match('/^\d{1,2}$/', $s) || !in_array((int) $s, $allowed, true)) {
                return [null, "กรุณาเลือก{$label}จากรายการ"];
            }
            return [(int) $s, null];
        case 'select':
            // ตัวเลือกจากรายการใน $f[3] เท่านั้น
            $s = is_string($raw) ? $raw : '';
            if (!array_key_exists($s, (array) $max)) {
                return [null, "กรุณาเลือก$label"];
            }
            return [$s, null];
        case 'openclose':
            // เปิด/ปิดรับสมัคร: หน้าเว็บดูแค่ว่า url ว่างหรือไม่ (ปุ่มไปแบบฟอร์มในเว็บนี้เสมอ) — เปิดอยู่แล้วคงค่าเดิมไว้
            if ($raw !== '1' && $raw !== '0') {
                return [null, "กรุณาเลือก$label"];
            }
            $prev = (string) ($cur[$col] ?? '');
            return [$raw === '0' ? '' : ($prev !== '' ? $prev : 'index.php?page=register-form'), null];
        case 'timerange':
            // เวลาเริ่ม–จบจาก <input type="time"> สองช่อง เก็บเป็น "09.00 – 10.30" แบบเดิม
            $s = is_string($post[$col . '__s'] ?? null) ? thai_digits(trim($post[$col . '__s'])) : '';
            $e = is_string($post[$col . '__e'] ?? null) ? thai_digits(trim($post[$col . '__e'])) : '';
            $re = '/^([01]\d|2[0-3]):([0-5]\d)$/';
            if (($s !== '' && !preg_match($re, $s)) || ($e !== '' && !preg_match($re, $e))) {
                return [null, "รูปแบบ$label ไม่ถูกต้อง"];
            }
            if ($s === '' && $e !== '') {
                return [null, "กรุณาเลือกเวลาเริ่ม"];
            }
            if ($s !== '' && $e !== '' && $e <= $s) {
                return [null, "เวลาจบต้องหลังเวลาเริ่ม"];
            }
            $fmt = static fn (string $t): string => str_replace(':', '.', $t);
            return [$s === '' ? '' : ($e === '' ? $fmt($s) : $fmt($s) . ' – ' . $fmt($e)), null];
        case 'statvalue':
            // ตัวเลขสถิติ: ข้อความสั้นที่มีตัวเลข เช่น 3,407 หรือ 100+ หรือ 1.2 ล้าน
            $v = clean_text($raw, $max);
            if ($v === '') {
                return [null, "กรุณากรอก$label"];
            }
            if (!preg_match('/\d/', $v)) {
                return [null, "$label ต้องมีตัวเลขอย่างน้อย 1 หลัก เช่น 3,407 หรือ 100+"];
            }
            return [$v, null];
        case 'statrows':
            // บรรทัดละ 1 รายการ: ชื่อ | จำนวน (จำนวนเต็มไม่ติดลบ ใส่จุลภาคได้)
            $rows = [];
            $lineNo = 0;
            foreach (explode("\n", clean_text($raw, $max, true)) as $line) {
                $lineNo++;
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = array_map('trim', explode('|', $line));
                $num = str_replace([',', ' '], '', (string) ($parts[1] ?? ''));
                if (count($parts) !== 2 || $parts[0] === '' || !preg_match('/^\d{1,9}$/', $num)) {
                    return [null, "$label บรรทัดที่ $lineNo ไม่ถูกต้อง (" . mb_strimwidth($line, 0, 40, '…', 'UTF-8') . ") ต้องเป็น ชื่อ | จำนวน เช่น นักศึกษา | 1,250"];
                }
                $rows[] = [mb_substr($parts[0], 0, 200), (int) $num];
            }
            if ($rows === [] && $required) {
                return [null, "กรุณากรอก$label อย่างน้อย 1 บรรทัด"];
            }
            if (count($rows) > 50) {
                return [null, "$label มีได้ไม่เกิน 50 บรรทัด"];
            }
            return [json_encode($rows, JSON_UNESCAPED_UNICODE), null];
        case 'upload_image':
        case 'upload_file':
            $cur = clean_text_raw($post[$col] ?? '', $max);
            if (!empty($post[$col . '__clear'])) {
                $cur = '';
            }
            $files = upload_normalize($_FILES[$col . '__file'] ?? null);
            if ($files !== [] && (int) $files[0]['error'] !== UPLOAD_ERR_NO_FILE) {
                [$path, $upErr] = upload_store($files[0], $type === 'upload_image' ? 'image' : 'doc');
                if ($upErr !== null) {
                    return [null, "$label: $upErr"];
                }
                $cur = (string) $path;
            } elseif ($cur !== '' && !safe_url_ok($cur, true)) {
                return [null, "$label ไม่ถูกต้อง"];
            }
            if ($required && $cur === '') {
                return [null, "กรุณาเลือกไฟล์ $label"];
            }
            return [$cur, null];
        case 'upload_images':
            $list = [];
            foreach ((array) ($post[$col . '_keep'] ?? []) as $p) {
                if (is_string($p) && $p !== '' && safe_url_ok($p, true) && count($list) < 30) {
                    $list[] = $p;
                }
            }
            foreach (upload_normalize($_FILES[$col . '__files'] ?? null) as $file) {
                if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                [$path, $upErr] = upload_store($file, 'image');
                if ($upErr !== null) {
                    return [null, "$label: $upErr"];
                }
                $list[] = (string) $path;
            }
            return [json_encode(array_slice($list, 0, 30), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null];
        case 'video':
            // ลิงก์ต้องตรงกับแพลตฟอร์มที่เลือกในช่อง platform
            $v = clean_text($raw, $max);
            $pf = is_string($post['platform'] ?? null) ? $post['platform'] : '';
            $video = video_parse($pf, $v);
            if ($video === null) {
                return [null, $v === '' ? "กรุณาวาง$label" : "$label ไม่ตรงกับ " . (VIDEO_PLATFORMS[$pf][0] ?? 'แพลตฟอร์มที่เลือก') . ' หรือไม่ถูกต้อง'];
            }
            return [$video['url'], null];
        case 'switch':
            return [(is_string($raw) && $raw === '1') ? 1 : 0, null];
        case 'rich':
            // รูปที่อัปโหลดแสดงในแอดมินเป็น ../uploads/ แต่เก็บเป็น uploads/ (ใช้ได้กับหน้าเว็บที่ root)
            $html = str_replace(['src="../uploads/', "src='../uploads/"], ['src="uploads/', "src='uploads/"], is_string($raw) ? $raw : '');
            return [sanitize_html($html, $max), null];
        case 'textarea':
            $v = clean_text($raw, $max, true);
            break;
        case 'category':
            $v = clean_text_raw($raw, $max);   // เลือกจากรายการ ต้องตรงกับชื่อหมวดหมู่เดิมทุกตัว
            break;
        case 'links':
            $out = [];
            foreach (explode("\n", clean_text($raw, $max, true)) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $parts = explode('|', $line, 2);
                $url = trim($parts[count($parts) - 1]);
                $lab = count($parts) === 2 ? trim($parts[0]) : '';
                if (!safe_url_ok($url, false) || $url === '') {
                    return [null, "$label: ลิงก์ไม่ถูกต้อง ($line) ต้องขึ้นต้นด้วย http:// หรือ https://"];
                }
                $out[] = ['label' => mb_substr($lab, 0, 200), 'url' => $url];
            }
            return [json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null];
        case 'lines':
            $out = [];
            foreach (explode("\n", clean_text($raw, $max, true)) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                if (!safe_url_ok($line, true)) {
                    return [null, "$label: ที่อยู่รูปไม่ถูกต้อง ($line)"];
                }
                $out[] = $line;
            }
            return [json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), null];
        case 'link':
            // https://... หรือหน้าภายในเว็บ เช่น index.php?page=news&id=3 (ไม่รับ javascript: / data:)
            $v = clean_text($raw, $max);
            if (!safe_url_ok($v, true) || str_starts_with($v, '//')) {
                return [null, "$label ไม่ถูกต้อง (ใช้ลิงก์ที่ขึ้นต้นด้วย https:// หรือหน้าในเว็บ เช่น index.php?page=news)"];
            }
            break;
        case 'url':
        case 'image':
            $v = clean_text($raw, $max);
            if (!safe_url_ok($v, $type === 'image')) {
                return [null, "$label ไม่ถูกต้อง" . ($type === 'url' ? ' (ต้องขึ้นต้นด้วย http:// หรือ https://)' : '')];
            }
            break;
        default:
            $v = clean_text($raw, $max);
    }
    if ($required && $v === '') {
        return [null, "กรุณากรอก $label"];
    }
    return [$v, null];
}

function field_to_form(array $f, mixed $dbValue): string
{
    $type = $f[2];
    $v = (string) ($dbValue ?? '');
    if ($type === 'rich') {
        return str_replace('src="uploads/', 'src="../uploads/', rich_to_editor_html($v));
    }
    if ($type === 'links') {
        $lines = [];
        foreach (json_decode($v, true) ?: [] as $l) {
            $lines[] = trim(($l['label'] ?? '') . '|' . ($l['url'] ?? ''), '|');
        }
        return implode("\n", $lines);
    }
    if ($type === 'statrows') {
        $lines = [];
        foreach (json_decode($v, true) ?: [] as $r) {
            if (is_array($r) && isset($r[0], $r[1])) {
                $lines[] = $r[0] . ' | ' . number_format((int) $r[1]);
            }
        }
        return implode("\n", $lines);
    }
    if ($type === 'lines' || $type === 'upload_images') {
        return implode("\n", json_decode($v, true) ?: []);
    }
    return $v;
}

/**
 * สถานะของหน้ารายการ (ค้นหา/ตัวกรอง/หน้า) จาก GET หรือ POST — ใช้กลับไปหน้าเดิมหลังสลับสถานะ/จัดลำดับ
 * @return array{q: string, st: string, cat: string, tp: string, p: int, sort: string}
 */
function admin_list_state(array $src): array
{
    $st = is_string($src['st'] ?? null) ? $src['st'] : '';
    return [
        'q'   => clean_text($src['q'] ?? '', 100),
        'st'  => in_array($st, ['0', '1'], true) ? $st : '',
        'cat' => clean_text_raw($src['cat'] ?? '', 100),
        'tp'  => is_string($src['tp'] ?? null) && preg_match('/^[a-z]{1,20}$/', $src['tp']) ? $src['tp'] : '',
        'p'   => max(1, (int) ($src['p'] ?? 1)),
        'sort' => ($src['sort'] ?? '') === '1' ? '1' : '',   // กำลังจัดลำดับ
    ];
}

/** พารามิเตอร์ URL ของหน้ารายการ (ตัดค่าว่างออก แต่เก็บ st=0 ไว้) */
function admin_list_return(string $key, array $src): array
{
    $s = admin_list_state($src);
    $s['p'] = $s['p'] > 1 ? (string) $s['p'] : '';
    return array_filter(['a' => 'list', 'e' => $key] + $s, static fn ($v) => $v !== '');
}

/** hidden input ของสถานะหน้ารายการ สำหรับฟอร์ม POST ในตาราง */
function admin_list_hidden(array $state): string
{
    $h = '';
    foreach (['q', 'st', 'cat', 'tp', 'p', 'sort'] as $k) {
        if ((string) $state[$k] !== '') {
            $h .= '<input type="hidden" name="' . $k . '" value="' . e((string) $state[$k]) . '">';
        }
    }
    return $h;
}

/**
 * ลิงก์ลบ: เปิดกล่องยืนยัน (admin.js) ถ้ามี JavaScript ไม่มีก็ไปหน้ายืนยันตามปกติ
 * การลบจริงยังเป็น POST + CSRF ที่ a=delete_do เท่านั้น
 */
function admin_delete_link(string $key, int $id, string $label, string $class, string $text): string
{
    return '<a class="' . e($class) . '" href="' . e(a_url(['a' => 'confirm', 'e' => $key, 'id' => $id])) . '"'
        . ' data-del="' . e(a_url(['a' => 'delete_do', 'e' => $key, 'id' => $id])) . '"'
        . (isset(ADMIN_ENTITIES[$key]) ? ' data-undo' : '')   // เนื้อหากู้คืนได้จากประวัติการแก้ไข
        . ' data-label="' . e(mb_strimwidth($label, 0, 120, '…', 'UTF-8')) . '">' . $text . '</a>';
}

/** "PDF · 1.2 MB" ของไฟล์ที่อัปโหลดไว้ใน uploads/ — ไฟล์ภายนอกหรือหาไม่เจอคืน '' */
function document_file_meta(string $path): string
{
    if (!preg_match('#^uploads/[A-Za-z0-9/_.-]+$#', $path) || str_contains($path, '..')) {
        return '';
    }
    $full = dirname(__DIR__) . '/' . $path;
    if (!is_file($full)) {
        return '';
    }
    return strtoupper(pathinfo($path, PATHINFO_EXTENSION)) . ' · ' . format_bytes((int) filesize($full));
}

/** ลำดับใหม่ (ล่างสุดหรือบนสุด) — events นับเฉพาะประเภทเดียวกันจาก $vals */
function next_sort_order(array $ent, array $vals = []): int
{
    [$where, $params] = ['', []];
    if (isset($ent['type_field'])) {
        [$where, $params] = [' WHERE ' . $ent['type_field'] . ' = ?', [(string) ($vals[$ent['type_field']] ?? '')]];
    }
    if (($ent['new_order'] ?? 'bottom') === 'top') {
        return (int) db_value('SELECT COALESCE(MIN(sort_order), 0) - 1 FROM ' . $ent['table'] . $where, $params);
    }
    return (int) db_value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM ' . $ent['table'] . $where, $params);
}

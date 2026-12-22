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
require_once __DIR__ . '/ui.php';

const ADMIN_IDLE_SECONDS   = 1200;  // หมดเวลาถ้าไม่ได้ใช้งาน 20 นาที (ใช้งานต่อเนื่องไม่หลุด)
const ADMIN_MAX_ATTEMPTS   = 5;     // ผิดได้กี่ครั้ง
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

function login_locked(string $ip): bool
{
    db_query('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
    $n = (int) db_value(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > (NOW() - INTERVAL ' . ADMIN_LOCK_MINUTES . ' MINUTE)',
        [$ip]
    );
    return $n >= ADMIN_MAX_ATTEMPTS;
}

/** @return string|null ข้อความผิดพลาด หรือ null ถ้าเข้าสู่ระบบสำเร็จ */
function login_attempt(string $username, string $password): ?string
{
    $ip = client_ip();
    if (login_locked($ip)) {
        return 'ลองผิดหลายครั้งเกินไป กรุณารอ ' . ADMIN_LOCK_MINUTES . ' นาทีแล้วลองใหม่';
    }
    $row = db_row('SELECT id, username, password_hash FROM admins WHERE username = ?', [$username]);
    // ตรวจรหัสผ่านเสมอ (แม้ไม่พบผู้ใช้) เพื่อให้เวลาตอบสนองใกล้เคียงกัน
    $hash = $row['password_hash'] ?? '$2y$12$WSY2bgDAd2sZFLje7VnRCekkCMSetSkX0b4Z7ANlKYmLFDh/kcrOO';
    $ok = password_verify($password, $hash) && $row !== null;
    if (!$ok) {
        db_query('INSERT INTO login_attempts (ip) VALUES (?)', [$ip]);
        return 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        $row['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [$row['password_hash'], $row['id']]);
    }
    db_query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    admin_session_bind($row);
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
            $cur = clean_text($post[$col] ?? '', $max);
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
        case 'youtube':
            $v = clean_text($raw, $max);
            $vid = youtube_id($v);
            if ($vid === '') {
                return [null, "$label ไม่ถูกต้อง (วางลิงก์วิดีโอจาก youtube.com หรือ youtu.be)"];
            }
            return ['https://www.youtube.com/watch?v=' . $vid, null];
        case 'switch':
            return [(is_string($raw) && $raw === '1') ? 1 : 0, null];
        case 'rich':
            // รูปที่อัปโหลดแสดงในแอดมินเป็น ../uploads/ แต่เก็บเป็น uploads/ (ใช้ได้กับหน้าเว็บที่ root)
            $html = str_replace(['src="../uploads/', "src='../uploads/"], ['src="uploads/', "src='uploads/"], is_string($raw) ? $raw : '');
            return [sanitize_html($html, $max), null];
        case 'textarea':
            $v = clean_text($raw, $max, true);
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

function next_sort_order(array $ent): int
{
    $where = isset($ent['type']) ? ' WHERE type = ?' : '';
    $params = isset($ent['type']) ? [$ent['type']] : [];
    if (($ent['new_order'] ?? 'bottom') === 'top') {
        return (int) db_value('SELECT COALESCE(MIN(sort_order), 0) - 1 FROM ' . $ent['table'] . $where, $params);
    }
    return (int) db_value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM ' . $ent['table'] . $where, $params);
}

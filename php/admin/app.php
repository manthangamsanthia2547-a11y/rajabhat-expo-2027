<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/site.php';      // e()
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/security.php';
require_once __DIR__ . '/entities.php';

const ADMIN_IDLE_SECONDS   = 7200;  // หมดเวลาถ้าไม่ได้ใช้งาน 2 ชั่วโมง
const ADMIN_MAX_ATTEMPTS   = 5;     // ผิดได้กี่ครั้ง
const ADMIN_LOCK_MINUTES   = 15;    // ในช่วงกี่นาที

function admin_boot(): void
{
    header('Cache-Control: no-store');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self'; script-src 'none'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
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

function admin_user(): ?string
{
    $u = $_SESSION['admin_user'] ?? null;
    if (!is_string($u)) {
        return null;
    }
    if (time() - (int) ($_SESSION['admin_seen'] ?? 0) > ADMIN_IDLE_SECONDS) {
        $_SESSION = [];
        return null;
    }
    $_SESSION['admin_seen'] = time();
    return $u;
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

function admin_layout_start(string $title, ?string $user): void
{
    $css = 'admin.css?v=' . (int) @filemtime(__DIR__ . '/admin.css');
    echo '<!DOCTYPE html><html lang="th"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow">'
        . '<title>' . e($title) . ' · แอดมิน Rajabhat Expo 2027</title>'
        . '<link rel="stylesheet" href="' . e($css) . '"></head><body>';
    if ($user !== null) {
        echo '<header class="top"><div class="bar"><a class="brand" href="' . e(a_url()) . '">แอดมิน · Rajabhat Expo 2027</a><nav>'
            . '<a href="' . e(a_url()) . '">แดชบอร์ด</a>';
        foreach (ADMIN_ENTITIES as $k => $def) {
            echo '<a href="' . e(a_url(['a' => 'list', 'e' => $k])) . '">' . e($def['label']) . '</a>';
        }
        echo '<a href="' . e(a_url(['a' => 'messages'])) . '">ข้อความติดต่อ</a>'
            . '<form method="post" action="' . e(a_url(['a' => 'logout'])) . '" class="inline">' . csrf_field()
            . '<button class="link" type="submit">ออกจากระบบ (' . e($user) . ')</button></form>'
            . '</nav></div></header>';
    }
    echo '<main class="wrap">';
    if (($f = flash_get()) !== null) {
        echo '<div class="flash ' . e($f[0]) . '" role="status">' . e($f[1]) . '</div>';
    }
}

function admin_layout_end(): void
{
    echo '</main></body></html>';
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
        db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    db_query('DELETE FROM login_attempts WHERE ip = ?', [$ip]);
    session_regenerate_id(true);
    $_SESSION['admin_user'] = $row['username'];
    $_SESSION['admin_seen'] = time();
    unset($_SESSION['_csrf']);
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

/** @return array{0: mixed, 1: ?string} [ค่าสำหรับ DB, ข้อผิดพลาด] */
function field_from_post(array $f, array $post): array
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
    if ($type === 'links') {
        $lines = [];
        foreach (json_decode($v, true) ?: [] as $l) {
            $lines[] = trim(($l['label'] ?? '') . '|' . ($l['url'] ?? ''), '|');
        }
        return implode("\n", $lines);
    }
    if ($type === 'lines') {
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

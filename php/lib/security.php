<?php
declare(strict_types=1);

/**
 * ตัวช่วยด้านความปลอดภัยที่ใช้ร่วมกัน (แอดมิน + ฟอร์มติดต่อ)
 */

/** IP ผู้ใช้ — เชื่อ X-Real-IP เฉพาะเมื่อคำขอมาจาก proxy ในเครื่อง (Nginx/Varnish ของ CloudPanel) */
function client_ip(): string
{
    $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (in_array($remote, ['127.0.0.1', '::1'], true)) {
        $real = trim((string) ($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        if ($real !== '' && filter_var($real, FILTER_VALIDATE_IP)) {
            return $real;
        }
    }
    return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '0.0.0.0';
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

function secure_session_start(string $name, string $path = '/'): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name($name);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => $path,
        'secure'   => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? '';
    return is_string($sent) && isset($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $sent);
}

/**
 * แปลงเลขไทย ๐-๙ เป็นเลขอารบิก 0-9 — จุดเดียวที่ทุกฟอร์มใช้ร่วมกัน (ฝั่งเบราว์เซอร์คู่กัน: assets/js/thai-digits.js)
 * ห้ามใช้กับรหัสผ่าน
 */
function thai_digits(string $s): string
{
    return strtr($s, ['๐' => '0', '๑' => '1', '๒' => '2', '๓' => '3', '๔' => '4', '๕' => '5', '๖' => '6', '๗' => '7', '๘' => '8', '๙' => '9']);
}

/** ข้อความจากฟอร์ม: ตัดตัวอักษรควบคุม แปลงเลขไทยเป็นอารบิก และจำกัดความยาว */
function clean_text(mixed $v, int $max, bool $multiline = false): string
{
    return thai_digits(clean_text_raw($v, $max, $multiline));
}

/** เหมือน clean_text แต่คงเลขไทยไว้ ใช้กับค่าที่ต้องตรงกับของเดิมทุกตัว เช่น ชื่อหมวดหมู่ที่เลือกจากรายการ หรือที่อยู่ไฟล์เดิม */
function clean_text_raw(mixed $v, int $max, bool $multiline = false): string
{
    $s = is_string($v) ? $v : '';
    $s = str_replace("\0", '', $s);
    $s = $multiline
        ? preg_replace('/[^\P{C}\n\r\t]/u', '', str_replace("\r\n", "\n", $s))
        : preg_replace('/\p{C}/u', '', $s);
    $s = trim((string) $s);
    return mb_substr($s, 0, $max, 'UTF-8');
}

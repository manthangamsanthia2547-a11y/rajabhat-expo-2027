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

/** ตัดตัวอักษรควบคุม และจำกัดความยาว (นับเป็นตัวอักษร ไม่ใช่ไบต์) */
function clean_text(mixed $v, int $max, bool $multiline = false): string
{
    $s = is_string($v) ? $v : '';
    $s = str_replace("\0", '', $s);
    $s = $multiline
        ? preg_replace('/[^\P{C}\n\r\t]/u', '', str_replace("\r\n", "\n", $s))
        : preg_replace('/\p{C}/u', '', $s);
    $s = trim((string) $s);
    return mb_substr($s, 0, $max, 'UTF-8');
}

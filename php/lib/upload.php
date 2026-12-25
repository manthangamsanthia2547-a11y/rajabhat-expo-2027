<?php
declare(strict_types=1);

/**
 * อัปโหลดไฟล์จากแอดมิน
 * - อนุญาตเฉพาะนามสกุลในรายการ (ไม่มี php/html/svg/js/exe ที่รันบนเซิร์ฟเวอร์หรือเบราว์เซอร์ได้) และตรวจเนื้อไฟล์จริงด้วย finfo / getimagesize
 * - ตั้งชื่อไฟล์ใหม่แบบสุ่ม เก็บที่ uploads/ปี/เดือน/ — ชื่อเดิมเก็บในตาราง files เท่านั้น
 */

const UPLOAD_DIR = __DIR__ . '/../uploads';
const UPLOAD_IMAGE_EXT = ['jpg', 'jpeg', 'png', 'webp'];
const UPLOAD_IMAGE_MAX = 5 * 1048576;   // รูปไม่เกิน 5 MB (เอกสารใช้เพดานของเซิร์ฟเวอร์)

/** @return array<string, string[]> นามสกุล => MIME ที่ยอมรับ */
function upload_allowed(string $kind): array
{
    $images = [
        'jpg'  => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'png'  => ['image/png'],
        'webp' => ['image/webp'],
    ];
    if ($kind === 'image') {
        return $images;
    }
    $office = ['application/zip', 'application/octet-stream'];
    return $images + [
        'pdf'  => ['application/pdf'],
        'doc'  => ['application/msword', 'application/x-ole-storage', 'application/octet-stream'],
        'docx' => array_merge(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'], $office),
        'xls'  => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/octet-stream'],
        'xlsx' => array_merge(['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'], $office),
        'ppt'  => ['application/vnd.ms-powerpoint', 'application/x-ole-storage', 'application/octet-stream'],
        'pptx' => array_merge(['application/vnd.openxmlformats-officedocument.presentationml.presentation'], $office),
        'odt'  => array_merge(['application/vnd.oasis.opendocument.text'], $office),
        'ods'  => array_merge(['application/vnd.oasis.opendocument.spreadsheet'], $office),
        'odp'  => array_merge(['application/vnd.oasis.opendocument.presentation'], $office),
        'epub' => array_merge(['application/epub+zip'], $office),
        'rtf'  => ['text/rtf', 'application/rtf'],
        'txt'  => ['text/plain'],
        'csv'  => ['text/csv', 'text/plain', 'application/csv'],
        'zip'  => ['application/zip', 'application/x-zip-compressed'],
        'rar'  => ['application/x-rar', 'application/vnd.rar', 'application/x-rar-compressed'],
        '7z'   => ['application/x-7z-compressed'],
        'mp4'  => ['video/mp4', 'video/x-m4v'],
        'mov'  => ['video/quicktime'],
        'webm' => ['video/webm'],
        'avi'  => ['video/x-msvideo', 'video/avi'],
        'mp3'  => ['audio/mpeg', 'application/octet-stream'],
        'wav'  => ['audio/x-wav', 'audio/wav', 'audio/vnd.wave'],
        'm4a'  => ['audio/x-m4a', 'audio/mp4', 'video/mp4'],
    ];
}

function upload_accept_attr(string $kind): string
{
    return implode(',', array_map(fn ($e) => '.' . $e, array_keys(upload_allowed($kind))));
}

/** ค่าขนาดใน php.ini เป็นไบต์ (เช่น 500M) — 0 หรือไม่ได้ตั้ง = ไม่จำกัด */
function ini_bytes(string $key): int
{
    $v = trim((string) ini_get($key));
    $n = (int) $v * match (strtoupper(substr($v, -1))) { 'G' => 1073741824, 'M' => 1048576, 'K' => 1024, default => 1 };
    return $n > 0 ? $n : PHP_INT_MAX;
}

/** รูปไม่เกิน 5 MB · ไฟล์อื่นใช้เท่าที่เซิร์ฟเวอร์รับได้ (admin/.user.ini หรือ php.ini) */
function upload_max_bytes(string $kind = 'doc'): int
{
    $server = min(ini_bytes('upload_max_filesize'), ini_bytes('post_max_size'));
    return $kind === 'image' ? min(UPLOAD_IMAGE_MAX, $server) : $server;
}

function upload_limit_text(string $kind = 'doc'): string
{
    return 'ไม่เกิน ' . rtrim(rtrim(number_format(upload_max_bytes($kind) / 1048576, 1), '0'), '.') . ' MB';
}

/** @return array<int, array> แปลง $_FILES['x'] (ทั้งแบบเดี่ยวและหลายไฟล์) เป็นรายการไฟล์ */
function upload_normalize(?array $f): array
{
    if ($f === null || !isset($f['name'])) {
        return [];
    }
    if (!is_array($f['name'])) {
        return [$f];
    }
    $out = [];
    foreach (array_keys($f['name']) as $i) {
        $out[] = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/**
 * บันทึกไฟล์ที่อัปโหลด 1 ไฟล์
 * @return array{0: ?string, 1: ?string} [path สัมพัทธ์จากโฟลเดอร์เว็บ เช่น uploads/2026/12/ab12.jpg, ข้อความผิดพลาด]
 */
function upload_store(array $file, string $kind = 'image', bool $library = false): array
{
    $err = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($err !== UPLOAD_ERR_OK) {
        return [null, match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้ (ตั้งไว้ ' . ini_get('upload_max_filesize') . ')',
            UPLOAD_ERR_PARTIAL => 'อัปโหลดไม่ครบ กรุณาลองใหม่',
            UPLOAD_ERR_NO_FILE => 'ยังไม่ได้เลือกไฟล์',
            default => 'อัปโหลดไม่สำเร็จ (โค้ด ' . $err . ')',
        }];
    }
    $tmp = (string) ($file['tmp_name'] ?? '');
    if (!is_uploaded_file($tmp)) {
        return [null, 'ไฟล์ไม่ถูกต้อง'];
    }
    $size = (int) filesize($tmp);
    $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
    $isImage = in_array($ext, UPLOAD_IMAGE_EXT, true);
    $allowed = upload_allowed($kind);
    if (!isset($allowed[$ext])) {
        return [null, 'ชนิดไฟล์ไม่รองรับ (รองรับ: ' . implode(', ', array_unique(array_keys($allowed))) . ')'];
    }
    $sizeKind = $isImage ? 'image' : 'doc';
    if ($size <= 0 || $size > upload_max_bytes($sizeKind)) {
        return [null, ($isImage ? 'รูปต้อง' : 'ไฟล์ต้อง') . upload_limit_text($sizeKind)];
    }

    $mime = '';
    if (class_exists('finfo')) {
        $mime = (string) (new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    }
    if ($mime !== '' && !in_array($mime, $allowed[$ext], true)) {
        return [null, 'เนื้อไฟล์ไม่ตรงกับนามสกุล .' . $ext];
    }
    if ($isImage) {
        $info = @getimagesize($tmp);
        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] > 30000 || $info[1] > 30000) {
            return [null, 'ไฟล์รูปเสียหรือใหญ่เกินไป'];
        }
    }

    $sub = date('Y') . '/' . date('m');
    $dir = UPLOAD_DIR . '/' . $sub;
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        return [null, 'สร้างโฟลเดอร์ uploads ไม่ได้ (ตรวจสิทธิ์เขียนของโฟลเดอร์ uploads/)'];
    }
    $name = bin2hex(random_bytes(8)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    if (!@move_uploaded_file($tmp, $dir . '/' . $name)) {
        return [null, 'บันทึกไฟล์ไม่สำเร็จ (ตรวจสิทธิ์เขียนของโฟลเดอร์ uploads/)'];
    }
    @chmod($dir . '/' . $name, 0644);

    $path = 'uploads/' . $sub . '/' . $name;
    try {
        $orig = mb_substr(preg_replace('/[\x00-\x1F\x7F<>"\\\\\/]+/u', '', basename((string) $file['name'])) ?? '', 0, 200, 'UTF-8');
        db_query('INSERT INTO files (name, path, mime, size, in_library) VALUES (?, ?, ?, ?, ?)', [$orig, $path, $mime, $size, $library ? 1 : 0]);
    } catch (Throwable $e) {
        error_log('[expo-admin] upload log: ' . $e->getMessage());
    }
    upload_request_files($path);
    return [$path, null];
}

/** ไฟล์ที่เพิ่งอัปในคำขอนี้ — ใช้ลบทิ้งเมื่อฟอร์มบันทึกไม่ผ่าน @return string[] */
function upload_request_files(?string $add = null): array
{
    static $list = [];
    if ($add !== null) {
        $list[] = $add;
    }
    return $list;
}

/** รูปที่อัปผ่านระบบซึ่งถูกอ้างในแถวข้อมูล (ช่องรูป และรูปในเนื้อหา) @return string[] */
function upload_images_in(array $row): array
{
    $found = [];
    foreach ($row as $v) {
        if (is_string($v) && preg_match_all('#uploads/\d{4}/\d{2}/[a-f0-9]{16}\.(?:jpg|png|webp|gif)#', str_replace('\\/', '/', $v), $m)) {
            array_push($found, ...$m[0]);
        }
    }
    return array_values(array_unique($found));
}

/** ยังมีเนื้อหาอ้างไฟล์นี้อยู่ไหม — ค้นทุกตาราง ยกเว้นคลังไฟล์และประวัติ จึงครอบคลุมตารางที่เพิ่มภายหลังด้วย */
function upload_in_use(string $path): bool
{
    static $tables = null;
    if ($tables === null) {
        $found = [];
        foreach (db_all("SELECT TABLE_NAME AS t, COLUMN_NAME AS c FROM information_schema.COLUMNS
                         WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME NOT IN ('files', 'admin_log')
                           AND DATA_TYPE IN ('varchar', 'text', 'mediumtext', 'longtext') AND CHARACTER_MAXIMUM_LENGTH >= 200") as $r) {
            $found[$r['t']][] = $r['c'];
        }
        $tables = $found;
    }
    // JSON เก็บ / เป็น \/ ได้ จึงค้นจากชื่อไฟล์สุ่ม 16 หลักซึ่งไม่ซ้ำกัน
    $like = '%' . basename($path) . '%';
    foreach ($tables as $t => $cols) {
        $where = implode(' OR ', array_map(static fn ($c) => "`$c` LIKE ?", $cols));
        if (db_value("SELECT 1 FROM `$t` WHERE $where LIMIT 1", array_fill(0, count($cols), $like)) !== null) {
            return true;
        }
    }
    return false;
}

/** ลบไฟล์ที่ไม่มีเนื้อหาใดใช้แล้ว · ไม่แตะไฟล์ที่ผู้ดูแลอัปไว้ในคลังไฟล์ · ถ้าตรวจไม่ได้จะไม่ลบ */
function upload_delete_unused(array $paths): void
{
    foreach (array_unique($paths) as $p) {
        try {
            if (!is_string($p) || !upload_path_ok($p)
                || (int) db_value('SELECT in_library FROM files WHERE path = ?', [$p]) === 1
                || upload_in_use($p)) {
                continue;
            }
            upload_delete($p);
            db_query('DELETE FROM files WHERE path = ?', [$p]);
        } catch (Throwable $e) {
            error_log('[expo-admin] cleanup: ' . $e->getMessage());
        }
    }
}

/** path ที่ระบบอัปโหลดสร้างเอง (กันการลบ/อ้างไฟล์นอกโฟลเดอร์ uploads) */
function upload_path_ok(string $path): bool
{
    return (bool) preg_match('#^uploads/\d{4}/\d{2}/[a-f0-9]{16}\.[a-z0-9]{2,4}$#', $path);
}

function upload_delete(string $path): void
{
    if (upload_path_ok($path)) {
        @unlink(UPLOAD_DIR . '/' . substr($path, strlen('uploads/')));
    }
}

function format_bytes(int $b): string
{
    if ($b >= 1048576) {
        return number_format($b / 1048576, 1) . ' MB';
    }
    return number_format(max(1, (int) round($b / 1024))) . ' KB';
}

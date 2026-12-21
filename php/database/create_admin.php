<?php
declare(strict_types=1);

/**
 * สร้าง/เปลี่ยนรหัสผ่านแอดมิน (รันในเครื่องหรือ SSH เท่านั้น ไม่มีรหัสผ่านเริ่มต้น)
 *   php database/create_admin.php ชื่อผู้ใช้
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../lib/db.php';

$username = trim((string) ($argv[1] ?? ''));
if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $username)) {
    fwrite(STDERR, "ใช้: php database/create_admin.php ชื่อผู้ใช้ (3-60 ตัว a-z 0-9 _ . -)\n");
    exit(1);
}
if (db() === null) {
    fwrite(STDERR, "เชื่อมต่อฐานข้อมูลไม่ได้\n");
    exit(1);
}

echo 'รหัสผ่านใหม่ (อย่างน้อย 10 ตัวอักษร): ';
$pw = trim((string) fgets(STDIN));
echo 'ยืนยันรหัสผ่าน: ';
$pw2 = trim((string) fgets(STDIN));
if ($pw !== $pw2 || mb_strlen($pw) < 10) {
    fwrite(STDERR, "รหัสผ่านไม่ตรงกัน หรือสั้นกว่า 10 ตัวอักษร\n");
    exit(1);
}

db_query(
    'INSERT INTO admins (username, password_hash) VALUES (?, ?) ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash)',
    [$username, password_hash($pw, PASSWORD_DEFAULT)]
);
echo "บันทึกแอดมิน '$username' แล้ว\n";

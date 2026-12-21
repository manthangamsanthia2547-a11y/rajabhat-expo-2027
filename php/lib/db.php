<?php
declare(strict_types=1);

/**
 * ชั้นเชื่อมต่อฐานข้อมูล (PDO / MySQL-MariaDB)
 * อ่านค่าจาก config/db.local.php (ไม่ขึ้น Git) ถ้าไม่มีไฟล์หรือเชื่อมต่อไม่ได้
 * db() จะคืน null และเว็บจะใช้ข้อมูลจากไฟล์ JSON แทน (ไม่พัง)
 */

function db_config(): ?array
{
    static $cfg = false;
    if ($cfg === false) {
        $file = __DIR__ . '/../config/db.local.php';
        $loaded = is_file($file) ? require $file : null;
        $cfg = is_array($loaded) ? $loaded : null;
    }
    return $cfg;
}

function db(): ?PDO
{
    static $pdo = false;
    if ($pdo !== false) {
        return $pdo;
    }
    $cfg = db_config();
    if ($cfg === null || !extension_loaded('pdo_mysql')) {
        return $pdo = null;
    }
    try {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=%s',
            $cfg['host'] ?? '127.0.0.1',
            (int) ($cfg['port'] ?? 3306),
            $cfg['name'] ?? '',
            $cfg['charset'] ?? 'utf8mb4'
        );
        $pdo = new PDO($dsn, (string) ($cfg['user'] ?? ''), (string) ($cfg['pass'] ?? ''), [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::ATTR_TIMEOUT            => 3,
        ]);
    } catch (Throwable $e) {
        error_log('[expo] DB connect failed: ' . $e->getMessage());
        $pdo = null;
    }
    return $pdo;
}

function db_query(string $sql, array $params = []): PDOStatement
{
    $pdo = db();
    if ($pdo === null) {
        throw new RuntimeException('Database unavailable');
    }
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st;
}

function db_all(string $sql, array $params = []): array
{
    return db_query($sql, $params)->fetchAll();
}

function db_row(string $sql, array $params = []): ?array
{
    $row = db_query($sql, $params)->fetch();
    return $row === false ? null : $row;
}

function db_value(string $sql, array $params = [])
{
    $v = db_query($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

/** เนื้อหาถูก import เข้า DB แล้วหรือยัง (seed.php ตั้ง flag นี้) */
function db_content_ready(): bool
{
    static $ready = null;
    if ($ready !== null) {
        return $ready;
    }
    if (db() === null) {
        return $ready = false;
    }
    try {
        return $ready = (db_value("SELECT v FROM site_meta WHERE k = 'content_seeded'") === '1');
    } catch (Throwable $e) {
        error_log('[expo] db_content_ready: ' . $e->getMessage());
        return $ready = false;
    }
}

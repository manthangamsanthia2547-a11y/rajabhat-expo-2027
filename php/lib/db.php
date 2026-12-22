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

const DB_SCHEMA_VERSION = '2';

/**
 * คอลัมน์ที่เพิ่มหลังสร้างตารางครั้งแรก: สถานะเผยแพร่ + เนื้อหา 3 ภาษา (ไทยเป็นค่าหลัก, en/zh เว้นว่างได้)
 * @return array<string, array<string, string>> ตาราง => [คอลัมน์ => ชนิด]
 */
function db_extra_columns(): array
{
    $pub = ['published' => 'TINYINT(1) NOT NULL DEFAULT 1'];
    $tr = static function (array $defs): array {
        $out = [];
        foreach ($defs as $col => $type) {
            foreach (['en', 'zh'] as $l) {
                $out[$col . '_' . $l] = $type;
            }
        }
        return $out;
    };
    $v = 'VARCHAR(500) NOT NULL DEFAULT \'\'';
    $t = 'TEXT NULL';
    return [
        'news'      => $pub + $tr(['title' => $v, 'description' => $t]) + $tr(['body' => 'MEDIUMTEXT NULL']),
        'speakers'  => $pub + $tr(['name' => $v, 'position' => $v, 'organization' => $v, 'topic' => $t, 'bio' => $t]),
        'documents' => $pub + $tr(['title' => $v, 'description' => $t]),
        'events'    => $pub + $tr(['title' => $v, 'venue' => $t, 'host' => $v, 'description' => $t]),
    ];
}

/** เพิ่มคอลัมน์ที่ยังไม่มี (ปลอดภัยถ้าเรียกซ้ำ) แล้วบันทึกเวอร์ชันใน site_meta */
function db_ensure_schema(): void
{
    foreach (db_extra_columns() as $table => $cols) {
        $have = array_column(db_all("SHOW COLUMNS FROM `$table`"), 'Field');
        foreach ($cols as $col => $type) {
            if (!in_array($col, $have, true)) {
                db_query("ALTER TABLE `$table` ADD COLUMN `$col` $type");
            }
        }
    }
    db_query("REPLACE INTO site_meta (k, v) VALUES ('schema_ver', ?)", [DB_SCHEMA_VERSION]);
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
        $meta = array_column(db_all("SELECT k, v FROM site_meta WHERE k IN ('content_seeded', 'schema_ver')"), 'v', 'k');
        if (($meta['content_seeded'] ?? '') === '1' && ($meta['schema_ver'] ?? '') !== DB_SCHEMA_VERSION) {
            db_ensure_schema();
        }
        return $ready = (($meta['content_seeded'] ?? '') === '1');
    } catch (Throwable $e) {
        error_log('[expo] db_content_ready: ' . $e->getMessage());
        return $ready = false;
    }
}

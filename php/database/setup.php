<?php
declare(strict_types=1);

/**
 * ติดตั้งฐานข้อมูล: สร้างตาราง + นำเข้าเนื้อหาจาก data/expo_data.json
 *   php database/setup.php            สร้างตาราง และ import (ถ้ายังไม่เคย import)
 *   php database/setup.php --force    ล้างเนื้อหา 6 ตารางแล้ว import ใหม่ (ข้อมูลที่แก้ในแอดมินจะหาย!)
 * ต้องมี config/db.local.php ก่อน (คัดลอกจาก db.local.example.php)
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../lib/db.php';

$force = in_array('--force', $argv ?? [], true);
$pdo = db();
if ($pdo === null) {
    fwrite(STDERR, "เชื่อมต่อฐานข้อมูลไม่ได้ ตรวจ config/db.local.php และสถานะ MySQL\n");
    exit(1);
}

foreach (array_filter(array_map('trim', explode(';', (string) file_get_contents(__DIR__ . '/schema.sql')))) as $stmt) {
    $pdo->exec($stmt);
}
db_ensure_schema();   // คอลัมน์ published + เนื้อหา 3 ภาษา (en/zh)
echo "สร้างตารางแล้ว\n";

if (!$force && db_value("SELECT v FROM site_meta WHERE k = 'content_seeded'") === '1') {
    echo "เนื้อหาถูก import ไว้แล้ว (ใช้ --force ถ้าต้องการ import ใหม่)\n";
    exit(0);
}

$data = json_decode((string) file_get_contents(__DIR__ . '/../data/expo_data.json'), true);
if (!is_array($data)) {
    fwrite(STDERR, "อ่าน expo_data.json ไม่ได้\n");
    exit(1);
}

$pdo->beginTransaction();
try {
    foreach (['news', 'speakers', 'events', 'documents'] as $t) {
        $pdo->exec("DELETE FROM $t");
    }

    $st = $pdo->prepare('INSERT INTO news (id,title,description,category,date_label,views,image,body,url,links,images,sort_order)
                         VALUES (?,?,?,?,?,?,?,?,?,?,?,?)');
    foreach ($data['news'] ?? [] as $i => $n) {
        $st->execute([
            (int) $n['id'], (string) ($n['title'] ?? ''), (string) ($n['desc'] ?? ''), (string) ($n['cat'] ?? ''),
            (string) ($n['date'] ?? ''), (int) ($n['views'] ?? 0), (string) ($n['img'] ?? ''), (string) ($n['body'] ?? ''),
            (string) ($n['url'] ?? ''),
            json_encode($n['links'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            json_encode($n['images'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $i,
        ]);
    }

    $st = $pdo->prepare('INSERT INTO speakers (name,position,organization,topic,bio,image,sort_order) VALUES (?,?,?,?,?,?,?)');
    foreach ($data['speakers'] ?? [] as $i => $s) {
        $st->execute([(string) ($s['name'] ?? ''), (string) ($s['pos'] ?? ''), (string) ($s['org'] ?? ''),
            (string) ($s['topic'] ?? ''), (string) ($s['bio'] ?? ''), (string) ($s['img'] ?? ''), $i]);
    }

    $st = $pdo->prepare('INSERT INTO events (type,day,time_text,title,category,venue,host,description,image,image_alt,sort_order) VALUES (?,?,?,?,?,?,?,?,?,?,?)');
    foreach (['schedule', 'exhibition', 'conference'] as $type) {
        foreach ($data[$type] ?? [] as $i => $e) {
            $st->execute([$type, (int) ($e['day'] ?? 0), (string) ($e['time'] ?? ''), (string) ($e['title'] ?? ''),
                (string) ($e['cat'] ?? ''), (string) ($e['venue'] ?? ''), (string) ($e['host'] ?? ''), (string) ($e['desc'] ?? ''),
                (string) ($e['img'] ?? ''), (string) ($e['alt'] ?? ''), $i]);
        }
    }

    $st = $pdo->prepare('INSERT INTO documents (title,description,meta,url,category,sort_order) VALUES (?,?,?,?,?,?)');
    foreach ($data['docs'] ?? [] as $i => $d) {
        $st->execute([(string) ($d['title'] ?? ''), (string) ($d['desc'] ?? ''), (string) ($d['meta'] ?? ''),
            (string) ($d['url'] ?? ''), (string) ($d['cat'] ?? ''), $i]);
    }

    $pdo->exec("REPLACE INTO site_meta (k, v) VALUES ('content_seeded', '1')");
    $pdo->commit();
} catch (Throwable $e) {
    $pdo->rollBack();
    fwrite(STDERR, 'import ไม่สำเร็จ: ' . $e->getMessage() . "\n");
    exit(1);
}

foreach (['news', 'speakers', 'events', 'documents'] as $t) {
    echo str_pad($t, 12) . db_value("SELECT COUNT(*) FROM $t") . " แถว\n";
}
db_ensure_schema();   // seed หมวดหมู่ข่าวจากข่าวที่เพิ่ง import + แบนเนอร์เริ่มต้น
echo "เสร็จ\n";

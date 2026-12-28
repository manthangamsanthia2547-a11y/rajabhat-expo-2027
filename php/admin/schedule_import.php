<?php
declare(strict_types=1);

/**
 * ปุ่ม "ใส่กำหนดการของงาน" ในแอดมิน › กิจกรรม › กำหนดการ
 * ใส่กิจกรรม 13–16 ก.พ. 2570 จาก data/expo_data.json และซ่อนรายการอื่นที่แสดงอยู่ (ไม่ลบ กดสวิตช์แสดงกลับได้)
 */

/** กิจกรรมรายวันของงาน @return list<array<string, mixed>> */
function schedule_import_items(): array
{
    $json = json_decode((string) file_get_contents(__DIR__ . '/../data/expo_data.json'), true);
    return array_values(array_filter($json['schedule'] ?? [], static fn (array $e): bool => (int) ($e['day'] ?? 0) > 0));
}

/** รายการเดียวกัน = วัน ชื่อ และรายละเอียดตรงกัน (รายการที่รวมทั้งวันไว้ในรายละเอียดจึงไม่นับ) */
function schedule_import_key(int $day, string $title, string $desc): string
{
    return $day . '|' . trim($title) . '|' . trim(str_replace("\r", '', $desc));
}

/** @return array{add: list<array<string, mixed>>, show: list<int>, hide: list<int>} สิ่งที่ปุ่มจะทำ */
function schedule_import_plan(): array
{
    $have = [];
    $rows = db_all("SELECT id, day, title, description, published FROM events WHERE type = 'schedule' ORDER BY published DESC, id ASC");
    foreach ($rows as $r) {
        $have[schedule_import_key((int) $r['day'], (string) $r['title'], (string) $r['description'])] ??= $r;
    }
    $plan = ['add' => [], 'show' => [], 'hide' => []];
    $keep = [];
    foreach (schedule_import_items() as $e) {
        $r = $have[schedule_import_key((int) $e['day'], (string) $e['title'], (string) ($e['desc'] ?? ''))] ?? null;
        if ($r === null) {
            $plan['add'][] = $e;
            continue;
        }
        $keep[] = (int) $r['id'];
        if ((int) $r['published'] === 0) {
            $plan['show'][] = (int) $r['id'];
        }
    }
    foreach ($rows as $r) {
        if ((int) $r['published'] === 1 && !in_array((int) $r['id'], $keep, true)) {
            $plan['hide'][] = (int) $r['id'];
        }
    }
    return $plan;
}

/** ยังขาดเกินครึ่งจึงให้กดได้ · ใส่แล้วไปแก้ชื่อบางรายการทีหลัง ปุ่มจะไม่กลับมาใส่ซ้ำ */
function schedule_import_needed(array $plan): bool
{
    return (count($plan['add']) + count($plan['show'])) * 2 > count(schedule_import_items());
}

/** กล่องเหนือตาราง · แสดงเมื่อยังไม่ได้ใส่กำหนดการของงาน */
function schedule_import_box(): string
{
    $plan = schedule_import_plan();
    $n = count($plan['add']) + count($plan['show']);
    if (!schedule_import_needed($plan)) {
        return '';
    }
    return '<form method="post" class="sched-import" action="' . e(a_url(['a' => 'schedule_import'])) . '">' . csrf_field()
        . '<div><b>กำหนดการวันที่ 13–16 ก.พ. 2570 ยังใส่ไม่ครบ</b><p>กดปุ่มเพื่อแสดงกิจกรรมของงานเพิ่ม ' . $n . ' รายการ'
        . ($plan['hide'] !== [] ? ' และซ่อนรายการอื่นที่แสดงอยู่ ' . count($plan['hide']) . ' รายการ (ไม่ลบ กดแสดงกลับได้)' : '') . '</p></div>'
        . '<button class="btn gold" type="submit" data-busy="กำลังใส่ข้อมูล…">' . ui_icon('calendar', 17) . 'ใส่กำหนดการของงาน</button></form>';
}

/** POST a=schedule_import (ตรวจ CSRF แล้วใน index.php) */
function schedule_import_run(): never
{
    $back = ['a' => 'list', 'e' => 'events', 'tp' => 'schedule'];
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $plan = schedule_import_plan();
        if (!schedule_import_needed($plan)) {   // กดซ้ำหรือมีคนใส่ไปแล้ว
            $pdo->rollBack();
            flash_set('ok', 'ใส่กำหนดการของงานไว้แล้ว');
            a_redirect($back);
        }
        $next = (int) db_value('SELECT COALESCE(MAX(sort_order), -1) + 1 FROM events');
        foreach ($plan['add'] as $i => $e) {
            // เวลาที่ยังไม่กำหนดเว้นว่างไว้ ให้ตรงกับช่องเวลาในฟอร์ม
            $time = preg_match('/^\d/', (string) $e['time']) ? (string) $e['time'] : '';
            db_query(
                "INSERT INTO events (type, day, time_text, title, category, venue, host, description, sort_order, published) VALUES ('schedule', ?, ?, ?, ?, ?, ?, ?, ?, 1)",
                [(int) $e['day'], $time, (string) $e['title'], (string) ($e['cat'] ?? ''), (string) ($e['venue'] ?? ''), (string) ($e['host'] ?? ''), (string) ($e['desc'] ?? ''), $next + $i]
            );
        }
        foreach (['show' => 1, 'hide' => 0] as $what => $on) {
            foreach ($plan[$what] as $id) {
                db_query("UPDATE events SET published = ? WHERE id = ? AND type = 'schedule'", [$on, $id]);
            }
        }
        $pdo->commit();
        $added = count($plan['add']) + count($plan['show']);
        audit_log('update', 'events', null, 'ใส่กำหนดการ 13–16 ก.พ. 2570', null, "แสดงเพิ่ม $added รายการ · ซ่อน " . count($plan['hide']) . ' รายการ');
        flash_set('ok', "ใส่กำหนดการแล้ว: แสดงเพิ่ม $added รายการ · ซ่อนรายการเดิม " . count($plan['hide']) . ' รายการ');
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('[expo-admin] schedule import: ' . $e->getMessage());
        flash_set('error', 'ใส่กำหนดการไม่สำเร็จ ข้อมูลเดิมไม่เปลี่ยน กรุณาลองใหม่');
    }
    a_redirect($back);
}

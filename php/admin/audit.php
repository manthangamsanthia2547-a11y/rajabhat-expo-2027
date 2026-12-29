<?php
declare(strict_types=1);

/**
 * บันทึกการใช้งานของแอดมิน (ตาราง admin_log) + ย้อนข้อมูลกลับ
 * before_data = ข้อมูลทั้งแถวก่อนแก้/ลบ (JSON) · ไม่เก็บรหัสผ่านและเนื้อหาข้อความติดต่อ · ไม่มีหน้าลบบันทึก
 */

const AUDIT_ACTIONS = [
    'login' => 'เข้าสู่ระบบ', 'create' => 'เพิ่ม', 'update' => 'แก้ไข', 'delete' => 'ลบ', 'show' => 'แสดง', 'hide' => 'ซ่อน',
    'move' => 'เลื่อนลำดับ', 'upload' => 'อัปโหลด', 'password' => 'เปลี่ยนรหัสผ่าน', 'restore' => 'ย้อนกลับ',
];
const AUDIT_KEEP_DAYS = 365;

function audit_entity_label(string $entity): string
{
    return ADMIN_ENTITIES[$entity]['label']
        ?? ['settings' => 'ตั้งค่าเว็บไซต์', 'files' => 'คลังไฟล์', 'messages' => 'ข้อความติดต่อ', 'users' => 'ผู้ดูแลระบบ', 'members' => 'สมาชิก'][$entity] ?? '';
}

/** ชื่อที่ใช้แสดงของแถวข้อมูล */
function audit_row_label(array $row): string
{
    foreach (['title', 'name', 'label', 'link_url'] as $c) {
        if (trim((string) ($row[$c] ?? '')) !== '') {
            return trim((string) $row[$c]);
        }
    }
    return isset($row['id']) ? '#' . $row['id'] : '';
}

/** บันทึกล้มเหลวไม่ทำให้งานหลักล้ม แต่ลง error log ของเซิร์ฟเวอร์ไว้ */
function audit_log(string $action, string $entity = '', ?int $itemId = null, string $label = '', ?array $before = null, string $detail = ''): void
{
    try {
        $json = $before === null ? null : json_encode((object) $before, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR);
        db_query(
            'INSERT INTO admin_log (admin, ip, action, entity, item_id, label, detail, before_data) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [(string) ($_SESSION['admin_user'] ?? ''), client_ip(), $action, $entity, $itemId, mb_substr($label, 0, 200), mb_substr($detail, 0, 300), $json]
        );
    } catch (Throwable $e) {
        error_log('[expo-admin] audit: ' . $e->getMessage());
    }
}

/** ชื่อช่องที่ค่าเปลี่ยนไปจากเดิม @return string[] */
function audit_changed(array $ent, array $before, array $vals): array
{
    $labels = array_column($ent['fields'], 1, 0);
    $out = [];
    foreach ($vals as $col => $v) {
        if ((string) ($before[$col] ?? '') !== (string) $v) {
            $out[] = (string) ($labels[$col] ?? $col);
        }
    }
    return array_values(array_unique($out));
}

/** ย้อนกลับได้ไหม: มีข้อมูลก่อนหน้าของเนื้อหาหรือหน้าตั้งค่า */
function audit_can_restore(array $log): bool
{
    return !empty($log['has_before']) && ($log['entity'] === 'settings' || isset(ADMIN_ENTITIES[$log['entity']]));
}

/** @return array{0: string, 1: string} [ชนิด flash, ข้อความ] */
function audit_restore(int $logId): array
{
    $log = db_row('SELECT *, before_data IS NOT NULL AS has_before FROM admin_log WHERE id = ?', [$logId]);
    $before = $log !== null ? json_decode((string) $log['before_data'], true) : null;
    if ($log === null || !audit_can_restore($log) || !is_array($before)) {
        return ['error', 'รายการนี้ย้อนกลับไม่ได้'];
    }

    if ($log['entity'] === 'settings') {
        $now = settings_stored(true);
        // รูปที่ถูกลบไปแล้วกู้ไม่ได้: คงรูปปัจจุบันไว้
        $lost = array_filter(upload_images_in($before), static fn ($p) => !is_file(UPLOAD_DIR . substr($p, strlen('uploads'))));
        foreach ($before as $k => $v) {
            if (in_array($v, $lost, true)) {
                $before[$k] = $now[$k] ?? '';
            }
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            db_query('DELETE FROM site_settings');   // คีย์ที่ตอนนั้นยังไม่มี กลับไปใช้ค่าเริ่มต้น
            foreach ($before as $k => $v) {
                db_query('INSERT INTO site_settings (k, v) VALUES (?, ?)', [(string) $k, (string) $v]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        settings_stored(true);
        audit_log('restore', 'settings', null, '', $now);
        upload_delete_unused(upload_images_in($now));
        return ['ok', 'ย้อนการตั้งค่ากลับแล้ว' . ($lost !== [] ? ' · รูปเดิมถูกลบไปแล้ว จึงใช้รูปปัจจุบัน' : '')];
    }

    // ชื่อตารางมาจาก entities.php และใช้เฉพาะคอลัมน์ที่มีอยู่จริงในตาราง
    $ent = admin_entity((string) $log['entity']);
    $table = $ent['table'];
    $id = (int) $log['item_id'];
    $cols = array_column(db_all("SHOW COLUMNS FROM `$table`"), 'Field');
    $row = array_diff_key(array_intersect_key($before, array_flip($cols)), ['id' => 1, 'updated_at' => 1]);
    $cur = db_row("SELECT * FROM `$table` WHERE id = ?", [$id]);
    // รูปที่ถูกลบไปแล้วกู้ไม่ได้: ตอนแก้ไขคงรูปปัจจุบันไว้ ตอนกู้คืนรายการที่ลบให้เว้นว่าง
    $lost = array_filter(upload_images_in($row), static fn ($p) => !is_file(UPLOAD_DIR . substr($p, strlen('uploads'))));
    foreach ($row as $c => $v) {
        if (in_array($v, $lost, true)) {
            if ($cur !== null && $log['action'] !== 'delete') {
                unset($row[$c]);
            } else {
                $row[$c] = '';
            }
        }
    }
    $lostNote = $lost !== [] ? ' · รูปเดิมถูกลบไปแล้ว กรุณาเลือกรูปใหม่' : '';

    $pdo = db();
    $pdo->beginTransaction();
    try {
        if ($cur !== null && $log['action'] !== 'delete') {
            unset($row['views']);   // ยอดเข้าชมนับจากคนอ่านจริง ไม่ย้อน
            db_query("UPDATE `$table` SET " . implode(', ', array_map(static fn ($c) => "`$c` = ?", array_keys($row))) . ' WHERE id = ?', [...array_values($row), $id]);
            if ($table === 'news_categories' && $cur['name'] !== $row['name']) {
                db_query('UPDATE news SET category = ? WHERE category = ?', [$row['name'], $cur['name']]);
            }
        } else {
            if ($cur !== null) {
                // เลขเดิมมีรายการอยู่แล้ว: กู้คืนไปแล้ว หรือถูกรายการใหม่ใช้เลขนั้น (ห้ามเขียนทับ)
                if (db_value("SELECT id FROM admin_log WHERE entity = ? AND item_id = ? AND action = 'restore' AND id > ?", [$log['entity'], $id, $logId]) !== null) {
                    $pdo->rollBack();
                    return ['error', 'รายการนี้กู้คืนไปแล้ว'];
                }
                $id = (int) db_value("SELECT MAX(id) + 1 FROM `$table`");
            }
            $row = ['id' => $id] + $row;
            db_query("INSERT INTO `$table` (`" . implode('`, `', array_keys($row)) . '`) VALUES (' . implode(', ', array_fill(0, count($row), '?')) . ')', array_values($row));
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($e instanceof PDOException && $e->getCode() === '23000') {
            return ['error', 'ย้อนกลับไม่ได้ เพราะมีรายการชื่อเดียวกันอยู่แล้ว'];
        }
        throw $e;
    }
    // ใช้เลขเดิมของบันทึกเพื่อกันกู้คืนซ้ำ แม้รายการจะได้เลขใหม่
    audit_log('restore', (string) $log['entity'], (int) $log['item_id'], (string) $log['label'], $log['action'] === 'delete' ? null : $cur);
    if ($cur !== null && $log['action'] !== 'delete') {
        upload_delete_unused(upload_images_in($cur));
    }
    return ['ok', ($log['action'] === 'delete' ? 'กู้คืนรายการแล้ว' : 'ย้อนกลับเป็นข้อมูลก่อนแก้แล้ว') . $lostNote];
}

function audit_page(string $user, int $page): void
{
    $per = 30;
    $all = ($_GET['all'] ?? '') === '1';   // ปกติไม่โชว์การเข้าสู่ระบบ จะได้หาข้อมูลที่แก้เจอง่าย
    $where = $all ? '' : " WHERE action <> 'login'";
    $total = (int) db_value('SELECT COUNT(*) FROM admin_log' . $where);
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, $page), $pages);
    $offset = ($page - 1) * $per;
    $rows = db_all('SELECT id, created_at, admin, ip, action, entity, item_id, label, detail, before_data IS NOT NULL AS has_before FROM admin_log' . $where . ' ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
    admin_layout_start('ประวัติการแก้ไข', $user, 'log');
    echo '<section class="panel">' . ui_band('refresh', 'ประวัติการแก้ไข', 'ใครทำอะไร เมื่อไร · ย้อนข้อมูลที่แก้หรือลบกลับมาได้ · เก็บไว้ 1 ปี',
        '<a class="btn soft" href="' . e(a_url(array_filter(['a' => 'log', 'all' => $all ? null : '1']))) . '">' . ($all ? 'ดูเฉพาะการแก้ไข' : 'ดูการเข้าสู่ระบบด้วย') . '</a>')
        . '<div class="scroll"><table class="grid-table"><thead><tr><th class="c">เวลา</th><th>ผู้ดูแล</th><th>การทำงาน</th><th>รายการ</th><th class="c">จัดการ</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr><td class="c nowrap">' . e(thai_datetime_short((string) $r['created_at'])) . '</td><td>' . e($r['admin']) . '<br><small>' . e($r['ip']) . '</small></td>'
            . '<td class="nowrap">' . e(trim((AUDIT_ACTIONS[$r['action']] ?? $r['action']) . ' ' . audit_entity_label($r['entity']))) . '</td>'
            . '<td>' . e(mb_strimwidth($r['label'], 0, 80, '…', 'UTF-8')) . ($r['detail'] !== '' ? '<br><small>' . e($r['detail']) . '</small>' : '') . '</td><td class="c act">'
            . (audit_can_restore($r)
                ? '<form method="post" action="' . e(a_url(['a' => 'log_restore', 'id' => $r['id']])) . '">' . csrf_field() . '<button type="submit" class="mini gold">' . ui_icon('undo', 15) . ($r['action'] === 'delete' ? 'กู้คืน' : 'ใช้ข้อมูลเดิม') . '</button></form>'
                : '—')
            . '</td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="5" class="empty">ยังไม่มีประวัติ</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . ($total ? $offset + 1 : 0) . ' - ' . ($offset + count($rows)) . ' จากทั้งหมด ' . number_format($total) . ' รายการ</span>'
        . ui_pagination($page, $pages, array_filter(['a' => 'log', 'all' => $all ? '1' : null])) . '</div></section>';
    admin_layout_end();
}

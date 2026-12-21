<?php
declare(strict_types=1);

require __DIR__ . '/app.php';

admin_boot();

if (db() === null) {
    http_response_code(503);
    admin_layout_start('ฐานข้อมูลไม่พร้อม', null);
    echo '<div class="card"><h1>เชื่อมต่อฐานข้อมูลไม่ได้</h1><p>ตรวจไฟล์ <code>config/db.local.php</code> และสถานะ MySQL แล้วลองใหม่</p></div>';
    admin_layout_end();
    exit;
}

$action = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

// ---------- เข้าสู่ระบบ / ออกจากระบบ ----------
if ($action === 'login') {
    if (admin_user() !== null) {
        a_redirect();
    }
    $error = null;
    if ($isPost) {
        if (!csrf_valid()) {
            $error = 'แบบฟอร์มหมดอายุ กรุณาลองใหม่';
        } else {
            $error = login_attempt(clean_text($_POST['username'] ?? '', 60), is_string($_POST['password'] ?? null) ? $_POST['password'] : '');
            if ($error === null) {
                a_redirect();
            }
        }
    }
    admin_layout_start('เข้าสู่ระบบ', null);
    echo '<form method="post" action="' . e(a_url(['a' => 'login'])) . '" class="card narrow"><h1>เข้าสู่ระบบแอดมิน</h1>';
    if ($error !== null) {
        echo '<div class="flash error" role="alert">' . e($error) . '</div>';
    }
    echo csrf_field()
        . '<label>ชื่อผู้ใช้<input name="username" autocomplete="username" required maxlength="60" autofocus></label>'
        . '<label>รหัสผ่าน<input name="password" type="password" autocomplete="current-password" required></label>'
        . '<button type="submit" class="btn">เข้าสู่ระบบ</button></form>';
    admin_layout_end();
    exit;
}

if ($action === 'logout' && $isPost) {
    if (csrf_valid()) {
        $_SESSION = [];
        session_destroy();
    }
    a_redirect(['a' => 'login']);
}

$user = admin_user();
if ($user === null) {
    a_redirect(['a' => 'login']);
}

// ---------- คำสั่งที่เปลี่ยนข้อมูล (POST + CSRF เท่านั้น) ----------
if ($isPost) {
    if (!csrf_valid()) {
        http_response_code(400);
        flash_set('error', 'แบบฟอร์มหมดอายุ กรุณาลองใหม่');
        a_redirect();
    }

    if ($action === 'save') {
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $ent = admin_entity($key);
        if ($ent === null) {
            a_redirect();
        }
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $vals = [];
        $errors = [];
        foreach ($ent['fields'] as $f) {
            [$v, $err] = field_from_post($f, $_POST);
            if ($err !== null) {
                $errors[] = $err;
            }
            $vals[$f[0]] = $v;
        }
        if ($errors !== []) {
            $_SESSION['form_old'] = $_POST;
            flash_set('error', implode(' / ', $errors));
            a_redirect(array_filter(['a' => 'edit', 'e' => $key, 'id' => $id ?: null]));
        }
        // ค่าว่างของตัวเลข: sort_order ให้ระบบจัด, ฟิลด์อื่นเป็น 0
        foreach ($ent['fields'] as $f) {
            if ($f[2] === 'number' && $vals[$f[0]] === null) {
                $vals[$f[0]] = ($f[0] === 'sort_order') ? ($id ? (int) db_value('SELECT sort_order FROM ' . $ent['table'] . ' WHERE id = ?', [$id]) : next_sort_order($ent)) : 0;
            }
        }
        try {
            if ($id > 0) {
                $set = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($vals)));
                $where = 'id = ?' . (isset($ent['type']) ? ' AND type = ?' : '');
                $params = array_merge(array_values($vals), [$id], isset($ent['type']) ? [$ent['type']] : []);
                db_query("UPDATE {$ent['table']} SET $set WHERE $where", $params);
                flash_set('ok', 'บันทึกการแก้ไขแล้ว');
            } else {
                if (!empty($ent['manual_id'])) {
                    $vals = ['id' => (int) db_value('SELECT COALESCE(MAX(id), 0) + 1 FROM ' . $ent['table'])] + $vals;
                }
                if (isset($ent['type'])) {
                    $vals = ['type' => $ent['type']] + $vals;
                }
                $cols = implode(', ', array_keys($vals));
                $ph = implode(', ', array_fill(0, count($vals), '?'));
                db_query("INSERT INTO {$ent['table']} ($cols) VALUES ($ph)", array_values($vals));
                flash_set('ok', 'เพิ่มรายการใหม่แล้ว');
            }
            unset($_SESSION['form_old']);
        } catch (Throwable $e) {
            error_log('[expo-admin] save: ' . $e->getMessage());
            $_SESSION['form_old'] = $_POST;
            flash_set('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
            a_redirect(array_filter(['a' => 'edit', 'e' => $key, 'id' => $id ?: null]));
        }
        a_redirect(['a' => 'list', 'e' => $key]);
    }

    if ($action === 'delete_do') {
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $id = (int) ($_GET['id'] ?? 0);
        if ($key === 'messages') {
            db_query('DELETE FROM contact_messages WHERE id = ?', [$id]);
            flash_set('ok', 'ลบข้อความแล้ว');
            a_redirect(['a' => 'messages']);
        }
        $ent = admin_entity($key);
        if ($ent !== null && $id > 0) {
            db_query(
                "DELETE FROM {$ent['table']} WHERE id = ?" . (isset($ent['type']) ? ' AND type = ?' : ''),
                array_merge([$id], isset($ent['type']) ? [$ent['type']] : [])
            );
            flash_set('ok', 'ลบรายการแล้ว');
            a_redirect(['a' => 'list', 'e' => $key]);
        }
        a_redirect();
    }

    a_redirect();
}

// ---------- หน้าแสดงผล (GET) ----------

if ($action === 'list') {
    $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
    $ent = admin_entity($key) ?? a_redirect();
    $q = clean_text($_GET['q'] ?? '', 100);
    $where = [];
    $params = [];
    if (isset($ent['type'])) {
        $where[] = 'type = ?';
        $params[] = $ent['type'];
    }
    if ($q !== '') {
        $titleCol = isset($ent['list']['title']) ? 'title' : 'name';
        $where[] = "$titleCol LIKE ?";
        $params[] = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
    }
    $cols = implode(', ', array_keys($ent['list']));
    $rows = db_all(
        "SELECT $cols FROM {$ent['table']}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY {$ent['order_by']} LIMIT 500",
        $params
    );
    admin_layout_start($ent['label'], $user);
    echo '<div class="head"><h1>' . e($ent['label']) . ' <small>(' . count($rows) . ')</small></h1>'
        . '<a class="btn" href="' . e(a_url(['a' => 'edit', 'e' => $key])) . '">+ เพิ่มรายการ</a></div>'
        . '<form method="get" class="search"><input type="hidden" name="a" value="list"><input type="hidden" name="e" value="' . e($key) . '">'
        . '<input name="q" value="' . e($q) . '" placeholder="ค้นหาชื่อ/หัวข้อ" maxlength="100"><button class="btn alt" type="submit">ค้นหา</button></form>'
        . '<div class="scroll"><table><thead><tr>';
    foreach ($ent['list'] as $label) {
        echo '<th>' . e($label) . '</th>';
    }
    echo '<th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach (array_keys($ent['list']) as $c) {
            echo '<td>' . e(mb_strimwidth((string) $r[$c], 0, 90, '…', 'UTF-8')) . '</td>';
        }
        echo '<td class="act"><a href="' . e(a_url(['a' => 'edit', 'e' => $key, 'id' => $r['id']])) . '">แก้ไข</a> · '
            . '<a class="danger" href="' . e(a_url(['a' => 'confirm', 'e' => $key, 'id' => $r['id']])) . '">ลบ</a></td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="' . (count($ent['list']) + 1) . '">ไม่พบรายการ</td></tr>';
    }
    echo '</tbody></table></div>';
    admin_layout_end();
    exit;
}

if ($action === 'edit') {
    $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
    $ent = admin_entity($key) ?? a_redirect();
    $id = (int) ($_GET['id'] ?? 0);
    $row = [];
    if ($id > 0) {
        $row = db_row(
            "SELECT * FROM {$ent['table']} WHERE id = ?" . (isset($ent['type']) ? ' AND type = ?' : ''),
            array_merge([$id], isset($ent['type']) ? [$ent['type']] : [])
        ) ?? a_redirect(['a' => 'list', 'e' => $key]);
    }
    $old = $_SESSION['form_old'] ?? null;
    unset($_SESSION['form_old']);
    admin_layout_start(($id ? 'แก้ไข' : 'เพิ่ม') . $ent['label'], $user);
    echo '<h1>' . ($id ? 'แก้ไข' : 'เพิ่ม') . e($ent['label']) . '</h1>'
        . '<form method="post" class="card" action="' . e(a_url(array_filter(['a' => 'save', 'e' => $key, 'id' => $id ?: null]))) . '">'
        . csrf_field();
    foreach ($ent['fields'] as $f) {
        [$col, $label, $type, $max, $required] = $f;
        $val = is_array($old) ? (string) ($old[$col] ?? '') : field_to_form($f, $row[$col] ?? ($type === 'number' ? '' : ''));
        if ($type === 'number' && !is_array($old) && $id === 0 && $col !== 'sort_order') {
            $val = $col === 'views' || $col === 'day' ? '0' : $val;
        }
        echo '<label>' . e($label) . ($required ? ' <b class="req">*</b>' : '');
        if ($type === 'textarea' || $type === 'links' || $type === 'lines') {
            $rows = $type === 'textarea' ? ($max > 2000 ? 12 : 4) : 4;
            echo '<textarea name="' . e($col) . '" rows="' . $rows . '" maxlength="' . (int) $max . '"' . ($required ? ' required' : '') . '>' . e($val) . '</textarea>';
        } elseif ($type === 'number') {
            echo '<input name="' . e($col) . '" value="' . e($val) . '" inputmode="numeric" pattern="-?[0-9]*">';
        } else {
            echo '<input name="' . e($col) . '" value="' . e($val) . '" maxlength="' . (int) $max . '"' . ($required ? ' required' : '') . '>';
        }
        echo '</label>';
    }
    echo '<div class="row"><button class="btn" type="submit">บันทึก</button> '
        . '<a class="btn alt" href="' . e(a_url(['a' => 'list', 'e' => $key])) . '">ยกเลิก</a></div></form>';
    admin_layout_end();
    exit;
}

if ($action === 'confirm') {
    $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
    $id = (int) ($_GET['id'] ?? 0);
    $isMsg = ($key === 'messages');
    $ent = $isMsg ? null : admin_entity($key);
    if (!$isMsg && $ent === null) {
        a_redirect();
    }
    $label = $isMsg ? 'ข้อความ #' . $id : $ent['label'] . ' #' . $id;
    $back = $isMsg ? ['a' => 'messages'] : ['a' => 'list', 'e' => $key];
    admin_layout_start('ยืนยันการลบ', $user);
    echo '<form method="post" class="card narrow" action="' . e(a_url(['a' => 'delete_do', 'e' => $key, 'id' => $id])) . '">'
        . csrf_field() . '<h1>ลบ ' . e($label) . '?</h1><p>การลบไม่สามารถย้อนกลับได้</p>'
        . '<div class="row"><button class="btn danger-btn" type="submit">ยืนยันลบ</button> '
        . '<a class="btn alt" href="' . e(a_url($back)) . '">ยกเลิก</a></div></form>';
    admin_layout_end();
    exit;
}

if ($action === 'messages') {
    $rows = db_all('SELECT id, name, email, subject, is_read, created_at FROM contact_messages ORDER BY id DESC LIMIT 300');
    admin_layout_start('ข้อความติดต่อ', $user);
    echo '<h1>ข้อความติดต่อ <small>(' . count($rows) . ')</small></h1><div class="scroll"><table><thead><tr><th>วันที่</th><th>ชื่อ</th><th>อีเมล</th><th>หัวข้อ</th><th></th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr class="' . ($r['is_read'] ? '' : 'unread') . '"><td>' . e((string) $r['created_at']) . '</td><td>' . e($r['name']) . '</td><td>' . e($r['email'])
            . '</td><td>' . e(mb_strimwidth($r['subject'] ?: '(ไม่มีหัวข้อ)', 0, 60, '…', 'UTF-8')) . '</td><td class="act"><a href="'
            . e(a_url(['a' => 'message', 'id' => $r['id']])) . '">เปิดอ่าน</a></td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="5">ยังไม่มีข้อความ</td></tr>';
    }
    echo '</tbody></table></div>';
    admin_layout_end();
    exit;
}

if ($action === 'message') {
    $id = (int) ($_GET['id'] ?? 0);
    $m = db_row('SELECT * FROM contact_messages WHERE id = ?', [$id]) ?? a_redirect(['a' => 'messages']);
    if (!$m['is_read']) {
        db_query('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
    }
    admin_layout_start('ข้อความ #' . $id, $user);
    echo '<div class="card"><h1>' . e($m['subject'] ?: '(ไม่มีหัวข้อ)') . '</h1>'
        . '<p class="meta">จาก ' . e($m['name']) . ' &lt;' . e($m['email']) . '&gt;'
        . ($m['phone'] !== '' ? ' · โทร ' . e($m['phone']) : '') . ' · ' . e((string) $m['created_at']) . '</p>'
        . '<div class="msg">' . nl2br(e($m['message'])) . '</div>'
        . '<div class="row"><a class="btn alt" href="' . e(a_url(['a' => 'messages'])) . '">กลับ</a> '
        . '<a class="btn danger-btn" href="' . e(a_url(['a' => 'confirm', 'e' => 'messages', 'id' => $id])) . '">ลบ</a></div></div>';
    admin_layout_end();
    exit;
}

// ---------- แดชบอร์ด ----------
$today = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views WHERE view_date = CURDATE()');
$week = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views WHERE view_date >= CURDATE() - INTERVAL 6 DAY');
$month = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views WHERE view_date >= CURDATE() - INTERVAL 29 DAY');
$total = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views');
$unread = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$topPages = db_all('SELECT page, SUM(views) AS v FROM page_views WHERE view_date >= CURDATE() - INTERVAL 29 DAY GROUP BY page ORDER BY v DESC LIMIT 8');
$daily = db_all('SELECT view_date, SUM(views) AS v FROM page_views WHERE view_date >= CURDATE() - INTERVAL 13 DAY GROUP BY view_date ORDER BY view_date ASC');
$maxDaily = max(1, ...array_map(fn ($r) => (int) $r['v'], $daily ?: [['v' => 1]]));
$maxTop = max(1, ...array_map(fn ($r) => (int) $r['v'], $topPages ?: [['v' => 1]]));

admin_layout_start('แดชบอร์ด', $user);
echo '<h1>แดชบอร์ด</h1><div class="grid">'
    . '<div class="stat"><b>' . number_format($today) . '</b><span>เข้าชมวันนี้</span></div>'
    . '<div class="stat"><b>' . number_format($week) . '</b><span>7 วันล่าสุด</span></div>'
    . '<div class="stat"><b>' . number_format($month) . '</b><span>30 วันล่าสุด</span></div>'
    . '<div class="stat"><b>' . number_format($total) . '</b><span>ทั้งหมด</span></div>'
    . '<a class="stat link" href="' . e(a_url(['a' => 'messages'])) . '"><b>' . number_format($unread) . '</b><span>ข้อความที่ยังไม่อ่าน</span></a></div>';

echo '<div class="cols"><section class="card"><h2>หน้ายอดนิยม (30 วัน)</h2>';
foreach ($topPages as $r) {
    echo '<div class="bar-row"><span>' . e($r['page']) . '</span><meter min="0" max="' . $maxTop . '" value="' . (int) $r['v'] . '"></meter><b>' . number_format((int) $r['v']) . '</b></div>';
}
if (!$topPages) {
    echo '<p>ยังไม่มีข้อมูลการเข้าชม</p>';
}
echo '</section><section class="card"><h2>ผู้เข้าชมรายวัน (14 วัน)</h2>';
foreach ($daily as $r) {
    echo '<div class="bar-row"><span>' . e((string) $r['view_date']) . '</span><meter min="0" max="' . $maxDaily . '" value="' . (int) $r['v'] . '"></meter><b>' . number_format((int) $r['v']) . '</b></div>';
}
if (!$daily) {
    echo '<p>ยังไม่มีข้อมูลการเข้าชม</p>';
}
echo '</section></div><section class="card"><h2>จำนวนเนื้อหา</h2><ul class="counts">';
$counts = [
    'news' => (int) db_value('SELECT COUNT(*) FROM news'),
    'speakers' => (int) db_value('SELECT COUNT(*) FROM speakers'),
    'documents' => (int) db_value('SELECT COUNT(*) FROM documents'),
];
foreach (['schedule', 'exhibition', 'conference'] as $t) {
    $counts[$t] = (int) db_value('SELECT COUNT(*) FROM events WHERE type = ?', [$t]);
}
foreach ($counts as $k => $n) {
    echo '<li><a href="' . e(a_url(['a' => 'list', 'e' => $k])) . '">' . e(ADMIN_ENTITIES[$k]['label']) . '</a> <b>' . $n . '</b></li>';
}
echo '</ul></section>';
admin_layout_end();

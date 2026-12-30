<?php
declare(strict_types=1);

require __DIR__ . '/app.php';

admin_boot();

const ADMIN_PER_PAGE = 15;

if (db() === null) {
    http_response_code(503);
    admin_layout_start('ฐานข้อมูลไม่พร้อม', null);
    echo '<div class="card narrow"><h1>เชื่อมต่อฐานข้อมูลไม่ได้</h1><p>ตรวจไฟล์ <code>config/db.local.php</code> และสถานะ MySQL แล้วลองใหม่</p></div></main></body></html>';
    exit;
}

db_content_ready();   // เพิ่มคอลัมน์ใหม่ (สถานะ/3 ภาษา) อัตโนมัติถ้า DB ยังเป็นเวอร์ชันเก่า

$action = is_string($_GET['a'] ?? null) ? $_GET['a'] : '';
$isPost = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

function plain_end(): void
{
    echo '</main></body></html>';
}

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
    echo '<form method="post" action="' . e(a_url(['a' => 'login'])) . '" class="card login">'
        . '<div class="login-art" aria-hidden="true"></div><div class="login-body"><div class="login-head"><img src="../assets/media/brand/logo_rajabhat_expo_2027.png" alt="Rajabhat Expo 2027" width="586" height="240"><div><h1>เข้าสู่ระบบหลังบ้าน</h1><p>สำหรับผู้ดูแลเว็บไซต์</p></div><img class="login-cat" src="../assets/media/brand/mascot.webp" alt="" width="480" height="640"></div>';
    if ($error !== null) {
        echo '<div class="flash error" role="alert">' . e($error) . '</div>';
    }
    echo csrf_field()
        . '<label for="username">ชื่อผู้ใช้</label><input id="username" name="username" autocomplete="username" required maxlength="60" autofocus>'
        . '<label for="password">รหัสผ่าน</label><input id="password" name="password" type="password" autocomplete="current-password" required>'
        . '<button type="submit" class="btn gold wide">เข้าสู่ระบบ</button></div></form>';
    plain_end();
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
        // ไฟล์รวมเกิน post_max_size: PHP ทิ้งข้อมูลฟอร์มทั้งหมด (รวม CSRF token) จึงต้องบอกสาเหตุให้ตรง
        $tooBig = $_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > ini_bytes('post_max_size');
        flash_set('error', $tooBig ? 'ไฟล์ใหญ่เกินที่เซิร์ฟเวอร์รับได้ (' . upload_limit_text() . ') จึงยังไม่ได้บันทึก' : 'แบบฟอร์มหมดอายุ กรุณาลองใหม่');
        a_redirect();
    }

    if ($action === 'save') {
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $ent = admin_entity($key);
        if ($ent === null) {
            a_redirect();
        }
        $id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
        $cur = $id > 0
            ? (db_row(
                "SELECT * FROM {$ent['table']} WHERE id = ?" . (isset($ent['type']) ? ' AND type = ?' : ''),
                array_merge([$id], isset($ent['type']) ? [$ent['type']] : [])
            ) ?? a_redirect(['a' => 'list', 'e' => $key]))
            : [];
        $formType = null;   // ประเภทของรายการที่ฟอร์มต่างกันตามประเภท (เปลี่ยนประเภทภายหลังไม่ได้)
        if (isset($ent['forms'])) {
            $formType = $id > 0 ? (string) $cur[$ent['type_field']] : (is_string($_POST[$ent['type_field']] ?? null) ? $_POST[$ent['type_field']] : '');
            if (!isset($ent['forms'][$formType]) || ($id === 0 && admin_type_fixed($ent, $formType))) {
                a_redirect(['a' => 'list', 'e' => $key]);
            }
            $ent = admin_entity_form($key, $formType, (string) ($cur['code'] ?? ''));
        }
        $vals = [];
        $errors = [];
        foreach ($ent['fields'] as $f) {
            [$v, $err] = field_from_post($f, $_POST, $cur);
            if ($err !== null) {
                $errors[$f[0]] = $err;
            }
            $vals[$f[0]] = $v;
        }
        // เมนู: ช่องลิงก์ใช้เฉพาะเมื่อเลือก "ลิงก์อื่น"
        if ($ent['table'] === 'menu_items') {
            if ($vals['page'] !== 'url') {
                $vals['url'] = '';
                unset($errors['url']);
            } elseif ((string) $vals['url'] === '' && !isset($errors['url'])) {
                $errors['url'] = 'กรุณาวางลิงก์';
            }
        }
        // กิจกรรม: มีรูปแล้วไม่ต้องกรอกชื่อ และไม่เลือกวันก็ได้ (= ตลอดงาน)
        if (!empty($ent['image_only']) && (string) ($vals['title'] ?? '') === '') {
            if ((string) ($vals['image'] ?? '') === '') {
                $errors += ['title' => 'กรุณากรอกชื่อกิจกรรม หรือใส่รูปอย่างเดียวก็ได้'];
            } elseif (($_POST['day'] ?? '') === '') {
                $vals['day'] = 0;
                unset($errors['day']);
            }
        }
        if ($formType !== null) {
            $vals[$ent['type_field']] = $formType;
        }
        if ($errors !== []) {
            upload_delete_unused(upload_request_files());   // บันทึกไม่ผ่าน: ไม่ทิ้งไฟล์ที่เพิ่งอัปค้างไว้
            $_SESSION['form_old'] = $_POST;
            $_SESSION['form_errors'] = $errors;   // แสดงใต้ช่องที่ผิด
            flash_set('error', 'บันทึกไม่สำเร็จ ' . count($errors) . ' ช่อง: ' . implode(' / ', $errors));
            a_redirect(array_filter(['a' => 'edit', 'e' => $key, 'id' => $id ?: null, 'tp' => $id ? null : $formType]));
        }
        // ค่าว่างของตัวเลข: sort_order ให้ระบบจัด, ฟิลด์อื่นเป็น 0
        foreach ($ent['fields'] as $f) {
            if ($f[2] === 'number' && $vals[$f[0]] === null) {
                $vals[$f[0]] = ($f[0] === 'sort_order')
                    ? ($id ? (int) db_value('SELECT sort_order FROM ' . $ent['table'] . ' WHERE id = ?', [$id]) : next_sort_order($ent))
                    : 0;
            }
        }
        // กิจกรรม: หมวดหมู่ตั้งตามประเภทอัตโนมัติ (ไม่มีช่องในฟอร์ม) — รายการเดิมที่ไม่เปลี่ยนประเภทคงหมวดเดิมไว้
        // เปลี่ยนประเภท → หมวดตามประเภทใหม่ และย้ายไปท้ายลำดับของประเภทใหม่
        $tf = $ent['type_field'] ?? null;
        if ($tf !== null) {
            $typeChanged = $id > 0 && (string) ($cur[$tf] ?? '') !== (string) $vals[$tf];
            if (isset($ent['type_default_cat']) && ($id === 0 || $typeChanged)) {
                $vals['category'] = $ent['type_default_cat'][$vals[$tf]] ?? '';
            }
            if ($typeChanged) {
                $vals['sort_order'] = next_sort_order($ent, $vals);
            }
        }
        // เอกสาร: เพิ่มหรือเปลี่ยนไฟล์ → ใส่ชนิด/ขนาดไฟล์ให้อัตโนมัติ (ไม่มีช่องในฟอร์ม) · ไม่เปลี่ยนไฟล์คงข้อความเดิม
        if ($ent['table'] === 'documents' && (string) $vals['url'] !== (string) ($cur['url'] ?? '')) {
            $vals['meta'] = document_file_meta((string) $vals['url']);
        }
        try {
            $oldCat = ($id > 0 && $ent['table'] === 'news_categories') ? (string) db_value('SELECT name FROM news_categories WHERE id = ?', [$id]) : null;
            if ($id > 0) {
                $set = implode(', ', array_map(fn ($c) => "$c = ?", array_keys($vals)));
                $where = 'id = ?' . (isset($ent['type']) ? ' AND type = ?' : '');
                $params = array_merge(array_values($vals), [$id], isset($ent['type']) ? [$ent['type']] : []);
                db_query("UPDATE {$ent['table']} SET $set WHERE $where", $params);
                if ($oldCat !== null && $oldCat !== '' && $oldCat !== $vals['name']) {
                    db_query('UPDATE news SET category = ? WHERE category = ?', [$vals['name'], $oldCat]);
                }
                $changed = audit_changed($ent, $cur, $vals);
                if ($changed !== []) {
                    audit_log('update', $key, $id, audit_row_label($cur), $cur, implode(', ', $changed));
                }
                upload_delete_unused(upload_images_in($cur));   // รูปเดิมที่ถูกเปลี่ยนหรือลบออก
                flash_set('ok', 'บันทึกการแก้ไขแล้ว');
            } else {
                $vals['sort_order'] = next_sort_order($ent, $vals);
                // คอลัมน์ NOT NULL ที่ไม่มีช่องในฟอร์มแล้ว (เช่น banners.title)
                $vals += $ent['insert_defaults'] ?? [];
                if ($ent['table'] === 'news') {
                    $mm = [1 => 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
                    $vals['date_label'] = (int) date('j') . ' ' . $mm[(int) date('n')] . ' ' . ((int) date('Y') + 543) . ' ' . date('H:i') . ' น.';
                }
                if (!empty($ent['manual_id'])) {
                    $vals = ['id' => (int) db_value('SELECT COALESCE(MAX(id), 0) + 1 FROM ' . $ent['table'])] + $vals;
                }
                if (isset($ent['type'])) {
                    $vals = ['type' => $ent['type']] + $vals;
                }
                $cols = implode(', ', array_keys($vals));
                $ph = implode(', ', array_fill(0, count($vals), '?'));
                db_query("INSERT INTO {$ent['table']} ($cols) VALUES ($ph)", array_values($vals));
                audit_log('create', $key, (int) ($vals['id'] ?? db()->lastInsertId()), audit_row_label($vals));
                flash_set('ok', 'เพิ่มรายการใหม่แล้ว');
            }
            unset($_SESSION['form_old']);
        } catch (Throwable $e) {
            error_log('[expo-admin] save: ' . $e->getMessage());
            upload_delete_unused(upload_request_files());
            $_SESSION['form_old'] = $_POST;
            $dup = $e instanceof PDOException && (string) $e->getCode() === '23000';
            if ($dup && isset($vals['name'])) {
                $_SESSION['form_errors'] = ['name' => 'ชื่อนี้มีอยู่แล้ว กรุณาใช้ชื่ออื่น'];
            }
            flash_set('error', $dup ? 'ชื่อนี้มีอยู่แล้ว กรุณาใช้ชื่ออื่น' : 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
            a_redirect(array_filter(['a' => 'edit', 'e' => $key, 'id' => $id ?: null, 'tp' => $id ? null : $formType]));
        }
        // กลับไปหน้ารายการของประเภทที่เพิ่งบันทึก จะได้เห็นรายการนั้นทันที
        a_redirect(array_filter(['a' => 'list', 'e' => $key, 'tp' => $tf !== null ? (string) $vals[$tf] : null]));
    }

    if ($action === 'toggle') {
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $ent = admin_entity($key);
        if ($ent === null) {
            a_redirect();
        }
        if (!empty($ent['no_published'])) {
            a_redirect(['a' => 'list', 'e' => $key]);
        }
        $id = (int) ($_GET['id'] ?? 0);
        $scopeSql = 'WHERE id = ?' . (isset($ent['type']) ? ' AND type = ?' : '');
        $scopeParams = array_merge([$id], isset($ent['type']) ? [$ent['type']] : []);
        db_query("UPDATE {$ent['table']} SET published = 1 - published $scopeSql", $scopeParams);
        $row = db_row("SELECT * FROM {$ent['table']} $scopeSql", $scopeParams);
        $now = $row['published'] ?? null;
        if ($now !== null) {
            audit_log((int) $now === 1 ? 'show' : 'hide', $key, $id, audit_row_label($row));
            flash_set('ok', (int) $now === 1 ? 'แสดงรายการบนเว็บไซต์แล้ว' : 'ซ่อนรายการจากเว็บไซต์แล้ว');
        }
        a_redirect(admin_list_return($key, $_POST));
    }

    if ($action === 'schedule_import') {
        schedule_import_run();
    }

    if ($action === 'move') {
        // เลื่อนขึ้น/ลง 1 ตำแหน่ง: เรียงเลข sort_order ใหม่ 0..n-1 ตามลำดับที่แสดงอยู่ แล้วสลับกับแถวข้างเคียง
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $ent = admin_entity($key) ?? a_redirect();
        $id = (int) ($_GET['id'] ?? 0);
        $step = ($_POST['dir'] ?? '') === 'up' ? -1 : 1;
        $scope = isset($ent['type']) ? ' WHERE type = ?' : '';
        $scopeParams = isset($ent['type']) ? [$ent['type']] : [];
        if (isset($ent['type_field'])) {
            // จัดลำดับภายในประเภทเดียวกับรายการที่เลื่อน
            $tv = db_value("SELECT {$ent['type_field']} FROM {$ent['table']} WHERE id = ?", [$id]);
            if ($tv === null) {
                a_redirect(admin_list_return($key, $_POST));
            }
            if (admin_type_fixed($ent, (string) $tv)) {
                a_redirect(admin_list_return($key, $_POST));
            }
            [$scope, $scopeParams] = [" WHERE {$ent['type_field']} = ?", [(string) $tv]];
        }
        $pdo = db();
        try {
            $pdo->beginTransaction();
            $list = db_all("SELECT id, sort_order FROM {$ent['table']}$scope ORDER BY {$ent['order_by']} FOR UPDATE", $scopeParams);
            $ids = array_map('intval', array_column($list, 'id'));
            $pos = array_search($id, $ids, true);
            if ($pos !== false && isset($ids[$pos + $step])) {
                [$ids[$pos], $ids[$pos + $step]] = [$ids[$pos + $step], $ids[$pos]];
                $old = array_column($list, 'sort_order', 'id');
                $upd = $pdo->prepare("UPDATE {$ent['table']} SET sort_order = ?, updated_at = updated_at WHERE id = ?");
                foreach ($ids as $i => $rid) {
                    if ((int) $old[$rid] !== $i) {
                        $upd->execute([$i, $rid]);   // updated_at = updated_at: การจัดลำดับไม่นับเป็นการแก้ไขเนื้อหา
                    }
                }
                flash_set('ok', 'เลื่อนลำดับแล้ว');
            }
            $pdo->commit();
            if ($pos !== false && isset($ids[$pos + $step])) {
                audit_log('move', $key, $id, audit_row_label(db_row("SELECT * FROM {$ent['table']} WHERE id = ?", [$id]) ?? []));
            }
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[expo-admin] move: ' . $e->getMessage());
            flash_set('error', 'จัดลำดับไม่สำเร็จ กรุณาลองใหม่');
        }
        a_redirect(admin_list_return($key, $_POST));
    }

    if ($action === 'rte_upload') {
        header('Content-Type: application/json; charset=utf-8');
        [$path, $upErr] = upload_store(upload_normalize($_FILES['image'] ?? null)[0] ?? ['error' => UPLOAD_ERR_NO_FILE], 'image');
        if ($upErr === null) {
            audit_log('upload', 'files', null, (string) $path);
        }
        echo json_encode($upErr === null ? ['ok' => true, 'url' => '../' . $path] : ['ok' => false, 'error' => $upErr], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'file_upload') {
        $ok = 0;
        $errs = [];
        foreach (upload_normalize($_FILES['files'] ?? null) as $file) {
            if ((int) $file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            [$path, $upErr] = upload_store($file, 'doc', true);
            if ($upErr !== null) {
                $errs[] = mb_substr((string) $file['name'], 0, 60) . ': ' . $upErr;
            } else {
                $ok++;
                audit_log('upload', 'files', null, mb_substr((string) $file['name'], 0, 150), null, (string) $path);
            }
        }
        if ($errs !== []) {
            flash_set('error', implode(' / ', $errs));
        } elseif ($ok > 0) {
            flash_set('ok', "อัปโหลดแล้ว $ok ไฟล์");
        } else {
            flash_set('error', 'ยังไม่ได้เลือกไฟล์');
        }
        a_redirect(['a' => 'files']);
    }

    if ($action === 'delete_do') {
        $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
        $id = (int) ($_GET['id'] ?? 0);
        if ($key === 'files') {
            $f = db_row('SELECT path, name FROM files WHERE id = ?', [$id]);
            if ($f !== null) {
                upload_delete($f['path']);
                db_query('DELETE FROM files WHERE id = ?', [$id]);
                audit_log('delete', 'files', $id, (string) $f['name'], null, (string) $f['path']);
                flash_set('ok', 'ลบไฟล์แล้ว (หน้าที่ใช้ไฟล์นี้อยู่จะแสดงรูปไม่ได้)');
            }
            a_redirect(['a' => 'files']);
        }
        if ($key === 'messages') {
            db_query('DELETE FROM contact_messages WHERE id = ?', [$id]);
            audit_log('delete', 'messages', $id, '#' . $id);
            flash_set('ok', 'ลบข้อความแล้ว');
            a_redirect(['a' => 'messages']);
        }
        if ($key === 'members') {
            members_delete($id);
        }
        if ($key === 'users') {
            $target = db_row('SELECT id, username FROM admins WHERE id = ?', [$id]);
            if ($target === null) {
                a_redirect(['a' => 'users']);
            }
            if ((int) $target['id'] === admin_id()) {
                flash_set('error', 'ลบบัญชีที่กำลังใช้งานอยู่ไม่ได้');
            } elseif ((int) db_value('SELECT COUNT(*) FROM admins') <= 1) {
                flash_set('error', 'ต้องเหลือผู้ดูแลระบบอย่างน้อย 1 บัญชี');
            } else {
                db_query('DELETE FROM admins WHERE id = ?', [$id]);
                audit_log('delete', 'users', $id, (string) $target['username']);
                flash_set('ok', 'ลบผู้ดูแลระบบแล้ว');
            }
            a_redirect(['a' => 'users']);
        }
        $ent = admin_entity($key);
        if ($ent !== null && $id > 0) {
            $old = db_row(
                "SELECT * FROM {$ent['table']} WHERE id = ?" . (isset($ent['type']) ? ' AND type = ?' : ''),
                array_merge([$id], isset($ent['type']) ? [$ent['type']] : [])
            ) ?? a_redirect(['a' => 'list', 'e' => $key]);
            $oldType = isset($ent['type_field']) ? (string) $old[$ent['type_field']] : '';
            if (admin_type_fixed($ent, $oldType)) {
                flash_set('error', 'หัวข้อนี้ลบไม่ได้ ถ้าไม่ต้องการแสดงให้เลือก "ไม่แสดง"');
                a_redirect(['a' => 'list', 'e' => $key, 'tp' => $oldType]);
            }
            db_query(
                "DELETE FROM {$ent['table']} WHERE id = ?" . (isset($ent['type']) ? ' AND type = ?' : ''),
                array_merge([$id], isset($ent['type']) ? [$ent['type']] : [])
            );
            audit_log('delete', $key, $id, audit_row_label($old), $old);
            $oldImages = upload_images_in($old);
            upload_delete_unused($oldImages);
            flash_set('ok', 'ลบรายการแล้ว · กู้คืน' . ($oldImages !== [] ? 'ข้อความ (ไม่รวมรูป) ' : '') . 'ได้ที่ ตั้งค่า › ประวัติการแก้ไข');
            a_redirect(array_filter(['a' => 'list', 'e' => $key, 'tp' => $oldType]));
        }
        a_redirect();
    }

    if ($action === 'member_save' || $action === 'member_pw') {
        members_post($action);
    }

    if (in_array($action, ['checkin_criteria_save', 'checkin_activity_save', 'checkin_activity_toggle', 'checkin_activity_delete', 'checkin_activity_move', 'checkin_member_save'], true)) {
        checkins_post($action);
    }

    if ($action === 'user_add') {
        $name = clean_text($_POST['username'] ?? '', 60);
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $pw2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
        if (!preg_match('/^[A-Za-z0-9_.-]{3,60}$/', $name)) {
            flash_set('error', 'ชื่อผู้ใช้ต้องเป็น a-z 0-9 _ . - ความยาว 3-60 ตัว');
        } elseif ($pw !== $pw2 || mb_strlen($pw) < 10) {
            flash_set('error', 'รหัสผ่านต้องตรงกันและยาวอย่างน้อย 10 ตัวอักษร');
        } elseif (db_value('SELECT id FROM admins WHERE username = ?', [$name]) !== null) {
            flash_set('error', 'ชื่อผู้ใช้นี้มีอยู่แล้ว');
        } else {
            db_query('INSERT INTO admins (username, password_hash) VALUES (?, ?)', [$name, password_hash($pw, PASSWORD_DEFAULT)]);
            audit_log('create', 'users', (int) db()->lastInsertId(), $name);
            flash_set('ok', "เพิ่มผู้ดูแลระบบ '$name' แล้ว");
        }
        a_redirect(['a' => 'users']);
    }

    if ($action === 'user_pw') {
        $cur = is_string($_POST['current'] ?? null) ? $_POST['current'] : '';
        $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $pw2 = is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '';
        $row = db_row('SELECT id, username, password_hash FROM admins WHERE id = ?', [admin_id()]);
        if ($row === null || !password_verify($cur, $row['password_hash'])) {
            flash_set('error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        } elseif ($pw !== $pw2 || mb_strlen($pw) < 10) {
            flash_set('error', 'รหัสผ่านใหม่ต้องตรงกันและยาวอย่างน้อย 10 ตัวอักษร');
        } else {
            $row['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
            db_query('UPDATE admins SET password_hash = ? WHERE id = ?', [$row['password_hash'], $row['id']]);
            // hash เปลี่ยน ทำให้ session อื่นของบัญชีนี้หลุดทั้งหมด ผูก session นี้ใหม่ให้ใช้ต่อได้
            admin_session_bind($row);
            admin_device_remember($row);
            audit_log('password', 'users', (int) $row['id'], (string) $row['username']);
            flash_set('ok', 'เปลี่ยนรหัสผ่านแล้ว อุปกรณ์อื่นที่ login บัญชีนี้ไว้จะต้อง login ใหม่');
        }
        a_redirect(['a' => 'users']);
    }

    if ($action === 'settings_save') {
        // รูปในหน้าตั้งค่า: ใช้ไฟล์ที่เพิ่งอัป หรือค่าที่บันทึกไว้เท่านั้น (ไม่เชื่อ path ที่ส่งมาจากฟอร์ม)
        $upErrs = [];
        $imageKeys = array_keys(array_filter(settings_fields(), static fn (array $f): bool => $f[1] === 'image'));
        foreach ($imageKeys as $k) {
            $_POST[$k] = settings_stored()[$k] ?? '';
            [$v, $err] = field_from_post([$k, settings_fields()[$k][0], 'upload_image', 500, false], $_POST);
            if ($err !== null) {
                $upErrs[$k] = $err;
            } else {
                $_POST[$k] = $v;
            }
        }
        [$vals, $errors] = settings_from_post($_POST);
        $errors += $upErrs;
        if ($errors !== []) {
            upload_delete_unused(upload_request_files());   // บันทึกไม่ผ่าน: ไม่ทิ้งไฟล์ที่เพิ่งอัปค้างไว้
            foreach ($imageKeys as $k) {
                $_POST[$k] = settings_stored()[$k] ?? '';
            }
            $_SESSION['form_old'] = $_POST;
            $_SESSION['form_errors'] = $errors;
            flash_set('error', 'บันทึกไม่สำเร็จ: มีข้อมูลไม่ถูกต้อง ' . count($errors) . ' ช่อง กรุณาตรวจช่องที่มีกรอบสีแดง');
            a_redirect(['a' => 'settings']);
        }
        try {
            $oldSettings = settings_stored();
            settings_save($vals);
            $newKeys = array_keys(array_diff_assoc($vals, $oldSettings + settings_defaults()));
            if ($newKeys !== []) {
                audit_log('update', 'settings', null, '', $oldSettings, implode(', ', array_unique(array_map(static fn ($k) => settings_fields()[preg_replace('/_(en|zh)$/', '', $k)][0] ?? (str_starts_with($k, 'venue') || $k === 'map_url' ? 'สถานที่จัดงาน' : 'วันจัดงาน'), $newKeys))));
            }
            upload_delete_unused(upload_images_in($oldSettings));   // รูปเดิมที่ถูกเปลี่ยน
            flash_set('ok', 'บันทึกการตั้งค่าเว็บไซต์แล้ว');
        } catch (Throwable $e) {
            error_log('[expo-admin] settings: ' . $e->getMessage());
            upload_delete_unused(upload_request_files());
            foreach ($imageKeys as $k) {
                $_POST[$k] = settings_stored(true)[$k] ?? '';
            }
            $_SESSION['form_old'] = $_POST;
            flash_set('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
        }
        a_redirect(['a' => 'settings']);
    }

    if ($action === 'texts_save') {
        admin_page_texts_save(is_string($_GET['p'] ?? null) ? $_GET['p'] : '');
    }

    if ($action === 'log_restore') {
        try {
            flash_set(...audit_restore((int) ($_GET['id'] ?? 0)));
        } catch (Throwable $e) {
            error_log('[expo-admin] restore: ' . $e->getMessage());
            flash_set('error', 'ย้อนกลับไม่สำเร็จ กรุณาลองใหม่');
        }
        a_redirect(['a' => 'log']);
    }

    a_redirect();
}

// ---------- หน้าแสดงผล (GET) ----------

// เมนูเดิม (กำหนดการ / นิทรรศการ / ประชุมเสวนา) รวมเป็น "กิจกรรม" แล้ว: ลิงก์เก่าพาไปหน้าใหม่
$eParam = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
if (isset(ADMIN_ENTITY_ALIASES[$eParam])) {
    [$toKey, $toType] = ADMIN_ENTITY_ALIASES[$eParam];
    $id = (int) ($_GET['id'] ?? 0);
    a_redirect($action === 'edit'
        ? array_filter(['a' => 'edit', 'e' => $toKey, 'id' => $id ?: null, 'tp' => $id ? null : $toType])
        : ['a' => 'list', 'e' => $toKey, 'tp' => $toType]);
}

if ($action === 'list') {
    $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
    $ent = admin_entity($key) ?? a_redirect();
    $state = admin_list_state($_GET);
    $q = $state['q'];
    $page = $state['p'];
    $hasPub = empty($ent['no_published']);
    $hasCat = in_array('category', array_column($ent['fields'], 0), true);
    if (!$hasPub) {
        $state['st'] = '';
    }
    if (!$hasCat) {
        $state['cat'] = '';
    }
    $tpOpts = $ent['type_options'] ?? [];
    if (!isset($tpOpts[$state['tp']])) {
        $state['tp'] = isset($ent['forms']) || $key === 'events' ? (string) array_key_first($tpOpts) : '';   // ช่องต่างกันแต่ละส่วน จึงแสดงทีละส่วน
    }
    $fixed = admin_type_fixed($ent, $state['tp']);

    $where = [];
    $params = [];
    if (isset($ent['type'])) {
        $where[] = 'type = ?';
        $params[] = $ent['type'];
    }
    $tpCounts = $tpOpts !== []
        ? array_column(db_all("SELECT {$ent['type_field']} AS t, COUNT(*) AS n FROM {$ent['table']} GROUP BY {$ent['type_field']}"), 'n', 't')
        : [];
    if ($state['tp'] !== '') {
        $where[] = $ent['type_field'] . ' = ?';
        $params[] = $state['tp'];
    }
    // ค่าหมวดหมู่ที่มีอยู่จริงในตารางนี้ (สำหรับตัวกรอง) — ดึงก่อนเพิ่มเงื่อนไขค้นหา
    $catOptions = $hasCat
        ? array_column(db_all("SELECT DISTINCT category FROM {$ent['table']}" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY category", $params), 'category')
        : [];
    if ($state['st'] !== '') {
        $where[] = 'published = ?';
        $params[] = (int) $state['st'];
    }
    if ($state['cat'] !== '') {
        $where[] = 'category = ?';
        $params[] = $state['cat'];
    }
    $filtering = $q !== '' || $state['st'] !== '' || $state['cat'] !== '';
    if ($q !== '') {
        // ค้นหาได้หลายคอลัมน์ (ชื่อคอลัมน์มาจาก entities.php เท่านั้น)
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $searchCols = (array) $ent['search'];
        $where[] = '(' . implode(' OR ', array_map(fn ($c) => "$c LIKE ?", $searchCols)) . ')';
        array_push($params, ...array_fill(0, count($searchCols), $like));
        // เนื้อหาเดิมบางส่วนเป็นเลขไทย: คำค้นที่มีตัวเลขให้หาทั้งสองแบบ
        $likeTh = strtr($like, ['0' => '๐', '1' => '๑', '2' => '๒', '3' => '๓', '4' => '๔', '5' => '๕', '6' => '๖', '7' => '๗', '8' => '๘', '9' => '๙']);
        if ($likeTh !== $like) {
            $where[array_key_last($where)] = '(' . $where[array_key_last($where)] . ' OR ' . implode(' OR ', array_map(fn ($c) => "$c LIKE ?", $searchCols)) . ')';
            array_push($params, ...array_fill(0, count($searchCols), $likeTh));
        }
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $total = (int) db_value("SELECT COUNT(*) FROM {$ent['table']}$whereSql", $params);
    $pages = max(1, (int) ceil($total / ADMIN_PER_PAGE));
    $page = min($page, $pages);
    $offset = ($page - 1) * ADMIN_PER_PAGE;
    $state['p'] = $page;
    $cols = implode(', ', array_merge(['id'], array_column($ent['columns'], 0)));
    $rows = db_all(
        "SELECT $cols FROM {$ent['table']}$whereSql ORDER BY {$ent['order_by']} LIMIT " . ADMIN_PER_PAGE . " OFFSET $offset",
        $params
    );
    // ประเภทผสมกันจัดลำดับไม่ได้ ต้องเลือกประเภทก่อน
    $canMove = !$filtering && !$fixed && $total > 1 && ($tpOpts === [] || $state['tp'] !== '');

    // กิจกรรมแยกเมนูตามประเภท หัวข้อหน้าและปุ่มจึงใช้ชื่อประเภท
    $isEvents = $key === 'events';
    $listLabel = $isEvents ? $tpOpts[$state['tp']] : $ent['label'];
    $aboutBack = '';
    if ($key === 'about') {   // แสดงเฉพาะหัวข้อในกลุ่มเดียวกัน ไม่ต้องเห็นครบทุกหัวข้อ
        [$listLabel, $tpOpts] = admin_about_group_of($state['tp']);
        $ent['sub'] = 'ส่วนหนึ่งของหน้าเกี่ยวกับงาน';
        $aboutBack = '<a class="btn soft" href="' . e(a_url(['a' => 'page', 'p' => 'about'])) . '">‹ เลือกส่วนอื่น</a> ';
    }
    // รายการที่เข้ามาจากหน้าแก้เว็บ มีปุ่มพากลับไปหน้านั้น
    $backTo = ['banners' => 'home', 'highlights' => 'home', 'videos' => 'home', 'stats' => 'statistics', 'statgroups' => 'statistics', 'menu' => 'common', 'channels' => 'common'][$key] ?? '';
    if ($backTo !== '') {
        $aboutBack = '<a class="btn soft" href="' . e(a_url(['a' => 'page', 'p' => $backTo])) . '">‹ กลับ' . e((str_starts_with(PAGE_TEXTS[$backTo]['label'], 'หน้า') ? '' : 'หน้า') . PAGE_TEXTS[$backTo]['label']) . '</a> ';
    }
    // คอลัมน์ที่ไม่มีข้อมูลเลยสักแถว ไม่ต้องโชว์
    foreach (['events' => 'image', 'banners' => 'link_url'] as $k => $c) {
        if ($key === $k && $rows !== [] && array_filter(array_column($rows, $c), static fn ($v): bool => trim((string) $v) !== '') === []) {
            $ent['columns'] = array_values(array_filter($ent['columns'], static fn (array $x): bool => $x[0] !== $c));
        }
    }
    if ($isEvents) {   // ทุกแถวเป็นประเภทเดียวกัน ไม่ต้องมีคอลัมน์ประเภท
        $ent['columns'] = array_values(array_filter($ent['columns'], static fn (array $c): bool => $c[0] !== 'type'));
    }
    admin_layout_start($listLabel, $user, $isEvents ? 'events:' . $state['tp'] : $key);
    echo '<section class="panel">'
        . ui_band($ent['icon'], $listLabel, $isEvents ? 'รายการที่แสดงในหน้า' . $listLabel . 'บนเว็บไซต์' : $ent['sub'], $aboutBack . admin_view_link($key, $state['tp']) . ($fixed ? '' : '<a class="btn gold" href="' . e(a_url(array_filter(['a' => 'edit', 'e' => $key, 'tp' => $state['tp']]))) . '">' . ui_icon('plus', 18) . ('เพิ่ม' . ($isEvents ? $listLabel : $ent['singular'])) . '</a>'));
    if ($tpOpts !== [] && !$isEvents) {
        // ช่องต่างกันแต่ละส่วน (forms): ดูรวมทุกส่วนไม่ได้
        $parts = isset($ent['forms']);
        echo '<nav class="seg' . ($parts ? ' seg-parts' : '') . '" aria-label="' . ($parts ? 'ส่วนของหน้า' : 'ประเภท') . '">';
        foreach (($parts ? [] : ['' => 'ทั้งหมด']) + $tpOpts as $tv => $tl) {
            $tv = (string) $tv;
            $n = $tv === '' ? array_sum(array_map('intval', $tpCounts)) : (int) ($tpCounts[$tv] ?? 0);
            echo '<a href="' . e(a_url(array_filter(['a' => 'list', 'e' => $key, 'tp' => $tv]))) . '"' . ($state['tp'] === $tv ? ' aria-current="page"' : '') . '>'
                . e($tl) . ' <span>' . number_format($n) . '</span></a>';
        }
        echo '</nav>';
    }
    if ($key === 'events' && in_array($state['tp'], ['', 'schedule'], true)) {
        echo schedule_import_box();
    }
    echo '<form method="get" class="search"><input type="hidden" name="a" value="list"><input type="hidden" name="e" value="' . e($key) . '">'
        . ($state['tp'] !== '' ? '<input type="hidden" name="tp" value="' . e($state['tp']) . '">' : '')
        . '<label for="q">ค้นหาข้อมูล :</label><input id="q" name="q" value="' . e($q) . '" placeholder="พิมพ์คำที่ต้องการค้นหา" maxlength="100">';
    if ($hasPub) {
        echo '<label class="sr-only" for="st">สถานะ</label><select id="st" name="st" class="pubsel fsel">';
        foreach (['' => 'ทุกสถานะ', '1' => 'แสดง', '0' => 'ซ่อน'] as $v => $t) {
            echo '<option value="' . $v . '"' . ($state['st'] === (string) $v ? ' selected' : '') . '>' . $t . '</option>';
        }
        echo '</select>';
    }
    if ($hasCat) {
        echo '<label class="sr-only" for="cat">หมวดหมู่</label><select id="cat" name="cat" class="pubsel fsel"><option value="">ทุกหมวดหมู่</option>';
        foreach ($catOptions as $c) {
            $c = (string) $c;
            if ($c === '') {   // ค่าว่างซ้ำกับ "ทุกหมวดหมู่"
                continue;
            }
            echo '<option value="' . e($c) . '"' . ($state['cat'] === $c ? ' selected' : '') . '>' . e($c) . '</option>';
        }
        echo '</select>';
    }
    echo '<button class="btn navy" type="submit">' . ui_icon('search', 17) . 'ค้นหา</button>'
        . ($filtering ? '<a class="btn ghost" href="' . e(a_url(array_filter(['a' => 'list', 'e' => $key, 'tp' => $state['tp']]))) . '">ล้างตัวกรอง</a>' : '')
        . '</form>';
    echo '<div class="scroll"><table class="grid-table"><thead><tr><th class="c">#</th>';
    foreach ($ent['columns'] as $c) {
        echo '<th' . (in_array($c[2], ['thumb', 'yt', 'views', 'date', 'day', 'status', 'open', 'rows'], true) ? ' class="c"' : '') . '>' . e($c[1]) . '</th>';
    }
    echo ($canMove ? '<th class="c">ลำดับ</th>' : '') . '<th class="c">จัดการ</th></tr></thead><tbody>';
    $hidden = admin_list_hidden($state);
    $optText = [];
    foreach ($ent['fields'] as $f) {
        if ($f[2] === 'select') {
            $optText[$f[0]] = $f[3];
        }
    }
    foreach ($rows as $i => $r) {
        $linked = false;   // คอลัมน์ข้อความแรกเป็นลิงก์แก้ไข
        echo '<tr><td class="c">' . ($offset + $i + 1) . '</td>';
        foreach ($ent['columns'] as [$col, , $kind]) {
            $v = (string) $r[$col];
            switch ($kind) {
                case 'link':
                    echo '<td title="' . e($v) . '">' . e($v !== '' ? mb_strimwidth((string) preg_replace('~^https?://(www\.)?~i', '', $v), 0, 28, '…', 'UTF-8') : '—') . '</td>';
                    break;
                case 'thumb':
                    $src = admin_thumb_src($v);
                    echo '<td class="c">' . ($src !== '' ? '<a class="thumb-a" href="' . e(a_url(['a' => 'edit', 'e' => $key, 'id' => $r['id']])) . '" title="กดเพื่อแก้ไข" aria-label="แก้ไขรายการที่ ' . ($offset + $i + 1) . '"><img class="thumb' . ($key === 'channels' ? ' fit' : ($key === 'banners' ? ' wide' : '')) . '" src="' . e($src) . '" alt="" loading="lazy"></a>' : '<span class="thumb none' . (trim($v) !== '' ? ' lost">รูปหาย' : '">—') . '</span>') . '</td>';
                    break;
                case 'yt':
                    $yid = youtube_id($v);
                    echo '<td class="c">' . ($yid !== '' ? '<img class="thumb" src="https://img.youtube.com/vi/' . e($yid) . '/mqdefault.jpg" alt="" loading="lazy">' : '<span class="thumb none">—</span>') . '</td>';
                    break;
                case 'views':
                    echo '<td class="c"><span class="pill">' . ui_icon('eye', 15) . number_format((int) $v) . '</span></td>';
                    break;
                case 'status':
                    $on = ((int) $v === 1);
                    echo '<td class="c"><form method="post" class="inl" action="' . e(a_url(['a' => 'toggle', 'e' => $key, 'id' => $r['id']])) . '">' . csrf_field() . $hidden
                        . '<button class="status ' . ($on ? 'on' : 'off') . '" type="submit" title="' . ($on ? 'คลิกเพื่อซ่อนจากหน้าเว็บ' : 'คลิกเพื่อแสดงบนหน้าเว็บ') . '"><i></i>' . ($on ? 'แสดงอยู่' : 'ซ่อนอยู่') . '</button></form></td>';
                    break;
                case 'date':
                    echo '<td class="c"><span class="date">' . ui_icon('cal-s', 15) . e(thai_date_short($v)) . '</span></td>';
                    break;
                case 'rows':
                    echo '<td class="c"><span class="pill">' . count(json_decode($v, true) ?: []) . ' รายการ</span></td>';
                    break;
                case 'open':
                    echo '<td class="c">' . (trim($v) !== '' ? '<span class="pill ok">เปิดรับสมัคร</span>' : '<span class="pill off">ปิดรับสมัคร</span>') . '</td>';
                    break;
                case 'day':
                    echo '<td class="c nowrap">' . ((int) $v === 0 ? 'ทุกวัน' : 'วันที่ ' . (int) $v) . '</td>';
                    break;
                case 'opt':
                    echo '<td><span class="pill tp-' . e($v) . '">' . e($optText[$col][$v] ?? $v) . '</span></td>';
                    break;
                case 'time':
                    echo '<td class="nowrap">' . e($v !== '' ? $v : '—') . '</td>';
                    break;
                default:
                    $cell = $v === '' && $col === 'title' && !empty($ent['image_only']) ? '<span class="pill">' . ui_icon('image', 15) . 'รูปอย่างเดียว</span>' : e(mb_strimwidth($v, 0, 80, '…', 'UTF-8'));
                    echo '<td>' . (!$linked && $kind === 'text' && $v !== '' ? '<a class="row-t" href="' . e(a_url(['a' => 'edit', 'e' => $key, 'id' => $r['id']])) . '">' . $cell . '</a>' : $cell) . '</td>';
                    $linked = $linked || $kind === 'text';
            }
        }
        if ($canMove) {
            $n = $offset + $i;
            $mv = '';
            foreach (['up' => ['arrow-up', 'เลื่อนขึ้น', $n === 0], 'down' => ['arrow-down', 'เลื่อนลง', $n === $total - 1]] as $dir => [$ic, $tip, $off]) {
                $mv .= '<form method="post" class="inl" action="' . e(a_url(['a' => 'move', 'e' => $key, 'id' => $r['id']])) . '">' . csrf_field() . $hidden
                    . '<input type="hidden" name="dir" value="' . $dir . '"><button class="mv" type="submit" title="' . $tip . '" aria-label="' . $tip . '"' . ($off ? ' disabled' : '') . '>' . ui_icon($ic, 16) . '</button></form>';
            }
            echo '<td class="c mvcell">' . $mv . '</td>';
        }
        $labelCol = null;
        foreach ($ent['columns'] as $c) {
            if ($c[2] === 'text') {
                $labelCol = $c[0];
                break;
            }
        }
        $delLabel = $ent['singular'] . ($labelCol !== null && (string) $r[$labelCol] !== '' ? ' "' . $r[$labelCol] . '"' : ' #' . $r['id']);
        echo '<td class="c act"><a class="mini gold" href="' . e(a_url(['a' => 'edit', 'e' => $key, 'id' => $r['id']])) . '">' . ui_icon('edit', 15) . 'แก้ไข</a> '
            . ($fixed ? '' : admin_delete_link($key, (int) $r['id'], $delLabel, 'mini red', ui_icon('trash', 15) . 'ลบ')) . '</td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="' . (count($ent['columns']) + 2 + ($canMove ? 1 : 0)) . '" class="empty">'
            . ($filtering ? 'ไม่พบรายการที่ตรงกับการค้นหาหรือตัวกรอง' : 'ยังไม่มีข้อมูล กดปุ่ม "เพิ่ม" ด้านบนเพื่อเริ่มต้น') . '</td></tr>';
    }
    $from = $total ? $offset + 1 : 0;
    $to = $offset + count($rows);
    $base = admin_list_return($key, ['p' => 1] + $state);
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . $from . ' - ' . $to . ' จากทั้งหมด ' . number_format($total) . ' รายการ'
        . ($filtering && $total > 1 ? ' · ล้างตัวกรองเพื่อจัดลำดับ' : '')
        . (!$filtering && $total > 1 && $tpOpts !== [] && $state['tp'] === '' ? ' · เลือกประเภทด้านบนเพื่อจัดลำดับ' : '') . '</span>'
        . ui_pagination($page, $pages, $base) . '</div></section>';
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
    $formType = '';
    $singular = $ent['singular'];
    if (isset($ent['forms'])) {
        $formType = $id > 0 ? (string) $row[$ent['type_field']] : (is_string($_GET['tp'] ?? null) ? $_GET['tp'] : '');
        if (!isset($ent['forms'][$formType]) || ($id === 0 && admin_type_fixed($ent, $formType))) {
            a_redirect(['a' => 'list', 'e' => $key]);
        }
        $singular = ': ' . $ent['type_options'][$formType];
        $ent = admin_entity_form($key, $formType, (string) ($row['code'] ?? ''));
    }
    $old = $_SESSION['form_old'] ?? null;
    $fieldErrs = is_array($old) ? ($_SESSION['form_errors'] ?? []) : [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);

    $right = '';
    if ($id > 0 && ($ent['preview'][0] ?? null) !== null) {
        $right = '<a class="btn ghost" target="_blank" rel="noopener" href="' . e('../index.php?' . http_build_query(['page' => $ent['preview'][0], 'id' => $id])) . '">' . ui_icon('eye', 17) . 'ดูหน้าเว็บ</a>';
    }
    $activeKey = $key;
    if ($key === 'events') {   // เมนูซ้ายตามประเภทของกิจกรรม
        $evType = $id > 0 ? $row['type'] : ($old['type'] ?? $_GET['tp'] ?? '');   // $old = ค่าที่กรอกไว้เมื่อบันทึกไม่ผ่าน
        $evType = is_string($evType) ? $evType : '';
        if (isset($ent['type_options'][$evType])) {
            $activeKey = 'events:' . $evType;
            $singular = $ent['type_options'][$evType];   // ให้ตรงกับชื่อปุ่มที่กดเข้ามา
        }
    }
    admin_layout_start(($id ? 'แก้ไข' : 'เพิ่ม') . $singular, $user, $activeKey);
    echo '<section class="panel">'
        . ui_band('edit', ($id ? 'แก้ไข' : 'เพิ่ม') . $singular, ($id ? 'แก้ไขข้อมูล' : 'เพิ่มข้อมูลใหม่') . ' · ' . $ent['label'], $right)
        . '<form method="post" class="form" enctype="multipart/form-data" action="' . e(a_url(array_filter(['a' => 'save', 'e' => $key, 'id' => $id ?: null]))) . '">'
        . csrf_field()
        . ($formType !== '' && $id === 0 ? '<input type="hidden" name="' . e($ent['type_field']) . '" value="' . e($formType) . '">' : '');
    $fieldMap = [];
    foreach ($ent['fields'] as $f) {
        $fieldMap[$f[0]] = $f;
    }
    $i18n = $ent['i18n'] ?? [];
    $i18nCols = [];
    foreach ($i18n as $base) {
        foreach (['', '_en', '_zh'] as $suf) {
            $i18nCols[$base . $suf] = true;
        }
    }
    // กิจกรรมใหม่: ประเภทตั้งต้นตามแท็บที่เปิดอยู่ในหน้ารายการ (?tp=)
    $tpNew = is_string($_GET['tp'] ?? null) && isset($ent['type_options'][$_GET['tp']]) ? $_GET['tp'] : '';
    $valOf = function (array $f) use ($old, $row, $id, $tpNew, $ent): string {
        $col = $f[0];
        if (is_array($old)) {
            return is_string($old[$col] ?? null) ? $old[$col] : '';
        }
        if ($f[2] === 'eventday' && $id === 0) {
            return '';
        }
        if ($f[2] === 'select' && $id === 0) {
            return isset($ent['type_field']) ? $tpNew : (string) array_key_first($f[3]);
        }
        return field_to_form($f, $row[$col] ?? '');
    };
    // ช่องที่บันทึกไม่ผ่าน: กรอบแดง + aria-invalid + ข้อความใต้ช่อง
    $render = function (array $f) use (&$renderField, $fieldErrs): string {
        $html = $renderField($f);
        $col = $f[0];
        if (!isset($fieldErrs[$col])) {
            return $html;
        }
        $html = preg_replace('/^<div class="frow">/', '<div class="frow has-err">', $html, 1);
        $html = preg_replace('/ id="f_' . preg_quote($col, '/') . '"/', ' id="f_' . $col . '" aria-invalid="true" aria-describedby="err_' . $col . '"', $html, 1);
        return substr($html, 0, -12) . '<p class="ferr" id="err_' . e($col) . '" role="alert">' . e($fieldErrs[$col]) . '</p></div></div>';
    };
    $renderField = function (array $f) use ($valOf, $old, $row, $id, $ent): string {
        [$col, $label, $type, $max, $required] = $f;
        $val = $valOf($f);
        $req = (bool) $required;
        $name = $f[5] ?? $label;
        $h = '<div class="frow"><label for="f_' . e($col) . '">' . e($name) . ($required ? ' <b class="req">*</b>' : '') . '</label><div>';
        if ($type === 'switch') {
            $on = is_array($old) ? (($old[$col] ?? '') === '1') : ($id === 0 ? true : ((int) ($row[$col] ?? 1) === 1));
            return '<div class="frow"><label for="f_' . e($col) . '">' . e($label) . '</label><div><select id="f_' . e($col) . '" name="' . e($col) . '" class="pubsel">'
                . '<option value="1"' . ($on ? ' selected' : '') . '>แสดง</option><option value="0"' . ($on ? '' : ' selected') . '>ไม่แสดง</option></select></div></div>';
        }
        if ($type === 'upload_image' || $type === 'upload_file') {
            $h .= ui_upload_field('f_' . $col, $col, $val, $type === 'upload_image' ? 'image' : 'doc', $req);
            return $h . '</div></div>';
        }
        if ($type === 'upload_images') {
            $h .= '<div class="gal">';
            foreach (array_filter(array_map('trim', explode("\n", $val))) as $p) {
                $src = admin_thumb_src($p);
                $h .= '<label class="gal-item"><input type="checkbox" name="' . e($col) . '_keep[]" value="' . e($p) . '" checked>'
                    . ($src !== '' ? '<img alt="" src="' . e($src) . '">' : '<span class="thumb none">—</span>') . '<span>เก็บรูปนี้</span></label>';
            }
            $h .= '</div><input class="filein" type="file" id="f_' . e($col) . '" name="' . e($col) . '__files[]" accept="' . e(upload_accept_attr('image')) . '" multiple>'
                . '<small class="hint">เลือกได้หลายรูปพร้อมกัน · เอาเครื่องหมายถูกออกเพื่อลบรูปเดิม · ' . upload_limit_text('image') . ' ต่อรูป</small>';
            return $h . '</div></div>';
        }
        if ($type === 'category') {
            $cats = array_column(db_all('SELECT name FROM news_categories ORDER BY sort_order, id'), 'name');
            if ($val !== '' && !in_array($val, $cats, true)) {
                array_unshift($cats, $val);
            }
            $h .= '<select id="f_' . e($col) . '" name="' . e($col) . '" class="pubsel">';
            foreach ($cats as $c) {
                $h .= '<option' . ($c === $val ? ' selected' : '') . '>' . e((string) $c) . '</option>';
            }
            if ($cats === []) {
                $h .= '<option value="">ยังไม่มีหมวดหมู่ — เพิ่มที่ ข่าวและเอกสาร › หมวดหมู่ข่าว</option>';
            }
            return $h . '</select><small class="hint"><a href="' . e(a_url(['a' => 'list', 'e' => 'categories'])) . '">จัดการหมวดหมู่ →</a></small></div></div>';
        }
        if ($type === 'category_free') {
            // พิมพ์หมวดใหม่ได้ หรือเลือกจากหมวดที่มีอยู่แล้วในตารางเดียวกัน (กันสะกดต่างกัน)
            $existing = array_column(db_all(
                "SELECT DISTINCT {$col} AS v FROM {$ent['table']} WHERE {$col} <> ''" . (isset($ent['type']) ? ' AND type = ?' : '') . " ORDER BY v",
                isset($ent['type']) ? [$ent['type']] : []
            ), 'v');
            $h .= '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" maxlength="' . (int) $max . '" list="dl_' . e($col) . '" autocomplete="off"' . ($req ? ' required' : '') . '>'
                . '<datalist id="dl_' . e($col) . '">';
            foreach ($existing as $c) {
                $h .= '<option value="' . e((string) $c) . '"></option>';
            }
            return $h . '</datalist><small class="hint">เลือกจากหมวดที่มีอยู่ (' . count($existing) . ' หมวด) หรือพิมพ์ชื่อหมวดใหม่</small></div></div>';
        }
        if ($type === 'alt') {
            return $h . '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" maxlength="' . (int) $max . '">'
                . '</div></div>';
        }
        if ($type === 'link') {
            $pick = $ent['table'] !== 'menu_items';   // เมนูมีช่องเลือกหน้าของตัวเองแล้ว
            $h .= ($pick ? link_page_select('f_' . $col, $label, $val) : '')
                . '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" maxlength="' . (int) $max . '" placeholder="https://... หรือ index.php?page=news&amp;id=1"' . ($req ? ' required' : '') . '>'
                . '<small class="hint">' . ($ent['table'] === 'menu_items' ? 'ใช้เฉพาะเมื่อเลือก "ลิงก์อื่น"' : 'เลือกหน้าในเว็บ หรือเลือก "ลิงก์อื่น" แล้ววางลิงก์เอง') . ($pick ? '' : ' · ใส่ลิงก์เว็บภายนอก (https://) หรือหน้าในเว็บนี้') . '</small>';
            return $h . '</div></div>';
        }
        if ($type === 'eventday') {
            $days = event_day_list();
            $opts = ['0' => 'ตลอดงาน (ทุกวัน)'];
            foreach ($days as $d) {
                $opts[(string) $d] = 'วันที่ ' . $d . ' ' . setting('event_month');
            }
            if ($val !== '' && !isset($opts[$val])) {
                $opts[$val] = 'วันที่ ' . (int) $val . ' (ไม่อยู่ในวันที่จัดงานที่ตั้งไว้)';
            }
            $h .= '<select id="f_' . e($col) . '" name="' . e($col) . '" class="pubsel"><option value=""' . ($val === '' ? ' selected' : '') . '>— เลือกวันที่ —</option>';
            foreach ($opts as $v => $text) {
                $h .= '<option value="' . e((string) $v) . '"' . ((string) $v === $val ? ' selected' : '') . '>' . e($text) . '</option>';
            }
            return $h . '</select><small class="hint">รายการวันมาจาก <a href="' . e(a_url(['a' => 'settings'])) . '#event">ตั้งค่าเว็บไซต์ › วันที่จัดงาน</a></small></div></div>';
        }
        if ($type === 'select') {
            $h .= '<select id="f_' . e($col) . '" name="' . e($col) . '" class="pubsel"' . ($req ? ' required' : '') . '>'
                . '<option value=""' . ($val === '' ? ' selected' : '') . '>— เลือก' . e($label) . ' —</option>';
            foreach ((array) $max as $v => $text) {
                $h .= '<option value="' . e((string) $v) . '"' . ((string) $v === $val ? ' selected' : '') . '>' . e((string) $text) . '</option>';
            }
            return $h . '</select></div></div>';
        }
        if ($type === 'openclose') {
            $on = is_array($old) ? $val !== '0' : ($id === 0 || $val !== '');
            return $h . '<select id="f_' . e($col) . '" name="' . e($col) . '" class="pubsel">'
                . '<option value="1"' . ($on ? ' selected' : '') . '>เปิดรับสมัคร</option><option value="0"' . ($on ? '' : ' selected') . '>ปิดรับสมัคร</option></select></div></div>';
        }
        if ($type === 'timerange') {
            // เวลาเริ่ม–จบ: ค่าเดิม "09.00 – 10.30" หรือ "18.00" แยกเป็นสองช่อง
            if (is_array($old)) {
                $ts = is_string($old[$col . '__s'] ?? null) ? $old[$col . '__s'] : '';
                $te = is_string($old[$col . '__e'] ?? null) ? $old[$col . '__e'] : '';
            } else {
                preg_match_all('/(\d{1,2})[.:](\d{2})/', $val, $m, PREG_SET_ORDER);
                $hm = array_map(static fn ($x) => sprintf('%02d:%s', (int) $x[1], $x[2]), $m);
                [$ts, $te] = [$hm[0] ?? '', $hm[1] ?? ''];
            }
            $h .= '<div class="trange"><input type="time" id="f_' . e($col) . '" name="' . e($col) . '__s" value="' . e($ts) . '" aria-label="เวลาเริ่ม">'
                . '<span>ถึง</span><input type="time" name="' . e($col) . '__e" value="' . e($te) . '" aria-label="เวลาจบ"></div>'
                . '<small class="hint">เว้นว่างได้ · ใส่เฉพาะเวลาเริ่มก็ได้</small>';
            return $h . '</div></div>';
        }
        if ($type === 'video') {
            // ตัวอย่างลิงก์เปลี่ยนตามแพลตฟอร์มที่เลือก (admin.js)
            $pf = is_array($old) && is_string($old['platform'] ?? null) ? $old['platform'] : (string) ($row['platform'] ?? 'youtube');
            $ph = array_map(static fn (array $p): string => $p[1], VIDEO_PLATFORMS);
            $yid = youtube_id($val);
            $h .= '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" type="url" maxlength="' . (int) $max . '" placeholder="' . e($ph[$pf] ?? '') . '" data-ph-from="f_platform" data-ph="' . e((string) json_encode($ph, JSON_UNESCAPED_SLASHES)) . '"' . ($req ? ' required' : '') . '>'
                . '<small class="hint">คัดลอกลิงก์จากหน้าวิดีโอมาวาง</small>'
                . ($yid !== '' ? '<img class="cover-prev" alt="" src="https://img.youtube.com/vi/' . e($yid) . '/mqdefault.jpg">' : '');
            return $h . '</div></div>';
        }
        if ($type === 'rich') {
            $h .= ui_rich_editor($col, $val, $req);
        } elseif ($type === 'textarea' || $type === 'links' || $type === 'lines' || $type === 'statrows') {
            $lines = $type === 'statrows' ? 10 : ($type === 'textarea' ? ($max > 2000 ? 12 : 4) : 4);
            $ph = $type === 'statrows' ? ' placeholder="นักเรียน / นักศึกษา | 1,250&#10;ครู / อาจารย์ | 320"' : '';
            $h .= '<textarea id="f_' . e($col) . '" name="' . e($col) . '" rows="' . $lines . '" maxlength="' . (int) $max . '"' . $ph . ($req ? ' required' : '') . '>' . e($val) . '</textarea>'
                . ($type === 'statrows' ? '<small class="hint">บรรทัดละ 1 รายการ รูปแบบ <b>ชื่อ | จำนวน</b> · จำนวนเป็นจำนวนเต็ม ใส่จุลภาคได้ · หน้าเว็บคำนวณร้อยละและความยาวแท่งให้อัตโนมัติ</small>' : '');
        } elseif ($type === 'number') {
            $h .= '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" inputmode="numeric" pattern="-?[0-9]*">';
        } else {
            $h .= '<input id="f_' . e($col) . '" name="' . e($col) . '" value="' . e($val) . '" maxlength="' . (int) $max . '"' . ($req ? ' required' : '') . '>';
        }
        if (($col === 'image' || $col === 'photo') && $val !== '' && admin_thumb_src($val) !== '') {
            $h .= '<img class="cover-prev" alt="" src="' . e(admin_thumb_src($val)) . '">';
        }
        return $h . '</div></div>';
    };

    // ฟอร์มเรียงลงมา 3 ภาษา: ไทย (บังคับ) → English → 中文 (เว้นว่างได้ → ใช้ภาษาไทยแทน)
    $tabs = '';
    if ($i18n !== []) {
        $langs = [
            'th' => ['ภาษาไทย', 'TH', 'ภาษาหลัก · ต้องกรอก', 'req'],
            'en' => ['English', 'EN', 'ไม่บังคับ · ถ้าเว้นว่าง เว็บไซต์จะแสดงเป็นภาษาไทย', ''],
            'zh' => ['中文 (จีน)', '中', 'ไม่บังคับ · ถ้าเว้นว่าง เว็บไซต์จะแสดงเป็นภาษาไทย', ''],
        ];
        if (!empty($ent['image_only'])) {
            $langs['th'][2] = 'ภาษาหลัก · เว้นว่างได้ถ้าใส่รูปอย่างเดียว';
        }
        foreach ($langs as $lg => [$full, $badge, $hint, $cls]) {
            $html = '';
            foreach ($i18n as $base) {
                $f = $fieldMap[$lg === 'th' ? $base : $base . '_' . $lg] ?? null;
                if ($f !== null) {
                    $html .= $render($f);
                }
            }
            $tabs .= '<section class="lang-sec ' . $cls . ' ls-' . $lg . '"><header><b>' . $badge . '</b><h3>' . $full . '</h3><span>' . e($hint) . '</span></header>' . $html . '</section>';
        }
    }

    // ช่องหลักที่ต้องเลือกก่อน (ประเภท วัน เวลา) อยู่บนสุด
    $topCols = array_flip($ent['top_fields'] ?? []);
    $top = '';
    foreach ($ent['fields'] as $f) {
        if (isset($topCols[$f[0]])) {
            $top .= $render($f);
        }
    }
    if ($top !== '') {
        $tabs = '<section class="info-sec top-sec"><h3>' . ui_icon($ent['top_title'][0] ?? 'calendar', 18) . e($ent['top_title'][1] ?? 'ประเภทและเวลา') . '</h3><div class="info-grid g3">' . $top . '</div></section>' . $tabs;
    }

    // กิจกรรม: ช่องรูปอยู่เหนือข้อความ เพราะใส่รูปอย่างเดียวก็บันทึกได้
    if (!empty($ent['image_only'])) {
        $topCols += ['image' => true, 'image_alt' => true];
        $media = '<section class="info-sec"><h3>' . ui_icon('image', 18) . 'รูปกิจกรรม</h3><p class="meta">ใส่รูปอย่างเดียวก็บันทึกได้ ไม่ต้องกรอกชื่อ วันที่ หรือรายละเอียด</p><div class="info-grid">' . $render($fieldMap['image']) . $render($fieldMap['image_alt']) . '</div></section>';
        $cut = (int) strpos($tabs, '<section class="lang-sec');
        $tabs = substr($tabs, 0, $cut) . $media . substr($tabs, $cut);
    }

    $info = '';
    $more = '';
    foreach ($ent['fields'] as $f) {
        [$col, , $type] = $f;
        if (isset($i18nCols[$col]) || isset($topCols[$col])) {
            continue;
        }
        if (in_array($type, ['rich', 'textarea', 'links', 'lines', 'upload_images', 'statrows'], true)) {
            $more .= $render($f);
        } else {
            $info .= $render($f);
        }
    }
    echo '<div class="form-main">' . $tabs
        . ($info . $more !== '' ? '<section class="info-sec"><h3>' . ui_icon('edit', 18) . 'ข้อมูลประกอบและการเผยแพร่</h3><div class="info-grid">' . $info . '</div>' . $more . '</section>' : '') . '</div>';
    // ปุ่มยืนยันอยู่ซ้าย ปุ่มยกเลิกอยู่ขวา
    echo '<div class="actions sticky-actions edit-save"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกข้อมูล</button>'
        . '<a class="btn ghost" href="' . e(a_url(array_filter(['a' => 'list', 'e' => $key, 'tp' => isset($ent['type_field']) ? (string) ($row[$ent['type_field']] ?? $tpNew) : null]))) . '">ยกเลิก</a>'
        . '<span class="grow"></span><button class="btn soft" type="reset" title="ยกเลิกสิ่งที่แก้ในหน้านี้ กลับเป็นค่าก่อนแก้ไข">' . ui_icon('refresh', 17) . 'คืนค่าเดิม</button></div></form></section>';
    admin_layout_end();
    exit;
}

if ($action === 'files') {
    $page = max(1, (int) ($_GET['p'] ?? 1));
    $per = 24;
    $total = (int) db_value('SELECT COUNT(*) FROM files');
    $pages = max(1, (int) ceil($total / $per));
    $page = min($page, $pages);
    $rows = db_all('SELECT * FROM files ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . (($page - 1) * $per));
    admin_layout_start('อัปโหลดไฟล์', $user, 'files');
    echo '<section class="panel">' . ui_band('upload', 'อัปโหลดไฟล์', 'คลังไฟล์ของเว็บไซต์ — อัปโหลดแล้วคัดลอกลิงก์ไปใช้ได้ทุกที่')
        . '<form method="post" class="dropzone" enctype="multipart/form-data" action="' . e(a_url(['a' => 'file_upload'])) . '">' . csrf_field()
        . '<div class="dz-ic">' . ui_icon('upload', 34) . '</div><div class="dz-t"><b>เลือกไฟล์ที่ต้องการอัปโหลด</b>'
        . '<small>เลือกได้หลายไฟล์ · เอกสาร รูป วิดีโอ เสียง หรือไฟล์บีบอัด · ' . e(upload_limit_text()) . ' ต่อไฟล์ (รูป JPG, PNG, WebP ' . e(upload_limit_text('image')) . ')</small></div>'
        . '<input class="filein" type="file" name="files[]" multiple required accept="' . e(upload_accept_attr('doc')) . '">'
        . '<button class="btn navy" type="submit" data-busy="กำลังอัปโหลด…">' . ui_icon('upload', 17) . 'อัปโหลด</button></form>';
    if ($rows === []) {
        echo '<p class="empty-note">ยังไม่มีไฟล์ในคลัง</p>';
    } else {
        echo '<div class="files">';
        foreach ($rows as $r) {
            $isImg = (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $r['path']);
            echo '<article class="fcard"><div class="fthumb">'
                . ($isImg ? '<img src="' . e('../' . $r['path']) . '" alt="" loading="lazy">' : '<span class="fext">' . e(strtoupper(pathinfo($r['path'], PATHINFO_EXTENSION))) . '</span>')
                . '</div><div class="fmeta"><b title="' . e($r['name']) . '">' . e($r['name'] !== '' ? $r['name'] : basename($r['path'])) . '</b>'
                . '<small>' . e(format_bytes((int) $r['size'])) . ' · ' . e(thai_date_short((string) $r['created_at'])) . '</small></div>'
                . '<div class="fact"><button type="button" class="mini gold" data-copy="' . e($r['path']) . '">' . ui_icon('link', 15) . 'คัดลอกลิงก์</button>'
                . '<a class="mini" target="_blank" rel="noopener" href="' . e('../' . $r['path']) . '">' . ui_icon('eye', 15) . 'เปิด</a>'
                . admin_delete_link('files', (int) $r['id'], 'ไฟล์ "' . ($r['name'] !== '' ? $r['name'] : basename($r['path'])) . '"', 'mini red', ui_icon('trash', 15) . 'ลบ') . '</div></article>';
        }
        echo '</div><div class="tfoot"><span>ทั้งหมด ' . number_format($total) . ' ไฟล์</span>' . ui_pagination($page, $pages, ['a' => 'files']) . '</div>';
    }
    echo '</section>';
    admin_layout_end();
    exit;
}

if ($action === 'confirm') {
    $key = is_string($_GET['e'] ?? null) ? $_GET['e'] : '';
    $id = (int) ($_GET['id'] ?? 0);
    $special = ['messages' => ['ข้อความ', ['a' => 'messages'], 'messages'], 'files' => ['ไฟล์', ['a' => 'files'], 'files'], 'users' => ['ผู้ดูแลระบบ', ['a' => 'users'], 'users'], 'members' => ['สมาชิก', ['a' => 'members'], 'members']];
    if (isset($special[$key])) {
        [$label, $back, $active] = $special[$key];
        $label .= ' #' . $id;
    } else {
        $ent = admin_entity($key) ?? a_redirect();
        $label = $ent['singular'] . ' #' . $id;
        $back = ['a' => 'list', 'e' => $key];
        $active = $key;
    }
    admin_layout_start('ยืนยันการลบ', $user, $active);
    echo '<form method="post" class="card narrow" action="' . e(a_url(['a' => 'delete_do', 'e' => $key, 'id' => $id])) . '">'
        . csrf_field() . '<h1>ลบ ' . e($label) . '?</h1><p>' . (isset($special[$key]) ? 'การลบไม่สามารถย้อนกลับได้' : 'กู้คืนได้ภายหลังที่ ตั้งค่า › ประวัติการแก้ไข') . '</p>'
        . '<div class="row"><button class="btn red-btn" type="submit">' . ui_icon('trash', 17) . 'ลบข้อมูล</button> '
        . '<a class="btn ghost" href="' . e(a_url($back)) . '">ยกเลิก</a></div></form>';
    admin_layout_end();
    exit;
}

if ($action === 'pages') {
    admin_pages_index($user);
}
if ($action === 'page') {
    admin_page_edit(is_string($_GET['p'] ?? null) ? $_GET['p'] : '', $user);
}

if ($action === 'settings') {
    $old = $_SESSION['form_old'] ?? null;
    $errs = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
    $stored = settings_stored();
    $defaults = settings_defaults();
    $settingVal = static function (string $k) use ($old, $stored, $defaults): string {
        if (is_array($old)) {
            return is_string($old[$k] ?? null) ? $old[$k] : '';
        }
        return (string) ($stored[$k] ?? $defaults[$k] ?? '');
    };
    $input = static function (string $k, string $type, int $max, bool $req, string $label) use ($settingVal, $errs): string {
        $v = $settingVal($k);
        $err = $errs[$k] ?? null;
        $aria = ' aria-label="' . e($label) . '"' . ($err !== null ? ' aria-invalid="true" aria-describedby="err_' . e($k) . '"' : '');
        $cls = $err !== null ? ' class="is-invalid"' : '';
        $rows = $max >= 1000 ? 16 : 3;
        $html = $type === 'textarea'
            ? '<textarea id="s_' . e($k) . '" name="' . e($k) . '" rows="' . $rows . '" maxlength="' . $max . '"' . $cls . $aria . ($req ? ' required' : '') . '>' . e($v) . '</textarea>'
            : '<input id="s_' . e($k) . '" name="' . e($k) . '" value="' . e($v) . '" maxlength="' . $max . '"' . $cls . $aria . ($req ? ' required' : '')
                . ($type === 'email' ? ' type="email" autocomplete="email"' : ($type === 'url' ? ' type="url" placeholder="https://"' : ($type === 'phone' ? ' inputmode="tel"' : ($type === 'date' ? ' type="date"' : '')))) . '>';
        return $html . ($err !== null ? '<p class="ferr" id="err_' . e($k) . '" role="alert">' . e($err) . '</p>' : '');
    };

    // การ์ดสถานที่ 1 แห่ง · $i เป็นเลข หรือ __i__ ในแม่แบบที่ admin.js ใช้ตอนกด "เพิ่มสถานที่"
    $venueCard = static function (int|string $i, array $v) use ($errs): string {
        $field = static function (string $k, string $type, int $max, string $label) use ($i, $v, $errs): string {
            $id = "venues_{$i}_{$k}";
            $val = is_string($v[$k] ?? null) ? $v[$k] : '';
            $err = $errs[$id] ?? null;
            $attr = ' id="' . e($id) . '" name="venues[' . e((string) $i) . '][' . e($k) . ']" maxlength="' . $max . '" aria-label="' . e($label) . '"'
                . ($err !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err_' . e($id) . '"' : '');
            return ($type === 'textarea' ? '<textarea rows="2"' . $attr . '>' . e($val) . '</textarea>'
                    : '<input' . $attr . ' value="' . e($val) . '"' . ($type === 'url' ? ' type="url" placeholder="https://"' : '') . '>')
                . ($err !== null ? '<p class="ferr" id="err_' . e($id) . '" role="alert">' . e($err) . '</p>' : '');
        };
        $h = '<fieldset class="venue" data-venue><div class="venue-h"><b data-venue-no>' . (is_int($i) ? 'สถานที่ ' . ($i + 1) : 'สถานที่') . '</b>'
            . '<button type="button" class="mini red" data-venue-del>' . ui_icon('trash', 15) . 'ลบ</button></div>';
        $more = '';
        foreach (VENUE_FIELDS as $k => [$label, $type, $max, $req, $i18n]) {
            $h .= '<div class="frow"><label for="venues_' . e((string) $i) . '_' . e($k) . '">' . e($label) . ($req ? ' <b class="req">*</b>' : '') . '</label><div>'
                . $field($k, $type, $max, $label) . '</div></div>';
            if ($i18n) {
                $more .= '<div class="venue-l"><span>' . e($label) . '</span><div class="ltrio">';
                foreach (['_en' => ['EN', 'English'], '_zh' => ['中', '中文']] as $suf => [$badge, $lname]) {
                    $more .= '<div class="lt"><span class="lt-b" title="' . e($lname) . '">' . $badge . '</span>' . $field($k . $suf, $type, $max, $label . ' (' . $lname . ')') . '</div>';
                }
                $more .= '</div></div>';
            }
        }
        return $h . '<details class="more-lang"><summary>ภาษาอังกฤษ / จีน (ไม่บังคับ)</summary>' . $more . '<small class="hint">เว้นว่าง = แสดงภาษาไทย</small></details></fieldset>';
    };

    admin_layout_start('ตั้งค่าเว็บไซต์', $user, 'settings');
    echo '<form method="post" class="form settings" novalidate enctype="multipart/form-data" action="' . e(a_url(['a' => 'settings_save'])) . '">' . csrf_field();
    foreach (SETTINGS_GROUPS as $gk => $g) {
        // ข้อมูลการจัดงานเปิดไว้เสมอ หมวดอื่นไม่บังคับ พับไว้ กดเปิดเมื่อต้องการแก้ (เปิดเองถ้ามีช่องผิด)
        $main = $gk === 'event';
        $hasErr = false;
        foreach ($g['fields'] as $k => $_) {
            $hasErr = $hasErr || isset($errs[$k]) || isset($errs[$k . '_en']) || isset($errs[$k . '_zh']);
        }
        if ($gk === 'venue') {
            $venues = is_array($old) ? array_values(array_filter((array) ($old['venues'] ?? []), 'is_array')) : settings_venues();
            foreach ($errs as $ek => $_) {
                $hasErr = $hasErr || str_starts_with((string) $ek, 'venues');
            }
            echo '<details class="panel fold" id="venue"' . ($hasErr ? ' open' : '') . '><summary>' . ui_icon($g['icon'], 22) . '<b>' . e($g['label']) . '</b><span data-venue-count>' . count($venues) . ' แห่ง</span></summary><div class="pad">'
                . (isset($errs['venues']) ? '<p class="ferr" role="alert">' . e($errs['venues']) . '</p>' : '')
                . '<div class="venues" data-venues data-max="' . VENUES_MAX . '">';
            foreach ($venues as $i => $v) {
                echo $venueCard($i, $v);
            }
            echo '</div><template id="venue-tpl">' . $venueCard('__i__', []) . '</template>'
                . '<button type="button" class="btn soft" data-venue-add>' . ui_icon('plus', 17) . 'เพิ่มสถานที่</button>'
                . '<small class="hint">สถานที่ 1 คือสถานที่หลักของงาน · การเพิ่มหรือลบมีผลเมื่อกด "บันทึกการตั้งค่า"</small></div></details>';
            continue;
        }
        echo $main
            ? '<section class="panel" id="' . e($gk) . '">' . ui_band($g['icon'], $g['label'], 'ชื่องานและวันจัดงานที่แสดงบนหน้าเว็บไซต์') . '<div class="pad">'
            : '<details class="panel fold" id="' . e($gk) . '"' . ($hasErr ? ' open' : '') . '><summary>' . ui_icon($g['icon'], 22) . '<b>' . e($g['label']) . '</b><span>ไม่บังคับ</span></summary><div class="pad">';
        foreach ($g['fields'] as $k => [$label, $type, $max, $req, $i18n, , $hint]) {
            echo '<div class="frow"><label for="s_' . e($k) . '">' . e($label) . ($req ? ' <b class="req">*</b>' : '') . '</label><div>';
            if ($i18n) {
                // กรอกแค่ภาษาไทย · อังกฤษ/จีนพับไว้
                echo $input($k, $type, $max, $req, $label) . ($hint !== '' ? '<small class="hint">' . e($hint) . '</small>' : '')
                    . '<details class="more-lang"' . (isset($errs[$k . '_en']) || isset($errs[$k . '_zh']) ? ' open' : '') . '><summary>ภาษาอังกฤษ / จีน (ไม่บังคับ)</summary><div class="ltrio">';
                foreach (['_en' => ['EN', 'English'], '_zh' => ['中', '中文']] as $suf => [$badge, $lname]) {
                    echo '<div class="lt"><span class="lt-b" title="' . e($lname) . '">' . $badge . '</span>' . $input($k . $suf, $type, $max, false, $label . ' (' . $lname . ')') . '</div>';
                }
                echo '</div><small class="hint">เว้นว่าง = แสดงภาษาไทย</small></details>';
            } elseif ($type === 'image') {
                echo ui_upload_field('s_' . $k, $k, $settingVal($k), 'image', $req, $k === 'mascot_image' ? MASCOT_DEFAULT : '')
                    . (isset($errs[$k]) ? '<p class="ferr" role="alert">' . e($errs[$k]) . '</p>' : '') . '<small class="hint">' . e($hint) . '</small>';
            } elseif ($type === 'switch') {
                echo '<label class="switch"><input id="s_' . e($k) . '" type="checkbox" name="' . e($k) . '" value="1" aria-label="' . e($label) . '"' . ($settingVal($k) === '1' ? ' checked' : '') . '>'
                    . '<span class="track" aria-hidden="true"></span>'
                    . '<span class="sw-on"><b>เปิดอยู่</b><small>แสดงบนหน้าเว็บ</small></span>'
                    . '<span class="sw-off"><b>ปิดอยู่</b><small>ไม่แสดงบนหน้าเว็บ</small></span></label><small class="hint">' . e($hint) . '</small>';
            } elseif ($type === 'percent') {
                $err = $errs[$k] ?? null;
                echo '<div class="mascot-size" data-mascot-size><div class="ms-prev"><img alt="ตัวอย่างขนาดมาสคอต" data-prev-for="mascot_image" src="' . e(admin_thumb_src(site_mascot()['src'])) . '"></div><div class="ms-ctl">'
                    . '<button type="button" class="btn navy" data-step="-10" aria-label="ย่อมาสคอต">−</button>'
                    . '<span class="ms-val"><input id="s_' . e($k) . '" name="' . e($k) . '" type="number" inputmode="numeric" min="' . MASCOT_SIZE_MIN . '" max="' . MASCOT_SIZE_MAX . '" step="1" value="' . e($settingVal($k)) . '"' . ($err !== null ? ' class="is-invalid" aria-invalid="true" aria-describedby="err_' . e($k) . '"' : '') . '>%</span>'
                    . '<button type="button" class="btn navy" data-step="10" aria-label="ขยายมาสคอต">+</button>'
                    . '<button type="button" class="btn soft" data-step="0">ขนาดปกติ</button></div></div>'
                    . ($err !== null ? '<p class="ferr" id="err_' . e($k) . '" role="alert">' . e($err) . '</p>' : '') . '<small class="hint">' . e($hint) . '</small>';
            } else {
                echo $input($k, $type, $max, $req, $label) . ($hint !== '' ? '<small class="hint">' . e($hint) . '</small>' : '');
            }
            echo '</div></div>';
        }
        echo $main ? '</div></section>' : '</div></details>';
    }
    echo '<div class="actions sticky-actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกการตั้งค่า</button>'
        . '<a class="btn ghost" href="' . e(a_url()) . '">ยกเลิก</a></div></form>';
    admin_layout_end();
    exit;
}

if ($action === 'users') {
    $admins = db_all('SELECT id, username, created_at FROM admins ORDER BY id');
    $addBtn = '<button type="button" class="btn gold" data-modal-open="add-admin-modal">' . ui_icon('plus', 17) . 'เพิ่มผู้ดูแลระบบ</button>';
    admin_layout_start('ผู้ดูแลระบบ', $user, 'users');
    echo '<section class="panel">' . ui_band('users', 'จัดการผู้ดูแลระบบ', 'เพิ่ม ลบ และเปลี่ยนรหัสผ่านของผู้ดูแล', $addBtn)
        . '<div class="scroll"><table class="grid-table"><thead><tr><th class="c">#</th><th>ชื่อผู้ใช้</th><th class="c">สร้างเมื่อ</th><th class="c">จัดการ</th></tr></thead><tbody>';
    foreach ($admins as $i => $a) {
        $self = $a['username'] === $user;
        echo '<tr><td class="c">' . ($i + 1) . '</td><td>' . e($a['username']) . ($self ? ' <span class="pill">คุณ</span>' : '') . '</td>'
            . '<td class="c"><span class="date">' . ui_icon('cal-s', 15) . e(thai_date_short((string) $a['created_at'])) . '</span></td><td class="c act">'
            . ($self ? '—' : admin_delete_link('users', (int) $a['id'], 'ผู้ดูแลระบบ "' . $a['username'] . '"', 'mini red', ui_icon('trash', 15) . 'ลบ'))
            . '</td></tr>';
    }
    echo '</tbody></table></div></section>'
        . '<section class="panel"><div class="band slim"><div class="band-t"><h2>เปลี่ยนรหัสผ่านของฉัน</h2></div></div>'
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'user_pw'])) . '">' . csrf_field()
        . '<div class="frow"><label for="p_cur">รหัสผ่านปัจจุบัน</label><div><input id="p_cur" name="current" type="password" required autocomplete="current-password"></div></div>'
        . '<div class="frow"><label for="p_new">รหัสผ่านใหม่</label><div><input id="p_new" name="password" type="password" required autocomplete="new-password"></div></div>'
        . '<div class="frow"><label for="p_new2">ยืนยันรหัสผ่านใหม่</label><div><input id="p_new2" name="password2" type="password" required autocomplete="new-password"></div></div>'
        . '<div class="actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'เปลี่ยนรหัสผ่าน</button></div></form></section>'
        . '<dialog id="add-admin-modal" class="adm-modal" aria-labelledby="add-admin-title">'
        . '<div class="adm-modal-card">'
        . '<div class="band slim"><span class="band-ic">' . ui_icon('plus', 20) . '</span><div class="band-t"><h2 id="add-admin-title">เพิ่มผู้ดูแลระบบ</h2></div>'
        . '<div class="band-r"><button type="button" class="modal-x" data-modal-close aria-label="ปิดหน้าต่าง">' . ui_icon('x', 18) . '</button></div></div>'
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'user_add'])) . '">' . csrf_field()
        . '<div class="frow"><label for="u_name">ชื่อผู้ใช้ <span class="req">*</span></label><div><input id="u_name" name="username" required maxlength="60" autocomplete="off" placeholder="a-z, 0-9, _ . - (3–60 ตัว)"></div></div>'
        . '<div class="frow"><label for="u_pw">รหัสผ่าน (อย่างน้อย 10 ตัว) <span class="req">*</span></label><div><input id="u_pw" name="password" type="password" required minlength="10" autocomplete="new-password"></div></div>'
        . '<div class="frow"><label for="u_pw2">ยืนยันรหัสผ่าน <span class="req">*</span></label><div><input id="u_pw2" name="password2" type="password" required minlength="10" autocomplete="new-password"></div></div>'
        . '<div class="actions"><button class="btn gold" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('plus', 17) . 'เพิ่มผู้ดูแล</button>'
        . '<button type="button" class="btn ghost" data-modal-close>ยกเลิก</button></div></form></div></dialog>';
    admin_layout_end();
    exit;
}

if ($action === 'members') {
    members_list_page($user);
    exit;
}

if ($action === 'member') {
    members_edit_page($user);
    exit;
}

if (in_array($action, ['checkins', 'checkin_edit', 'checkin_qr', 'checkin_qr_svg', 'checkin_qr_download', 'checkin_csv', 'checkin_member', 'checkin_activity_detail', 'checkin_activity_csv', 'checkin_dashboard', 'checkin_dashboard_csv'], true)) {
    checkins_page($action, $user);
    exit;
}

if ($action === 'log') {
    audit_page($user, (int) ($_GET['p'] ?? 1));
    exit;
}

if ($action === 'messages') {
    $per = 20;
    $total = (int) db_value('SELECT COUNT(*) FROM contact_messages');
    $unreadN = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
    $pages = max(1, (int) ceil($total / $per));
    $page = min(max(1, (int) ($_GET['p'] ?? 1)), $pages);
    $offset = ($page - 1) * $per;
    $rows = db_all('SELECT id, name, email, subject, is_read, created_at FROM contact_messages ORDER BY id DESC LIMIT ' . $per . ' OFFSET ' . $offset);
    admin_layout_start('ข้อความติดต่อ', $user, 'messages');
    echo '<section class="panel">' . ui_band('mail', 'ข้อความติดต่อ', 'ข้อความจากแบบฟอร์มติดต่อบนเว็บไซต์ · ทั้งหมด ' . number_format($total) . ' ข้อความ · ยังไม่อ่าน ' . number_format($unreadN))
        . '<div class="scroll"><table class="grid-table"><thead><tr><th class="c">วันที่</th><th>ชื่อ</th><th>อีเมล</th><th>หัวข้อ</th><th class="c">จัดการ</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr class="' . ($r['is_read'] ? '' : 'unread') . '"><td class="c nowrap">' . e(thai_datetime_short((string) $r['created_at'])) . '</td><td>' . e($r['name']) . '</td><td>' . e($r['email'])
            . '</td><td>' . e(mb_strimwidth($r['subject'] ?: '(ไม่มีหัวข้อ)', 0, 60, '…', 'UTF-8')) . '</td><td class="c act"><a class="mini gold" href="'
            . e(a_url(['a' => 'message', 'id' => $r['id']])) . '">' . ui_icon('eye', 15) . 'เปิดอ่าน</a></td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="5" class="empty">ยังไม่มีข้อความ</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . ($total ? $offset + 1 : 0) . ' - ' . ($offset + count($rows)) . ' จากทั้งหมด ' . number_format($total) . ' ข้อความ</span>'
        . ui_pagination($page, $pages, ['a' => 'messages']) . '</div></section>';
    admin_layout_end();
    exit;
}

if ($action === 'message') {
    $id = (int) ($_GET['id'] ?? 0);
    $m = db_row('SELECT * FROM contact_messages WHERE id = ?', [$id]) ?? a_redirect(['a' => 'messages']);
    if (!$m['is_read']) {
        db_query('UPDATE contact_messages SET is_read = 1 WHERE id = ?', [$id]);
    }
    admin_layout_start('ข้อความ #' . $id, $user, 'messages');
    echo '<section class="panel">' . ui_band('mail', $m['subject'] ?: '(ไม่มีหัวข้อ)', 'ข้อความ #' . $id)
        . '<div class="form"><p class="meta">จาก ' . e($m['name']) . ' &lt;' . e($m['email']) . '&gt;'
        . ($m['phone'] !== '' ? ' · โทร ' . e($m['phone']) : '') . ' · ' . e(thai_datetime_short((string) $m['created_at'])) . '</p>'
        . '<div class="msg">' . nl2br(e($m['message'])) . '</div>'
        . '<div class="actions msg-act"><a class="btn navy" href="' . e('mailto:' . rawurlencode((string) $m['email']) . '?subject=' . rawurlencode('ตอบกลับ: ' . $m['subject'])) . '">' . ui_icon('mail', 17) . 'ตอบกลับทางอีเมล</a>'
        . '<button type="button" class="btn ghost" data-copy-text="' . e((string) $m['email']) . '">' . ui_icon('link', 17) . 'คัดลอกอีเมล</button>'
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'messages'])) . '">' . ui_icon('back', 17) . 'กลับไปหน้ารายการ</a>'
        . admin_delete_link('messages', $id, 'ข้อความจาก "' . $m['name'] . '"', 'mini red', ui_icon('trash', 15) . 'ลบ') . '</div>'
        . '<p class="hint">ปุ่มตอบกลับจะเปิดโปรแกรมอีเมลในเครื่อง ถ้ากดแล้วไม่ขึ้น ให้คัดลอกอีเมลไปส่งเองได้เลย</p></div></section>';
    admin_layout_end();
    exit;
}

// ---------- แดชบอร์ด ----------
$range = (int) ($_GET['range'] ?? 7);
if (!in_array($range, [7, 30, 90], true)) {
    $range = 7;
}
$today = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views WHERE view_date = CURDATE()');
$total = (int) db_value('SELECT COALESCE(SUM(views),0) FROM page_views');
$unread = (int) db_value('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0');
$newsCount = (int) db_value('SELECT COUNT(*) FROM news');
$eventOn = (int) db_value("SELECT COUNT(*) FROM events WHERE type = 'schedule' AND published = 1");
$eventOff = (int) db_value("SELECT COUNT(*) FROM events WHERE type = 'schedule' AND published = 0");
$bannerOn = (int) db_value('SELECT COUNT(*) FROM banners WHERE published = 1');
$lastMessages = db_all('SELECT id, name, subject, is_read, created_at FROM contact_messages ORDER BY id DESC LIMIT 5');
$memberCount = 0;
$lastMembers = [];
try {
    $memberCount = (int) db_value('SELECT COUNT(*) FROM event_registrations');
    $lastMembers = db_all('SELECT id, first_name_th, last_name_th, organization, created_at FROM event_registrations ORDER BY id DESC LIMIT 5');
} catch (Throwable $e) {
}
$checkinHome = ['unique_attendees' => 0, 'total_checkins' => 0, 'passed_members' => 0];
try {
    $checkinHome = checkin_admin_dashboard_stats();
} catch (Throwable $e) {
}

$byDay = [];
foreach (db_all('SELECT view_date, SUM(views) AS v FROM page_views WHERE view_date >= CURDATE() - INTERVAL ' . ($range - 1) . ' DAY GROUP BY view_date') as $r) {
    $byDay[(string) $r['view_date']] = (int) $r['v'];
}
$points = [];
for ($d = $range - 1; $d >= 0; $d--) {
    $ts = strtotime("-$d day");
    $points[] = [date('j/n', $ts), $byDay[date('Y-m-d', $ts)] ?? 0];
}
$topPages = db_all('SELECT page, SUM(views) AS v FROM page_views WHERE view_date >= CURDATE() - INTERVAL 29 DAY GROUP BY page ORDER BY v DESC LIMIT 8');
$maxTop = max(1, ...array_map(fn ($r) => (int) $r['v'], $topPages ?: [['v' => 1]]));

admin_layout_start('หน้าหลัก', $user, '');
echo '<section class="hero"><div><h1>วันนี้อยากทำอะไร</h1><p>เลือกงานด้านล่างได้เลย · สวัสดี ' . e($user) . '</p><span class="rule"></span></div></section>'
    . '<div class="stats">'
    . '<a class="stat c-view" href="' . e(a_url(['range' => $range])) . '#chart"><div><small>ผู้เข้าชมวันนี้</small><b>' . number_format($today) . '</b><i>รวมทั้งหมด ' . number_format($total) . ' ครั้ง</i></div></a>'
    . '<a class="stat c-people" href="' . e(a_url(['a' => 'members'])) . '"><div><small>ผู้ลงทะเบียน</small><b>' . number_format($memberCount) . '</b><i>ลงทะเบียนบนเว็บ</i></div></a>'
    . '<a class="stat c-people" href="' . e(a_url(['a' => 'checkin_dashboard'])) . '"><div><small>ผู้เข้าร่วมกิจกรรม</small><b>' . number_format((int) $checkinHome['unique_attendees']) . '</b><i>เช็กอินในงานแล้ว</i></div></a>'
    . '<a class="stat ' . ($unread > 0 ? 'c-alert' : 'c-none') . '" href="' . e(a_url(['a' => 'messages'])) . '"><div><small>ข้อความยังไม่อ่าน</small><b>' . number_format($unread) . '</b><i>จากหน้าติดต่อเรา</i></div></a>'
    . '</div>'
    . '<nav class="qacts" aria-label="งานที่ทำบ่อย">'
    . '<a href="' . e(a_url(['a' => 'list', 'e' => 'events', 'tp' => 'schedule'])) . '" class="c-sched">' . ui_icon('calendar', 30) . '<span><b>แก้กำหนดการ</b>แสดงอยู่ ' . number_format($eventOn) . ' รายการ' . ($eventOff > 0 ? ' · ซ่อน ' . number_format($eventOff) : '') . '</span></a>'
    . '<a href="' . e(a_url(['a' => 'list', 'e' => 'banners'])) . '" class="c-pic">' . ui_icon('image', 30) . '<span><b>เปลี่ยนแบนเนอร์</b>แสดงอยู่ ' . number_format($bannerOn) . ' รูป</span></a>'
    . '<a href="' . e(a_url(['a' => 'edit', 'e' => 'news'])) . '" class="c-news">' . ui_icon('news', 30) . '<span><b>เขียนข่าว</b>มีแล้ว ' . number_format($newsCount) . ' ข่าว</span></a>'
    . '<a href="' . e(a_url(['a' => 'members'])) . '" class="c-people">' . ui_icon('users', 30) . '<span><b>ดูผู้ลงทะเบียน</b>ลงทะเบียนแล้ว ' . number_format($memberCount) . ' คน</span></a>'
    . '<a href="' . e(a_url(['a' => 'pages'])) . '" class="c-sched">' . ui_icon('edit', 30) . '<span><b>แก้ข้อความบนเว็บ</b>เลือกหน้า แล้วแก้คำบนหน้านั้น</span></a>'
    . '<a href="' . e(a_url(['a' => 'messages'])) . '" class="' . ($unread > 0 ? 'c-alert' : 'c-none') . '">' . ui_icon('mail', 30) . '<span><b>อ่านข้อความติดต่อ</b>' . ($unread > 0 ? '<strong>ยังไม่อ่าน ' . number_format($unread) . ' ข้อความ</strong>' : 'ไม่มีข้อความค้าง') . '</span></a></nav>'
    . '<div class="cols wide"><section class="panel c-view" id="chart"><div class="band slim"><span class="band-ic">' . ui_icon('chart', 22) . '</span><div class="band-t"><h2>สถิติผู้เข้าชม</h2></div><div class="band-r tabs">';
foreach ([7, 30, 90] as $rg) {
    echo '<a class="tab' . ($rg === $range ? ' on' : '') . '" href="' . e(a_url(['range' => $rg])) . '#chart">' . $rg . ' วัน</a>';
}
echo '</div></div><div class="chart-wrap">' . ui_line_chart($points) . '</div></section>'
    . '<section class="panel c-view"><div class="band slim"><span class="band-ic">' . ui_icon('eye', 22) . '</span><div class="band-t"><h2>หน้าที่คนดูมากสุด</h2></div></div><div class="pad">';
foreach ($topPages as $r) {
    echo '<div class="bar-row"><span>' . e(PAGE_TEXTS[$r['page']]['label'] ?? ['login' => 'เข้าสู่ระบบ', 'certificates' => 'เกียรติบัตร'][$r['page']] ?? $r['page']) . '</span><meter min="0" max="' . $maxTop . '" value="' . (int) $r['v'] . '"></meter><b>' . number_format((int) $r['v']) . '</b></div>';
}
if (!$topPages) {
    echo '<p class="muted">ยังไม่มีข้อมูลการเข้าชม</p>';
}
echo '</div></section></div><div class="cols home-last">'
    . '<section class="panel c-people"><div class="band slim"><span class="band-ic">' . ui_icon('users', 22) . '</span><div class="band-t"><h2>ผู้ลงทะเบียนล่าสุด</h2></div><div class="band-r"><a href="' . e(a_url(['a' => 'members'])) . '">ดูทั้งหมด</a></div></div><ul class="last">';
foreach ($lastMembers as $r) {
    echo '<li><span><b>' . e(trim($r['first_name_th'] . ' ' . $r['last_name_th'])) . '</b>' . e($r['organization']) . '</span><time>' . e(thai_datetime_short((string) $r['created_at'])) . '</time></li>';
}
echo ($lastMembers === [] ? '<li class="muted">ยังไม่มีผู้ลงทะเบียน</li>' : '')
    . '</ul></section><section class="panel c-none"><div class="band slim"><span class="band-ic">' . ui_icon('mail', 22) . '</span><div class="band-t"><h2>ข้อความล่าสุด</h2></div><div class="band-r"><a href="' . e(a_url(['a' => 'messages'])) . '">ดูทั้งหมด</a></div></div><ul class="last">';
foreach ($lastMessages as $r) {
    echo '<li><span><a href="' . e(a_url(['a' => 'message', 'id' => $r['id']])) . '">' . e($r['subject'] ?: '(ไม่มีหัวข้อ)') . '</a>' . e($r['name']) . ($r['is_read'] ? '' : ' · <em>ยังไม่อ่าน</em>') . '</span><time>' . e(thai_datetime_short((string) $r['created_at'])) . '</time></li>';
}
echo ($lastMessages === [] ? '<li class="muted">ยังไม่มีข้อความ</li>' : '') . '</ul></section></div>';
admin_layout_end();

<?php
declare(strict_types=1);

/**
 * หน้าหลังบ้าน: จัดการเช็กอินกิจกรรมด้วย QR Code, เกณฑ์ผ่านงานตามประเภทผู้เข้าร่วม และสรุปสิทธิ์เกียรติบัตร
 * (ไม่ใช้ inline style / inline script ตาม CSP ของหลังบ้าน)
 */

function checkins_post(string $action): never
{
    if ($action === 'checkin_criteria_save') {
        $mins = [];
        foreach (array_keys(checkin_participant_types()) as $type) {
            $mins[$type] = isset($_POST['min_' . $type]) ? (int) $_POST['min_' . $type] : 0;
        }
        checkin_save_criteria($mins);
        audit_log('update', 'settings', 0, 'เกณฑ์เช็กอินกิจกรรม');
        flash_set('ok', 'บันทึกเกณฑ์จำนวนกิจกรรมขั้นต่ำเรียบร้อยแล้ว');
        a_redirect(['a' => 'checkins']);
    }

    if ($action === 'checkin_activity_save') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $res = checkin_activity_save($id, [
            'title'           => $_POST['title'] ?? '',
            'code'            => $_POST['code'] ?? '',
            'short_code'      => $_POST['short_code'] ?? '',
            'venue'           => $_POST['venue'] ?? '',
            'location'        => $_POST['location'] ?? '',
            'description'     => $_POST['description'] ?? '',
            'mandatory_types' => $_POST['mandatory_types'] ?? [],
            'is_active'       => isset($_POST['is_active']) ? 1 : 0,
            'sort_order'      => isset($_POST['sort_order']) ? (int) $_POST['sort_order'] : 0,
        ]);
        if (!$res['ok']) {
            $_SESSION['checkin_form_old'] = $_POST;
            flash_set('error', $res['error']);
            a_redirect(array_filter(['a' => 'checkin_edit', 'id' => $id ?: null]));
        }
        unset($_SESSION['checkin_form_old']);
        audit_log($id > 0 ? 'update' : 'create', 'checkins', $res['id'], clean_text($_POST['title'] ?? '', 200));
        flash_set('ok', $id > 0 ? 'บันทึกการแก้ไขกิจกรรมแล้ว' : 'สร้างกิจกรรมและ QR Code เรียบร้อยแล้ว');
        a_redirect(['a' => 'checkin_qr', 'id' => $res['id']]);
    }

    if ($action === 'checkin_activity_toggle') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        if (checkin_activity_toggle($id)) {
            audit_log('update', 'checkins', $id, 'เปลี่ยนสถานะกิจกรรม #' . $id);
            flash_set('ok', 'เปลี่ยนสถานะการเปิดรับเช็กอินแล้ว');
        }
        a_redirect(['a' => 'checkins']);
    }

    if ($action === 'checkin_activity_move') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $dir = ($_POST['dir'] ?? '') === 'up' ? 'up' : 'down';
        checkin_activity_move($id, $dir);
        a_redirect(['a' => 'checkins']);
    }

    if ($action === 'checkin_activity_delete') {
        $id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
        $old = checkin_activity_by_id($id);
        if ($old !== null && checkin_activity_delete($id)) {
            audit_log('delete', 'checkins', $id, (string) ($old['title'] ?? ''));
            flash_set('ok', 'ลบกิจกรรมและประวัติเช็กอินของกิจกรรมนี้แล้ว');
        }
        a_redirect(['a' => 'checkins']);
    }

    if ($action === 'checkin_member_save') {
        $regId = isset($_POST['reg_id']) ? (int) $_POST['reg_id'] : 0;
        $selected = is_array($_POST['activity_ids'] ?? null) ? $_POST['activity_ids'] : [];
        $res = checkin_admin_set_member_activities($regId, $selected);
        if (!$res['ok']) {
            flash_set('error', $res['error']);
            a_redirect(['a' => 'checkins']);
        }
        $summary = 'เพิ่ม ' . $res['added'] . ' / ลบ ' . $res['removed'] . ' กิจกรรม';
        if ($res['added'] > 0 || $res['removed'] > 0) {
            audit_log('update', 'checkins', $regId, 'แก้ไขเช็กอินสมาชิก #' . $regId . ' (' . $summary . ')');
            flash_set('ok', 'บันทึกการเช็กอินของสมาชิกแล้ว (' . $summary . ')');
        } else {
            flash_set('ok', 'ไม่มีการเปลี่ยนแปลงรายการเช็กอิน');
        }
        a_redirect(['a' => 'checkin_member', 'id' => $regId]);
    }

    a_redirect(['a' => 'checkins']);
}

function checkins_csv_cell(mixed $value): string
{
    $s = (string) $value;
    if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
        return "'" . $s;
    }
    return $s;
}

function checkins_page(string $action, string $user): void
{
    checkin_ensure_schema();

    if ($action === 'checkin_qr_svg' || $action === 'checkin_qr_download') {
        $id = (int) ($_GET['id'] ?? 0);
        $act = checkin_activity_by_id($id);
        if ($act === null) {
            http_response_code(404);
            exit('Not found');
        }
        $fmt = $action === 'checkin_qr_svg'
            ? 'svg'
            : strtolower(is_string($_GET['fmt'] ?? null) ? $_GET['fmt'] : 'svg');
        if (!in_array($fmt, ['png', 'svg', 'pdf'], true)) {
            $fmt = 'svg';
        }
        $url = checkin_activity_qr_url($act);
        $safeFile = preg_replace('/[^A-Za-z0-9_-]/', '', (string) $act['code']) ?: ('activity-' . $id);
        if ($fmt === 'svg') {
            header('Content-Type: image/svg+xml; charset=utf-8');
            header('Content-Disposition: attachment; filename="qr-' . $safeFile . '.svg"');
            echo qrcode_poster_svg(
                $url,
                (string) ($act['title'] ?? ''),
                checkin_activity_place($act),
                (string) ($act['short_code'] ?? ''),
                640
            );
        } elseif ($fmt === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="qr-' . $safeFile . '.pdf"');
            echo qrcode_pdf($url, (string) ($act['short_code'] ?? ''), (string) ($act['code'] ?? ''));
        } else {
            header('Content-Type: image/png');
            header('Content-Disposition: attachment; filename="qr-' . $safeFile . '.png"');
            echo qrcode_png($url, 14);
        }
        exit;
    }

    if ($action === 'checkin_csv') {
        $typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
        $statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
        $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        $rows = checkin_admin_member_summary($typeFilter, $statusFilter, $q);
        $types = checkin_participant_types();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="activity-checkins-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['ID', 'ชื่อ-นามสกุล', 'อีเมล', 'หน่วยงาน', 'ประเภทผู้เข้าร่วม', 'เช็กอินแล้ว', 'เกณฑ์ขั้นต่ำ', 'กิจกรรมบังคับที่ผ่าน', 'กิจกรรมบังคับทั้งหมด', 'สิทธิ์เกียรติบัตร'], ',', '"', '');
            foreach ($rows as $r) {
                $name = trim(implode(' ', array_filter([
                    registration_title_label((string) ($r['title_code'] ?? '')),
                    (string) ($r['first_name_th'] ?? ''),
                    (string) ($r['last_name_th'] ?? ''),
                ])));
                fputcsv($out, array_map('checkins_csv_cell', [
                    (int) $r['id'],
                    $name,
                    (string) ($r['email'] ?? ''),
                    (string) ($r['organization'] ?? ''),
                    $types[(string) $r['participant_type']] ?? (string) $r['participant_type'],
                    (int) $r['completed_count'],
                    (int) $r['min_required'],
                    (int) $r['mandatory_done'],
                    (int) $r['mandatory_total'],
                    !empty($r['passed']) ? 'ผ่านเกณฑ์' : 'ยังไม่ครบ',
                ]), ',', '"', '');
            }
            fclose($out);
        }
        exit;
    }

    if ($action === 'checkin_edit') {
        checkins_edit_page($user);
        return;
    }

    if ($action === 'checkin_qr') {
        checkins_qr_page($user);
        return;
    }

    if ($action === 'checkin_member') {
        checkins_member_page($user);
        return;
    }

    checkins_list_page($user);
}

function checkins_list_page(string $user): void
{
    $types = checkin_participant_types();
    $criteria = checkin_criteria();
    $activities = checkin_admin_activity_stats();
    $typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    $statusFilter = is_string($_GET['status'] ?? null) ? $_GET['status'] : '';
    $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    $members = checkin_admin_member_summary($typeFilter, $statusFilter, $q);

    $passedCount = 0;
    foreach ($members as $m) {
        if (!empty($m['passed'])) {
            $passedCount++;
        }
    }

    admin_layout_start('เช็กอินกิจกรรม (QR)', $user, 'checkins');

    // 1. ตั้งค่าเกณฑ์จำนวนกิจกรรมขั้นต่ำแยกตามประเภทผู้เข้าร่วม
    $createBtn = '<a class="btn gold" href="' . e(a_url(['a' => 'checkin_edit'])) . '">' . ui_icon('plus', 17) . 'สร้างกิจกรรม / QR ใหม่</a>';
    echo '<section class="panel">'
        . ui_band('ticket', 'เช็กอินกิจกรรม (QR Code) และเกณฑ์เกียรติบัตร', 'กำหนดจำนวนกิจกรรมขั้นต่ำแยกตามประเภทผู้เข้าร่วม (ไม่รวมแบบกลุ่ม) และสร้างป้าย QR สำหรับจุดกิจกรรม', $createBtn)
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'checkin_criteria_save'])) . '">' . csrf_field();

    foreach ($types as $code => $label) {
        $val = $criteria[$code] ?? 0;
        echo '<div class="frow"><label for="min_' . e($code) . '">เกณฑ์ขั้นต่ำ: ' . e($label) . '</label>'
            . '<div><input id="min_' . e($code) . '" name="min_' . e($code) . '" type="number" min="0" max="99" required value="' . $val . '">'
            . '<p class="hint">จำนวนกิจกรรมขั้นต่ำที่ต้องเช็กอิน (และต้องผ่านกิจกรรมบังคับของประเภทนี้ครบทุกข้อ)</p></div></div>';
    }
    echo '<div class="actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกเกณฑ์ผ่านงาน</button></div>'
        . '</form></section>';

    // 2. รายการกิจกรรม QR
    $actTotal = count($activities);
    echo '<section class="panel">'
        . ui_band('star', 'รายการกิจกรรมและป้าย QR Code', 'ทั้งหมด ' . number_format($actTotal) . ' กิจกรรม · คลิกป้ายสถานะเพื่อเปิด/ปิดรับสแกน หรือกดลูกศรขึ้น/ลงเพื่อจัดลำดับ', $createBtn)
        . '<div class="scroll"><table class="grid-table"><thead><tr>'
        . '<th class="c">#</th><th>ชื่อกิจกรรม</th><th>รหัส QR / รหัสสั้น</th><th>กิจกรรมบังคับสำหรับ</th><th class="c">เช็กอิน</th><th class="c">สถานะ</th><th class="c">ลำดับ</th><th class="c">จัดการ</th>'
        . '</tr></thead><tbody>';
    foreach ($activities as $i => $act) {
        $aid = (int) $act['id'];
        $mv = '';
        foreach (['up' => ['arrow-up', 'เลื่อนขึ้น', $i === 0], 'down' => ['arrow-down', 'เลื่อนลง', $i === $actTotal - 1]] as $dir => [$ic, $tip, $off]) {
            $mv .= '<form method="post" class="inl" action="' . e(a_url(['a' => 'checkin_activity_move'])) . '">' . csrf_field()
                . '<input type="hidden" name="id" value="' . $aid . '">'
                . '<input type="hidden" name="dir" value="' . $dir . '">'
                . '<button class="mv" type="submit" title="' . $tip . '" aria-label="' . $tip . '"' . ($off ? ' disabled' : '') . '>' . ui_icon($ic, 16) . '</button></form>';
        }
        $mandTypes = checkin_parse_mandatory_types((string) ($act['mandatory_types'] ?? ''));
        $mandLabels = [];
        foreach ($mandTypes as $mt) {
            $mandLabels[] = $types[$mt] ?? $mt;
        }
        $isActive = (int) $act['is_active'] === 1;
        $place = checkin_activity_place($act);
        $statusBtn = '<form method="post" class="inl" action="' . e(a_url(['a' => 'checkin_activity_toggle'])) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . $aid . '">'
            . '<button class="status ' . ($isActive ? 'on' : 'off') . '" type="submit" title="คลิกเพื่อเปลี่ยนสถานะ"><i></i>'
            . ($isActive ? 'เปิดรับสแกน' : 'ปิดอยู่') . '</button></form>';
        echo '<tr>'
            . '<td class="c">' . ($i + 1) . '</td>'
            . '<td><b>' . e((string) $act['title']) . '</b>'
            . ($place !== '' ? '<br><small>' . e($place) . '</small>' : '') . '</td>'
            . '<td class="nowrap"><code>' . e((string) $act['code']) . '</code><br><small>รหัสสั้น: <b>' . e((string) $act['short_code']) . '</b></small></td>'
            . '<td>' . ($mandLabels !== [] ? e(implode(', ', $mandLabels)) : '<small>กิจกรรมเลือก (ไม่บังคับ)</small>') . '</td>'
            . '<td class="c nowrap"><span class="pill">' . ui_icon('users', 14) . ' ' . number_format((int) ($act['checkin_count'] ?? 0)) . '</span></td>'
            . '<td class="c nowrap">' . $statusBtn . '</td>'
            . '<td class="c mvcell">' . $mv . '</td>'
            . '<td class="c act nowrap">'
            . '<a class="mini navy" href="' . e(a_url(['a' => 'checkin_qr', 'id' => $aid])) . '">' . ui_icon('eye', 15) . 'ป้าย QR</a> '
            . '<a class="mini gold" href="' . e(a_url(['a' => 'checkin_edit', 'id' => $aid])) . '">' . ui_icon('edit', 15) . 'แก้ไข</a> '
            . '<form method="post" class="inl" action="' . e(a_url(['a' => 'checkin_activity_delete'])) . '">' . csrf_field()
            . '<input type="hidden" name="id" value="' . $aid . '">'
            . '<button class="mini red" type="submit">' . ui_icon('trash', 15) . 'ลบ</button></form>'
            . '</td></tr>';
    }
    if ($activities === []) {
        echo '<tr><td colspan="8" class="empty">ยังไม่มีกิจกรรม QR · กดปุ่ม "สร้างกิจกรรม / QR ใหม่" ด้านบนเพื่อเริ่มต้น</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>ทั้งหมด ' . number_format($actTotal) . ' กิจกรรม</span></div></section>';

    // 3. รายชื่อผู้เข้าร่วมและสิทธิ์เกียรติบัตร
    $csvUrl = a_url(array_filter(['a' => 'checkin_csv', 'type' => $typeFilter, 'status' => $statusFilter, 'q' => $q]));
    $csvBtn = '<a class="btn gold" href="' . e($csvUrl) . '">' . ui_icon('file', 17) . 'ดาวน์โหลด CSV</a>';
    echo '<section class="panel">'
        . ui_band('users', 'สรุปผู้เข้าร่วมและสิทธิ์รับเกียรติบัตร', 'ทั้งหมด ' . number_format(count($members)) . ' คน · ผ่านเกณฑ์แล้ว ' . number_format($passedCount) . ' คน', $csvBtn)
        . '<form method="get" class="search" action="index.php">'
        . '<input type="hidden" name="a" value="checkins">'
        . '<label for="ck_q">ค้นหา :</label>'
        . '<input id="ck_q" type="search" name="q" value="' . e($q) . '" placeholder="ชื่อ อีเมล หรือหน่วยงาน" maxlength="100">'
        . '<label class="sr-only" for="ck_type">ประเภทผู้เข้าร่วม</label>'
        . '<select id="ck_type" name="type" class="pubsel fsel"><option value="">ทุกประเภท (ไม่รวมกลุ่ม)</option>';
    foreach ($types as $code => $label) {
        echo '<option value="' . e($code) . '"' . ($typeFilter === $code ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select>'
        . '<label class="sr-only" for="ck_status">สถานะเกียรติบัตร</label>'
        . '<select id="ck_status" name="status" class="pubsel fsel">'
        . '<option value="">ทุกสถานะ</option>'
        . '<option value="passed"' . ($statusFilter === 'passed' ? ' selected' : '') . '>ผ่านเกณฑ์รับเกียรติบัตร</option>'
        . '<option value="pending"' . ($statusFilter === 'pending' ? ' selected' : '') . '>ยังไม่ครบเกณฑ์</option>'
        . '</select>'
        . '<button class="btn navy" type="submit">' . ui_icon('search', 17) . 'ค้นหา</button>'
        . ($q !== '' || $typeFilter !== '' || $statusFilter !== '' ? '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">ล้างตัวกรอง</a>' : '')
        . '</form>'
        . '<div class="scroll"><table class="grid-table"><thead><tr>'
        . '<th>ชื่อ–นามสกุล / ติดต่อ</th><th>ประเภทผู้เข้าร่วม</th><th class="c">เช็กอินแล้ว</th><th class="c">กิจกรรมบังคับ</th><th class="c">สิทธิ์เกียรติบัตร</th><th class="c">จัดการ</th>'
        . '</tr></thead><tbody>';
    foreach ($members as $m) {
        $name = trim(implode(' ', array_filter([
            registration_title_label((string) ($m['title_code'] ?? '')),
            (string) ($m['first_name_th'] ?? ''),
            (string) ($m['last_name_th'] ?? ''),
        ])));
        $tCode = (string) ($m['participant_type'] ?? '');
        echo '<tr>'
            . '<td><b>' . e($name !== '' ? $name : (string) $m['email']) . '</b><br><small>' . e((string) $m['email'])
            . ((string) ($m['organization'] ?? '') !== '' ? ' · ' . e((string) $m['organization']) : '') . '</small></td>'
            . '<td><span class="pill">' . e($types[$tCode] ?? $tCode) . '</span></td>'
            . '<td class="c nowrap"><b>' . (int) $m['completed_count'] . '</b> / ' . (int) $m['min_required'] . '</td>'
            . '<td class="c nowrap">' . (int) $m['mandatory_done'] . ' / ' . (int) $m['mandatory_total'] . '</td>'
            . '<td class="c nowrap">' . (!empty($m['passed']) ? '<span class="pill ok">ผ่านเกณฑ์</span>' : '<span class="pill">ยังไม่ครบ</span>') . '</td>'
            . '<td class="c act nowrap"><a class="mini gold" href="' . e(a_url(['a' => 'checkin_member', 'id' => (int) $m['id']])) . '">' . ui_icon('edit', 15) . 'แก้ไขเช็กอิน</a></td>'
            . '</tr>';
    }
    if ($members === []) {
        echo '<tr><td colspan="6" class="empty">ไม่พบข้อมูลผู้เข้าร่วมตามเงื่อนไขที่เลือก</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . number_format(count($members)) . ' รายการ · ผ่านเกณฑ์ ' . number_format($passedCount) . ' คน</span></div></section>';

    admin_layout_end();
}

function checkins_edit_page(string $user): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $act = $id > 0 ? checkin_activity_by_id($id) : null;
    if ($id > 0 && $act === null) {
        flash_set('error', 'ไม่พบกิจกรรมที่ต้องการแก้ไข');
        a_redirect(['a' => 'checkins']);
    }
    $old = is_array($_SESSION['checkin_form_old'] ?? null) ? $_SESSION['checkin_form_old'] : null;
    unset($_SESSION['checkin_form_old']);

    $types = checkin_participant_types();
    $venues = checkin_venue_options();

    $titleValue = $old !== null ? (string) ($old['title'] ?? '') : (string) ($act['title'] ?? '');
    $tokenValue = $act !== null
        ? (string) $act['code']
        : ($old !== null && trim((string) ($old['code'] ?? '')) !== '' ? (string) $old['code'] : checkin_generate_code());
    $shortValue = $old !== null
        ? (string) ($old['short_code'] ?? '')
        : ($act !== null ? (string) $act['short_code'] : checkin_generate_short_code());
    $venueValue = $old !== null ? (string) ($old['venue'] ?? '') : (string) ($act['venue'] ?? '');
    if ($venueValue !== '' && !in_array($venueValue, $venues, true)) {
        $venues[] = $venueValue;
    }
    $locationValue = $old !== null ? (string) ($old['location'] ?? '') : (string) ($act['location'] ?? '');
    $descValue = $old !== null ? (string) ($old['description'] ?? '') : (string) ($act['description'] ?? '');
    $mandSelected = $old !== null
        ? checkin_parse_mandatory_types(implode(',', is_array($old['mandatory_types'] ?? null) ? array_map('strval', $old['mandatory_types']) : []))
        : ($act !== null ? checkin_parse_mandatory_types((string) ($act['mandatory_types'] ?? '')) : []);
    $activeChecked = $old !== null ? isset($old['is_active']) : ($act === null || (int) $act['is_active'] === 1);

    $backBtn = '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">' . ui_icon('back', 16) . 'กลับรายการ</a>';
    admin_layout_start($id > 0 ? 'แก้ไขกิจกรรม QR' : 'สร้างกิจกรรม QR ใหม่', $user, 'checkins');
    echo '<section class="panel">'
        . ui_band('ticket', $id > 0 ? 'แก้ไขกิจกรรม QR' : 'สร้างกิจกรรม / ป้าย QR ใหม่', 'รหัส QR (Token) ระบบสร้างและล็อกให้อัตโนมัติ ส่วนรหัสสั้นสามารถปรับแก้ให้จำง่ายเองได้', $backBtn)
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'checkin_activity_save'])) . '">' . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<div class="frow"><label for="title">ชื่อกิจกรรม (ชื่อ QR) <span class="req">*</span></label><div><input id="title" name="title" required maxlength="200" value="' . e($titleValue) . '" placeholder="เช่น พิธีเปิดงาน / บูธนิทรรศการโซน A"></div></div>'
        . '<div class="frow"><label for="code">รหัส QR (Token)</label><div><input id="code" name="code" class="readonly-input" readonly value="' . e($tokenValue) . '"></div></div>'
        . '<div class="frow"><label for="short_code">รหัสสั้น (สำหรับพิมพ์กรอก) <span class="req">*</span></label><div><input id="short_code" name="short_code" required maxlength="16" value="' . e($shortValue) . '" placeholder="เช่น AB12CD"></div></div>'
        . '<div class="frow"><label for="venue">สถานที่ <span class="req">*</span></label><div><select id="venue" name="venue" class="ck-select" required>'
        . '<option value="">เลือกสถานที่...</option>';
    foreach ($venues as $v) {
        echo '<option value="' . e($v) . '"' . ($venueValue === $v ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    echo '</select></div></div>'
        . '<div class="frow"><label for="location">ห้อง / โซน</label><div><input id="location" name="location" maxlength="200" value="' . e($locationValue) . '" placeholder="เช่น หอประชุมใหญ่ ชั้น 1, โซน A บูธ 12"></div></div>'
        . '<div class="frow"><label for="description">คำอธิบายเพิ่มเติม</label><div><textarea id="description" name="description" rows="3" maxlength="500">' . e($descValue) . '</textarea></div></div>'
        . '<div class="frow"><label>กิจกรรมบังคับสำหรับประเภท</label><div class="ck-box">'
        . '<p class="ck-desc"><b>ช่องนี้ใช้กำหนดว่าผู้เข้าร่วมประเภทใด "จำเป็นต้อง" เช็กอินกิจกรรมนี้จึงจะผ่านเกณฑ์รับเกียรติบัตร</b> หากไม่ติ๊กเลือกเลย กิจกรรมนี้จะเป็นกิจกรรมเลือก (ยังนับรวมในจำนวนกิจกรรมขั้นต่ำได้ตามปกติ)</p>'
        . '<div class="ck-list">';
    foreach ($types as $code => $label) {
        $checked = in_array($code, $mandSelected, true) ? ' checked' : '';
        echo '<label class="ck-item"><input type="checkbox" name="mandatory_types[]" value="' . e($code) . '"' . $checked . '><span>' . e($label) . '</span></label>';
    }
    echo '</div></div></div>'
        . '<div class="frow"><label for="is_active">สถานะ</label><div class="ck-box">'
        . '<label class="switch"><input id="is_active" type="checkbox" name="is_active" value="1"' . ($activeChecked ? ' checked' : '') . '>'
        . '<span class="track" aria-hidden="true"></span>'
        . '<span class="sw-on"><b>เปิดรับการสแกนเช็กอิน</b><small>ผู้เข้าร่วมสามารถสแกนป้าย QR หรือกรอกรหัสสั้นของกิจกรรมนี้ได้ทันที</small></span>'
        . '<span class="sw-off"><b>ปิดรับการสแกนชั่วคราว</b><small>เมื่อมีคนสแกน ระบบจะแจ้งว่ากิจกรรมนี้ปิดรับเช็กอินแล้ว</small></span>'
        . '</label></div></div>'
        . '<div class="actions"><button class="btn gold" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกและดูป้าย QR</button></div>'
        . '</form></section>';
    admin_layout_end();
}

function checkins_qr_page(string $user): void
{
    $id = (int) ($_GET['id'] ?? 0);
    $act = checkin_activity_by_id($id);
    if ($act === null) {
        flash_set('error', 'ไม่พบกิจกรรมนี้');
        a_redirect(['a' => 'checkins']);
    }
    $qrUrl = checkin_activity_qr_url($act);
    $qrImg = qrcode_data_uri($qrUrl, 320);
    $place = checkin_activity_place($act);
    $types = checkin_participant_types();
    $mandLabels = [];
    foreach (checkin_parse_mandatory_types((string) ($act['mandatory_types'] ?? '')) as $mt) {
        $mandLabels[] = $types[$mt] ?? $mt;
    }

    $rightBtns = '<a class="btn ghost" href="' . e(a_url(['a' => 'checkin_edit', 'id' => $id])) . '">' . ui_icon('edit', 16) . 'แก้ไข</a> '
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">' . ui_icon('back', 16) . 'กลับรายการ</a>';
    admin_layout_start('ป้าย QR: ' . (string) $act['title'], $user, 'checkins');
    echo '<section class="panel">'
        . ui_band('ticket', 'ป้าย QR Code สำหรับพิมพ์ติดหน้าจุดกิจกรรม', 'เลือกชนิดไฟล์ที่ต้องการดาวน์โหลด (PNG / SVG / PDF) เพื่อนำไปพิมพ์หรือใช้งาน', $rightBtns)
        . '<div class="qr-poster">'
        . '<h2>' . e((string) $act['title']) . '</h2>'
        . ($place !== '' ? '<p class="qr-place">' . e($place) . '</p>' : '')
        . '<img class="qr-img" src="' . e($qrImg) . '" width="280" height="280" alt="QR Code ' . e((string) $act['title']) . '">'
        . '<form method="get" action="index.php" class="qr-dl-form">'
        . '<input type="hidden" name="a" value="checkin_qr_download">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<label class="sr-only" for="qr_fmt">เลือกชนิดไฟล์</label>'
        . '<select id="qr_fmt" name="fmt" class="ck-select">'
        . '<option value="svg">ป้ายเวกเตอร์ SVG (.svg · มีชื่อกิจกรรมภาษาไทย)</option>'
        . '<option value="png">ไฟล์รูปภาพ PNG (.png)</option>'
        . '<option value="pdf">ไฟล์ PDF A4 (.pdf)</option>'
        . '</select>'
        . '<button type="submit" class="btn gold">' . ui_icon('file', 17) . 'ดาวน์โหลด</button>'
        . '<button type="button" class="btn navy" data-print-page>' . ui_icon('eye', 17) . 'พิมพ์ป้าย (A4)</button>'
        . '</form>'
        . '<div class="qr-meta">'
        . '<p><strong>รหัสสั้น (กรณีพิมพ์กรอก):</strong> <code>' . e((string) $act['short_code']) . '</code></p>'
        . '<p><strong>รหัส QR:</strong> <code>' . e((string) $act['code']) . '</code></p>'
        . '<p><strong>ลิงก์เช็กอิน:</strong> <a href="' . e($qrUrl) . '" target="_blank" rel="noopener">' . e($qrUrl) . '</a></p>'
        . ($mandLabels !== [] ? '<p><strong>กิจกรรมบังคับสำหรับ:</strong> ' . e(implode(', ', $mandLabels)) . '</p>' : '')
        . '</div></div></section>';
    admin_layout_end();
}

function checkins_member_page(string $user): void
{
    $regId = (int) ($_GET['id'] ?? 0);
    $detail = checkin_admin_member_detail($regId);
    if ($detail === null) {
        flash_set('error', 'ไม่พบสมาชิกที่ต้องการแก้ไข หรือประเภทนี้ไม่รองรับการเช็กอิน');
        a_redirect(['a' => 'checkins']);
    }
    $m = $detail['member'];
    $activities = $detail['activities'];
    $progress = $detail['progress'];
    $types = checkin_participant_types();
    $name = trim(implode(' ', array_filter([
        registration_title_label((string) ($m['title_code'] ?? '')),
        (string) ($m['first_name_th'] ?? ''),
        (string) ($m['last_name_th'] ?? ''),
    ])));
    $displayName = $name !== '' ? $name : (string) $m['email'];
    $typeLabel = $types[(string) $m['participant_type']] ?? (string) $m['participant_type'];

    $backBtn = '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">' . ui_icon('back', 16) . 'กลับหน้าเช็กอิน</a>';
    admin_layout_start('แก้ไขเช็กอิน: ' . $displayName, $user, 'checkins');

    echo '<section class="panel">'
        . ui_band('users', 'แก้ไขการเช็กอินของสมาชิก', $displayName . ' · ' . $typeLabel, $backBtn)
        . '<div class="pad">'
        . '<div class="ck-member-summary">'
        . '<div><b>' . e($displayName) . '</b><br><small>' . e((string) $m['email'])
        . ((string) ($m['organization'] ?? '') !== '' ? ' · ' . e((string) $m['organization']) : '') . '</small></div>'
        . '<div class="ck-member-stats">'
        . '<span class="pill">เช็กอินแล้ว ' . (int) $progress['completed_count'] . ' / ' . (int) $progress['min_required'] . ' กิจกรรม</span> '
        . ((int) $progress['mandatory_total'] > 0 ? '<span class="pill">บังคับ ' . (int) $progress['mandatory_completed'] . ' / ' . (int) $progress['mandatory_total'] . '</span> ' : '')
        . (!empty($progress['passed']) ? '<span class="pill ok">ผ่านเกณฑ์เกียรติบัตร</span>' : '<span class="pill">ยังไม่ครบเกณฑ์</span>')
        . '</div></div></div>';

    echo '<form method="post" class="form" action="' . e(a_url(['a' => 'checkin_member_save'])) . '">' . csrf_field()
        . '<input type="hidden" name="reg_id" value="' . $regId . '">'
        . '<div class="frow"><label>รายการกิจกรรมทั้งหมด (' . count($activities) . ' กิจกรรม)</label><div class="ck-box">'
        . '<p class="ck-desc"><b>ติ๊กถูก</b> เพื่อเพิ่มการเข้าร่วมกิจกรรม หรือ <b>เอาติ๊กออก</b> เพื่อยกเลิกการเช็กอินของสมาชิกคนนี้ แล้วกดบันทึกด้านล่าง</p>';

    if ($activities === []) {
        echo '<p class="muted">ยังไม่มีกิจกรรมในระบบ</p>';
    } else {
        echo '<div class="ck-list">';
        foreach ($activities as $act) {
            $checked = !empty($act['checked_in']) ? ' checked' : '';
            $methodLabel = match ((string) ($act['method'] ?? '')) {
                'admin'  => 'แอดมินบันทึก',
                'manual' => 'กรอกรหัสสั้น',
                default  => 'สแกน QR',
            };
            $statusText = !empty($act['checked_in'])
                ? 'เช็กอินแล้ว · ' . thai_datetime_short((string) $act['checked_in_at']) . ' (' . $methodLabel . ')'
                : 'ยังไม่ได้เช็กอิน';
            echo '<label class="ck-item">'
                . '<input type="checkbox" name="activity_ids[]" value="' . (int) $act['id'] . '"' . $checked . '>'
                . '<span class="ck-item-main">'
                . '<span>' . e((string) $act['title'])
                . (!empty($act['is_mandatory']) ? ' <span class="pill">บังคับ</span>' : '')
                . (empty($act['is_active']) ? ' <span class="pill">ปิดรับสแกน</span>' : '')
                . '</span>'
                . ((string) ($act['place'] ?? '') !== '' ? '<small>' . e((string) $act['place']) . '</small>' : '')
                . '</span>'
                . '<span class="ck-item-meta">' . e($statusText) . '</span>'
                . '</label>';
        }
        echo '</div>';
    }

    echo '</div></div>'
        . '<div class="actions">'
        . '<button class="btn gold" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกการเช็กอินของสมาชิก</button>'
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">ยกเลิก</a>'
        . '</div></form></section>';

    admin_layout_end();
}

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

/**
 * สร้างชื่อไฟล์ดาวน์โหลดจากชื่อกิจกรรม (รองรับภาษาไทยตามมาตรฐาน RFC 5987)
 *
 * @return array{base: string, utf8: string, ascii: string, header: string}
 */
function checkins_download_filename(string $title, string $fallbackCode, string $ext): array
{
    $clean = trim($title);
    // ลบอักขระต้องห้ามของชื่อไฟล์ใน Windows/macOS/Linux
    $clean = (string) preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]+/u', ' ', $clean);
    $clean = (string) preg_replace('/\s+/u', '-', trim($clean));
    $clean = trim($clean, " .-_");
    if ($clean !== '') {
        $clean = trim(mb_substr($clean, 0, 80, 'UTF-8'), " .-_");
    }
    $asciiFallback = preg_replace('/[^A-Za-z0-9_-]/', '', $fallbackCode) ?: 'activity-qr';
    $base = $clean !== '' ? $clean : ('qr-' . $asciiFallback);
    $utf8 = $base . '.' . $ext;
    $ascii = preg_replace('/[^A-Za-z0-9._-]/', '', $base);
    if ($ascii === '' || $ascii === null) {
        $ascii = 'qr-' . $asciiFallback;
    }
    $ascii .= '.' . $ext;
    $header = 'attachment; filename="' . $ascii . '"; filename*=UTF-8\'\'' . rawurlencode($utf8);
    return ['base' => $base, 'utf8' => $utf8, 'ascii' => $ascii, 'header' => $header];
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
        $fallbackCode = (string) ($act['code'] ?? ('activity-' . $id));
        $fn = checkins_download_filename((string) ($act['title'] ?? ''), $fallbackCode, $fmt);
        if ($fmt === 'svg') {
            header('Content-Type: image/svg+xml; charset=utf-8');
            header('Content-Disposition: ' . $fn['header']);
            echo qrcode_poster_svg(
                $url,
                (string) ($act['title'] ?? ''),
                checkin_activity_place($act),
                (string) ($act['short_code'] ?? ''),
                640
            );
        } elseif ($fmt === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . $fn['header']);
            echo qrcode_pdf($url, (string) ($act['short_code'] ?? ''), (string) ($act['code'] ?? ''));
        } else {
            header('Content-Type: image/png');
            header('Content-Disposition: ' . $fn['header']);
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

    if ($action === 'checkin_activity_csv') {
        $actId = (int) ($_GET['id'] ?? 0);
        $typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
        $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
        $detail = checkin_admin_activity_detail($actId, $typeFilter, $q);
        if ($detail === null) {
            http_response_code(404);
            exit('Not found');
        }
        $act = $detail['activity'];
        $types = checkin_participant_types();
        $safeCode = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($act['code'] ?? '')) ?: ('activity-' . $actId);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="checkin-' . $safeCode . '-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['ID สมาชิก', 'ชื่อ-นามสกุล', 'อีเมล', 'หน่วยงาน', 'ประเภทผู้เข้าร่วม', 'เวลาเช็กอิน', 'ช่องทาง'], ',', '"', '');
            foreach ($detail['attendees'] as $r) {
                $name = trim(implode(' ', array_filter([
                    registration_title_label((string) ($r['title_code'] ?? '')),
                    (string) ($r['first_name_th'] ?? ''),
                    (string) ($r['last_name_th'] ?? ''),
                ])));
                $methodLabel = match ((string) ($r['method'] ?? '')) {
                    'admin'  => 'แอดมินบันทึก',
                    'manual' => 'กรอกรหัสสั้น',
                    default  => 'สแกน QR',
                };
                fputcsv($out, array_map('checkins_csv_cell', [
                    (int) $r['reg_id'],
                    $name,
                    (string) ($r['email'] ?? ''),
                    (string) ($r['organization'] ?? ''),
                    $types[(string) $r['participant_type']] ?? (string) $r['participant_type'],
                    thai_datetime_short((string) ($r['checked_in_at'] ?? '')),
                    $methodLabel,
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

    if ($action === 'checkin_activity_detail') {
        checkins_activity_detail_page($user);
        return;
    }

    if ($action === 'checkin_dashboard') {
        checkins_dashboard_page($user);
        return;
    }

    if ($action === 'checkin_dashboard_csv') {
        $data = checkin_admin_analytics($_GET);
        $types = checkin_participant_types();
        $catLabels = registration_participant_categories();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="checkin-analytics-' . date('Ymd-His') . '.csv"');
        echo "\xEF\xBB\xBF";
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['เวลาเช็กอิน', 'ชื่อ-นามสกุล', 'อีเมล', 'หน่วยงาน', 'ประเภทผู้เข้าร่วม', 'กิจกรรม', 'สถานที่', 'ช่องทาง'], ',', '"', '');
            foreach ($data['records'] as $r) {
                $name = trim(implode(' ', array_filter([
                    registration_title_label((string) ($r['title_code'] ?? '')),
                    (string) ($r['first_name_th'] ?? ''),
                    (string) ($r['last_name_th'] ?? ''),
                ])));
                $methodLabel = match ((string) ($r['method'] ?? '')) {
                    'admin'  => 'แอดมินบันทึก',
                    'manual' => 'กรอกรหัสสั้น',
                    default  => 'สแกน QR',
                };
                $catCode = trim((string) ($r['participant_category'] ?? ''));
                $catLabel = $catLabels[$catCode] ?? ($types[(string) $r['participant_type']] ?? (string) $r['participant_type']);
                $place = checkin_activity_place(['venue' => $r['activity_venue'] ?? '', 'location' => $r['activity_location'] ?? '']);
                fputcsv($out, array_map('checkins_csv_cell', [
                    thai_datetime_short((string) ($r['checked_in_at'] ?? '')),
                    $name,
                    (string) ($r['email'] ?? ''),
                    (string) ($r['organization'] ?? ''),
                    $catLabel,
                    (string) ($r['activity_title'] ?? ''),
                    $place,
                    $methodLabel,
                ]), ',', '"', '');
            }
            fclose($out);
        }
        exit;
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

    $dash = checkin_admin_dashboard_stats();
    $passRate = $dash['eligible_members'] > 0
        ? (int) round(($dash['passed_members'] / $dash['eligible_members']) * 100)
        : 0;

    admin_layout_start('เช็กอินกิจกรรม (QR)', $user, 'checkins');

    // 0. สรุปจำนวนผู้เข้าร่วมกิจกรรม (คงไว้เฉพาะ KPI 4 การ์ด)
    $analyticsBtn = '<a class="btn ghost" href="' . e(a_url(['a' => 'checkin_dashboard'])) . '">' . ui_icon('chart', 17) . 'วิเคราะห์ข้อมูล</a>';
    $createBtn = '<a class="btn gold" href="' . e(a_url(['a' => 'checkin_edit'])) . '">' . ui_icon('plus', 17) . 'สร้างกิจกรรม / QR ใหม่</a>';
    echo '<section class="panel">'
        . ui_band('chart', 'สรุปการเข้าร่วมกิจกรรม', 'ภาพรวมจำนวนกิจกรรม ยอดเช็กอิน และสิทธิ์รับเกียรติบัตร', $analyticsBtn)
        . '<div class="ck-kpi-grid">'
        . '<div class="ck-kpi"><span class="ck-kpi-label">กิจกรรมทั้งหมด</span><b class="ck-kpi-val">' . number_format((int) $dash['total_activities']) . '</b><span class="ck-kpi-sub">เปิดรับสแกน ' . number_format((int) $dash['active_activities']) . ' กิจกรรม</span></div>'
        . '<div class="ck-kpi gold"><span class="ck-kpi-label">ยอดเช็กอินสะสม</span><b class="ck-kpi-val">' . number_format((int) $dash['total_checkins']) . '</b><span class="ck-kpi-sub">รวมทุกจุดกิจกรรม (ครั้ง)</span></div>'
        . '<div class="ck-kpi"><span class="ck-kpi-label">ผู้เข้าร่วมที่เช็กอินแล้ว</span><b class="ck-kpi-val">' . number_format((int) $dash['unique_attendees']) . '</b><span class="ck-kpi-sub">จากผู้สมัคร ' . number_format((int) $dash['eligible_members']) . ' คน</span></div>'
        . '<div class="ck-kpi ok"><span class="ck-kpi-label">ผ่านเกณฑ์เกียรติบัตร</span><b class="ck-kpi-val">' . number_format((int) $dash['passed_members']) . '</b><span class="ck-kpi-sub">คิดเป็น ' . $passRate . '% ของผู้สมัครทั้งหมด</span></div>'
        . '</div></section>';

    // 1. รายการกิจกรรม QR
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
        $detailUrl = a_url(['a' => 'checkin_activity_detail', 'id' => $aid]);
        echo '<tr>'
            . '<td class="c">' . ($i + 1) . '</td>'
            . '<td><a class="ck-link-title" href="' . e($detailUrl) . '">' . e((string) $act['title']) . '</a>'
            . ($place !== '' ? '<br><small>' . e($place) . '</small>' : '') . '</td>'
            . '<td class="nowrap"><code>' . e((string) $act['code']) . '</code><br><small>รหัสสั้น: <b>' . e((string) $act['short_code']) . '</b></small></td>'
            . '<td>' . ($mandLabels !== [] ? e(implode(', ', $mandLabels)) : '<small>กิจกรรมเลือก (ไม่บังคับ)</small>') . '</td>'
            . '<td class="c nowrap"><a class="pill" href="' . e($detailUrl) . '" title="คลิกดูรายชื่อผู้เข้าร่วม">' . ui_icon('users', 14) . ' ' . number_format((int) ($act['checkin_count'] ?? 0)) . '</a></td>'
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

    // 2. ตั้งค่าเกณฑ์จำนวนกิจกรรมขั้นต่ำแยกตามประเภทผู้เข้าร่วม
    echo '<section class="panel">'
        . ui_band('ticket', 'ตั้งค่าเกณฑ์ผ่านงานและรับเกียรติบัตร', 'กำหนดจำนวนกิจกรรมขั้นต่ำแยกตามประเภทผู้เข้าร่วม (ไม่รวมแบบกลุ่ม)')
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'checkin_criteria_save'])) . '">' . csrf_field();

    foreach ($types as $code => $label) {
        $val = $criteria[$code] ?? 0;
        echo '<div class="frow"><label for="min_' . e($code) . '">เกณฑ์ขั้นต่ำ: ' . e($label) . '</label>'
            . '<div><input id="min_' . e($code) . '" name="min_' . e($code) . '" type="number" min="0" max="99" required value="' . $val . '">'
            . '<p class="hint">จำนวนกิจกรรมขั้นต่ำที่ต้องเช็กอิน (และต้องผ่านกิจกรรมบังคับของประเภทนี้ครบทุกข้อ)</p></div></div>';
    }
    echo '<div class="actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึกเกณฑ์ผ่านงาน</button></div>'
        . '</form></section>';

    // 3. รายชื่อผู้เข้าร่วมและสิทธิ์เกียรติบัตร (แบ่งหน้า 10 รายการ)
    $mTotal = count($members);
    $mPer = 10;
    $mPages = max(1, (int) ceil($mTotal / $mPer));
    $mPage = min(max(1, (int) ($_GET['p'] ?? 1)), $mPages);
    $mOffset = ($mPage - 1) * $mPer;
    $membersSlice = array_slice($members, $mOffset, $mPer);

    $csvUrl = a_url(array_filter(['a' => 'checkin_csv', 'type' => $typeFilter, 'status' => $statusFilter, 'q' => $q]));
    $csvBtn = '<a class="btn gold" href="' . e($csvUrl) . '">' . ui_icon('file', 17) . 'ดาวน์โหลด CSV</a>';
    echo '<section class="panel">'
        . ui_band('users', 'สรุปผู้เข้าร่วมและสิทธิ์รับเกียรติบัตร', 'ทั้งหมด ' . number_format($mTotal) . ' คน · ผ่านเกณฑ์แล้ว ' . number_format($passedCount) . ' คน', $csvBtn)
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
    foreach ($membersSlice as $m) {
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
    if ($membersSlice === []) {
        echo '<tr><td colspan="6" class="empty">ไม่พบข้อมูลผู้เข้าร่วมตามเงื่อนไขที่เลือก</td></tr>';
    }
    $mBaseParams = array_filter(['a' => 'checkins', 'type' => $typeFilter, 'status' => $statusFilter, 'q' => $q]);
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . ($mTotal ? $mOffset + 1 : 0) . ' - ' . ($mOffset + count($membersSlice)) . ' จากทั้งหมด ' . number_format($mTotal) . ' คน · ผ่านเกณฑ์ ' . number_format($passedCount) . ' คน</span>'
        . ui_pagination($mPage, $mPages, $mBaseParams) . '</div></section>';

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
    $place = checkin_activity_place($act);
    $posterImg = qrcode_poster_data_uri($qrUrl, (string) ($act['title'] ?? ''), $place, (string) ($act['short_code'] ?? ''), 640);
    $dlMeta = checkins_download_filename((string) ($act['title'] ?? ''), (string) ($act['code'] ?? ('activity-' . $id)), 'png');
    $types = checkin_participant_types();
    $mandLabels = [];
    foreach (checkin_parse_mandatory_types((string) ($act['mandatory_types'] ?? '')) as $mt) {
        $mandLabels[] = $types[$mt] ?? $mt;
    }

    $rightBtns = '<a class="btn ghost" href="' . e(a_url(['a' => 'checkin_edit', 'id' => $id])) . '">' . ui_icon('edit', 16) . 'แก้ไข</a> '
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">' . ui_icon('back', 16) . 'กลับรายการ</a>';
    admin_layout_start('ป้าย QR: ' . (string) $act['title'], $user, 'checkins');
    echo '<section class="panel">'
        . ui_band('ticket', 'ป้าย QR Code สำหรับพิมพ์ติดหน้าจุดกิจกรรม', 'ป้ายมีชื่อกิจกรรม สถานที่ และรหัสสั้นครบถ้วน · บันทึกชื่อไฟล์ตามชื่อกิจกรรมอัตโนมัติ', $rightBtns)
        . '<div class="qr-poster">'
        . '<img class="qr-poster-img" data-qr-poster-img src="' . e($posterImg) . '" width="360" height="480" alt="ป้าย QR Code ' . e((string) $act['title']) . '">'
        . '<form method="get" action="index.php" class="qr-dl-form" data-qr-dl-form data-qr-filename="' . e($dlMeta['base']) . '">'
        . '<input type="hidden" name="a" value="checkin_qr_download">'
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<label class="sr-only" for="qr_fmt">เลือกชนิดไฟล์</label>'
        . '<select id="qr_fmt" name="fmt" class="ck-select">'
        . '<option value="png">ไฟล์รูปภาพ PNG (.png · พร้อมชื่อกิจกรรม)</option>'
        . '<option value="svg">ป้ายเวกเตอร์ SVG (.svg · คมชัดทุกขนาด)</option>'
        . '<option value="pdf">ไฟล์ PDF A4 (.pdf)</option>'
        . '</select>'
        . '<button type="submit" class="btn gold">' . ui_icon('file', 17) . 'ดาวน์โหลด</button>'
        . '<button type="button" class="btn navy" data-print-page>' . ui_icon('eye', 17) . 'พิมพ์ป้าย (A4)</button>'
        . '</form>'
        . '<div class="qr-meta">'
        . '<p><strong>ชื่อไฟล์ที่บันทึก:</strong> <code>' . e($dlMeta['base']) . '</code></p>'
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

function checkins_activity_detail_page(string $user): void
{
    $actId = (int) ($_GET['id'] ?? 0);
    $typeFilter = is_string($_GET['type'] ?? null) ? $_GET['type'] : '';
    $q = is_string($_GET['q'] ?? null) ? $_GET['q'] : '';
    $detail = checkin_admin_activity_detail($actId, $typeFilter, $q);
    if ($detail === null) {
        flash_set('error', 'ไม่พบกิจกรรมที่ต้องการดูรายละเอียด');
        a_redirect(['a' => 'checkins']);
    }

    $act = $detail['activity'];
    $attendees = $detail['attendees'];
    $types = checkin_participant_types();
    $place = checkin_activity_place($act);
    $from = (is_string($_GET['from'] ?? null) && $_GET['from'] === 'dashboard') ? 'dashboard' : '';
    $backUrl = $from === 'dashboard' ? a_url(['a' => 'checkin_dashboard']) : a_url(['a' => 'checkins']);
    $backLabel = $from === 'dashboard' ? 'กลับหน้าสรุปแบบละเอียด' : 'กลับหน้าเช็กอิน';
    $csvUrl = a_url(array_filter(['a' => 'checkin_activity_csv', 'id' => $actId, 'type' => $typeFilter, 'q' => $q]));
    $rightBtns = '<a class="btn gold" href="' . e($csvUrl) . '">' . ui_icon('file', 16) . 'ดาวน์โหลด CSV</a> '
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'checkin_qr', 'id' => $actId])) . '">' . ui_icon('eye', 16) . 'ป้าย QR</a> '
        . '<a class="btn ghost" href="' . e($backUrl) . '">' . ui_icon('back', 16) . $backLabel . '</a>';

    admin_layout_start('ผู้เข้าร่วม: ' . (string) $act['title'], $user, 'checkins');

    echo '<section class="panel">'
        . ui_band('chart', (string) $act['title'], ($place !== '' ? $place . ' · ' : '') . 'รหัสสั้น: ' . (string) $act['short_code'] . ' · รหัส QR: ' . (string) $act['code'], $rightBtns)
        . '<div class="ck-kpi-grid">'
        . '<div class="ck-kpi ok"><span class="ck-kpi-label">เช็กอินทั้งหมด</span><b class="ck-kpi-val">' . number_format((int) $detail['total_checkins']) . '</b><span class="ck-kpi-sub">QR ' . (int) $detail['by_method']['qr'] . ' · รหัสสั้น ' . (int) $detail['by_method']['manual'] . ' · แอดมิน ' . (int) $detail['by_method']['admin'] . '</span></div>';
    foreach ($types as $code => $label) {
        echo '<div class="ck-kpi"><span class="ck-kpi-label">' . e($label) . '</span><b class="ck-kpi-val">' . number_format((int) ($detail['by_type'][$code] ?? 0)) . '</b><span class="ck-kpi-sub">คน</span></div>';
    }
    echo '</div>'
        . '<form method="get" class="search" action="index.php">'
        . '<input type="hidden" name="a" value="checkin_activity_detail">'
        . '<input type="hidden" name="id" value="' . $actId . '">'
        . ($from !== '' ? '<input type="hidden" name="from" value="' . e($from) . '">' : '')
        . '<label for="ad_q">ค้นหา :</label>'
        . '<input id="ad_q" type="search" name="q" value="' . e($q) . '" placeholder="ชื่อ–นามสกุล อีเมล หรือหน่วยงาน" maxlength="100">'
        . '<label class="sr-only" for="ad_type">ประเภทผู้เข้าร่วม</label>'
        . '<select id="ad_type" name="type" class="pubsel fsel"><option value="">ทุกประเภท</option>';
    foreach ($types as $code => $label) {
        echo '<option value="' . e($code) . '"' . ($typeFilter === $code ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    $clearParams = ['a' => 'checkin_activity_detail', 'id' => $actId];
    if ($from !== '') {
        $clearParams['from'] = $from;
    }
    echo '</select>'
        . '<button class="btn navy" type="submit">' . ui_icon('search', 17) . 'ค้นหา</button>'
        . ($q !== '' || $typeFilter !== '' ? '<a class="btn ghost" href="' . e(a_url($clearParams)) . '">ล้างตัวกรอง</a>' : '')
        . '</form>'
        . '<div class="scroll"><table class="grid-table"><thead><tr>'
        . '<th class="c">#</th><th>ชื่อ–นามสกุล / ติดต่อ</th><th>ประเภทผู้เข้าร่วม</th><th class="c">เวลาเช็กอิน</th><th class="c">ช่องทาง</th><th class="c">จัดการ</th>'
        . '</tr></thead><tbody>';

    foreach ($attendees as $i => $r) {
        $name = trim(implode(' ', array_filter([
            registration_title_label((string) ($r['title_code'] ?? '')),
            (string) ($r['first_name_th'] ?? ''),
            (string) ($r['last_name_th'] ?? ''),
        ])));
        $tCode = (string) ($r['participant_type'] ?? '');
        $methodLabel = match ((string) ($r['method'] ?? '')) {
            'admin'  => 'แอดมินบันทึก',
            'manual' => 'กรอกรหัสสั้น',
            default  => 'สแกน QR',
        };
        echo '<tr>'
            . '<td class="c">' . ($i + 1) . '</td>'
            . '<td><b>' . e($name !== '' ? $name : (string) $r['email']) . '</b><br><small>' . e((string) $r['email'])
            . ((string) ($r['organization'] ?? '') !== '' ? ' · ' . e((string) $r['organization']) : '') . '</small></td>'
            . '<td><span class="pill">' . e($types[$tCode] ?? $tCode) . '</span></td>'
            . '<td class="c nowrap">' . e(thai_datetime_short((string) ($r['checked_in_at'] ?? ''))) . '</td>'
            . '<td class="c nowrap"><span class="pill">' . e($methodLabel) . '</span></td>'
            . '<td class="c act nowrap"><a class="mini gold" href="' . e(a_url(['a' => 'checkin_member', 'id' => (int) $r['reg_id']])) . '">' . ui_icon('edit', 15) . 'แก้ไขเช็กอิน</a></td>'
            . '</tr>';
    }
    if ($attendees === []) {
        echo '<tr><td colspan="6" class="empty">' . ($q !== '' || $typeFilter !== '' ? 'ไม่พบผู้เข้าร่วมตามเงื่อนไขที่ค้นหา' : 'ยังไม่มีผู้เช็กอินในกิจกรรมนี้') . '</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . number_format(count($attendees)) . ' คน จากทั้งหมด ' . number_format((int) $detail['total_checkins']) . ' คน</span></div></section>';

    admin_layout_end();
}

/**
 * สร้างกราฟโดนัท SVG แบบ Pure PHP (ไม่มี inline style ตาม CSP)
 * @param array<int, array{label:string, count:int, color:string}> $segments
 */
function checkins_donut_svg(array $segments, int $total): string
{
    $r = 44.0;
    $circ = 2 * M_PI * $r;
    $offset = 0.0;
    $circles = '<circle cx="60" cy="60" r="44" fill="none" stroke="#e9eef6" stroke-width="18"/>';
    if ($total > 0) {
        foreach ($segments as $seg) {
            $cnt = (int) $seg['count'];
            if ($cnt <= 0) {
                continue;
            }
            $len = ($cnt / $total) * $circ;
            $circles .= sprintf(
                '<circle cx="60" cy="60" r="44" fill="none" stroke="%s" stroke-width="18" stroke-dasharray="%.2F %.2F" stroke-dashoffset="%.2F" transform="rotate(-90 60 60)"/>',
                e($seg['color']),
                $len,
                max(0.0, $circ - $len),
                -$offset
            );
            $offset += $len;
        }
    }
    return '<svg class="ck-donut-svg" viewBox="0 0 120 120" width="150" height="150" role="img" aria-label="สัดส่วนผู้เข้าร่วมกิจกรรม">'
        . $circles
        . '<text x="60" y="56" text-anchor="middle" font-size="20" font-weight="800" fill="#101f46">' . number_format($total) . '</text>'
        . '<text x="60" y="73" text-anchor="middle" font-size="10" font-weight="700" fill="#55627a">คน</text>'
        . '</svg>';
}

/**
 * แดชบอร์ดวิเคราะห์ข้อมูลการเข้าร่วมกิจกรรมแบบละเอียด (KPIs · Trends · Comparisons · Composition · ตารางพร้อมฟิลเตอร์)
 */
function checkins_dashboard_page(string $user): void
{
    $data = checkin_admin_analytics($_GET);
    $f = $data['filters'];
    $types = checkin_participant_types();
    $passRate = $data['eligible_members'] > 0
        ? (int) round(($data['passed_members'] / $data['eligible_members']) * 100)
        : 0;

    $hasFilter = $f['dateFrom'] !== '' || $f['dateTo'] !== '' || $f['venue'] !== ''
        || $f['activityId'] > 0 || $f['type'] !== '' || $f['method'] !== '' || $f['q'] !== '';
    $csvParams = array_filter([
        'a'           => 'checkin_dashboard_csv',
        'date_from'   => $f['dateFrom'],
        'date_to'     => $f['dateTo'],
        'venue'       => $f['venue'],
        'activity_id' => $f['activityId'] > 0 ? (string) $f['activityId'] : '',
        'type'        => $f['type'],
        'method'      => $f['method'],
        'q'           => $f['q'],
    ]);
    $rightBtns = '<a class="btn gold" href="' . e(a_url($csvParams)) . '">' . ui_icon('file', 16) . 'ดาวน์โหลด CSV</a> '
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'checkins'])) . '">' . ui_icon('ticket', 16) . 'จัดการกิจกรรม / QR</a> '
        . '<a class="btn ghost" href="' . e(a_url()) . '">' . ui_icon('back', 16) . 'หน้าหลักแอดมิน</a>';

    admin_layout_start('รายงานการเข้าร่วมกิจกรรม', $user, 'checkins');

    // แถบฟิลเตอร์กรองข้อมูลแบบละเอียด
    echo '<section class="panel">'
        . ui_band('chart', 'สรุปการเข้าร่วมกิจกรรมแบบละเอียด', 'สรุปตัวชี้วัด แนวโน้ม เปรียบเทียบรายกิจกรรม สัดส่วนผู้เข้าร่วม และรายชื่อเช็กอินตามตัวกรอง', $rightBtns)
        . '<form method="get" action="index.php" class="ck-filter-grid">'
        . '<input type="hidden" name="a" value="checkin_dashboard">'
        . '<div class="ck-f"><label for="df_from">ตั้งแต่วันที่</label><input id="df_from" type="date" name="date_from" value="' . e($f['dateFrom']) . '"></div>'
        . '<div class="ck-f"><label for="df_to">ถึงวันที่</label><input id="df_to" type="date" name="date_to" value="' . e($f['dateTo']) . '"></div>'
        . '<div class="ck-f"><label for="df_venue">สถานที่</label><select id="df_venue" name="venue" class="pubsel"><option value="">ทุกสถานที่</option>';
    foreach ($data['all_venues'] as $v) {
        echo '<option value="' . e($v) . '"' . ($f['venue'] === $v ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    echo '</select></div>'
        . '<div class="ck-f"><label for="df_act">กิจกรรม</label><select id="df_act" name="activity_id" class="pubsel"><option value="0">ทุกกิจกรรม</option>';
    foreach ($data['all_activities'] as $a) {
        $aid = (int) $a['id'];
        echo '<option value="' . $aid . '"' . ($f['activityId'] === $aid ? ' selected' : '') . '>' . e((string) $a['title']) . '</option>';
    }
    $catLabels = registration_participant_categories();
    echo '</select></div>'
        . '<div class="ck-f"><label for="df_type">ประเภทผู้เข้าร่วม</label><select id="df_type" name="type" class="pubsel"><option value="">ทุกประเภท</option>';
    foreach ($catLabels as $code => $label) {
        echo '<option value="' . e($code) . '"' . ($f['type'] === $code ? ' selected' : '') . '>' . e($label) . '</option>';
    }
    echo '</select></div>'
        . '<div class="ck-f"><label for="df_method">ช่องทางเช็กอิน</label><select id="df_method" name="method" class="pubsel">'
        . '<option value="">ทุกช่องทาง</option>'
        . '<option value="qr"' . ($f['method'] === 'qr' ? ' selected' : '') . '>สแกน QR</option>'
        . '<option value="manual"' . ($f['method'] === 'manual' ? ' selected' : '') . '>กรอกรหัสสั้น</option>'
        . '<option value="admin"' . ($f['method'] === 'admin' ? ' selected' : '') . '>แอดมินบันทึก</option>'
        . '</select></div>'
        . '<div class="ck-f ck-f-wide"><label for="df_q">ค้นหา (ชื่อ / อีเมล / หน่วยงาน / กิจกรรม)</label><input id="df_q" type="search" name="q" value="' . e($f['q']) . '" placeholder="พิมพ์ชื่อ–นามสกุล, อีเมล หรือชื่อกิจกรรม" maxlength="100"></div>'
        . '<div class="ck-f-actions"><button type="submit" class="btn navy">' . ui_icon('search', 16) . 'กรองข้อมูล</button>'
        . ($hasFilter ? '<a class="btn ghost" href="' . e(a_url(['a' => 'checkin_dashboard'])) . '">ล้างตัวกรอง</a>' : '')
        . '</div></form>'

        // 1. KPIs (4 การ์ด — เน้นจำนวนผู้ใช้ทั้งหมดและจำนวนผู้ใช้ที่เข้าร่วม)
        . '<div class="ck-kpi-grid">'
        . '<div class="ck-kpi"><span class="ck-kpi-label">ผู้ใช้ทั้งหมด (ผู้ลงทะเบียน)</span><b class="ck-kpi-val">' . number_format((int) $data['eligible_members']) . '</b><span class="ck-kpi-sub">คน (ไม่รวมผู้สมัครแบบกลุ่ม)</span></div>'
        . '<div class="ck-kpi gold"><span class="ck-kpi-label">ผู้ใช้ที่เข้าร่วมกิจกรรมแล้ว</span><b class="ck-kpi-val">' . number_format((int) $data['unique_attendees']) . '</b><span class="ck-kpi-sub">คิดเป็น ' . ($data['eligible_members'] > 0 ? (int) round(($data['unique_attendees'] / $data['eligible_members']) * 100) : 0) . '% · เช็กอินสะสม ' . number_format((int) $data['total_checkins']) . ' ครั้ง</span></div>'
        . '<div class="ck-kpi"><span class="ck-kpi-label">ผู้ใช้ที่ยังไม่เข้าร่วม</span><b class="ck-kpi-val">' . number_format((int) $data['not_attended']) . '</b><span class="ck-kpi-sub">คิดเป็น ' . ($data['eligible_members'] > 0 ? (int) round(($data['not_attended'] / $data['eligible_members']) * 100) : 0) . '% ของผู้ใช้ทั้งหมด</span></div>'
        . '<div class="ck-kpi ok"><span class="ck-kpi-label">ผ่านเกณฑ์เกียรติบัตร</span><b class="ck-kpi-val">' . number_format((int) $data['passed_members']) . '</b><span class="ck-kpi-sub">คิดเป็น ' . $passRate . '% · กิจกรรมที่มีผู้เข้า ' . (int) $data['active_act_count'] . '/' . (int) $data['total_act_count'] . '</span></div>'
        . '</div></section>';

    // 2. Trends (กราฟเส้นแนวโน้มจำนวนผู้ใช้ที่เข้าร่วมรายวัน)
    echo '<section class="panel"><div class="band slim"><span class="band-ic">' . ui_icon('chart', 22) . '</span>'
        . '<div class="band-t"><h2>2. แนวโน้มจำนวนผู้เข้าร่วมรายวัน (Trends)</h2><p>จำนวนผู้ใช้ (คน) ที่เช็กอินเข้าร่วมกิจกรรมในแต่ละวัน</p></div></div>'
        . '<div class="chart-wrap">' . ui_line_chart($data['trend_points']) . '</div></section>';

    // 3. สัดส่วนผู้ใช้ตามสถานที่ (By Venue) & 4. สัดส่วนผู้ใช้ที่เข้าร่วม (Composition) (2 คอลัมน์)
    $venueColors = ['#101f46', '#d8b36a', '#1e7b46', '#2f519f', '#9c6b2f', '#5375c5'];
    $venueSegments = [];
    $venueUserTotal = 0;
    $vIdx = 0;
    foreach ($data['by_venue_users'] as $vName => $vCount) {
        $cnt = (int) $vCount;
        $venueUserTotal += $cnt;
        $venueSegments[] = [
            'label' => (string) $vName,
            'count' => $cnt,
            'color' => $venueColors[$vIdx % count($venueColors)],
            'cls'   => 'dot-v' . ($vIdx % count($venueColors)),
        ];
        $vIdx++;
    }
    $catLabels = registration_participant_categories();
    $catPalette = [
        'researcher'     => '#101f46',
        'lecturer'       => '#d8b36a',
        'university'     => '#1e7b46',
        'private_sector' => '#2f519f',
        'government'     => '#9c6b2f',
        'school_student' => '#5375c5',
        'general_public' => '#0ea5e9',
        'unspecified'    => '#94a3b8',
    ];
    $segments = [];
    foreach ($catLabels as $catCode => $catLabel) {
        $segments[] = [
            'label' => $catLabel,
            'count' => (int) ($data['by_category_users'][$catCode] ?? 0),
            'color' => $catPalette[$catCode] ?? '#5375c5',
            'cls'   => 'dot-cat-' . $catCode,
        ];
    }
    $unspecCount = (int) ($data['by_category_users']['unspecified'] ?? 0);
    if ($unspecCount > 0) {
        $segments[] = [
            'label' => 'ไม่ระบุประเภท',
            'count' => $unspecCount,
            'color' => $catPalette['unspecified'],
            'cls'   => 'dot-cat-unspecified',
        ];
    }

    echo '<div class="cols">'
        . '<section class="panel"><div class="band slim"><span class="band-ic">' . ui_icon('building', 20) . '</span>'
        . '<div class="band-t"><h2>3. สัดส่วนผู้ใช้ตามสถานที่ (By Venue)</h2><p>จำนวนผู้ใช้ไม่ซ้ำคนในแต่ละสถานที่ · คลิกชื่อสถานที่เพื่อกรองข้อมูลเฉพาะสถานที่นั้น</p></div></div>'
        . '<div class="pad ck-comp-wrap">';
    if ($venueSegments === []) {
        echo '<p class="muted">ยังไม่มีข้อมูลผู้เข้าร่วมแยกตามสถานที่ตามตัวกรองที่เลือก</p>';
    } else {
        echo checkins_donut_svg($venueSegments, $venueUserTotal) . '<div class="ck-legend">';
        $vBase = max(1, $venueUserTotal);
        foreach ($venueSegments as $seg) {
            $pct = (int) round(($seg['count'] / $vBase) * 100);
            $vFilterUrl = a_url(array_filter([
                'a'           => 'checkin_dashboard',
                'date_from'   => $f['dateFrom'],
                'date_to'     => $f['dateTo'],
                'venue'       => $seg['label'] === 'ไม่ระบุสถานที่' ? '' : $seg['label'],
                'type'        => $f['type'],
                'method'      => $f['method'],
                'q'           => $f['q'],
            ]));
            echo '<div class="ck-leg-row"><span class="ck-dot ' . e($seg['cls']) . '"></span>'
                . '<a class="ck-leg-label ck-link-title" href="' . e($vFilterUrl) . '">' . e($seg['label']) . '</a>'
                . '<b>' . number_format($seg['count']) . ' คน (' . $pct . '%)</b></div>';
        }
        echo '</div>';
    }
    echo '</div></section>'
        . '<section class="panel"><div class="band slim"><span class="band-ic">' . ui_icon('users', 20) . '</span>'
        . '<div class="band-t"><h2>4. สัดส่วนผู้ใช้ที่เข้าร่วม (Composition)</h2><p>นับจำนวนผู้ใช้ (คน) แยกตามประเภทของผู้ใช้ และช่องทางการเช็กอิน</p></div></div>'
        . '<div class="pad ck-comp-wrap">'
        . checkins_donut_svg($segments, (int) $data['unique_attendees'])
        . '<div class="ck-legend">';
    $totUsers = max(1, (int) $data['unique_attendees']);
    foreach ($segments as $seg) {
        $pct = (int) $data['unique_attendees'] > 0 ? (int) round(($seg['count'] / $totUsers) * 100) : 0;
        echo '<div class="ck-leg-row"><span class="ck-dot ' . e($seg['cls']) . '"></span>'
            . '<span class="ck-leg-label">' . e($seg['label']) . '</span>'
            . '<b>' . number_format($seg['count']) . ' คน (' . $pct . '%)</b></div>';
    }
    echo '<div class="ck-method-strip">'
        . '<span class="pill">สแกน QR: ' . number_format((int) $data['by_method']['qr']) . '</span>'
        . '<span class="pill">รหัสสั้น: ' . number_format((int) $data['by_method']['manual']) . '</span>'
        . '<span class="pill">แอดมิน: ' . number_format((int) $data['by_method']['admin']) . '</span>'
        . '</div></div></div></section></div>';

    // 5. เปรียบเทียบรายกิจกรรม (Comparisons) (ตารางกระชับเต็มความกว้าง ไม่มีเลขลำดับ)
    $compTotalUsers = max(1, (int) $data['unique_attendees']);
    echo '<section class="panel"><div class="band slim"><span class="band-ic">' . ui_icon('star', 20) . '</span>'
        . '<div class="band-t"><h2>5. เปรียบเทียบรายกิจกรรม (Comparisons)</h2><p>จำนวนผู้ใช้ (คน) และสัดส่วนการเข้าร่วมของแต่ละกิจกรรม · คลิกเพื่อดูรายชื่อ</p></div></div>';
    if ($data['comparisons'] === []) {
        echo '<div class="pad"><p class="muted">ยังไม่มีข้อมูลการเช็กอินตามตัวกรองที่เลือก</p></div>';
    } else {
        echo '<div class="scroll"><table class="grid-table ck-comp-table"><thead><tr>'
            . '<th>กิจกรรม / สถานที่</th><th class="ck-comp-col-bar">อัตราการเข้าร่วม</th><th class="c nowrap">ผู้เข้าร่วม</th><th class="c nowrap">รายละเอียด</th>'
            . '</tr></thead><tbody>';
        foreach ($data['comparisons'] as $c) {
            $cnt = (int) $c['count'];
            $pct = (int) $data['unique_attendees'] > 0 ? (int) round(($cnt / $compTotalUsers) * 100) : 0;
            $actUrl = a_url(['a' => 'checkin_activity_detail', 'id' => (int) $c['id'], 'from' => 'dashboard']);
            echo '<tr>'
                . '<td><a class="ck-link-title" href="' . e($actUrl) . '">' . e((string) $c['title']) . '</a>'
                . ((string) $c['place'] !== '' ? '<br><small>' . e((string) $c['place']) . '</small>' : '') . '</td>'
                . '<td><div class="ck-comp-bar">'
                . '<progress class="ck-prog" value="' . $cnt . '" max="' . $compTotalUsers . '" aria-label="อัตราการเข้าร่วม ' . $pct . '%"></progress>'
                . '<span class="ck-comp-pct">' . $pct . '%</span>'
                . '</div></td>'
                . '<td class="c nowrap"><b>' . number_format($cnt) . ' คน</b></td>'
                . '<td class="c act nowrap"><a class="mini navy" href="' . e($actUrl) . '">' . ui_icon('users', 14) . 'ดูรายชื่อ</a></td>'
                . '</tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</section>';

    // 6. ตารางบันทึกการเช็กอินละเอียดทั้งหมดตามตัวกรอง (แบ่งหน้า 15 รายการ)
    $records = $data['records'];
    $rTotal = count($records);
    $rPer = 15;
    $rPages = max(1, (int) ceil($rTotal / $rPer));
    $rPage = min(max(1, (int) ($_GET['p'] ?? 1)), $rPages);
    $rOffset = ($rPage - 1) * $rPer;
    $recordsSlice = array_slice($records, $rOffset, $rPer);

    echo '<section class="panel">'
        . ui_band('file', 'รายการเช็กอินทั้งหมดตามตัวกรอง', 'พบทั้งหมด ' . number_format($rTotal) . ' รายการ (หน้าละ 15 รายการ)')
        . '<div class="scroll"><table class="grid-table"><thead><tr>'
        . '<th class="c">#</th><th class="c">วัน–เวลาเช็กอิน</th><th>ผู้เข้าร่วม / หน่วยงาน</th><th>ประเภท</th><th>กิจกรรม / สถานที่</th><th class="c">ช่องทาง</th><th class="c">จัดการ</th>'
        . '</tr></thead><tbody>';
    foreach ($recordsSlice as $i => $r) {
        $name = trim(implode(' ', array_filter([
            registration_title_label((string) ($r['title_code'] ?? '')),
            (string) ($r['first_name_th'] ?? ''),
            (string) ($r['last_name_th'] ?? ''),
        ])));
        $tCode = (string) ($r['participant_type'] ?? '');
        $catCode = trim((string) ($r['participant_category'] ?? ''));
        $catDisplay = $catLabels[$catCode] ?? ($types[$tCode] ?? $tCode);
        $methodLabel = match ((string) ($r['method'] ?? '')) {
            'admin'  => 'แอดมินบันทึก',
            'manual' => 'กรอกรหัสสั้น',
            default  => 'สแกน QR',
        };
        $place = checkin_activity_place(['venue' => $r['activity_venue'] ?? '', 'location' => $r['activity_location'] ?? '']);
        echo '<tr>'
            . '<td class="c">' . ($rOffset + $i + 1) . '</td>'
            . '<td class="c nowrap">' . e(thai_datetime_short((string) ($r['checked_in_at'] ?? ''))) . '</td>'
            . '<td><b>' . e($name !== '' ? $name : (string) $r['email']) . '</b><br><small>' . e((string) $r['email'])
            . ((string) ($r['organization'] ?? '') !== '' ? ' · ' . e((string) $r['organization']) : '') . '</small></td>'
            . '<td><span class="pill">' . e($catDisplay) . '</span></td>'
            . '<td><a class="ck-link-title" href="' . e(a_url(['a' => 'checkin_activity_detail', 'id' => (int) $r['activity_id'], 'from' => 'dashboard'])) . '">' . e((string) $r['activity_title']) . '</a>'
            . ($place !== '' ? '<br><small>' . e($place) . '</small>' : '') . '</td>'
            . '<td class="c nowrap"><span class="pill">' . e($methodLabel) . '</span></td>'
            . '<td class="c act nowrap"><a class="mini gold" href="' . e(a_url(['a' => 'checkin_member', 'id' => (int) $r['reg_id']])) . '">' . ui_icon('edit', 15) . 'แก้ไขเช็กอิน</a></td>'
            . '</tr>';
    }
    if ($recordsSlice === []) {
        echo '<tr><td colspan="7" class="empty">ไม่พบข้อมูลการเช็กอินตามตัวกรองที่เลือก</td></tr>';
    }
    $rBaseParams = array_filter([
        'a'           => 'checkin_dashboard',
        'date_from'   => $f['dateFrom'],
        'date_to'     => $f['dateTo'],
        'venue'       => $f['venue'],
        'activity_id' => $f['activityId'] > 0 ? (string) $f['activityId'] : '',
        'type'        => $f['type'],
        'method'      => $f['method'],
        'q'           => $f['q'],
    ]);
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . ($rTotal ? $rOffset + 1 : 0) . ' - ' . ($rOffset + count($recordsSlice)) . ' จากทั้งหมด ' . number_format($rTotal) . ' รายการ</span>'
        . ui_pagination($rPage, $rPages, $rBaseParams) . '</div></section>';

    admin_layout_end();
}

<?php
declare(strict_types=1);

/**
 * หน้า "สมาชิกที่ลงทะเบียน": รายการ, แก้ไข, ตั้งรหัสผ่าน, ลบ — เรียกจาก admin/index.php หลังตรวจ login และ CSRF แล้ว
 * ประวัติการแก้ไขเก็บเฉพาะเลขสมาชิกกับชื่อช่องที่แก้ ไม่เก็บข้อมูลส่วนตัว
 */

/** สถานะหน้ารายการ (คำค้น/รูปแบบ/หน้า) ที่พกไปกับลิงก์ เพื่อกลับมาหน้าเดิม */
function members_state(array $src): array
{
    $s = admin_list_state($src);
    return array_filter([
        'q'  => $s['q'],
        'tp' => isset(member_admin_types()[$s['tp']]) ? $s['tp'] : '',
        'p'  => $s['p'] > 1 ? (string) $s['p'] : '',
    ], static fn (string $v): bool => $v !== '');
}

/** คำสั่งบันทึก/ตั้งรหัสผ่าน (POST) */
function members_post(string $action): never
{
    $state = members_state($_GET);
    $id = (int) ($_GET['id'] ?? 0);
    $member = member_admin_get($id);
    if ($member === null) {
        flash_set('error', 'ไม่พบสมาชิกคนนี้ อาจถูกลบไปแล้ว');
        a_redirect(['a' => 'members'] + $state);
    }
    $here = ['a' => 'member', 'id' => $id] + $state;
    try {
        if ($action === 'member_pw') {
            $pw = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
            $error = member_admin_set_password($member, $pw, is_string($_POST['password2'] ?? null) ? $_POST['password2'] : '');
            if ($error !== null) {
                $_SESSION['form_errors'] = ['password' => $error];
                flash_set('error', 'ยังไม่ได้เปลี่ยนรหัสผ่าน: ' . $error);
            } else {
                audit_log('password', 'members', $id, 'สมาชิก #' . $id);
                flash_set('ok', 'ตั้งรหัสผ่านใหม่แล้ว แจ้งสมาชิกให้ใช้รหัสนี้เข้าสู่ระบบ');
            }
            a_redirect($here);
        }
        $values = member_admin_input($_POST);
        ['errors' => $errors, 'changed' => $changed] = member_admin_save($member, $values);
        if ($errors !== []) {
            $_SESSION['form_old'] = $values;
            $_SESSION['form_errors'] = $errors;
            flash_set('error', 'บันทึกไม่สำเร็จ: มีข้อมูลไม่ถูกต้อง ' . count($errors) . ' ช่อง กรุณาตรวจช่องที่มีกรอบสีแดง');
            a_redirect($here);
        }
        if ($changed !== []) {
            audit_log('update', 'members', $id, 'สมาชิก #' . $id, null, implode(', ', $changed));
        }
        flash_set('ok', $changed === [] ? 'ไม่มีข้อมูลที่เปลี่ยนแปลง' : 'บันทึกข้อมูลสมาชิกแล้ว');
        a_redirect(['a' => 'members'] + $state);
    } catch (PDOException $e) {
        error_log('[expo-admin] member: ' . $e->getMessage());
        if ($action === 'member_save') {
            $_SESSION['form_old'] = $values ?? null;
        }
        flash_set('error', 'บันทึกไม่สำเร็จ กรุณาลองใหม่');
        a_redirect($here);
    }
}

function members_delete(int $id): never
{
    $member = member_admin_get($id);
    if ($member === null) {
        flash_set('error', 'ไม่พบสมาชิกคนนี้ อาจถูกลบไปแล้ว');
    } else {
        member_admin_delete($member);
        audit_log('delete', 'members', $id, 'สมาชิก #' . $id);
        flash_set('ok', 'ลบสมาชิกแล้ว');
    }
    a_redirect(['a' => 'members']);
}

function members_delete_link(array $member, string $class, string $text): string
{
    $size = (int) ($member['group_size'] ?? 0);
    return admin_delete_link('members', (int) $member['id'], 'สมาชิก "' . member_admin_name($member) . '"' . ($size > 0 ? ' พร้อมรายชื่อในกลุ่ม ' . $size . ' คน' : ''), $class, $text);
}

function members_list_page(string $user): void
{
    $state = members_state($_GET);
    $q = $state['q'] ?? '';
    $type = $state['tp'] ?? '';
    $types = member_admin_types();
    $counts = member_admin_counts();
    ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages, 'offset' => $offset] = member_admin_list($q, $type, (int) ($state['p'] ?? 1), ADMIN_PER_PAGE);
    $state = array_filter(['q' => $q, 'tp' => $type, 'p' => $page > 1 ? (string) $page : ''], static fn (string $v): bool => $v !== '');

    admin_layout_start('สมาชิกที่ลงทะเบียน', $user, 'members');
    echo '<section class="panel">' . ui_band('users', 'สมาชิกที่ลงทะเบียน', 'ดู แก้ไข ตั้งรหัสผ่านใหม่ และลบผู้ที่สมัครผ่านหน้าเว็บ · ทั้งหมด ' . number_format(array_sum($counts)) . ' รายการ')
        . '<form method="get" class="search"><input type="hidden" name="a" value="members">'
        . '<label for="q">ค้นหา :</label><input id="q" name="q" value="' . e($q) . '" placeholder="ชื่อ อีเมล เบอร์โทร หรือหน่วยงาน" maxlength="100">'
        . '<label class="sr-only" for="tp">รูปแบบการลงทะเบียน</label><select id="tp" name="tp" class="pubsel fsel"><option value="">ทุกรูปแบบ</option>';
    foreach ($types as $code => $label) {
        echo '<option value="' . e($code) . '"' . ($type === $code ? ' selected' : '') . '>' . e($label) . ' (' . number_format($counts[$code] ?? 0) . ')</option>';
    }
    echo '</select><button class="btn navy" type="submit">' . ui_icon('search', 17) . 'ค้นหา</button>'
        . ($q !== '' || $type !== '' ? '<a class="btn ghost" href="' . e(a_url(['a' => 'members'])) . '">ล้างตัวกรอง</a>' : '') . '</form>'
        . '<div class="scroll"><table class="grid-table"><thead><tr><th>ชื่อ</th><th>ติดต่อ</th><th>รูปแบบ</th><th class="c">สมัครเมื่อ</th><th class="c">จัดการ</th></tr></thead><tbody>';
    foreach ($rows as $r) {
        $size = (int) $r['group_size'];
        echo '<tr><td><b>' . e(member_admin_name($r)) . '</b>' . ($r['organization'] !== '' ? '<br><small>' . e(mb_strimwidth((string) $r['organization'], 0, 60, '…', 'UTF-8')) . '</small>' : '') . '</td>'
            . '<td>' . e($r['email']) . '<br><small>' . e($r['phone']) . '</small></td>'
            . '<td><span class="pill">' . e($types[$r['participant_type']] ?? $r['participant_type']) . '</span>' . ($size > 0 ? '<br><small>สมาชิกในกลุ่ม ' . $size . ' คน</small>' : '') . '</td>'
            . '<td class="c nowrap">' . e(thai_date_short((string) $r['created_at'])) . '</td>'
            . '<td class="c act"><a class="mini gold" href="' . e(a_url(['a' => 'member', 'id' => $r['id']] + $state)) . '">' . ui_icon('edit', 15) . 'แก้ไข</a> '
            . members_delete_link($r, 'mini red', ui_icon('trash', 15) . 'ลบ') . '</td></tr>';
    }
    if ($rows === []) {
        echo '<tr><td colspan="5" class="empty">' . ($q !== '' || $type !== '' ? 'ไม่พบสมาชิกที่ตรงกับการค้นหา' : 'ยังไม่มีผู้ลงทะเบียน') . '</td></tr>';
    }
    echo '</tbody></table></div><div class="tfoot"><span>แสดง ' . ($total ? $offset + 1 : 0) . ' - ' . ($offset + count($rows)) . ' จากทั้งหมด ' . number_format($total) . ' รายการ</span>'
        . ui_pagination($page, $pages, ['a' => 'members'] + array_diff_key($state, ['p' => ''])) . '</div></section>';
    admin_layout_end();
}

function members_edit_page(string $user): void
{
    $old = $_SESSION['form_old'] ?? null;
    $errs = $_SESSION['form_errors'] ?? [];
    unset($_SESSION['form_old'], $_SESSION['form_errors']);
    $state = members_state($_GET);
    $id = (int) ($_GET['id'] ?? 0);
    $member = member_admin_get($id);
    if ($member === null) {
        flash_set('error', 'ไม่พบสมาชิกคนนี้ อาจถูกลบไปแล้ว');
        a_redirect(['a' => 'members'] + $state);
    }
    $values = is_array($old) ? array_replace(member_admin_values($member), $old) : member_admin_values($member);
    $isGroup = $member['registration_mode'] === 'group';
    $group = $isGroup ? registration_success_members($id) : [];

    $row = static function (string $f, bool $required, string $control) use ($errs): string {
        $err = $errs[$f] ?? null;
        return '<div class="frow' . ($err !== null ? ' has-err' : '') . '"><label for="m_' . $f . '">' . e(MEMBER_ADMIN_FIELDS[$f][2]) . ($required ? ' <b class="req">*</b>' : '') . '</label><div>' . $control
            . ($err !== null ? '<p class="ferr" id="err_' . $f . '" role="alert">' . e($err) . '</p>' : '') . '</div></div>';
    };
    $aria = static fn (string $f): string => isset($errs[$f]) ? ' aria-invalid="true" aria-describedby="err_' . $f . '"' : '';
    $input = static fn (string $f, bool $required = true, string $attrs = 'type="text"'): string => $row($f, $required,
        '<input id="m_' . $f . '" name="' . $f . '" value="' . e($values[$f]) . '" maxlength="' . MEMBER_ADMIN_FIELDS[$f][1] . '" autocomplete="off"' . ($required ? ' required ' : ' ') . $attrs . $aria($f) . '>');
    $select = static function (string $f, array $options) use ($row, $aria, $values): string {
        $h = '<select id="m_' . $f . '" name="' . $f . '" class="pubsel" required' . $aria($f) . '>';
        if (!isset($options[$values[$f]])) {
            $h .= '<option value="">เลือก…</option>';
        }
        foreach ($options as $code => $label) {
            $h .= '<option value="' . e((string) $code) . '"' . ($values[$f] === (string) $code ? ' selected' : '') . '>' . e($label) . '</option>';
        }
        return $row($f, true, $h . '</select>');
    };

    $byEmail = $member['auth_provider'] === 'create';
    admin_layout_start('แก้ไขสมาชิก', $user, 'members');
    echo '<section class="panel">' . ui_band('users', member_admin_name($member), 'สมาชิก #' . $id . ' · สมัครเมื่อ ' . thai_datetime_short((string) $member['created_at']) . ' · เข้าสู่ระบบด้วย' . ($byEmail ? 'อีเมล' : ' Google'))
        . '<form method="post" class="form" action="' . e(a_url(['a' => 'member_save', 'id' => $id] + $state)) . '">' . csrf_field()
        . '<div class="info-sec"><h3>' . ui_icon('users', 20) . 'ข้อมูลส่วนตัว</h3><div class="info-grid">'
        . $input('title') . $input('first_name_th') . $input('last_name_th') . $input('first_name_en') . $input('last_name_en') . '</div></div>'
        . '<div class="info-sec"><h3>' . ui_icon('mail', 20) . 'การติดต่อ</h3><div class="info-grid">'
        . $input('email', true, 'type="email"') . $input('phone', true, 'type="tel" inputmode="tel"') . $input('org', $isGroup) . $input('province', false) . '</div></div>'
        . '<div class="info-sec"><h3>' . ui_icon('ticket', 20) . 'การเข้าร่วมงาน</h3><div class="info-grid">'
        . $select('type', member_admin_type_choices($member)) . $select('participant_category', registration_participant_categories())
        . ($isGroup ? $select('member_type', member_admin_group_types()) : '') . $select('day', registration_day_options()) . '</div></div>'
        . '<div class="actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'บันทึก</button>'
        . '<a class="btn ghost" href="' . e(a_url(['a' => 'members'] + $state)) . '">ยกเลิก</a><span class="grow"></span>'
        . members_delete_link($member + ['group_size' => count($group)], 'btn red-btn', ui_icon('trash', 17) . 'ลบสมาชิก') . '</div></form></section>';

    if ($isGroup) {
        echo '<section class="panel"><div class="band slim"><div class="band-t"><h2>รายชื่อในกลุ่ม (' . count($group) . ' คน)</h2></div></div><div class="scroll"><table class="grid-table"><thead><tr><th class="c">#</th><th>ชื่อ</th><th>ระดับ</th></tr></thead><tbody>';
        foreach ($group as $i => $g) {
            echo '<tr><td class="c">' . ($i + 1) . '</td><td>' . e(trim(registration_title_label((string) $g['title_code']) . $g['full_name'])) . '</td><td>' . e($g['level'] !== '' ? $g['level'] : '—') . '</td></tr>';
        }
        echo ($group === [] ? '<tr><td colspan="3" class="empty">ไม่มีรายชื่อ</td></tr>' : '') . '</tbody></table></div><div class="tfoot"></div></section>';
    }

    if ($byEmail) {
        $err = $errs['password'] ?? null;
        echo '<section class="panel"><div class="band slim"><div class="band-t"><h2>ตั้งรหัสผ่านใหม่</h2></div></div>'
            . '<form method="post" class="form" action="' . e(a_url(['a' => 'member_pw', 'id' => $id] + $state)) . '">' . csrf_field()
            . '<p class="meta top-sec">ใช้เมื่อสมาชิกลืมรหัสผ่าน · รหัสเดิมจะใช้ไม่ได้ทันที</p><div class="info-grid">'
            . '<div class="frow' . ($err !== null ? ' has-err' : '') . '"><label for="m_pw">รหัสผ่านใหม่ (อย่างน้อย 12 ตัว)</label><div><input id="m_pw" name="password" type="password" minlength="12" required autocomplete="new-password"' . ($err !== null ? ' aria-invalid="true" aria-describedby="err_password"' : '') . '>'
            . ($err !== null ? '<p class="ferr" id="err_password" role="alert">' . e($err) . '</p>' : '') . '</div></div>'
            . '<div class="frow"><label for="m_pw2">ยืนยันรหัสผ่านใหม่</label><div><input id="m_pw2" name="password2" type="password" minlength="12" required autocomplete="new-password"></div></div></div>'
            . '<div class="actions"><button class="btn navy" type="submit" data-busy="กำลังบันทึก…">' . ui_icon('save', 17) . 'ตั้งรหัสผ่านใหม่</button></div></form></section>';
    }
    admin_layout_end();
}

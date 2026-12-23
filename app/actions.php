<?php

declare(strict_types=1);

function handle_post(PDO $db, ?array $user): never
{
    check_csrf();
    $action = input($_POST, 'action');
    $id = integer($_POST, 'id', 1, PHP_INT_MAX) ?? 0;
    $back = match ($action) {
        'reserve' => url('review', array_intersect_key($_POST, array_flip(['date', 'time', 'guests', 'table']))),
        'slip', 'cancel' => url('booking', ['id' => $id]),
        'approve', 'reject', 'confirm', 'admin_cancel', 'refund' => url('admin-booking', ['id' => $id]),
        'checked_in', 'completed', 'no_show' => input($_POST, 'queue_date')
            ? url('admin-today', ['date' => input($_POST, 'queue_date'), 'q' => input($_POST, 'queue_query')])
            : url('admin-booking', ['id' => $id]),
        'save_closure', 'delete_closure' => url('admin-closures'),
        'read_notification', 'read_all_notifications' => url('notifications'),
        'save_table', 'archive_table' => url('admin-tables'),
        'save_qr', 'activate_qr', 'archive_qr', 'save_settings' => url('admin-settings'),
        default => url(),
    };
    try {
        switch ($action) {
            case 'register':
            case 'login':
                if ($user) {
                    redirect(auth_destination(input($_POST, 'next'), $user['role']));
                }
                authenticate($db, $action === 'register');
            case 'logout':
                $_SESSION = [];
                session_regenerate_id(true);
                flash('success', 'ออกจากระบบแล้ว');
                redirect(url());
            case 'reserve':
                $user = require_user($user, 'customer');
                $id = create_booking($db, (int) $user['id'], $_POST);
                flash('success', 'สร้างรายการจองแล้ว กรุณาตรวจสอบรายละเอียดการจอง');
                redirect(url('booking', ['id' => $id]));
            case 'slip':
            case 'cancel':
                $user = require_user($user, 'customer');
                if ($action === 'slip') {
                    submit_slip($db, $id, (int) $user['id']);
                    flash('success', 'ส่งสลิปแล้ว ร้านจะตรวจสอบการชำระเงิน');
                } else {
                    change_booking($db, $id, (int) $user['id']);
                    flash('success', 'ยกเลิกการจองแล้ว');
                }
                break;
            case 'approve':
            case 'reject':
            case 'confirm':
            case 'admin_cancel':
                $user = require_user($user, 'admin');
                if ($action === 'approve' || $action === 'reject') {
                    review_payment($db, $id, (int) $user['id'], $action === 'approve', input($_POST, 'note'));
                    flash('success', $action === 'approve' ? 'อนุมัติสลิปแล้ว' : 'ปฏิเสธสลิปแล้ว');
                } else {
                    change_booking($db, $id, null, $action === 'confirm');
                    flash('success', $action === 'confirm' ? 'ยืนยันการจองแล้ว' : 'ยกเลิกการจองแล้ว');
                }
                break;
            case 'save_table':
            case 'archive_table':
                require_user($user, 'admin');
                update_table($db, $id, $action === 'archive_table');
                flash('success', 'บันทึกข้อมูลโต๊ะแล้ว');
                break;
            case 'save_qr':
            case 'activate_qr':
            case 'archive_qr':
                require_user($user, 'admin');
                update_qr($db, $id, $action);
                flash('success', 'บันทึกข้อมูล QR แล้ว');
                break;
            case 'save_settings':
                require_user($user, 'admin');
                save_settings($db);
                flash('success', 'บันทึกข้อมูลร้านและรอบจองแล้ว');
                break;
            case 'checked_in':
            case 'completed':
            case 'no_show':
                require_user($user, 'admin');
                update_visit($db, $id, $action);
                flash('success', 'อัปเดตสถานะเป็น ' . BOOKING_LABELS[$action] . ' แล้ว');
                break;
            case 'save_closure':
            case 'delete_closure':
                require_user($user, 'admin');
                set_closure($db, $action === 'delete_closure', $id);
                flash('success', $action === 'save_closure' ? 'เพิ่มช่วงปิดรับจองแล้ว' : 'ลบช่วงปิดรับจองแล้ว');
                break;
            case 'refund':
                $user = require_user($user, 'admin');
                record_refund($db, $id, (int) $user['id']);
                flash('success', 'บันทึกการคืนมัดจำแล้ว');
                break;
            case 'read_notification':
            case 'read_all_notifications':
                $user = require_user($user);
                $bookingId = read_notification($db, $user, $action === 'read_notification' ? $id : null);
                if ($bookingId) {
                    redirect(url($user['role'] === 'admin' ? 'admin-booking' : 'booking', ['id' => $bookingId]));
                }
                break;
            default:
                http_response_code(400);
                exit('ไม่พบคำสั่ง');
        }
    } catch (UserError $error) {
        flash('error', $error->getMessage());
    }
    redirect($back);
}

function update_table(PDO $db, int $id, bool $archive): void
{
    if ($archive) {
        run($db, "UPDATE restaurant_tables SET state = 'archived' WHERE id = ? AND state <> 'archived'", [$id]);
        return;
    }
    $name = input($_POST, 'name');
    $seats = integer($_POST, 'seats', 1, 20);
    $state = input($_POST, 'state');
    if ($name === '' || mb_strlen($name) > 60 || !$seats || !in_array($state, ['active', 'offline'], true)) {
        throw new UserError('กรุณากรอกชื่อโต๊ะ จำนวนที่นั่ง 1–20 ที่ และสถานะให้ครบ');
    }
    try {
        if ($id) {
            run($db, "UPDATE restaurant_tables SET name = ?, seats = ?, state = ? WHERE id = ? AND state <> 'archived'",
                [$name, $seats, $state, $id]);
        } else {
            $statement = run($db, "INSERT INTO restaurant_tables (name, seats, state) VALUES (?, ?, ?)
                ON DUPLICATE KEY UPDATE seats = IF(state = 'archived', VALUES(seats), seats),
                state = IF(state = 'archived', VALUES(state), state)", [$name, $seats, $state]);
            if ($statement->rowCount() === 0) {
                throw new UserError('ชื่อโต๊ะนี้ถูกใช้แล้ว');
            }
        }
    } catch (PDOException $error) {
        if (($error->errorInfo[1] ?? 0) === 1062) {
            throw new UserError('ชื่อโต๊ะนี้ถูกใช้แล้ว');
        }
        throw $error;
    }
}

function save_settings(PDO $db): void
{
    $name = input($_POST, 'restaurant_name');
    $info = input($_POST, 'restaurant_info');
    $address = input($_POST, 'address');
    $phone = input($_POST, 'phone');
    $opens = input($_POST, 'opens_at');
    $closes = input($_POST, 'closes_at');
    $duration = integer($_POST, 'slot_minutes', 15, 300);
    $cancelHours = integer($_POST, 'cancellation_hours', 0, 72);
    $deposit = input($_POST, 'deposit');
    $weekdays = is_array($_POST['weekdays'] ?? null) ? $_POST['weekdays'] : [];
    $weekdays = array_intersect(array_keys(WEEKDAYS), array_filter($weekdays, 'is_string'));
    $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';
    if ($name === '' || mb_strlen($name) > 100 || mb_strlen($info) > 500 || !$weekdays
        || !preg_match($timePattern, $opens) || !preg_match($timePattern, $closes) || !$duration
        || (strtotime($closes) - strtotime($opens)) < $duration * 60 || $cancelHours === null
        || !preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $deposit)
        || mb_strlen($address) > 200 || ($phone !== '' && !valid_phone($phone))) {
        throw new UserError('กรุณาตรวจข้อมูลร้าน เบอร์โทร วันเปิดจอง เวลา ระยะเวลาต่อรอบ และยอดมัดจำ');
    }
    run($db, 'UPDATE settings SET restaurant_name = ?, restaurant_info = ?, address = ?, phone = ?, weekdays = ?, opens_at = ?,
        closes_at = ?, slot_minutes = ?, cancellation_hours = ?, deposit = ? WHERE id = 1',
        [$name, $info, $address, preg_replace('/\D/', '', $phone), implode(',', $weekdays), $opens, $closes, $duration, $cancelHours, $deposit]);
}

function update_qr(PDO $db, int $id, string $action): void
{
    $label = input($_POST, 'label');
    $newImage = null;
    if ($action === 'save_qr') {
        if ($label === '' || mb_strlen($label) > 100) {
            throw new UserError('กรุณากรอกชื่อรายการ QR ไม่เกิน 100 ตัวอักษร');
        }
        if (!$id || ($_FILES['qr']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $newImage = upload_image('qr');
        }
    }
    atomic($db, function () use ($db, $id, $action, $label, $newImage): void {
        $settings = settings($db, true);
        $qr = $id ? run($db, 'SELECT id FROM payment_qrs WHERE id = ? AND archived_at IS NULL FOR UPDATE', [$id])->fetch() : null;
        if ((!$id && $action !== 'save_qr') || ($id && !$qr)) {
            throw new UserError('ไม่พบ QR รายการนี้');
        }
        if ($action === 'activate_qr') {
            run($db, 'UPDATE settings SET active_qr_id = ? WHERE id = 1', [$id]);
            return;
        }
        $active = $id && (int) $settings['active_qr_id'] === $id;
        if ($action === 'archive_qr') {
            run($db, 'UPDATE payment_qrs SET archived_at = NOW() WHERE id = ?', [$id]);
            if ($active) {
                $db->exec('UPDATE settings SET active_qr_id = NULL WHERE id = 1');
            }
            return;
        }
        if ($newImage === null) {
            run($db, 'UPDATE payment_qrs SET label = ? WHERE id = ?', [$label, $id]);
            return;
        }
        run($db, 'INSERT INTO payment_qrs (label, mime, image) VALUES (?, ?, ?)', [$label, ...$newImage]);
        $newId = $db->lastInsertId();
        if ($id) {
            run($db, 'UPDATE payment_qrs SET archived_at = NOW() WHERE id = ?', [$id]);
        }
        if ($active || !$settings['active_qr_id']) {
            run($db, 'UPDATE settings SET active_qr_id = ? WHERE id = 1', [$newId]);
        }
    });
}

<?php

declare(strict_types=1);

const BOOKING_LABELS = [
    'payment_due' => 'รอชำระมัดจำ', 'review' => 'รอตรวจสลิป',
    'ready' => 'รอยืนยันโต๊ะ', 'confirmed' => 'ยืนยันแล้ว',
    'cancelled' => 'ยกเลิกแล้ว', 'expired' => 'หมดเวลาชำระ',
    'checked_in' => 'มาถึงแล้ว', 'completed' => 'ใช้บริการเสร็จแล้ว', 'no_show' => 'ไม่มาตามนัด',
];
const PAYMENT_LABELS = [
    'none' => 'ยังไม่ชำระ', 'pending' => 'รอตรวจสลิป', 'rejected' => 'สลิปไม่ผ่าน',
    'approved' => 'ชำระแล้ว', 'not_required' => 'ไม่มีมัดจำ',
];
const WEEKDAYS = [
    1 => 'จันทร์', 2 => 'อังคาร', 3 => 'พุธ', 4 => 'พฤหัสบดี', 5 => 'ศุกร์', 6 => 'เสาร์', 7 => 'อาทิตย์',
];
const HOLD_MINUTES = 20;
const BOOK_AHEAD_DAYS = 30;

function booking_date(string $date): ?DateTimeImmutable
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)) {
        return null;
    }
    $value = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $value && $value->format('Y-m-d') === $date ? $value : null;
}

function time_slots(PDO $db, array $settings, string $date, ?array $closures = null): array
{
    $day = booking_date($date);
    $today = new DateTimeImmutable('today');
    if (!$day || $day < $today || $day > $today->modify('+' . BOOK_AHEAD_DAYS . ' days')
        || !in_array($day->format('N'), explode(',', $settings['weekdays']), true)) {
        return [];
    }
    $closures ??= closures_between($db, $date, $date)[$date] ?? [];
    $interval = new DateInterval('PT' . $settings['slot_minutes'] . 'M');
    $start = new DateTimeImmutable($date . ' ' . $settings['opens_at']);
    $close = new DateTimeImmutable($date . ' ' . $settings['closes_at']);
    $now = new DateTimeImmutable();
    $slots = [];
    while (($end = $start->add($interval)) <= $close) {
        if ($start > $now && !is_closed($closures, $start->format('H:i:s'), $end->format('H:i:s'))) {
            $slots[] = $start->format('H:i');
        }
        $start = $start->add($interval);
    }
    return $slots;
}

function first_booking_date(PDO $db, array $settings): string
{
    $today = new DateTimeImmutable('today');
    $closures = closures_between($db, $today->format('Y-m-d'),
        $today->modify('+' . BOOK_AHEAD_DAYS . ' days')->format('Y-m-d'));
    for ($offset = 0; $offset <= BOOK_AHEAD_DAYS; $offset++) {
        $date = $today->modify("+$offset days")->format('Y-m-d');
        if (time_slots($db, $settings, $date, $closures[$date] ?? [])) {
            return $date;
        }
    }
    return $today->format('Y-m-d');
}

function selection(PDO $db, array $data, array $settings): array
{
    return [
        'date' => input($data, 'date') ?: first_booking_date($db, $settings),
        'time' => input($data, 'time'),
        'guests' => integer($data, 'guests', 1, 20) ?? 2,
        'table' => integer($data, 'table', 1, PHP_INT_MAX),
    ];
}

function booking_window(PDO $db, array $settings, array $choice): array
{
    if (!in_array($choice['time'], time_slots($db, $settings, $choice['date']), true)) {
        throw new UserError('รอบนี้ไม่เปิดให้จองแล้ว กรุณาเลือกวันที่และเวลาใหม่');
    }
    $start = new DateTimeImmutable($choice['date'] . ' ' . $choice['time']);
    return [$start, $start->modify('+' . $settings['slot_minutes'] . ' minutes')];
}

function available_tables(PDO $db, array $choice, DateTimeImmutable $start, DateTimeImmutable $end): array
{
    return run($db, "SELECT t.id, t.name, t.seats FROM restaurant_tables t
        WHERE t.state = 'active' AND t.seats >= ? AND NOT EXISTS (
            SELECT 1 FROM bookings b WHERE b.table_id = t.id AND b.starts_at < ? AND b.ends_at > ?
            AND (b.status IN ('review','ready','confirmed','checked_in','completed') OR (b.status = 'payment_due' AND b.hold_until > NOW()))
        ) ORDER BY t.seats, t.name", [
        $choice['guests'], $end->format('Y-m-d H:i:s'), $start->format('Y-m-d H:i:s'),
    ])->fetchAll();
}

function create_booking(PDO $db, int $userId, array $data): int
{
    return atomic($db, function () use ($db, $userId, $data): int {
        $settings = settings($db, true);
        $choice = selection($db, $data, $settings);
        if (!integer($data, 'guests', 1, 20) || !$choice['table']) {
            throw new UserError('กรุณาเลือกโต๊ะและจำนวนผู้เข้ารับบริการ');
        }
        [$start, $end] = booking_window($db, $settings, $choice);
        $table = run($db, 'SELECT * FROM restaurant_tables WHERE id = ? FOR UPDATE', [$choice['table']])->fetch();
        if (!$table || $table['state'] !== 'active' || $table['seats'] < $choice['guests']) {
            throw new UserError('โต๊ะนี้ไม่สามารถรองรับการจองได้ กรุณาเลือกโต๊ะใหม่');
        }
        $startSql = $start->format('Y-m-d H:i:s');
        $endSql = $end->format('Y-m-d H:i:s');
        $conflict = run($db, "SELECT id FROM bookings
            WHERE table_id = ? AND starts_at < ? AND ends_at > ?
            AND (status IN ('review','ready','confirmed','checked_in','completed') OR (status = 'payment_due' AND hold_until > NOW()))
            LIMIT 1 FOR UPDATE", [$table['id'], $endSql, $startSql])->fetchColumn();
        if ($conflict) {
            throw new UserError('โต๊ะนี้ถูกจองแล้ว กรุณาเลือกโต๊ะหรือเวลาใหม่');
        }
        $note = input($data, 'note');
        if (mb_strlen($note) > 200) {
            throw new UserError('หมายเหตุยาวได้ไม่เกิน 200 ตัวอักษร');
        }
        $requiresDeposit = (float) $settings['deposit'] > 0;
        if ($requiresDeposit && !$settings['active_qr_id']) {
            throw new UserError('ร้านยังไม่ได้เปิดใช้ช่องทางรับมัดจำ กรุณาลองใหม่ภายหลัง');
        }
        $cancelBy = $start->modify('-' . $settings['cancellation_hours'] . ' hours');
        $hold = $requiresDeposit ? payment_deadline($startSql) : null;
        run($db, 'INSERT INTO bookings
            (user_id, table_id, table_name, guest_count, starts_at, ends_at, cancel_by, deposit, qr_id, status, payment_status, hold_until, note)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $userId, $table['id'], $table['name'], $choice['guests'], $startSql, $endSql,
            $cancelBy->format('Y-m-d H:i:s'), $settings['deposit'], $requiresDeposit ? $settings['active_qr_id'] : null,
            $requiresDeposit ? 'payment_due' : 'ready', $requiresDeposit ? 'none' : 'not_required', $hold,
            $note === '' ? null : $note,
        ]);
        $id = (int) $db->lastInsertId();
        notify($db, $userId, $id, 'ได้รับรายการจองแล้ว', 'ตรวจรายละเอียดของรายการ ' . reservation_code($id));
        if (!$requiresDeposit) {
            notify($db, null, $id, 'มีรายการรอยืนยันโต๊ะ', 'รายการ ' . reservation_code($id) . ' พร้อมให้ยืนยันโต๊ะ');
        }
        return $id;
    });
}

function payment_deadline(string $start): string
{
    $latest = (new DateTimeImmutable('+' . HOLD_MINUTES . ' minutes'))->format('Y-m-d H:i:s');
    return min($latest, $start);
}

function booking_by_id(PDO $db, int $id, ?int $userId = null, bool $lock = false): ?array
{
    $sql = 'SELECT b.*, u.name AS customer_name, u.email AS customer_email, u.phone AS customer_phone
        FROM bookings b JOIN users u ON u.id = b.user_id WHERE b.id = ?';
    $params = [$id];
    if ($userId !== null) {
        $sql .= ' AND b.user_id = ?';
        $params[] = $userId;
    }
    $row = run($db, $sql . ($lock ? ' FOR UPDATE' : ''), $params)->fetch();
    return $row ?: null;
}

function effective_status(array $booking): string
{
    if ($booking['status'] === 'payment_due' && $booking['hold_until'] <= date('Y-m-d H:i:s')) {
        return 'expired';
    }
    return $booking['status'];
}

function customer_can_cancel(array $booking): bool
{
    return date('Y-m-d H:i:s') < $booking['cancel_by']
        && can_cancel_booking($booking);
}

function can_cancel_booking(array $booking): bool
{
    return in_array(effective_status($booking), ['payment_due', 'review', 'ready', 'confirmed'], true);
}

function submit_slip(PDO $db, int $bookingId, int $userId): void
{
    [$mime, $image] = upload_image('proof');
    atomic($db, function () use ($db, $bookingId, $userId, $mime, $image): void {
        $booking = booking_by_id($db, $bookingId, $userId, true);
        if (!$booking || effective_status($booking) !== 'payment_due') {
            throw new UserError('รายการนี้หมดเวลาหรือไม่อยู่ในสถานะที่รับสลิป');
        }
        run($db, 'INSERT INTO payments (booking_id, mime, image) VALUES (?, ?, ?)', [$bookingId, $mime, $image]);
        run($db, "UPDATE bookings SET status = 'review', payment_status = 'pending', hold_until = NULL WHERE id = ?", [$bookingId]);
        notify($db, null, $bookingId, 'มีสลิปใหม่รอตรวจ', 'ลูกค้าส่งสลิปสำหรับรายการ ' . reservation_code($bookingId));
    });
}

function review_payment(PDO $db, int $bookingId, int $adminId, bool $approve, string $note): void
{
    if (!$approve && ($note === '' || mb_strlen($note) > 300)) {
        throw new UserError('กรุณาระบุเหตุผลที่สลิปไม่ผ่าน ความยาวไม่เกิน 300 ตัวอักษร');
    }
    atomic($db, function () use ($db, $bookingId, $adminId, $approve, $note): void {
        $booking = booking_by_id($db, $bookingId, null, true);
        if (!$booking || $booking['payment_status'] !== 'pending') {
            throw new UserError('รายการนี้ไม่มีสลิปที่รอตรวจสอบ');
        }
        $payment = run($db, "SELECT id FROM payments WHERE booking_id = ? AND status = 'pending'
            ORDER BY id DESC LIMIT 1 FOR UPDATE", [$bookingId])->fetchColumn();
        if (!$payment) {
            throw new UserError('ไม่พบสลิปที่รอตรวจสอบ');
        }
        $paymentStatus = $approve ? 'approved' : 'rejected';
        $status = $booking['status'];
        $deadline = null;
        if ($status === 'review') {
            $status = $approve ? 'ready' : 'payment_due';
            $deadline = $approve ? null : payment_deadline($booking['starts_at']);
        }
        run($db, 'UPDATE payments SET status = ?, note = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?',
            [$paymentStatus, $approve ? null : $note, $adminId, $payment]);
        run($db, 'UPDATE bookings SET status = ?, payment_status = ?, hold_until = ? WHERE id = ?',
            [$status, $paymentStatus, $deadline, $bookingId]);
        notify($db, (int) $booking['user_id'], $bookingId, $approve ? 'สลิปผ่านการตรวจสอบแล้ว' : 'สลิปไม่ผ่านการตรวจสอบ',
            $approve ? 'ตรวจสถานะล่าสุดของรายการ ' . reservation_code($bookingId) : $note);
    });
}

function change_booking(PDO $db, int $id, ?int $customerId, bool $confirm = false): void
{
    atomic($db, function () use ($db, $id, $customerId, $confirm): void {
        $booking = booking_by_id($db, $id, $customerId, true);
        if (!$booking) {
            throw new UserError('ไม่พบรายการจองนี้');
        }
        if ($confirm) {
            if ($booking['status'] !== 'ready' || $booking['ends_at'] <= date('Y-m-d H:i:s')) {
                throw new UserError('รายการนี้ยังไม่พร้อมยืนยันโต๊ะ');
            }
            run($db, "UPDATE bookings SET status = 'confirmed' WHERE id = ?", [$id]);
            notify($db, (int) $booking['user_id'], $id, 'ร้านยืนยันการจองแล้ว',
                $booking['table_name'] . ' วันที่ ' . thai_date($booking['starts_at']) . ' เวลา ' . clock_time($booking['starts_at']) . ' น.');
            return;
        }
        if (($customerId !== null && !customer_can_cancel($booking))
            || !can_cancel_booking($booking)) {
            throw new UserError('รายการนี้ไม่อยู่ในเงื่อนไขที่ยกเลิกได้');
        }
        run($db, "UPDATE bookings SET status = 'cancelled', cancelled_at = NOW(), hold_until = NULL WHERE id = ?", [$id]);
        $message = 'รายการ ' . reservation_code($id) . ' ถูกยกเลิก';
        notify($db, $customerId === null ? (int) $booking['user_id'] : null, $id, 'ยกเลิกการจองแล้ว', $message);
    });
}

function serve_image(PDO $db, array $user): never
{
    $id = integer($_GET, 'id', 1, PHP_INT_MAX) ?? 0;
    $type = input($_GET, 'type');
    $admin = $user['role'] === 'admin';
    if ($type === 'slip') {
        $image = run($db, 'SELECT p.mime, p.image FROM payments p JOIN bookings b ON b.id = p.booking_id
            WHERE p.id = ? AND (? = 1 OR b.user_id = ?)', [$id, (int) $admin, $user['id']])->fetch();
    } elseif ($type === 'qr') {
        $image = run($db, 'SELECT q.mime, q.image FROM payment_qrs q WHERE q.id = ? AND (
            ? = 1 OR EXISTS (SELECT 1 FROM bookings b WHERE b.qr_id = q.id AND b.user_id = ?))',
            [$id, (int) $admin, $user['id']])->fetch();
    } else {
        $image = false;
    }
    if (!$image) {
        http_response_code(404);
        exit('ไม่พบรูปภาพ');
    }
    header('Content-Type: ' . $image['mime']);
    header('Content-Length: ' . strlen($image['image']));
    header('Cache-Control: private, no-store');
    echo $image['image'];
    exit;
}

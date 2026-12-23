<?php

declare(strict_types=1);

function closures_between(PDO $db, string $from, string $to): array
{
    $result = run($db, 'SELECT service_date, starts_at, ends_at FROM booking_closures
        WHERE service_date BETWEEN ? AND ? ORDER BY service_date', [$from, $to]);
    $byDay = [];
    foreach ($result as $closure) {
        $byDay[$closure['service_date']][] = $closure;
    }
    return $byDay;
}

function is_closed(array $closures, string $start, string $end): bool
{
    foreach ($closures as $closure) {
        if ($closure['starts_at'] === null || ($closure['starts_at'] < $end && $closure['ends_at'] > $start)) {
            return true;
        }
    }
    return false;
}

function set_closure(PDO $db, bool $remove, int $id): void
{
    $date = input($_POST, 'service_date');
    $start = input($_POST, 'starts_at');
    $end = input($_POST, 'ends_at');
    $reason = input($_POST, 'reason');
    $allDay = input($_POST, 'mode') === 'all_day';
    if (!$remove) {
        $timePattern = '/^(?:[01]\d|2[0-3]):[0-5]\d$/D';
        if (!booking_date($date) || $date < date('Y-m-d') || mb_strlen($reason) > 160
            || (!$allDay && (!preg_match($timePattern, $start) || !preg_match($timePattern, $end) || $start >= $end))) {
            throw new UserError('กรุณาตรวจวันที่และเวลา เวลาสิ้นสุดต้องอยู่หลังเวลาเริ่ม');
        }
    }
    atomic($db, function () use ($db, $remove, $id, $date, $start, $end, $reason, $allDay): void {
        settings($db, true);
        if ($remove) {
            run($db, 'DELETE FROM booking_closures WHERE id = ?', [$id]);
            return;
        }
        $start = $allDay ? null : $start . ':00';
        $end = $allDay ? null : $end . ':00';
        $existing = run($db, 'SELECT id FROM booking_closures
            WHERE service_date = ? AND starts_at <=> ? AND ends_at <=> ?', [$date, $start, $end])->fetchColumn();
        if ($existing) {
            throw new UserError('มีรายการปิดรับจองวันและเวลานี้แล้ว');
        }
        run($db, 'INSERT INTO booking_closures (service_date, starts_at, ends_at, reason) VALUES (?, ?, ?, ?)',
            [$date, $start, $end, $reason === '' ? null : $reason]);
    });
}

function notify(PDO $db, ?int $userId, int $bookingId, string $title, string $message): void
{
    run($db, 'INSERT INTO notifications (user_id, booking_id, title, message) VALUES (?, ?, ?, ?)',
        [$userId, $bookingId, $title, $message]);
}

function visible_notification(array $user): array
{
    return $user['role'] === 'admin' ? ['n.user_id IS NULL', []] : ['n.user_id = ?', [$user['id']]];
}

function notification_count(PDO $db, array $user): int
{
    [$clause, $params] = visible_notification($user);
    return (int) run($db, "SELECT COUNT(*) FROM notifications n
        LEFT JOIN notification_reads r ON r.notification_id = n.id AND r.user_id = ?
        WHERE $clause AND r.notification_id IS NULL", [$user['id'], ...$params])->fetchColumn();
}

function read_notification(PDO $db, array $user, ?int $id = null): ?int
{
    [$clause, $params] = visible_notification($user);
    if ($id === null) {
        run($db, "INSERT IGNORE INTO notification_reads (notification_id, user_id)
            SELECT n.id, ? FROM notifications n WHERE $clause", [$user['id'], ...$params]);
        return null;
    }
    $bookingId = run($db, "SELECT n.booking_id FROM notifications n WHERE $clause AND n.id = ?",
        [...$params, $id])->fetchColumn();
    if (!$bookingId) {
        throw new UserError('ไม่พบการแจ้งเตือนนี้');
    }
    run($db, 'INSERT IGNORE INTO notification_reads (notification_id, user_id) VALUES (?, ?)', [$id, $user['id']]);
    return (int) $bookingId;
}

function can_update_visit(array $booking, string $target): bool
{
    $status = $booking['status'];
    $now = date('Y-m-d H:i:s');
    return match ($target) {
        'checked_in' => $status === 'confirmed' && $now < $booking['ends_at']
            && $now >= (new DateTimeImmutable($booking['starts_at']))->modify('-30 minutes')->format('Y-m-d H:i:s'),
        'no_show' => $status === 'confirmed' && $now >= $booking['starts_at'],
        'completed' => $status === 'checked_in',
        default => false,
    };
}

function update_visit(PDO $db, int $id, string $target): void
{
    atomic($db, function () use ($db, $id, $target): void {
        $booking = booking_by_id($db, $id, null, true);
        if (!$booking || !can_update_visit($booking, $target)) {
            throw new UserError('ยังเปลี่ยนเป็นสถานะนี้ไม่ได้ กรุณาตรวจเวลาและสถานะล่าสุด');
        }
        $timestamp = match ($target) {
            'checked_in' => 'checked_in_at', 'completed' => 'completed_at', 'no_show' => 'no_show_at',
        };
        run($db, "UPDATE bookings SET status = ?, $timestamp = NOW() WHERE id = ?", [$target, $id]);
        notify($db, (int) $booking['user_id'], $id, BOOKING_LABELS[$target],
            'ร้านอัปเดตสถานะการจอง ' . reservation_code($id));
    });
}

function refund_eligible(array $booking): bool
{
    return in_array($booking['status'], ['cancelled', 'no_show'], true) && $booking['payment_status'] === 'approved';
}

function record_refund(PDO $db, int $id, int $adminId): void
{
    $amount = input($_POST, 'amount');
    $returnedOn = input($_POST, 'returned_on');
    $note = input($_POST, 'refund_note');
    $token = input($_POST, 'refund_token');
    if (!preg_match('/^\d{1,5}(?:\.\d{1,2})?$/D', $amount) || (float) $amount <= 0
        || !booking_date($returnedOn) || $returnedOn > date('Y-m-d') || mb_strlen($note) > 300
        || !preg_match('/^[a-f0-9]{32}$/D', $token)) {
        throw new UserError('กรุณาตรวจยอดเงิน วันที่คืนเงิน และรายละเอียด');
    }
    atomic($db, function () use ($db, $id, $adminId, $amount, $returnedOn, $note, $token): void {
        $booking = booking_by_id($db, $id, null, true);
        if (!$booking || !refund_eligible($booking) || $returnedOn < substr($booking['created_at'], 0, 10)) {
            throw new UserError('บันทึกคืนเงินได้เฉพาะรายการที่ยกเลิกหรือไม่มาตามนัดและมีมัดจำที่ตรวจแล้ว');
        }
        if (run($db, 'SELECT id FROM refunds WHERE booking_id = ? AND request_token = ?', [$id, $token])->fetchColumn()) {
            return;
        }
        $returned = run($db, 'SELECT COALESCE(SUM(amount), 0) FROM refunds WHERE booking_id = ?', [$id])->fetchColumn();
        $cents = fn (mixed $value): int => (int) round((float) $value * 100);
        if ($cents($returned) + $cents($amount) > $cents($booking['deposit'])) {
            throw new UserError('ยอดคืนสะสมต้องไม่เกินมัดจำที่ชำระ');
        }
        run($db, 'INSERT INTO refunds (booking_id, amount, returned_on, note, recorded_by, request_token) VALUES (?, ?, ?, ?, ?, ?)',
            [$id, $amount, $returnedOn, $note === '' ? null : $note, $adminId, $token]);
        notify($db, (int) $booking['user_id'], $id, 'ร้านบันทึกการคืนมัดจำแล้ว',
            'รายการ ' . reservation_code($id) . ' คืนเงิน ' . money($amount));
    });
}

<?php

declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/bookings.php';
require __DIR__ . '/../app/service.php';
require __DIR__ . '/../app/auth.php';
require __DIR__ . '/../app/actions.php';
require __DIR__ . '/../app/views.php';
require __DIR__ . '/../app/auth_views.php';
require __DIR__ . '/../app/customer_views.php';
require __DIR__ . '/../app/admin_views.php';
require __DIR__ . '/../app/service_views.php';

header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' blob:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
header('Cache-Control: private, no-store');

ini_set('session.use_strict_mode', '1');
ini_set('display_errors', '0');
session_name('ban_samrab');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
try {
    if (!session_start()) {
        throw new RuntimeException('Session storage is unavailable');
    }
    $db = db();
    $settings = settings($db);
    $user = isset($_SESSION['user_id'])
        ? (run($db, 'SELECT id, name, role FROM users WHERE id = ?', [$_SESSION['user_id']])->fetch() ?: null)
        : null;
} catch (Throwable $error) {
    error_log($error->getMessage());
    http_response_code(503);
    layout_start('กำลังเตรียมระบบ', [], null, 'setup');
    notice_page('กำลังเตรียมระบบจองโต๊ะ', 'กรุณาตรวจว่า MySQL ทำงานและตั้งค่า PHP ตามขั้นตอนใน README.md');
    layout_end();
    exit;
}

$page = input($_GET, 'page', 'home');
try {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        handle_post($db, $user);
    }
    if ($page === 'media') {
        serve_image($db, require_user($user));
    }
    if (in_array($page, ['mine', 'booking'], true)) {
        require_user($user, 'customer');
    }
    if (str_starts_with($page, 'admin')) {
        require_user($user, 'admin');
    }
    if ($page === 'notifications') {
        require_user($user);
    }
    if ($user && in_array($page, ['login', 'register'], true)) {
        redirect(auth_destination(input($_GET, 'next'), $user['role']));
    }
    if ($page === 'slots') {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(time_slots($db, $settings, input($_GET, 'date')), JSON_THROW_ON_ERROR);
        exit;
    }

    $booking = null;
    if (in_array($page, ['booking', 'admin-booking'], true)) {
        $id = integer($_GET, 'id', 1, PHP_INT_MAX) ?? 0;
        $booking = booking_by_id($db, $id, $page === 'booking' ? (int) $user['id'] : null);
        if (!$booking) {
            $page = 'missing';
        }
    }
    $titles = [
        'home' => 'จองโต๊ะออนไลน์', 'review' => 'ตรวจสอบการจอง', 'mine' => 'การจองของฉัน',
        'booking' => 'รายละเอียดการจอง', 'login' => 'เข้าสู่ระบบ', 'register' => 'สมัครสมาชิก',
        'admin' => 'จัดการการจอง', 'admin-booking' => 'ตรวจสอบการจอง', 'admin-tables' => 'จัดการโต๊ะ',
        'admin-settings' => 'ตั้งค่าร้านและมัดจำ',
        'admin-today' => 'คิวจองและเช็กอิน', 'admin-closures' => 'วันปิดรับจอง',
        'notifications' => 'การแจ้งเตือน',
    ];
    if (!isset($titles[$page])) {
        http_response_code(404);
    }
    ob_start();
    $unread = $user ? notification_count($db, $user) : 0;
    layout_start($titles[$page] ?? 'ไม่พบหน้า', $settings, $user, $page, $unread);
    match ($page) {
        'home' => home_page($db, $settings),
        'review' => review_page($db, $settings, $user),
        'mine' => history_page($db, $user),
        'booking', 'admin-booking' => booking_page($db, $booking, $page === 'admin-booking'),
        'login', 'register' => auth_page($db, $settings, $page === 'register'),
        'admin' => admin_dashboard($db),
        'admin-tables' => table_settings_page($db),
        'admin-settings' => restaurant_settings_page($db, $settings),
        'admin-today' => daily_queue_page($db),
        'admin-closures' => closures_page($db),
        'notifications' => notifications_page($db, $user, $unread),
        default => notice_page('ไม่พบหน้าที่คุณต้องการ', 'ลิงก์นี้อาจหมดอายุหรือคุณไม่มีสิทธิ์เปิดรายการนี้'),
    };
    layout_end();
    ob_end_flush();
} catch (Throwable $error) {
    if (ob_get_level() > 0) {
        ob_end_clean();
    }
    error_log($error->getMessage());
    http_response_code(500);
    layout_start('ระบบขัดข้อง', $settings, $user, 'error');
    notice_page('ทำรายการไม่สำเร็จ', 'กรุณาลองใหม่อีกครั้ง');
    layout_end();
}

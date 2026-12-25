<?php

declare(strict_types=1);

const BRAND = 'TableTime';
const WEEKDAY_SHORT = [1 => 'จ.', 2 => 'อ.', 3 => 'พ.', 4 => 'พฤ.', 5 => 'ศ.', 6 => 'ส.', 7 => 'อา.'];

const ICONS = [
    'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'check' => '<path d="M20 6 9 17l-5-5"/>',
    'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
    'chevron-right' => '<path d="m9 18 6-6-6-6"/>',
    'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
    'arrow-left' => '<path d="M19 12H5M12 19l-7-7 7-7"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'cloche' => '<path d="M3 18h18"/><path d="M5 18a7 7 0 0 1 14 0"/><path d="M12 8V6"/><circle cx="12" cy="5" r="1"/>',
    'coins' => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4M16.71 13.88l.7.71-2.82 2.82"/>',
    'eye' => '<path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    'gear' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>',
    'home' => '<path d="m3 10 9-7 9 7v10a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M9 22V12h6v10"/>',
    'hourglass' => '<path d="M5 22h14M5 2h14M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    'list' => '<rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16h5"/>',
    'lock' => '<rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
    'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
    'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.8 19.8 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.12 4.18 2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.36 1.9.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.34 1.85.57 2.81.7A2 2 0 0 1 22 16.92Z"/>',
    'pin' => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'qr' => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v.01M14 20h.01M17 20h4v-3"/>',
    'refresh' => '<path d="M21 12a9 9 0 1 1-3-6.7L21 8"/><path d="M21 3v5h-5"/>',
    'download' => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M5 21h14"/>',
    'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
    'slash-circle' => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
    'table' => '<path d="M3 9h18M5 9v11M19 9v11M3 9l2-5h14l2 5"/>',
    'trash' => '<path d="M3 6h18M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6M10 11v6M14 11v6M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
    'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/>',
    'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'walk' => '<circle cx="13" cy="4" r="2"/><path d="m7 22 3-7 3 3v4M10 15l1-5 3 3 3 1M11 10 8 11l-1 3"/>',
    'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
    'x-circle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6M9 9l6 6"/>',
    'zap' => '<path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/>',
];

function icon(string $name, string $class = ''): string
{
    return '<svg class="icon ' . h($class) . '" viewBox="0 0 24 24" aria-hidden="true" focusable="false">'
        . (ICONS[$name] ?? '') . '</svg>';
}

function initials(string $name): string
{
    $name = preg_replace('/^(คุณ|นาย|นางสาว|นาง)\s*/u', '', trim($name));
    return mb_strtoupper(mb_substr($name, 0, 1)) ?: '?';
}

function brand_link(bool $admin = false): void
{
    ?>
    <a class="brand" href="<?= h(url($admin ? 'admin-today' : 'home')) ?>">
        <?= icon('cloche', 'brand-mark') ?><strong><?= BRAND ?></strong>
        <?php if ($admin): ?><span class="brand-badge">แอดมินร้าน</span><?php endif; ?>
    </a>
    <?php
}

function user_menu(array $user, int $unread = 0): void
{
    ?>
    <details class="user-menu">
        <summary aria-label="เมนูบัญชี">
            <span class="avatar" aria-hidden="true"><?= h(initials($user['name'])) ?></span>
            <span class="user-name"><?= h($user['name']) ?></span><?= icon('chevron-down') ?>
        </summary>
        <div class="user-menu-panel">
            <p><strong><?= h($user['name']) ?></strong><small><?= $user['role'] === 'admin' ? 'ผู้ดูแลร้าน' : 'สมาชิก' ?></small></p>
            <?php if ($user['role'] === 'admin'): ?>
                <a href="<?= h(url()) ?>"><?= icon('home') ?>ดูหน้าร้าน</a>
                <a class="compact-only" href="<?= h(url('admin-today')) ?>"><?= icon('list') ?>จัดการร้าน</a>
            <?php else: ?>
                <a class="compact-only" href="<?= h(url()) ?>"><?= icon('home') ?>หน้าแรก</a>
                <a class="compact-only" href="<?= h(url() . '#availability') ?>"><?= icon('search') ?>จองโต๊ะ</a>
                <a href="<?= h(url('mine')) ?>"><?= icon('list') ?>การจองของฉัน</a>
                <a class="compact-only" href="<?= h(url('notifications')) ?>"><?= icon('bell') ?>การแจ้งเตือน<?php if ($unread): ?><span class="menu-count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?></a>
            <?php endif; ?>
            <form method="post" action="<?= h(url()) ?>">
                <?php csrf_field(); ?>
                <button name="action" value="logout"><?= icon('logout') ?>ออกจากระบบ</button>
            </form>
        </div>
    </details>
    <?php
}

function layout_start(string $title, array $settings, ?array $user, string $page, int $unread = 0): void
{
    $isAdmin = ($user['role'] ?? '') === 'admin';
    $adminPage = str_starts_with($page, 'admin') || ($page === 'notifications' && $isAdmin);
    $accountPage = in_array($page, ['login', 'register'], true);
    $accountNext = $accountPage ? login_return(input($_GET, 'next')) : login_return('?' . http_build_query($_GET));
    $message = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    $GLOBALS['layout_admin'] = $adminPage;
    $GLOBALS['layout_settings'] = $settings;
    ?>
    <!doctype html>
    <html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#1f5c45">
        <title><?= h($title) ?> · <?= BRAND ?></title>
        <link rel="stylesheet" href="assets/site.css?v=13">
        <script src="assets/site.js?v=13" defer></script>
    </head>
    <body class="<?= $adminPage ? 'admin-body' : ($accountPage ? 'account-body' : 'public-body') ?>">
        <a class="skip-link" href="#content">ข้ามไปเนื้อหา</a>
        <header class="site-header">
            <div class="<?= $adminPage ? 'admin-topbar' : 'container' ?> header-inner">
                <?php brand_link($adminPage); ?>
                <?php if (!$adminPage): ?>
                    <nav class="main-nav" aria-label="เมนูหลัก">
                        <a href="<?= h(url()) ?>" <?= $page === 'home' ? 'aria-current="page"' : '' ?>>หน้าแรก</a>
                        <a href="<?= h(url() . '#availability') ?>" <?= $page === 'review' ? 'aria-current="page"' : '' ?>>จองโต๊ะ</a>
                        <?php if ($user && !$isAdmin): ?>
                            <a href="<?= h(url('mine')) ?>" <?= in_array($page, ['mine', 'booking'], true) ? 'aria-current="page"' : '' ?>>การจองของฉัน</a>
                            <a class="nav-dot-link" href="<?= h(url('notifications')) ?>" <?= $page === 'notifications' ? 'aria-current="page"' : '' ?>>การแจ้งเตือน<?php if ($unread): ?><span class="nav-dot" aria-label="<?= $unread ?> รายการยังไม่ได้อ่าน"></span><?php endif; ?></a>
                        <?php else: ?>
                            <a href="<?= h(url() . '#about') ?>">เกี่ยวกับร้าน</a>
                            <a href="<?= h(url() . '#contact') ?>">ติดต่อเรา</a>
                        <?php endif; ?>
                        <?php if ($isAdmin): ?>
                            <a href="<?= h(url('admin-today')) ?>">จัดการร้าน</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
                <div class="header-actions">
                    <?php if ($user): ?>
                        <a class="icon-button<?= $adminPage ? '' : ' compact-only' ?>" href="<?= h(url('notifications')) ?>" aria-label="การแจ้งเตือน <?= $unread ?> รายการยังไม่ได้อ่าน">
                            <?= icon('bell') ?><?php if ($unread): ?><span class="bell-count"><?= $unread > 99 ? '99+' : $unread ?></span><?php endif; ?>
                        </a>
                        <?php user_menu($user, $unread); ?>
                    <?php else: ?>
                        <a class="button outline small" href="<?= h(url('login', ['next' => $accountNext])) ?>" <?= $page === 'login' ? 'aria-current="page"' : '' ?>>เข้าสู่ระบบ</a>
                        <a class="button primary small" href="<?= h(url('register', ['next' => $accountNext])) ?>" <?= $page === 'register' ? 'aria-current="page"' : '' ?>>สมัครสมาชิก</a>
                    <?php endif; ?>
                </div>
            </div>
        </header>
        <?php if ($adminPage): ?>
            <div class="admin-shell">
                <?php admin_sidebar($settings, $page); ?>
                <main id="content" class="admin-main">
        <?php else: ?>
            <main id="content">
        <?php endif; ?>
            <?php if ($message): ?>
                <div class="<?= $adminPage ? '' : 'container' ?> flash-wrap">
                    <div class="notice <?= h($message[0]) ?>" role="<?= $message[0] === 'error' ? 'alert' : 'status' ?>"><?= icon($message[0] === 'error' ? 'x-circle' : ($message[0] === 'success' ? 'check-circle' : 'info')) ?><span><?= h($message[1]) ?></span></div>
                </div>
            <?php endif; ?>
    <?php
}

function admin_sidebar(array $settings, string $page): void
{
    $links = [
        'admin-today' => ['calendar', 'คิวจองและเช็กอิน'],
        'admin' => ['list', 'รายการจองทั้งหมด'],
        'admin-tables' => ['table', 'โต๊ะอาหาร'],
        'admin-closures' => ['slash-circle', 'วันปิดรับจอง'],
        'admin-settings' => ['gear', 'ตั้งค่าร้านและมัดจำ'],
        'notifications' => ['bell', 'การแจ้งเตือน'],
    ];
    $current = $page === 'admin-booking' ? 'admin' : $page;
    ?>
    <aside class="admin-sidebar">
        <div class="sidebar-store">
            <span class="store-thumb" aria-hidden="true"></span>
            <div><strong><?= h($settings['restaurant_name']) ?></strong><small>โหมดผู้ดูแลร้าน</small></div>
        </div>
        <nav aria-label="เมนูผู้ดูแลร้าน">
            <?php foreach ($links as $target => [$iconName, $label]): ?>
                <a href="<?= h(url($target)) ?>" <?= $current === $target ? 'aria-current="page"' : '' ?>><?= icon($iconName) ?><span><?= h($label) ?></span></a>
            <?php endforeach; ?>
        </nav>
    </aside>
    <?php
}

function admin_nav(string $current): void
{
    // เมนูผู้ดูแลอยู่ในแถบด้านข้างของ layout แล้ว
}

function layout_end(): void
{
    $settings = $GLOBALS['layout_settings'] ?? [];
    if (!empty($GLOBALS['layout_admin'])) {
        ?>
                </main>
            </div>
        </body>
        </html>
        <?php
        return;
    }
    ?>
        </main>
        <footer class="site-footer" id="contact">
            <div class="container footer-inner">
                <div class="footer-brand">
                    <?php brand_link(); ?>
                    <p>ค้นหาโต๊ะว่าง จองง่าย ยืนยันสะดวก ในไม่กี่ขั้นตอน</p>
                </div>
                <?php if ($settings): ?>
                    <div class="footer-contact">
                        <strong><?= h($settings['restaurant_name'] ?? '') ?></strong>
                        <?php if (!empty($settings['address'])): ?><span><?= icon('pin') ?><?= h($settings['address']) ?></span><?php endif; ?>
                        <?php if (!empty($settings['opens_at'])): ?><span><?= icon('clock') ?><?= h(opening_text($settings)) ?></span><?php endif; ?>
                        <?php if (!empty($settings['phone'])): ?><span><?= icon('phone') ?><a href="tel:<?= h($settings['phone']) ?>"><?= h(phone_text($settings['phone'])) ?></a></span><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
            <div class="container footer-bottom">© <?= date('Y') + 543 ?> <?= BRAND ?> · ระบบจองโต๊ะร้านอาหารออนไลน์</div>
        </footer>
    </body>
    </html>
    <?php
}

function opening_text(array $settings): string
{
    $days = array_intersect_key(WEEKDAYS, array_flip(explode(',', $settings['weekdays'] ?? '')));
    $label = count($days) === 7 ? 'เปิดทุกวัน' : 'เปิด ' . implode(' ', array_intersect_key(WEEKDAY_SHORT, $days));
    return $label . ' ' . clock_time($settings['opens_at']) . ' – ' . clock_time($settings['closes_at']) . ' น.';
}

function notice_page(string $title, string $description, string $backUrl = '', string $backLabel = 'กลับหน้าแรก'): void
{
    ?>
    <section class="container narrow section">
        <div class="panel stack notice-panel">
            <?= icon('info', 'notice-icon') ?>
            <h1><?= h($title) ?></h1>
            <p class="muted"><?= h($description) ?></p>
            <div><a class="button outline" href="<?= h($backUrl !== '' ? $backUrl : url()) ?>"><?= h($backLabel) ?></a></div>
        </div>
    </section>
    <?php
}

function forbidden_page(array $user): never
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    http_response_code(403);
    $admin = $user['role'] === 'admin';
    layout_start('ไม่มีสิทธิ์เข้าถึง', $GLOBALS['settings'] ?? [], $user, 'forbidden');
    notice_page('คุณไม่มีสิทธิ์เข้าถึงหน้านี้',
        $admin ? 'หน้านี้สำหรับลูกค้าเท่านั้น บัญชีผู้ดูแลร้านจัดการการจองได้จากหน้าจัดการร้าน'
            : 'หน้านี้สำหรับผู้ดูแลร้านเท่านั้น หากต้องการดูการจองของคุณ ไปที่หน้าการจองของฉัน',
        url($admin ? 'admin-today' : 'mine'), $admin ? 'ไปหน้าจัดการร้าน' : 'ไปที่การจองของฉัน');
    layout_end();
    exit;
}

function hidden(string $name, mixed $value): void
{
    echo '<input type="hidden" name="' . h($name) . '" value="' . h($value) . '">';
}

const STATUS_ICONS = [
    'payment_due' => 'coins', 'review' => 'hourglass', 'ready' => 'hourglass', 'confirmed' => 'check',
    'cancelled' => 'x', 'expired' => 'clock', 'checked_in' => 'check', 'completed' => 'check-circle', 'no_show' => 'x',
    'none' => 'coins', 'pending' => 'hourglass', 'rejected' => 'x', 'approved' => 'check', 'not_required' => 'check',
];

function status_badge(string $status, array $labels = BOOKING_LABELS, string $prefix = ''): void
{
    ?>
    <span class="status <?= h($status) ?>"><?= icon(STATUS_ICONS[$status] ?? 'info') ?><?= h($prefix . ($labels[$status] ?? $status)) ?></span>
    <?php
}

function action_form(string $action, string $text, int $id, string $style = 'secondary', string $confirm = '', array $queue = [], string $iconName = ''): void
{
    ?>
    <form method="post" <?= $confirm !== '' ? 'data-confirm="' . h($confirm) . '"' : '' ?>>
        <?php csrf_field(); hidden('id', $id); ?>
        <?php foreach ($queue as $key => $value) { hidden($key, $value); } ?>
        <button class="button <?= h($style) ?>" name="action" value="<?= h($action) ?>"><?= $iconName ? icon($iconName) : '' ?><?= h($text) ?></button>
    </form>
    <?php
}

function page_title(string $iconName, string $title, string $subtitle = ''): void
{
    ?>
    <div class="page-title">
        <?php if ($iconName): ?><span class="page-title-icon"><?= icon($iconName) ?></span><?php endif; ?>
        <div><h1><?= h($title) ?></h1><?php if ($subtitle): ?><p class="muted"><?= h($subtitle) ?></p><?php endif; ?></div>
    </div>
    <?php
}

<?php

declare(strict_types=1);

function queue_status(array $booking): void
{
    $status = effective_status($booking);
    if ($status !== 'confirmed') {
        status_badge($status);
        return;
    }
    $minutes = (int) floor((strtotime($booking['starts_at']) - time()) / 60);
    $label = $minutes > 0 && $minutes <= 120 ? 'รอเช็กอิน (อีก ' . $minutes . ' นาที)' : 'รอเช็กอิน';
    ?>
    <span class="status <?= $minutes > 0 && $minutes <= 120 ? 'review' : 'waiting' ?>"><?= icon('clock') ?><?= h($label) ?></span>
    <?php
}

function daily_queue_page(PDO $db): void
{
    $today = date('Y-m-d');
    $date = input($_GET, 'date', $today);
    $day = booking_date($date) ?? new DateTimeImmutable($today);
    $date = $day->format('Y-m-d');
    $query = mb_substr(input($_GET, 'q'), 0, 100);
    $items = run($db, 'SELECT b.id, b.table_name, b.guest_count, b.starts_at, b.ends_at,
        b.status, b.payment_status, b.hold_until, u.name FROM bookings b JOIN users u ON u.id = b.user_id
        WHERE b.starts_at >= ? AND b.starts_at < ? ORDER BY b.starts_at, b.table_name, b.id',
        [$date . ' 00:00:00', $day->modify('+1 day')->format('Y-m-d') . ' 00:00:00'])->fetchAll();
    $counts = array_count_values(array_map('effective_status', $items));
    $live = array_filter($items, fn ($item) => !in_array(effective_status($item), ['cancelled', 'expired'], true));
    $visible = $query === '' ? $items : array_filter($items, function (array $item) use ($query): bool {
        foreach ([$item['name'], $item['table_name'], reservation_code((int) $item['id'])] as $value) {
            if (mb_stripos($value, $query) !== false) {
                return true;
            }
        }
        return false;
    });
    $pending = count($live) - ($counts['checked_in'] ?? 0) - ($counts['completed'] ?? 0) - ($counts['no_show'] ?? 0);
    ?>
    <div class="queue-layout">
        <section class="panel stack queue-panel">
            <div class="queue-head">
                <div><h1 class="queue-heading"><?= $date === $today ? 'คิวจองวันนี้' : 'คิวจอง' ?></h1>
                    <p class="muted"><?= h(long_date($date)) ?></p></div>
                <dl class="queue-stats">
                    <div><dt>จองทั้งหมด</dt><dd><?= count($live) ?></dd></div>
                    <div class="<?= ($counts['review'] ?? 0) > 0 ? 'attention' : '' ?>"><dt>รอตรวจสลิป</dt><dd><?= $counts['review'] ?? 0 ?></dd></div>
                    <div><dt>รอดำเนินการ</dt><dd><?= max(0, $pending) ?></dd></div>
                    <div><dt>เช็กอินแล้ว</dt><dd><?= ($counts['checked_in'] ?? 0) + ($counts['completed'] ?? 0) ?></dd></div>
                </dl>
            </div>
            <form class="queue-toolbar" method="get">
                <?php hidden('page', 'admin-today'); ?>
                <div class="date-stepper">
                    <a class="icon-button" href="<?= h(url('admin-today', ['date' => $day->modify('-1 day')->format('Y-m-d')])) ?>" aria-label="วันก่อนหน้า"><?= icon('chevron-left') ?></a>
                    <label class="sr-only" for="queue-date">วันที่</label>
                    <input id="queue-date" type="date" name="date" value="<?= h($date) ?>" required data-autosubmit>
                    <a class="icon-button" href="<?= h(url('admin-today', ['date' => $day->modify('+1 day')->format('Y-m-d')])) ?>" aria-label="วันถัดไป"><?= icon('chevron-right') ?></a>
                </div>
                <label class="search-input"><?= icon('search') ?><span class="sr-only">ค้นหาคิว</span>
                    <input type="search" name="q" value="<?= h($query) ?>" placeholder="ค้นหาชื่อลูกค้า / รหัสการจอง / หมายเลขโต๊ะ" maxlength="100"></label>
                <a class="button outline" href="<?= h(url('admin-today', array_filter(['date' => $date === $today ? '' : $date, 'q' => $query]))) ?>"><?= icon('refresh') ?>รีเฟรช</a>
                <?php if ($date !== $today): ?><a class="button primary" href="<?= h(url('admin-today')) ?>"><?= icon('calendar') ?>วันนี้</a><?php endif; ?>
            </form>
            <?php if (!$visible): ?>
                <div class="empty">
                    <?= icon('calendar', 'empty-icon') ?>
                    <h3><?= $query === '' ? 'ยังไม่มีคิวจองในวันนี้' : 'ไม่พบคิวที่ตรงกับคำค้นหา' ?></h3>
                    <p><?= $query === '' ? 'เลือกวันที่อื่นเพื่อดูรายการจอง' : 'ลองค้นด้วยชื่อผู้จอง รหัสจอง หรือชื่อโต๊ะ' ?></p>
                </div>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="data-table queue-table">
                        <thead><tr><th>เวลา</th><th>รหัสการจอง</th><th>ชื่อลูกค้า</th><th>จำนวน</th><th>โต๊ะ</th><th>สถานะ</th><th>การดำเนินการ</th><th><span class="sr-only">รายละเอียด</span></th></tr></thead>
                        <tbody>
                            <?php foreach ($visible as $booking): ?>
                                <tr>
                                    <td class="time-cell"><span class="dot" aria-hidden="true"></span><?= h(clock_time($booking['starts_at'])) ?> น.</td>
                                    <td><?= h(reservation_code((int) $booking['id'])) ?></td>
                                    <td><?= h($booking['name']) ?></td>
                                    <td><span class="with-icon"><?= icon('users') ?><?= (int) $booking['guest_count'] ?> คน</span></td>
                                    <td><?= h($booking['table_name']) ?></td>
                                    <td><?php queue_status($booking); ?></td>
                                    <td><div class="actions nowrap"><?php if (effective_status($booking) === 'review'): ?>
                                        <a class="button primary small" href="<?= h(url('admin-booking', ['id' => $booking['id']])) ?>"><?= icon('eye') ?>ตรวจสลิป</a>
                                    <?php elseif (effective_status($booking) === 'payment_due'): ?>
                                        <span class="muted">รอลูกค้าโอน</span>
                                    <?php else: visit_buttons($booking, ['queue_date' => $date, 'queue_query' => $query]); endif; ?></div></td>
                                    <td><a class="icon-button ghost" href="<?= h(url('admin-booking', ['id' => $booking['id']])) ?>" aria-label="รายละเอียด <?= h(reservation_code((int) $booking['id'])) ?>"><?= icon('chevron-right') ?></a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>
    <?php
}

function visit_buttons(array $booking, array $queue = []): void
{
    $shown = false;
    foreach ([
        'checked_in' => ['เช็กอิน', 'primary small', 'walk'],
        'completed' => ['สิ้นสุดบริการ', 'soft small', 'check'],
        'no_show' => ['ไม่มา (No-show)', 'outline small', 'clock'],
    ] as $state => [$label, $style, $iconName]) {
        if (can_update_visit($booking, $state)) {
            $shown = true;
            action_form($state, $label, (int) $booking['id'], $style,
                $state === 'no_show' ? 'ยืนยันว่าลูกค้าไม่มาตามนัดหรือไม่' : '', $queue, $iconName);
        }
    }
    if (!$shown && $booking['status'] === 'confirmed') {
        echo '<button class="button outline small" type="button" disabled>' . icon('walk') . 'เช็กอิน</button>';
    }
}

function closures_page(PDO $db): void
{
    $closures = $db->query('SELECT * FROM booking_closures WHERE service_date >= CURRENT_DATE()
        ORDER BY service_date, starts_at, id')->fetchAll();
    ?>
    <?php page_title('calendar', 'วันปิดรับจอง', 'กำหนดวันหรือช่วงเวลาที่ไม่เปิดรับจอง เช่น วันหยุดร้านหรือช่วงปรับปรุง รายการที่จองไว้แล้วยังอยู่ในคิว'); ?>
    <div class="two-col">
        <form class="panel stack" method="post" data-closure-form>
            <?php csrf_field(); ?>
            <h2>เพิ่มช่วงปิดรับจอง</h2>
            <fieldset class="radio-row">
                <legend>ประเภทการปิดรับจอง</legend>
                <label><input type="radio" name="mode" value="all_day" checked data-closure-mode>ปิดทั้งวัน</label>
                <label><input type="radio" name="mode" value="time" data-closure-mode>ปิดเฉพาะช่วงเวลา</label>
            </fieldset>
            <label><span>วันที่ <span class="required">*</span></span><input type="date" name="service_date" min="<?= h(date('Y-m-d')) ?>"
                value="<?= h(date('Y-m-d')) ?>" required></label>
            <div class="field-pair" data-closure-times>
                <label>เริ่มปิด<input type="time" name="starts_at"></label>
                <label>เปิดรับอีกครั้ง<input type="time" name="ends_at"></label>
            </div>
            <label>เหตุผล (ไม่บังคับ)<input name="reason" maxlength="160" placeholder="เช่น ปิดปรับปรุงร้าน"></label>
            <button class="button primary block" name="action" value="save_closure"><?= icon('plus') ?>เพิ่มช่วงปิดรับจอง</button>
        </form>
        <section class="panel stack">
            <h2>รายการช่วงปิดรับจอง <span class="muted">(<?= count($closures) ?> รายการ)</span></h2>
            <?php if (!$closures): ?>
                <div class="empty slim"><?= icon('calendar', 'empty-icon') ?><p>ยังไม่มีวันปิดรับจองเพิ่มเติม</p></div>
            <?php endif; ?>
            <?php foreach ($closures as $closure): ?>
                <article class="closure-row">
                    <span class="closure-icon"><?= icon('calendar') ?></span>
                    <div class="closure-body">
                        <div class="closure-title"><strong><?= h(long_date($closure['service_date'])) ?></strong>
                            <span class="status <?= $closure['starts_at'] === null ? 'confirmed' : 'review' ?>"><?= $closure['starts_at'] === null ? 'ปิดทั้งวัน'
                                : h(clock_time($closure['starts_at']) . ' – ' . clock_time($closure['ends_at']) . ' น.') ?></span></div>
                        <?php if ($closure['reason']): ?><small><?= h($closure['reason']) ?></small><?php endif; ?>
                    </div>
                    <form method="post" data-confirm="นำช่วงปิดนี้ออกจากตารางหรือไม่">
                        <?php csrf_field(); hidden('id', $closure['id']); ?>
                        <button class="icon-button danger" name="action" value="delete_closure" aria-label="ลบช่วงปิดรับจอง <?= h(thai_date($closure['service_date'])) ?>"><?= icon('trash') ?></button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    </div>
    <?php
}

function notification_icon(string $title): string
{
    return match (true) {
        str_contains($title, 'คืน') => 'refresh',
        str_contains($title, 'สลิป') => 'coins',
        str_contains($title, 'ยกเลิก') || str_contains($title, 'ไม่มา') => 'x-circle',
        str_contains($title, 'ยืนยัน') || str_contains($title, 'มาถึง') || str_contains($title, 'เสร็จ') => 'check-circle',
        str_contains($title, 'ได้รับ') || str_contains($title, 'รอ') => 'calendar',
        default => 'bell',
    };
}

function notifications_page(PDO $db, array $user, int $unread): void
{
    [$clause, $params] = visible_notification($user);
    $page = integer($_GET, 'p', 1, 1000000) ?? 1;
    $count = (int) run($db, "SELECT COUNT(*) FROM notifications n WHERE $clause", $params)->fetchColumn();
    $pages = max(1, (int) ceil($count / 25));
    $page = min($pages, $page);
    $offset = ($page - 1) * 25;
    $items = run($db, "SELECT n.id, n.title, n.message, n.created_at, r.read_at FROM notifications n
        LEFT JOIN notification_reads r ON r.notification_id = n.id AND r.user_id = ?
        WHERE $clause ORDER BY n.id DESC LIMIT 25 OFFSET $offset", [$user['id'], ...$params])->fetchAll();
    $admin = $user['role'] === 'admin';
    ?>
    <section class="<?= $admin ? '' : 'container section' ?>">
        <div class="inbox-layout <?= $admin ? 'admin' : '' ?>">
            <?php if (!$admin): ?>
                <aside class="inbox-banner"><div><h1>การแจ้งเตือน</h1><p>อัปเดตทุกความเคลื่อนไหว เกี่ยวกับการจองของคุณ</p></div></aside>
            <?php endif; ?>
            <div class="panel stack">
                <div class="split">
                    <div><h2>การแจ้งเตือน</h2><p class="muted">ยังไม่ได้อ่าน <?= $unread ?> รายการ</p></div>
                    <?php if ($unread): ?>
                        <?php action_form('read_all_notifications', 'ทำเครื่องหมายว่าอ่านทั้งหมด', 0, 'link', '', [], 'check'); ?>
                    <?php endif; ?>
                </div>
                <?php if (!$items): ?>
                    <div class="empty"><?= icon('bell', 'empty-icon') ?><h3>ยังไม่มีการแจ้งเตือน</h3><p>การอัปเดตรายการจองจะแสดงที่นี่</p></div>
                <?php else: ?>
                    <div class="inbox-list">
                        <?php foreach ($items as $item): ?>
                            <form method="post" class="inbox-item <?= $item['read_at'] === null ? 'unread' : '' ?>">
                                <?php csrf_field(); hidden('id', $item['id']); ?>
                                <button name="action" value="read_notification">
                                    <span class="inbox-icon"><?= icon(notification_icon($item['title'])) ?></span>
                                    <span class="inbox-text"><strong><?= h($item['title']) ?></strong><small><?= h($item['message']) ?></small></span>
                                    <span class="inbox-time"><?= h(time_ago($item['created_at'])) ?>
                                        <?php if ($item['read_at'] === null): ?><span class="unread-dot" aria-label="ยังไม่ได้อ่าน"></span><?php endif; ?></span>
                                </button>
                            </form>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($pages > 1): ?>
                    <nav class="actions pagination" aria-label="หน้าการแจ้งเตือน">
                        <?php if ($page > 1): ?><a class="button outline small" href="<?= h(url('notifications', ['p' => $page - 1])) ?>">หน้าก่อนหน้า</a><?php endif; ?>
                        <span>หน้า <?= $page ?> จาก <?= $pages ?></span>
                        <?php if ($page < $pages): ?><a class="button outline small" href="<?= h(url('notifications', ['p' => $page + 1])) ?>">หน้าถัดไป</a><?php endif; ?>
                    </nav>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <?php
}

function refunds_panel(PDO $db, array $booking, bool $admin): void
{
    if (!refund_eligible($booking)) {
        return;
    }
    $items = run($db, 'SELECT amount, returned_on, note FROM refunds WHERE booking_id = ? ORDER BY returned_on DESC, id DESC',
        [$booking['id']])->fetchAll();
    $returned = array_sum(array_column($items, 'amount'));
    $remaining = round((float) $booking['deposit'] - $returned, 2);
    ?>
    <section class="panel stack refund-panel" aria-labelledby="refund-title">
        <div class="split"><h2 id="refund-title">การคืนมัดจำ</h2>
            <strong>คืนแล้ว <?= h(money($returned)) ?> จากมัดจำ <?= h(money($booking['deposit'])) ?></strong></div>
        <?php if (!$items): ?><p class="muted">ยังไม่มีบันทึกการคืนมัดจำ</p><?php endif; ?>
        <?php foreach ($items as $item): ?>
            <div class="payment-row split">
                <div><strong><?= h(thai_date($item['returned_on'])) ?></strong>
                    <?php if ($item['note']): ?><p class="muted"><?= h($item['note']) ?></p><?php endif; ?></div>
                <span class="status approved"><?= h(money($item['amount'])) ?></span>
            </div>
        <?php endforeach; ?>
        <?php if ($admin && $remaining > 0): ?>
            <form method="post" class="stack" data-confirm="ยืนยันว่าคืนเงินตามยอดนี้แล้วหรือไม่">
                <?php csrf_field(); hidden('id', $booking['id']); ?>
                <?php hidden('refund_token', bin2hex(random_bytes(16))); ?>
                <p class="muted">บันทึกหลังจากคืนเงินแล้ว ระบบทำหน้าที่เก็บประวัติการคืนเงิน</p>
                <div class="field-pair">
                    <label>ยอดที่คืน (บาท)<input type="number" name="amount" min="0.01" step="0.01"
                        max="<?= h(number_format($remaining, 2, '.', '')) ?>" required></label>
                    <label>วันที่คืน<input type="date" name="returned_on" value="<?= h(date('Y-m-d')) ?>"
                        min="<?= h(substr($booking['created_at'], 0, 10)) ?>" max="<?= h(date('Y-m-d')) ?>" required></label>
                </div>
                <label>ข้อความที่ลูกค้าจะเห็น<input name="refund_note" maxlength="300" placeholder="ระบุรายละเอียดเพิ่มเติมได้"></label>
                <div><button class="button primary" name="action" value="refund">บันทึกการคืนมัดจำ</button></div>
            </form>
        <?php endif; ?>
    </section>
    <?php
}

function booking_progress(array $booking, string $status): void
{
    if (in_array($status, ['cancelled', 'expired'], true)) {
        return;
    }
    if ((float) $booking['deposit'] > 0) {
        $steps = ['ส่งรายการจอง', 'รอตรวจสลิป', 'รอยืนยันโต๊ะ', 'ยืนยันแล้ว'];
        $current = match ($status) { 'payment_due' => 0, 'review' => 1, 'ready' => 2, default => 3 };
    } else {
        $steps = ['ส่งรายการจอง', 'รอยืนยันโต๊ะ', 'ยืนยันแล้ว'];
        $current = $status === 'ready' ? 1 : 2;
    }
    ?>
    <ol class="booking-progress" aria-label="ความคืบหน้าการจอง">
        <?php foreach ($steps as $index => $label): ?>
            <li class="<?= $index < $current ? 'done' : ($index === $current ? 'current' : 'upcoming') ?>"
                <?= $index === $current ? 'aria-current="step"' : '' ?>>
                <span aria-hidden="true"><?= $index < $current ? '✓' : $index + 1 ?></span><?= h($label) ?>
            </li>
        <?php endforeach; ?>
    </ol>
    <?php
}

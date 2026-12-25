<?php

declare(strict_types=1);

const ADMIN_TABS = [
    '' => 'ทั้งหมด', 'review' => 'รอตรวจสลิป', 'ready' => 'รอยืนยันโต๊ะ', 'confirmed' => 'ยืนยันแล้ว',
    'checked_in' => 'มาถึงแล้ว', 'completed' => 'เสร็จสิ้น', 'cancelled' => 'ยกเลิก', 'no_show' => 'ไม่มา (No-show)',
    'payment_due' => 'รอชำระ', 'expired' => 'หมดเวลา',
];

function pagination(string $page, array $params, int $current, int $pages): void
{
    if ($pages <= 1) {
        return;
    }
    $numbers = array_unique(array_filter([1, $current - 1, $current, $current + 1, $pages], fn ($n) => $n >= 1 && $n <= $pages));
    sort($numbers);
    ?>
    <nav class="pager" aria-label="เลือกหน้า">
        <?php if ($current > 1): ?><a class="pager-link" href="<?= h(url($page, $params + ['p' => $current - 1])) ?>" aria-label="หน้าก่อนหน้า"><?= icon('chevron-left') ?></a><?php endif; ?>
        <?php $last = 0; foreach ($numbers as $number): ?>
            <?php if ($number - $last > 1): ?><span class="pager-gap">…</span><?php endif; ?>
            <a class="pager-link <?= $number === $current ? 'active' : '' ?>" href="<?= h(url($page, $params + ['p' => $number])) ?>"
                <?= $number === $current ? 'aria-current="page"' : '' ?>><?= $number ?></a>
        <?php $last = $number; endforeach; ?>
        <?php if ($current < $pages): ?><a class="pager-link" href="<?= h(url($page, $params + ['p' => $current + 1])) ?>" aria-label="หน้าถัดไป"><?= icon('chevron-right') ?></a><?php endif; ?>
    </nav>
    <?php
}

function admin_dashboard(PDO $db): void
{
    $status = input($_GET, 'status');
    $status = isset(ADMIN_TABS[$status]) ? $status : '';
    $from = booking_date(input($_GET, 'from')) ? input($_GET, 'from') : '';
    $to = booking_date(input($_GET, 'to')) ? input($_GET, 'to') : '';
    $per = in_array((int) input($_GET, 'per'), [10, 25, 50], true) ? (int) input($_GET, 'per') : 10;
    $page = integer($_GET, 'p', 1, 1000000) ?? 1;
    $clauses = [
        'payment_due' => "b.status = 'payment_due' AND b.hold_until > NOW()",
        'review' => "b.payment_status = 'pending'",
        'ready' => "b.status = 'ready'",
        'confirmed' => "b.status = 'confirmed'",
        'checked_in' => "b.status = 'checked_in'",
        'completed' => "b.status = 'completed'",
        'no_show' => "b.status = 'no_show'",
        'cancelled' => "b.status = 'cancelled'",
        'expired' => "(b.status = 'expired' OR (b.status = 'payment_due' AND b.hold_until <= NOW()))",
    ];
    $where = [];
    $params = [];
    if (isset($clauses[$status])) {
        $where[] = $clauses[$status];
    }
    if ($from !== '') {
        $where[] = 'b.starts_at >= ?';
        $params[] = $from . ' 00:00:00';
    }
    if ($to !== '') {
        $where[] = 'b.starts_at < ?';
        $params[] = (new DateTimeImmutable($to))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    }
    $sqlWhere = $where ? ' WHERE ' . implode(' AND ', $where) : '';
    $stats = $db->query("SELECT COUNT(*) AS total, COUNT(CASE WHEN payment_status = 'pending' THEN 1 END) AS review,
        COUNT(CASE WHEN status = 'ready' THEN 1 END) AS ready,
        COUNT(CASE WHEN status = 'confirmed' THEN 1 END) AS confirmed FROM bookings")->fetch();
    $count = (int) run($db, 'SELECT COUNT(*) FROM bookings b' . $sqlWhere, $params)->fetchColumn();
    $pages = max(1, (int) ceil($count / $per));
    $page = min($page, $pages);
    $offset = ($page - 1) * $per;
    $items = run($db, 'SELECT b.id, b.table_name, b.starts_at, b.guest_count, b.status, b.payment_status, b.hold_until, b.deposit, u.name
        FROM bookings b JOIN users u ON u.id = b.user_id' . $sqlWhere . " ORDER BY b.starts_at DESC, b.id DESC LIMIT $per OFFSET $offset", $params)->fetchAll();
    $keep = array_filter(['status' => $status, 'from' => $from, 'to' => $to, 'per' => $per === 10 ? '' : $per]);
    ?>
    <?php page_title('', 'รายการจองทั้งหมด'); ?>
    <div class="stats-grid">
        <?php foreach ([
            '' => ['total', 'calendar', 'รายการทั้งหมด', 'tone-green'],
            'review' => ['review', 'list', 'รอตรวจสลิป', 'tone-amber'],
            'ready' => ['ready', 'hourglass', 'รอยืนยันโต๊ะ', 'tone-blue'],
            'confirmed' => ['confirmed', 'check-circle', 'ยืนยันแล้ว', 'tone-mint'],
        ] as $key => [$stat, $iconName, $label, $tone]): ?>
            <a class="stat-card <?= $tone ?> <?= $key === $status ? 'selected' : '' ?>" href="<?= h(url('admin', array_filter(['status' => $key]))) ?>">
                <span class="stat-icon"><?= icon($iconName) ?></span>
                <span><span><?= h($label) ?></span><strong><?= (int) $stats[$stat] ?> <small>รายการ</small></strong></span>
            </a>
        <?php endforeach; ?>
    </div>
    <section class="panel stack">
        <div class="filter-bar">
            <nav class="pill-tabs" aria-label="กรองตามสถานะ">
                <?php foreach (array_slice(ADMIN_TABS, 0, 8, true) as $key => $label): ?>
                    <a class="pill <?= $status === $key ? 'active' : '' ?>" href="<?= h(url('admin', array_filter(['status' => $key, 'from' => $from, 'to' => $to]))) ?>"
                        <?= $status === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <form class="date-range" method="get">
                <?php hidden('page', 'admin'); if ($status) { hidden('status', $status); } ?>
                <label><span class="sr-only">ตั้งแต่วันที่</span><input type="date" name="from" value="<?= h($from) ?>"></label>
                <span aria-hidden="true">–</span>
                <label><span class="sr-only">ถึงวันที่</span><input type="date" name="to" value="<?= h($to) ?>"></label>
                <button class="button outline small"><?= icon('search') ?>ตัวกรอง</button>
            </form>
        </div>
        <?php if (!$items): ?>
            <div class="empty"><?= icon('list', 'empty-icon') ?><h3>ยังไม่มีรายการจองในสถานะนี้</h3></div>
        <?php else: ?>
            <div class="table-scroll">
                <table class="data-table">
                    <thead><tr><th>รหัสการจอง</th><th>วันที่</th><th>เวลา</th><th>ชื่อลูกค้า</th><th>จำนวน</th><th>โต๊ะ</th><th>สถานะ</th><th>ยอดมัดจำ</th><th>การดำเนินการ</th></tr></thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td><?= h(reservation_code((int) $item['id'])) ?></td>
                                <td><?= h(long_date($item['starts_at'])) ?></td>
                                <td><?= h(clock_time($item['starts_at'])) ?> น.</td>
                                <td><?= h($item['name']) ?></td>
                                <td><?= (int) $item['guest_count'] ?> คน</td>
                                <td><?= h($item['table_name']) ?></td>
                                <td><?php status_badge($item['payment_status'] === 'pending' ? 'review' : effective_status($item)); ?></td>
                                <td><?= h(money($item['deposit'])) ?></td>
                                <td><a class="link-button" href="<?= h(url('admin-booking', ['id' => $item['id']])) ?>"><?= icon('eye') ?>ดูรายละเอียด</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <div class="table-footer">
            <form method="get" class="per-page">
                <?php hidden('page', 'admin'); foreach (array_diff_key($keep, ['per' => 1]) as $key => $value) { hidden($key, $value); } ?>
                <label>แสดง <select name="per" data-autosubmit>
                    <?php foreach ([10, 25, 50] as $option): ?><option <?= $option === $per ? 'selected' : '' ?>><?= $option ?></option><?php endforeach; ?>
                </select> รายการต่อหน้า</label>
            </form>
            <span class="muted"><?= $count ? ($offset + 1) . ' - ' . min($offset + $per, $count) . ' จาก ' . $count . ' รายการ' : '0 รายการ' ?></span>
            <?php pagination('admin', $keep, $page, $pages); ?>
        </div>
    </section>
    <?php
}

function admin_booking_page(PDO $db, array $booking): void
{
    $id = (int) $booking['id'];
    $status = effective_status($booking);
    $payments = run($db, 'SELECT id, status, note, submitted_at, reviewed_at FROM payments WHERE booking_id = ?
        ORDER BY id DESC', [$id])->fetchAll();
    $latest = $payments[0] ?? null;
    $visits = (int) run($db, "SELECT COUNT(*) FROM bookings WHERE user_id = ? AND status IN ('confirmed','checked_in','completed')",
        [$booking['user_id']])->fetchColumn();
    $badge = $booking['payment_status'] === 'pending' ? 'review' : $status;
    ?>
    <a class="back-link" href="<?= h(url('admin')) ?>"><?= icon('arrow-left') ?>กลับไปรายการจองทั้งหมด</a>
    <div class="page-title plain split">
        <h1>ตรวจสอบการจอง</h1>
        <div class="actions"><span class="muted">รหัสการจอง: <strong><?= h(reservation_code($id)) ?></strong></span><?php status_badge($badge); ?></div>
    </div>
    <div class="admin-booking-grid">
        <div class="stack">
            <section class="panel stack">
                <h2><?= icon('user') ?> ข้อมูลลูกค้า</h2>
                <dl class="icon-details compact">
                    <div><dt><?= icon('user') ?>ชื่อลูกค้า</dt><dd><?= h($booking['customer_name']) ?></dd></div>
                    <div><dt><?= icon('phone') ?>เบอร์โทร</dt><dd><?= $booking['customer_phone'] ? '<a href="tel:' . h($booking['customer_phone']) . '">' . h(phone_text($booking['customer_phone'])) . '</a>' : '-' ?></dd></div>
                    <div><dt><?= icon('mail') ?>อีเมล</dt><dd><?= h($booking['customer_email']) ?></dd></div>
                    <div><dt><?= icon('clock') ?>ประวัติลูกค้า</dt><dd>จองแล้ว <?= $visits ?> ครั้ง</dd></div>
                </dl>
            </section>
            <section class="panel stack">
                <h2><?= icon('calendar') ?> ข้อมูลการจอง</h2>
                <dl class="icon-details compact">
                    <div><dt><?= icon('calendar') ?>วันที่</dt><dd><?= h(long_date($booking['starts_at'])) ?></dd></div>
                    <div><dt><?= icon('clock') ?>เวลา</dt><dd><?= h(clock_time($booking['starts_at'])) ?>–<?= h(clock_time($booking['ends_at'])) ?> น.</dd></div>
                    <div><dt><?= icon('users') ?>จำนวน</dt><dd><?= (int) $booking['guest_count'] ?> คน</dd></div>
                    <div><dt><?= icon('table') ?>โต๊ะ</dt><dd><?= h($booking['table_name']) ?></dd></div>
                    <div><dt><?= icon('coins') ?>ยอดมัดจำ</dt><dd><?= h(money($booking['deposit'])) ?></dd></div>
                    <?php foreach (['checked_in_at' => 'เวลาเช็กอิน', 'completed_at' => 'เวลาจบบริการ', 'no_show_at' => 'บันทึกไม่มา'] as $field => $label): ?>
                        <?php if ($booking[$field]): ?><div><dt><?= icon('check') ?><?= h($label) ?></dt><dd><?= h(clock_time($booking[$field])) ?> น.</dd></div><?php endif; ?>
                    <?php endforeach; ?>
                </dl>
                <?php if ($booking['note']): ?><p class="note-box"><strong>หมายเหตุจากลูกค้า:</strong> <?= h($booking['note']) ?></p><?php endif; ?>
            </section>
        </div>
        <section class="panel stack">
            <h2>หลักฐานการชำระเงิน <span class="muted">(สลิปมัดจำ)</span></h2>
            <?php if (!$latest): ?>
                <div class="empty slim"><?= icon('coins', 'empty-icon') ?><p><?= $booking['payment_status'] === 'not_required' ? 'รายการนี้ไม่มีเงินมัดจำ' : 'ลูกค้ายังไม่ได้ส่งสลิป' ?></p></div>
            <?php else: ?>
                <a class="slip-preview" href="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" target="_blank" rel="noopener">
                    <img src="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" alt="สลิปที่ลูกค้าส่งล่าสุด"></a>
                <a class="button outline block" href="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" target="_blank" rel="noopener">เปิดรูปขนาดเต็ม</a>
                <?php if (count($payments) > 1 || $latest['status'] !== 'pending'): ?>
                    <ol class="timeline">
                        <?php foreach ($payments as $payment): ?>
                            <li class="<?= $payment['status'] === 'approved' ? 'done' : ($payment['status'] === 'rejected' ? 'failed' : 'waiting') ?>">
                                <strong>ส่งสลิป <?= h(thai_date($payment['submitted_at'])) ?> <?= h(clock_time($payment['submitted_at'])) ?> น.</strong>
                                <small><?= h(PAYMENT_LABELS[$payment['status']]) ?><?= $payment['note'] ? ' · ' . h($payment['note']) : '' ?></small>
                                <a href="<?= h(url('media', ['type' => 'slip', 'id' => $payment['id']])) ?>" target="_blank" rel="noopener">เปิดดู</a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            <?php endif; ?>
        </section>
        <div class="stack">
            <?php if ($booking['payment_status'] === 'pending'): ?>
                <form method="post" class="panel stack">
                    <?php csrf_field(); hidden('id', $id); ?>
                    <h2>ผลการตรวจสลิป <span class="muted">(จำเป็นต้องระบุเหตุผลหากปฏิเสธ)</span></h2>
                    <div class="button-pair">
                        <button class="button soft" name="action" value="approve"><?= icon('check-circle') ?>อนุมัติสลิป</button>
                        <button class="button danger" name="action" value="reject"><?= icon('x') ?>ปฏิเสธสลิป</button>
                    </div>
                    <label><span>เหตุผล (กรณีปฏิเสธสลิป) <span class="required">*</span></span>
                        <textarea name="note" rows="3" maxlength="300" data-counter placeholder="ระบุเหตุผลที่ไม่อนุมัติสลิป (เช่น จำนวนเงินไม่ถูกต้อง)"></textarea>
                        <small class="counter" data-counter-output>0 / 300</small></label>
                </form>
            <?php endif; ?>
            <section class="panel stack">
                <h2>จัดการการจอง</h2>
                <div class="button-pair">
                    <?php if ($status === 'ready') { action_form('confirm', 'ยืนยันการจอง', $id, 'primary', '', [], 'check'); } ?>
                    <?php if (can_cancel_booking($booking)) {
                        action_form('admin_cancel', 'ยกเลิกการจอง', $id, 'outline', 'ยืนยันการยกเลิกการจองนี้หรือไม่', [], 'x');
                    } ?>
                </div>
                <div class="actions"><?php visit_buttons($booking); ?></div>
                <?php if ($status === 'confirmed' && !can_update_visit($booking, 'checked_in') && date('Y-m-d H:i:s') < $booking['starts_at']): ?>
                    <p class="muted"><?= icon('info') ?> เช็กอินได้ตั้งแต่ 30 นาทีก่อนเริ่มรอบ</p>
                <?php endif; ?>
                <?php if (!in_array($status, ['ready'], true) && !can_cancel_booking($booking) && !array_filter(['checked_in', 'completed', 'no_show'], fn ($s) => can_update_visit($booking, $s))): ?>
                    <p class="muted">รายการนี้อยู่ในสถานะ <?= h(BOOKING_LABELS[$status] ?? $status) ?> ไม่มีการดำเนินการเพิ่มเติม</p>
                <?php endif; ?>
            </section>
            <?php refunds_panel($db, $booking, true); ?>
        </div>
    </div>
    <?php
}

function table_settings_page(PDO $db): void
{
    $tables = $db->query("SELECT * FROM restaurant_tables WHERE state <> 'archived' ORDER BY name")->fetchAll();
    $query = mb_substr(input($_GET, 'q'), 0, 60);
    $editId = input($_GET, 'edit');
    $editing = null;
    foreach ($tables as $table) {
        if ((string) $table['id'] === $editId) {
            $editing = $table;
        }
    }
    $open = count(array_filter($tables, fn ($table) => $table['state'] === 'active'));
    $visible = $query === '' ? $tables : array_filter($tables, fn ($table) => mb_stripos($table['name'], $query) !== false);
    $showPanel = $editing || $editId === 'new';
    $feedback = form_feedback('table');
    $errors = $feedback['errors'];
    $form = $feedback['values'] !== null ? array_merge($editing ?? [], $feedback['values']) : ($editing ?? []);
    ?>
    <div class="page-title split">
        <div class="page-title"><span class="page-title-icon"><?= icon('table') ?></span>
            <div><h1>โต๊ะอาหาร</h1><p class="muted">จัดการข้อมูลโต๊ะ กำหนดจำนวนที่นั่ง และเปิด/ปิดการรับจองในแต่ละโต๊ะ</p></div></div>
        <div class="actions">
            <form method="get" class="search-input"><?= icon('search') ?><?php hidden('page', 'admin-tables'); ?>
                <label class="sr-only" for="table-search">ค้นหาโต๊ะ</label>
                <input id="table-search" type="search" name="q" value="<?= h($query) ?>" placeholder="ค้นหาโต๊ะ (เช่น A1)"></form>
            <a class="button primary" href="<?= h(url('admin-tables', ['edit' => 'new'])) ?>"><?= icon('plus') ?>เพิ่มโต๊ะอาหาร</a>
        </div>
    </div>
    <div class="<?= $showPanel ? 'tables-layout' : '' ?>">
        <div class="stack">
            <div class="stats-grid three">
                <div class="stat-card"><span class="stat-icon"><?= icon('table') ?></span><span><span>โต๊ะทั้งหมด</span><strong><?= count($tables) ?> <small>โต๊ะ</small></strong></span></div>
                <div class="stat-card tone-mint"><span class="stat-icon"><?= icon('check') ?></span><span><span>เปิดรับจอง</span><strong><?= $open ?> <small>โต๊ะ</small></strong></span></div>
                <div class="stat-card tone-gray"><span class="stat-icon"><?= icon('x') ?></span><span><span>ปิดรับจอง</span><strong><?= count($tables) - $open ?> <small>โต๊ะ</small></strong></span></div>
            </div>
            <?php if (!$visible): ?>
                <div class="empty"><?= icon('table', 'empty-icon') ?><h3><?= $tables ? 'ไม่พบโต๊ะที่ค้นหา' : 'ยังไม่มีโต๊ะอาหาร' ?></h3>
                    <a class="button primary" href="<?= h(url('admin-tables', ['edit' => 'new'])) ?>"><?= icon('plus') ?>เพิ่มโต๊ะอาหาร</a></div>
            <?php else: ?>
                <div class="admin-table-grid">
                    <?php foreach ($visible as $table): ?>
                        <?php $active = $table['state'] === 'active'; ?>
                        <article class="admin-table-card <?= (string) $table['id'] === $editId ? 'selected' : '' ?>">
                            <a class="table-photo" href="<?= h(url('admin-tables', ['edit' => $table['id']])) ?>" aria-label="แก้ไข <?= h($table['name']) ?>"></a>
                            <div class="admin-table-body">
                                <div><strong><?= h($table['name']) ?></strong><small><?= icon('user') ?>สูงสุด <?= (int) $table['seats'] ?> ที่นั่ง</small></div>
                                <form method="post">
                                    <?php csrf_field(); hidden('id', $table['id']); hidden('name', $table['name']); hidden('seats', $table['seats']); hidden('state', $active ? 'offline' : 'active'); ?>
                                    <button class="switch <?= $active ? 'on' : '' ?>" name="action" value="save_table" role="switch" aria-checked="<?= $active ? 'true' : 'false' ?>"
                                        aria-label="<?= $active ? 'ปิดรับจอง ' : 'เปิดรับจอง ' ?><?= h($table['name']) ?>"><span></span></button>
                                </form>
                            </div>
                            <span class="status <?= $active ? 'confirmed' : 'expired' ?>"><?= $active ? 'เปิดรับจอง' : 'ปิดรับจอง' ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php if ($showPanel): ?>
            <aside class="panel stack edit-panel">
                <div class="split"><h2><?= $editing ? 'แก้ไขข้อมูลโต๊ะ' : 'เพิ่มโต๊ะอาหาร' ?></h2>
                    <a class="icon-button ghost" href="<?= h(url('admin-tables')) ?>" aria-label="ปิด"><?= icon('x') ?></a></div>
                <form method="post" class="stack" id="table-form">
                    <?php csrf_field(); hidden('id', $editing['id'] ?? 0); ?>
                    <label><span>ชื่อโต๊ะ <span class="required">*</span></span><input name="name" required maxlength="60" value="<?= h($form['name'] ?? '') ?>" placeholder="เช่น โต๊ะ A1"<?= field_invalid($errors, 'name') ?>><?= field_error($errors, 'name') ?></label>
                    <div class="field"><span class="field-label">จำนวนที่นั่ง <span class="required">*</span></span>
                        <div class="stepper" data-stepper>
                            <button type="button" class="icon-button" data-step="-1" aria-label="ลดจำนวนที่นั่ง">−</button>
                            <input type="number" name="seats" required min="1" max="20" value="<?= h($form['seats'] ?? 2) ?>" aria-label="จำนวนที่นั่ง"<?= field_invalid($errors, 'seats') ?>>
                            <button type="button" class="icon-button" data-step="1" aria-label="เพิ่มจำนวนที่นั่ง">+</button>
                        </div><?= field_error($errors, 'seats') ?></div>
                    <div class="toggle-row"><span><?= icon('calendar') ?>สถานะการรับจอง</span>
                        <label class="switch-label"><?php hidden('state', 'offline'); ?>
                            <input type="checkbox" name="state" value="active" <?= ($form['state'] ?? 'active') === 'active' ? 'checked' : '' ?>>
                            <span class="switch-ui" aria-hidden="true"><span></span></span>เปิดจอง</label></div>
                </form>
                <div class="edit-actions">
                    <?php if ($editing) {
                        action_form('archive_table', 'ลบโต๊ะ', (int) $editing['id'], 'danger', 'ยืนยันการลบโต๊ะจากรายการเปิดจองหรือไม่', [], 'trash');
                    } ?>
                    <a class="button outline" href="<?= h(url('admin-tables')) ?>">ยกเลิก</a>
                    <button class="button primary" form="table-form" name="action" value="save_table"><?= $editing ? 'บันทึกการแก้ไข' : 'เพิ่มโต๊ะ' ?></button>
                </div>
            </aside>
        <?php endif; ?>
    </div>
    <?php
}

function restaurant_settings_page(PDO $db, array $settings): void
{
    $qrs = $db->query('SELECT id, label FROM payment_qrs WHERE archived_at IS NULL ORDER BY id DESC')->fetchAll();
    $activeQr = (int) $settings['active_qr_id'];
    $feedback = form_feedback('settings');
    $old = $feedback['values'];
    $errors = $feedback['errors'];
    $value = static fn (string $key, $saved): string => (string) ($old[$key] ?? $saved);
    $days = $old !== null ? ($old['weekdays'] ?? []) : explode(',', $settings['weekdays']);
    ?>
    <?php page_title('gear', 'ตั้งค่าร้านและมัดจำ', 'จัดการข้อมูลร้าน เวลาทำการ การจอง การรับมัดจำ และ QR พร้อมเพย์'); ?>
    <div class="settings-grid">
        <form method="post" class="stack" id="settings-form">
            <?php csrf_field(); ?>
            <section class="panel stack">
                <h2><?= icon('home') ?> ข้อมูลร้าน</h2>
                <div class="store-form">
                    <span class="store-photo" aria-hidden="true"></span>
                    <div class="stack">
                        <label><span>ชื่อร้าน <span class="required">*</span></span><input name="restaurant_name" required maxlength="100" value="<?= h($value('restaurant_name', $settings['restaurant_name'])) ?>"<?= field_invalid($errors, 'restaurant_name') ?>><?= field_error($errors, 'restaurant_name') ?></label>
                        <label>คำอธิบายร้าน (ไม่บังคับ)<textarea name="restaurant_info" rows="2" maxlength="500" data-counter<?= field_invalid($errors, 'restaurant_info') ?>><?= h($value('restaurant_info', $settings['restaurant_info'])) ?></textarea><?= field_error($errors, 'restaurant_info') ?>
                            <small class="counter" data-counter-output>0 / 500</small></label>
                    </div>
                </div>
                <div class="field-pair">
                    <label>ที่อยู่ร้าน<input name="address" maxlength="200" value="<?= h($value('address', $settings['address'])) ?>" placeholder="เช่น ถ.ราชพฤกษ์ กรุงเทพฯ"<?= field_invalid($errors, 'address') ?>><?= field_error($errors, 'address') ?></label>
                    <label>เบอร์โทรร้าน<input name="phone" type="tel" inputmode="tel" maxlength="14" value="<?= h($value('phone', phone_text($settings['phone']))) ?>" placeholder="เช่น 02-123-4567"<?= field_invalid($errors, 'phone') ?>><?= field_error($errors, 'phone') ?></label>
                </div>
            </section>
            <section class="panel stack">
                <h2><?= icon('calendar') ?> เวลาเปิดทำการ</h2>
                <fieldset class="chip-row<?= isset($errors['weekdays']) ? ' invalid' : '' ?>">
                    <legend>วันเปิดให้บริการ</legend>
                    <?php foreach (WEEKDAYS as $index => $label): ?>
                        <label class="chip"><input type="checkbox" name="weekdays[]" value="<?= $index ?>" <?= in_array((string) $index, $days, true) ? 'checked' : '' ?>><span><?= icon('check') ?><?= h(WEEKDAY_SHORT[$index]) ?></span><span class="sr-only"><?= h($label) ?></span></label>
                    <?php endforeach; ?>
                    <?= field_error($errors, 'weekdays') ?>
                </fieldset>
                <div class="field-pair">
                    <label>เวลาเปิด<input name="opens_at" type="time" required value="<?= h($value('opens_at', clock_time($settings['opens_at']))) ?>"<?= field_invalid($errors, 'opens_at') ?>><?= field_error($errors, 'opens_at') ?></label>
                    <label>เวลาปิด<input name="closes_at" type="time" required value="<?= h($value('closes_at', clock_time($settings['closes_at']))) ?>"<?= field_invalid($errors, 'closes_at') ?>><?= field_error($errors, 'closes_at') ?></label>
                </div>
            </section>
            <section class="panel stack">
                <h2><?= icon('clock') ?> การตั้งค่าการจอง</h2>
                <div class="field-pair">
                    <label>ระยะเวลาต่อ 1 รอบจอง (นาที)<input name="slot_minutes" type="number" min="15" max="300" required value="<?= h($value('slot_minutes', $settings['slot_minutes'])) ?>"<?= field_invalid($errors, 'slot_minutes') ?>><?= field_error($errors, 'slot_minutes') ?></label>
                    <label>ยกเลิกได้ล่วงหน้าอย่างน้อย (ชั่วโมง)<input name="cancellation_hours" type="number" min="0" max="72" required value="<?= h($value('cancellation_hours', $settings['cancellation_hours'])) ?>"<?= field_invalid($errors, 'cancellation_hours') ?>><?= field_error($errors, 'cancellation_hours') ?></label>
                </div>
            </section>
            <section class="panel stack">
                <h2><?= icon('coins') ?> การรับมัดจำ</h2>
                <label><span>จำนวนเงินมัดจำต่อการจอง <span class="required">*</span></span>
                    <span class="input-suffix"><input name="deposit" type="number" min="0" max="99999.99" step="0.01" required value="<?= h($value('deposit', (float) $settings['deposit'])) ?>"<?= field_invalid($errors, 'deposit') ?>><span>บาท</span></span><?= field_error($errors, 'deposit') ?>
                    <small>กำหนดเป็น 0 ถ้าไม่ต้องการเก็บมัดจำ</small></label>
                <p class="note-box">ลูกค้า<?= h(cancellation_text($settings)) ?> · ลูกค้าต้องส่งสลิปภายใน <?= HOLD_MINUTES ?> นาทีหลังจอง</p>
            </section>
            <div class="sticky-save"><button class="button primary" name="action" value="save_settings"><?= icon('check') ?>บันทึกการตั้งค่า</button></div>
        </form>
        <section class="panel stack">
            <div class="split"><h2><?= icon('qr') ?> จัดการ QR พร้อมเพย์</h2></div>
            <p class="muted">ใช้สำหรับชำระเงินมัดจำของลูกค้า เลือก QR ที่ต้องการใช้งานได้ 1 รายการ</p>
            <?php if (!$activeQr && (float) $settings['deposit'] > 0): ?>
                <p class="notice info"><?= icon('info') ?><span>เพิ่ม QR ก่อนเปิดรับจองแบบมีมัดจำ</span></p>
            <?php endif; ?>
            <div class="qr-grid">
                <?php foreach ($qrs as $qr): ?>
                    <?php $isActive = (int) $qr['id'] === $activeQr; ?>
                    <article class="qr-tile <?= $isActive ? 'active' : '' ?>">
                        <?php if ($isActive): ?><span class="qr-check"><?= icon('check') ?></span><?php endif; ?>
                        <form method="post" data-confirm="ยืนยันการลบ QR นี้หรือไม่" class="qr-delete">
                            <?php csrf_field(); hidden('id', $qr['id']); ?>
                            <button class="icon-button danger" name="action" value="archive_qr" aria-label="ลบ QR <?= h($qr['label']) ?>"><?= icon('trash') ?></button>
                        </form>
                        <img src="<?= h(url('media', ['type' => 'qr', 'id' => $qr['id']])) ?>" alt="<?= h('QR ' . $qr['label']) ?>">
                        <strong><?= h($qr['label']) ?></strong>
                        <?php if ($isActive): ?>
                            <span class="status confirmed">ใช้งานอยู่</span>
                        <?php else: ?>
                            <?php action_form('activate_qr', 'ใช้ QR นี้', (int) $qr['id'], 'outline small'); ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <details class="qr-upload" <?= $qrs ? '' : 'open' ?>>
                <summary class="button primary small"><?= icon('plus') ?>อัปโหลด QR ใหม่</summary>
                <?php qr_form(); ?>
            </details>
            <?php foreach ($qrs as $qr): ?>
                <details class="qr-edit"><summary>แก้ไข “<?= h($qr['label']) ?>”</summary><?php qr_form($qr); ?></details>
            <?php endforeach; ?>
        </section>
    </div>
    <?php
}

function qr_form(array $qr = []): void
{
    ?>
    <form method="post" enctype="multipart/form-data" class="stack qr-form">
        <?php csrf_field(); hidden('id', $qr['id'] ?? 0); ?>
        <label>ชื่อรายการ QR<input name="label" required maxlength="100" value="<?= h($qr['label'] ?? '') ?>" placeholder="เช่น บัญชีหลัก"></label>
        <label><?= $qr ? 'เปลี่ยนภาพ QR (ถ้าต้องการ)' : 'ภาพ QR PromptPay จากร้าน' ?>
            <input type="file" name="qr" accept="image/png,image/jpeg,image/webp" <?= $qr ? '' : 'required' ?>>
            <small>PNG, JPG หรือ WebP สูงสุด 4 MB</small></label>
        <div><button class="button <?= $qr ? 'outline' : 'primary' ?> small" name="action" value="save_qr"><?= $qr ? 'บันทึก QR' : 'เพิ่ม QR' ?></button></div>
    </form>
    <?php
}

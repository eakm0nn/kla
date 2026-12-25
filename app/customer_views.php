<?php

declare(strict_types=1);

function long_date(string $date): string
{
    return thai_weekday($date) . ' ' . thai_date($date);
}

function store_card(array $settings, bool $compact = false, bool $withName = true): void
{
    ?>
    <article class="store-card <?= $compact ? 'compact' : '' ?><?= $withName ? '' : ' facts-only' ?>" id="about"<?= $withName ? '' : ' aria-label="ข้อมูลร้าน"' ?>>
        <span class="store-photo" aria-hidden="true"></span>
        <div class="store-body">
            <?php if ($withName): ?><h2><?= h($settings['restaurant_name']) ?></h2><?php endif; ?>
            <?php if ($withName && !$compact && $settings['restaurant_info'] !== ''): ?><p class="muted"><?= h($settings['restaurant_info']) ?></p><?php endif; ?>
            <ul class="icon-list">
                <?php if ($settings['address'] !== ''): ?><li><?= icon('pin') ?><?= h($settings['address']) ?></li><?php endif; ?>
                <li><?= icon('clock') ?><?= h(opening_text($settings)) ?></li>
                <?php if ($settings['phone'] !== ''): ?><li><?= icon('phone') ?><a href="tel:<?= h($settings['phone']) ?>"><?= h(phone_text($settings['phone'])) ?></a></li><?php endif; ?>
            </ul>
        </div>
    </article>
    <?php
}

function cancellation_text(array $settings): string
{
    return (int) $settings['cancellation_hours'] > 0
        ? 'ยกเลิกได้ก่อนเริ่มรอบอย่างน้อย ' . (int) $settings['cancellation_hours'] . ' ชั่วโมง'
        : 'ยกเลิกได้ก่อนถึงเวลาเริ่มรอบ';
}

function home_page(PDO $db, array $settings): void
{
    $choice = selection($db, $_GET, $settings);
    if (!booking_date($choice['date'])) {
        $choice['date'] = first_booking_date($db, $settings);
    }
    $slots = time_slots($db, $settings, $choice['date']);
    $choice['time'] = in_array($choice['time'], $slots, true) ? $choice['time'] : ($slots[0] ?? '');
    $tables = [];
    if ($choice['time'] !== '') {
        [$start, $end] = booking_window($db, $settings, $choice);
        $tables = available_tables($db, $choice, $start, $end);
    }
    $deposit = (float) $settings['deposit'];
    $paymentReady = !($deposit > 0 && !$settings['active_qr_id']);
    ?>
    <section class="container home-grid">
        <div class="home-intro">
            <h1><?= h($settings['restaurant_name']) ?></h1>
            <p class="lead"><?= $settings['restaurant_info'] !== '' ? h($settings['restaurant_info']) : 'จองโต๊ะออนไลน์ เลือกวัน เวลา และจำนวนคน' ?></p>
            <?php store_card($settings, false, false); ?>
        </div>
        <div class="home-main" id="availability">
            <div class="home-photo" aria-hidden="true"></div>
            <div class="search-card">
                <h2>ค้นหาโต๊ะว่าง</h2>
                <form class="search-form" action="#availability" method="get" data-search>
                    <?php hidden('page', 'home'); ?>
                    <label><span><?= icon('calendar') ?>วันที่</span><input type="date" name="date" required
                        min="<?= h(date('Y-m-d')) ?>" max="<?= h(date('Y-m-d', strtotime('+' . BOOK_AHEAD_DAYS . ' days'))) ?>"
                        value="<?= h($choice['date']) ?>" data-booking-date></label>
                    <label><span><?= icon('clock') ?>เวลา</span><select name="time" data-booking-time>
                        <?php if (!$slots): ?><option value="">ไม่มีรอบเปิดจอง</option><?php endif; ?>
                        <?php foreach ($slots as $slot): ?>
                            <option value="<?= h($slot) ?>" <?= $slot === $choice['time'] ? 'selected' : '' ?>><?= h($slot) ?> น.</option>
                        <?php endforeach; ?>
                    </select></label>
                    <label><span><?= icon('users') ?>จำนวนคน</span><select name="guests">
                        <?php for ($guests = 1; $guests <= 20; $guests++): ?>
                            <option value="<?= $guests ?>" <?= $guests === $choice['guests'] ? 'selected' : '' ?>><?= $guests ?> คน</option>
                        <?php endfor; ?>
                    </select></label>
                    <button class="button primary" type="submit"><?= icon('search') ?>ค้นหาโต๊ะ</button>
                </form>
            </div>
            <p class="notice info search-update" data-search-update role="status" hidden><?= icon('info') ?><span>กำลังค้นหาโต๊ะตามตัวเลือกใหม่…</span></p>
            <div class="availability-results" data-search-results>
                <div class="results-heading">
                    <div>
                        <h2>โต๊ะที่ว่างในวันและเวลาที่เลือก</h2>
                        <p class="muted"><?= h(long_date($choice['date'])) ?><?php if ($choice['time']): ?>
                            · <?= h($start->format('H:i')) ?>–<?= h($end->format('H:i')) ?> น.<?php endif; ?> · <?= $choice['guests'] ?> คน</p>
                    </div>
                    <span class="muted">พบ <strong class="text-forest"><?= count($tables) ?></strong> โต๊ะที่ว่าง</span>
                </div>
                <?php if (!$paymentReady): ?>
                    <p class="notice info" role="status"><?= icon('info') ?><span>ขณะนี้ร้านยังไม่เปิดรับจองออนไลน์ เพราะยังไม่ได้ตั้งค่าช่องทางชำระมัดจำ<?php if ($settings['phone'] !== ''): ?>
                        กรุณาโทรจองที่ <a href="tel:<?= h($settings['phone']) ?>"><?= h(phone_text($settings['phone'])) ?></a><?php else: ?> กรุณาติดต่อร้านโดยตรง<?php endif; ?></span></p>
                <?php endif; ?>
                <?php if (!$tables): ?>
                    <div class="empty">
                        <?= icon('table', 'empty-icon') ?>
                        <h3><?= $slots ? 'ไม่มีโต๊ะว่างสำหรับรอบนี้' : 'ไม่มีรอบเปิดจองในวันที่เลือก' ?></h3>
                        <p>ลองเลือกวัน เวลา หรือจำนวนคนใหม่</p>
                    </div>
                <?php else: ?>
                    <div class="table-grid">
                        <?php foreach ($tables as $table): ?>
                            <?php if ($paymentReady): ?>
                            <a class="table-card" href="<?= h(url('review', ['table' => $table['id']] + $choice)) ?>"
                               aria-label="<?= h('เลือก' . $table['name'] . ' ' . $table['seats'] . ' ที่นั่ง') ?>">
                            <?php else: ?>
                            <div class="table-card disabled">
                            <?php endif; ?>
                                <span class="table-card-body">
                                    <span><strong><?= h($table['name']) ?></strong>
                                        <small><?= icon('users') ?>นั่งได้ <?= (int) $table['seats'] ?> คน</small></span>
                                    <?php if ($paymentReady): ?><span class="table-pick">เลือก</span><?php else: ?><span class="status none">ยังไม่เปิด</span><?php endif; ?>
                                </span>
                            <?= $paymentReady ? '</a>' : '</div>' ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>
    <section class="container facts-strip" aria-label="ข้อมูลก่อนจอง">
        <div><?= icon('calendar') ?><span><strong>ช่วงเวลาการจอง</strong><small>รอบละ <?= (int) $settings['slot_minutes'] ?> นาที · จองล่วงหน้าได้ <?= BOOK_AHEAD_DAYS ?> วัน</small></span></div>
        <div><?= icon('coins') ?><span><strong>เงินมัดจำ</strong><small><?= $deposit > 0 ? h(money($deposit)) . ' / ต่อการจอง · ' . ($paymentReady ? 'ชำระผ่าน PromptPay' : 'ยังไม่เปิดช่องทางชำระ') : 'ไม่มีมัดจำ' ?></small></span></div>
        <div><?= icon('info') ?><span><strong>นโยบายการยกเลิก</strong><small><?= h(cancellation_text($settings)) ?> · ยกเลิกได้ที่หน้าการจองของฉัน</small></span></div>
    </section>
    <?php
}

function review_page(PDO $db, array $settings, ?array $user): void
{
    $choice = selection($db, $_GET, $settings);
    try {
        [$start, $end] = booking_window($db, $settings, $choice);
        $tables = array_column(available_tables($db, $choice, $start, $end), null, 'id');
        $table = $choice['table'] ? ($tables[$choice['table']] ?? null) : null;
        if (!$table) {
            throw new UserError('โต๊ะนี้ไม่ว่างแล้ว กรุณาเลือกโต๊ะหรือเวลาใหม่');
        }
    } catch (UserError $error) {
        notice_page('กรุณาเลือกโต๊ะอีกครั้ง', $error->getMessage());
        return;
    }
    $requiresDeposit = (float) $settings['deposit'] > 0;
    $back = url('home', ['date' => $choice['date'], 'time' => $choice['time'], 'guests' => $choice['guests']]) . '#availability';
    $canBook = !($requiresDeposit && !$settings['active_qr_id']) && !($user && $user['role'] === 'admin');
    $rows = [
        ['table', 'โต๊ะที่เลือก', $table['name'] . ' · สูงสุด ' . $table['seats'] . ' คน'],
        ['calendar', 'วันที่', long_date($choice['date'])],
        ['clock', 'เวลา', $start->format('H:i') . ' – ' . $end->format('H:i') . ' น.'],
        ['users', 'จำนวนคน', $choice['guests'] . ' คน'],
        ['coins', 'เงินมัดจำ', $requiresDeposit ? money($settings['deposit']) : 'ไม่มีมัดจำ'],
    ];
    ?>
    <section class="container section">
        <div class="page-title plain">
            <div><h1>ตรวจสอบรายละเอียดการจอง</h1><p class="muted">กรุณาตรวจสอบข้อมูลให้ถูกต้องก่อนยืนยันการจอง</p></div>
        </div>
        <div class="review-grid">
            <div class="panel stack">
                <?php store_card($settings, true); ?>
                <h2 class="panel-heading">รายละเอียดการจอง</h2>
                <dl class="icon-details">
                    <?php foreach ($rows as [$iconName, $label, $value]): ?>
                        <div><dt><?= icon($iconName) ?><?= h($label) ?></dt><dd><?= h($value) ?></dd></div>
                    <?php endforeach; ?>
                </dl>
                <?php if ($user && $canBook): ?>
                    <label class="note-field">หมายเหตุ (ถ้ามี)
                        <textarea name="note" form="reserve-form" rows="3" maxlength="200" data-counter
                            placeholder="เช่น ขอที่นั่งใกล้หน้าต่าง, มีผู้สูงอายุ, ฉลองวันเกิด เป็นต้น"></textarea>
                        <small class="counter" data-counter-output>0 / 200</small>
                    </label>
                <?php endif; ?>
            </div>
            <aside class="stack">
                <div class="summary-card">
                    <h2>สรุปการจอง</h2>
                    <dl class="summary-list">
                        <div><dt>โต๊ะ:</dt><dd><?= h($table['name']) ?></dd></div>
                        <div><dt>วันที่:</dt><dd><?= h(long_date($choice['date'])) ?></dd></div>
                        <div><dt>เวลา:</dt><dd><?= h($start->format('H:i')) ?> น.</dd></div>
                        <div><dt>จำนวนคน:</dt><dd><?= $choice['guests'] ?> คน</dd></div>
                    </dl>
                    <div class="summary-total"><span>เงินมัดจำ</span><strong><?= $requiresDeposit ? h(money($settings['deposit'])) : '0 บาท' ?></strong></div>
                </div>
                <?php if ($requiresDeposit && !$settings['active_qr_id']): ?>
                    <p class="notice info"><?= icon('info') ?><span>ร้านยังไม่ได้เปิดใช้ช่องทางรับมัดจำ</span></p>
                <?php elseif ($user && $user['role'] === 'admin'): ?>
                    <p class="notice info"><?= icon('info') ?><span>กรุณาใช้บัญชีลูกค้าเพื่อจองโต๊ะ</span></p>
                <?php elseif ($user): ?>
                    <form method="post" id="reserve-form">
                        <?php csrf_field(); foreach ($choice as $key => $value) { hidden($key, $value); } ?>
                        <button class="button primary block" name="action" value="reserve"><?= icon('check') ?>ยืนยันการจอง</button>
                    </form>
                <?php else: ?>
                    <a class="button primary block" href="<?= h(url('login', ['next' => url('review', $choice)])) ?>"><?= icon('lock') ?>เข้าสู่ระบบเพื่อจอง</a>
                    <a class="button outline block" href="<?= h(url('register', ['next' => url('review', $choice)])) ?>">สมัครสมาชิก</a>
                <?php endif; ?>
                <a class="button outline block" href="<?= h($back) ?>"><?= icon('arrow-left') ?>กลับไปเลือกโต๊ะ</a>
                <div class="policy-card">
                    <?= icon('info') ?>
                    <div><strong>นโยบายการยกเลิก</strong>
                        <p><?= h(cancellation_text($settings)) ?><?php if ($requiresDeposit): ?> · หลังจองให้ชำระมัดจำและส่งสลิปภายใน <?= HOLD_MINUTES ?> นาที<?php endif; ?></p></div>
                </div>
            </aside>
        </div>
    </section>
    <?php
}

const HISTORY_FILTERS = [
    'all' => 'ทั้งหมด',
    'active' => 'กำลังดำเนินการ',
    'done' => 'เสร็จสิ้น',
    'cancelled' => 'ยกเลิก',
];

function history_group(string $status): string
{
    return match ($status) {
        'completed' => 'done',
        'cancelled', 'expired', 'no_show' => 'cancelled',
        default => 'active',
    };
}

function history_page(PDO $db, array $user): void
{
    $settings = settings($db);
    $items = run($db, 'SELECT id, table_name, guest_count, starts_at, status, payment_status, hold_until
        FROM bookings WHERE user_id = ? ORDER BY created_at DESC, id DESC', [$user['id']])->fetchAll();
    $filter = input($_GET, 'f', 'all');
    $filter = isset(HISTORY_FILTERS[$filter]) ? $filter : 'all';
    $query = mb_substr(input($_GET, 'q'), 0, 40);
    $payment = input($_GET, 'pay');
    $counts = ['all' => count($items)] + array_count_values(array_map(fn ($item) => history_group(effective_status($item)), $items));
    $visible = array_filter($items, function (array $item) use ($filter, $query, $payment): bool {
        return ($filter === 'all' || history_group(effective_status($item)) === $filter)
            && ($payment === '' || $item['payment_status'] === $payment)
            && ($query === '' || mb_stripos(reservation_code((int) $item['id']) . ' ' . $item['table_name'], $query) !== false);
    });
    ?>
    <section class="page-banner">
        <div class="container"><h1>การจองของฉัน</h1><p>ดูประวัติการจอง ตรวจสอบสถานะ และจัดการการจองได้ที่นี่</p></div>
    </section>
    <section class="container section stack">
        <form class="filter-bar" method="get">
            <?php hidden('page', 'mine'); ?>
            <?php hidden('f', $filter); ?>
            <nav class="pill-tabs" aria-label="กรองตามสถานะ">
                <?php foreach (HISTORY_FILTERS as $key => $label): ?>
                    <a class="pill <?= $filter === $key ? 'active' : '' ?>" href="<?= h(url('mine', array_filter(['f' => $key === 'all' ? '' : $key, 'q' => $query, 'pay' => $payment]))) ?>"
                        <?= $filter === $key ? 'aria-current="page"' : '' ?>><?= h($label) ?> (<?= $counts[$key] ?? 0 ?>)</a>
                <?php endforeach; ?>
            </nav>
            <label class="search-input"><?= icon('search') ?><span class="sr-only">ค้นหา</span>
                <input type="search" name="q" value="<?= h($query) ?>" placeholder="ค้นหาด้วยรหัสการจองหรือชื่อโต๊ะ"></label>
            <label class="select-card"><span><?= icon('coins') ?>สถานะการชำระมัดจำ</span>
                <select name="pay" data-autosubmit>
                    <option value="">ทั้งหมด</option>
                    <?php foreach (PAYMENT_LABELS as $key => $label): ?>
                        <option value="<?= h($key) ?>" <?= $payment === $key ? 'selected' : '' ?>><?= h($label) ?></option>
                    <?php endforeach; ?>
                </select></label>
        </form>
        <?php if (!$visible): ?>
            <div class="empty">
                <?= icon('calendar', 'empty-icon') ?>
                <h3><?= $items ? 'ไม่พบรายการที่ตรงกับตัวกรอง' : 'ยังไม่มีรายการจอง' ?></h3>
                <p><?= $items ? 'ลองเปลี่ยนตัวกรองหรือคำค้นหา' : 'เมื่อจองโต๊ะแล้ว คุณจะติดตามรายการได้จากหน้านี้' ?></p>
                <a class="button primary" href="<?= h(url() . '#availability') ?>">จองโต๊ะ</a>
            </div>
        <?php else: ?>
            <div class="history-list">
                <?php foreach ($visible as $item): ?>
                    <article class="history-card">
                        <span class="history-photo" aria-hidden="true"></span>
                        <div class="history-main">
                            <h3><?= h($settings['restaurant_name']) ?></h3>
                            <p class="muted">รหัสการจอง: <?= h(reservation_code((int) $item['id'])) ?></p>
                            <ul class="meta-row">
                                <li><?= icon('calendar') ?><?= h(long_date($item['starts_at'])) ?></li>
                                <li><?= icon('clock') ?><?= h(clock_time($item['starts_at'])) ?> น.</li>
                                <li><?= icon('table') ?><?= h($item['table_name']) ?></li>
                                <li><?= icon('users') ?><?= (int) $item['guest_count'] ?> คน</li>
                            </ul>
                        </div>
                        <div class="history-status">
                            <?php status_badge(effective_status($item)); ?>
                            <?php status_badge($item['payment_status'], PAYMENT_LABELS, 'มัดจำ: '); ?>
                        </div>
                        <a class="button outline" href="<?= h(url('booking', ['id' => $item['id']])) ?>">ดูรายละเอียด<?= icon('chevron-right') ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php
}

function booking_page(PDO $db, array $booking, bool $admin): void
{
    if ($admin) {
        admin_booking_page($db, $booking);
        return;
    }
    $settings = settings($db);
    $id = (int) $booking['id'];
    $status = effective_status($booking);
    $payments = run($db, 'SELECT id, status, note, submitted_at, reviewed_at FROM payments WHERE booking_id = ?
        ORDER BY id DESC', [$id])->fetchAll();
    $refunds = run($db, 'SELECT amount, returned_on, note FROM refunds WHERE booking_id = ? ORDER BY returned_on DESC, id DESC',
        [$id])->fetchAll();
    $latest = $payments[0] ?? null;
    $paying = $status === 'payment_due';
    $closed = in_array($status, ['cancelled', 'expired', 'no_show'], true);
    $deposit = (float) $booking['deposit'];
    $refunded = array_sum(array_map(static fn (array $refund): float => (float) $refund['amount'], $refunds));
    $refundState = null;
    if ($closed && $deposit > 0 && $booking['payment_status'] === 'approved') {
        $refundState = $refunded >= $deposit ? 'refunded' : ($refunded > 0 ? 'partial' : 'waiting');
    }
    ?>
    <section class="container section stack">
        <div class="page-title plain">
            <a class="icon-button ghost" href="<?= h(url('mine')) ?>" aria-label="กลับไปการจองของฉัน"><?= icon('arrow-left') ?></a>
            <h1><?= $paying ? 'ชำระมัดจำเพื่อยืนยันการจอง' : 'รายละเอียดการจอง' ?></h1>
        </div>
        <?php if ($paying): ?>
            <section class="panel stack pay-panel" aria-labelledby="pay-heading">
                <div class="pay-head">
                    <div><h2 id="pay-heading">ชำระมัดจำ <?= h(money($booking['deposit'])) ?></h2>
                        <p class="muted"><?= h(reservation_code($id)) ?> · <?= h(long_date($booking['starts_at'])) ?> <?= h(clock_time($booking['starts_at'])) ?> น. · <?= h($booking['table_name']) ?></p></div>
                    <div class="deadline-box"><span><?= icon('clock') ?>เหลือเวลา</span>
                        <strong data-countdown="<?= h(date('c', strtotime($booking['hold_until']))) ?>">--:--</strong>
                        <small>ภายใน <?= h(clock_time($booking['hold_until'])) ?> น.</small></div>
                </div>
                <?php if ($latest && $latest['status'] === 'rejected'): ?>
                    <div class="slip-rejected">
                        <img src="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" alt="สลิปที่ส่งล่าสุด">
                        <div><strong><?= icon('x') ?>สลิปไม่ผ่านการตรวจสอบ</strong>
                            <p>เหตุผล: <?= h($latest['note']) ?></p>
                            <small>ตรวจสอบเมื่อ <?= h(long_date($latest['reviewed_at'])) ?> เวลา <?= h(clock_time($latest['reviewed_at'])) ?> น.</small></div>
                    </div>
                <?php endif; ?>
                <div class="pay-grid">
                    <div class="qr-box"><span class="promptpay-tag">PromptPay</span>
                        <img class="qr-code" src="<?= h(url('media', ['type' => 'qr', 'id' => $booking['qr_id']])) ?>" alt="QR PromptPay สำหรับชำระมัดจำ <?= h(money($booking['deposit'])) ?>">
                        <a class="button outline small" href="<?= h(url('media', ['type' => 'qr', 'id' => $booking['qr_id']])) ?>" download="promptpay-<?= h(reservation_code($id)) ?>.png"><?= icon('download') ?>บันทึกรูป QR</a>
                    </div>
                    <div class="pay-side">
                        <ol class="pay-steps">
                            <li><strong>สแกน QR</strong> ด้วยแอปธนาคาร แล้วโอน <?= h(money($booking['deposit'])) ?></li>
                            <li class="compact-only"><strong>จ่ายจากมือถือเครื่องนี้?</strong> กดบันทึกรูป QR แล้วเปิดแอปธนาคาร เลือกสแกน และเลือกรูปจากอัลบั้ม</li>
                            <li><strong>อัปโหลดสลิป</strong> ด้านล่าง ร้านจะตรวจและยืนยันโต๊ะให้</li>
                        </ol>
                    </div>
                </div>
                <h3>โอนแล้ว? อัปโหลดสลิป</h3>
                <p class="muted">ไฟล์ PNG, JPG หรือ WebP ไม่เกิน 4 MB</p>
                <form method="post" enctype="multipart/form-data" class="slip-form">
                    <?php csrf_field(); hidden('id', $id); ?>
                    <label class="upload-drop">
                        <img alt="" data-preview-target hidden>
                        <span data-preview-empty><?= icon('upload') ?>เลือกไฟล์สลิป</span>
                        <input type="file" name="proof" accept="image/png,image/jpeg,image/webp" required data-preview>
                    </label>
                    <div class="actions">
                        <button class="button primary" name="action" value="slip"><?= icon('upload') ?><?= $latest ? 'อัปโหลดสลิปใหม่' : 'ส่งสลิป' ?></button>
                        <?php if ($latest): ?>
                            <a class="button outline" href="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?>ดูสลิปเดิม</a>
                        <?php endif; ?>
                    </div>
                </form>
            </section>
        <?php endif; ?>
        <?php if (!$paying): ?>
        <div class="detail-top">
            <?php store_card($settings, true); ?>
            <div class="status-card">
                <div><span>สถานะการจอง</span><?php status_badge($status); ?></div>
                <div><span>สถานะมัดจำ</span><?php if ($refundState === 'refunded'): ?>
                    <span class="status approved"><?= icon('check') ?>คืนมัดจำแล้ว</span>
                <?php elseif ($refundState): ?>
                    <span class="status pending"><?= icon('hourglass') ?><?= $refundState === 'partial' ? 'คืนมัดจำบางส่วน' : 'รอร้านคืนมัดจำ' ?></span>
                <?php else: ?><?php status_badge($booking['payment_status'], PAYMENT_LABELS); ?><?php endif; ?></div>
            </div>
        </div>
        <?php endif; ?>
        <dl class="info-strip">
            <div><dt><?= icon('list') ?>รหัสการจอง</dt><dd><?= h(reservation_code($id)) ?></dd></div>
            <div><dt><?= icon('calendar') ?>วันที่</dt><dd><?= h(long_date($booking['starts_at'])) ?></dd></div>
            <div><dt><?= icon('clock') ?>เวลา</dt><dd><?= h(clock_time($booking['starts_at'])) ?>–<?= h(clock_time($booking['ends_at'])) ?> น.</dd></div>
            <div><dt><?= icon('table') ?>โต๊ะ</dt><dd><?= h($booking['table_name']) ?></dd></div>
            <div><dt><?= icon('users') ?>จำนวนคน</dt><dd><?= (int) $booking['guest_count'] ?> คน</dd></div>
        </dl>
        <div class="detail-grid">
            <div class="stack">
                <?php if (!$paying): ?>
                    <section class="panel stack">
                        <h2><?= $closed ? 'สถานะการจอง' : 'ความคืบหน้า' ?></h2>
                        <?php if ($closed): ?>
                            <div class="outcome-box <?= h($status) ?>">
                                <?= icon($status === 'no_show' ? 'info' : 'x', 'outcome-icon') ?>
                                <div>
                                    <?php if ($status === 'cancelled'): ?>
                                        <strong>การจองนี้ถูกยกเลิกแล้ว</strong>
                                        <?php if ($booking['cancelled_at']): ?><p>ยกเลิกเมื่อ <?= h(long_date($booking['cancelled_at'])) ?> เวลา <?= h(clock_time($booking['cancelled_at'])) ?> น.</p><?php endif; ?>
                                    <?php elseif ($status === 'expired'): ?>
                                        <strong>หมดเวลาชำระมัดจำ</strong>
                                        <p>ระบบยกเลิกการจองให้อัตโนมัติ เพราะไม่ได้ส่งสลิปภายในเวลาที่กำหนด หากต้องการโต๊ะนี้ กรุณาจองใหม่อีกครั้ง</p>
                                    <?php else: ?>
                                        <strong>ร้านบันทึกว่าไม่ได้มาตามนัด</strong>
                                        <p>หากข้อมูลไม่ถูกต้อง กรุณาติดต่อร้าน<?= $settings['phone'] !== '' ? ' โทร ' . h(phone_text($settings['phone'])) : '' ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($refundState === 'waiting'): ?>
                                <p class="notice info"><?= icon('coins') ?><span><?= $status === 'no_show'
                                    ? 'การคืนมัดจำ ' . h(money($deposit)) . ' ขึ้นอยู่กับการพิจารณาของร้าน'
                                    : 'ร้านจะโอนคืนมัดจำ ' . h(money($deposit)) . ' ให้คุณ และบันทึกไว้ในประวัติการคืนเงินด้านล่าง' ?></span></p>
                            <?php elseif ($refundState === 'partial'): ?>
                                <p class="notice info"><?= icon('coins') ?><span>ร้านคืนมัดจำแล้ว <?= h(money($refunded)) ?> จากทั้งหมด <?= h(money($deposit)) ?></span></p>
                            <?php elseif ($refundState === 'refunded'): ?>
                                <p class="notice success"><?= icon('check') ?><span>ร้านคืนมัดจำ <?= h(money($refunded)) ?> เรียบร้อยแล้ว</span></p>
                            <?php elseif ($booking['payment_status'] === 'pending'): ?>
                                <p class="notice info"><?= icon('info') ?><span>สลิปที่ส่งไว้ยังไม่ได้ตรวจ หากโอนเงินแล้ว กรุณาติดต่อร้านเพื่อขอคืนมัดจำ</span></p>
                            <?php endif; ?>
                        <?php endif; ?>
                        <?php booking_progress($booking, $status); ?>
                        <?php if ($booking['note']): ?><p class="note-box"><strong>หมายเหตุ:</strong> <?= h($booking['note']) ?></p><?php endif; ?>
                        <?php if ($latest): ?>
                            <a class="button outline" href="<?= h(url('media', ['type' => 'slip', 'id' => $latest['id']])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?>ดูสลิปล่าสุด</a>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>
                <div class="history-pair">
                    <section class="panel stack">
                        <h2>ประวัติการชำระเงิน</h2>
                        <?php if (!$payments): ?>
                            <p class="muted"><?= $booking['payment_status'] === 'not_required' ? 'รายการนี้ไม่มีเงินมัดจำ' : 'ยังไม่มีสลิปในรายการนี้' ?></p>
                        <?php else: ?>
                            <ol class="timeline">
                                <?php foreach (array_reverse($payments) as $payment): ?>
                                    <li class="done"><strong>อัปโหลดสลิป</strong><small><?= h(thai_date($payment['submitted_at'])) ?> <?= h(clock_time($payment['submitted_at'])) ?> น.</small></li>
                                    <?php if ($payment['status'] !== 'pending'): ?>
                                        <li class="<?= $payment['status'] === 'approved' ? 'done' : 'failed' ?>">
                                            <strong><?= $payment['status'] === 'approved' ? 'สลิปผ่านการตรวจสอบ' : 'สลิปไม่ผ่านการตรวจสอบ' ?></strong>
                                            <small><?= h(thai_date($payment['reviewed_at'])) ?> <?= h(clock_time($payment['reviewed_at'])) ?> น.</small>
                                            <?php if ($payment['note']): ?><small>เหตุผล: <?= h($payment['note']) ?></small><?php endif; ?>
                                        </li>
                                    <?php else: ?>
                                        <li class="waiting"><strong>รอร้านตรวจสอบ</strong></li>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                                <?php if ($paying && $latest): ?><li class="waiting"><strong>รออัปโหลดสลิปใหม่</strong><small>กรุณาอัปโหลดสลิปภายในเวลาที่กำหนด</small></li><?php endif; ?>
                            </ol>
                        <?php endif; ?>
                    </section>
                    <section class="panel stack">
                        <h2>ประวัติการคืนเงิน</h2>
                        <?php if (!$refunds): ?>
                            <div class="empty slim"><?= icon('coins', 'empty-icon') ?><p>ยังไม่มีประวัติการคืนเงิน</p><small>หากมีการคืนเงิน ระบบจะแสดงรายละเอียดที่นี่</small></div>
                        <?php endif; ?>
                        <?php foreach ($refunds as $refund): ?>
                            <div class="refund-row"><div><strong><?= h(thai_date($refund['returned_on'])) ?></strong>
                                <?php if ($refund['note']): ?><small><?= h($refund['note']) ?></small><?php endif; ?></div>
                                <span class="status approved"><?= h(money($refund['amount'])) ?></span></div>
                        <?php endforeach; ?>
                    </section>
                </div>
            </div>
            <aside class="stack">
                <?php if (!$paying && !$closed): ?>
                <div class="summary-card">
                    <h2>สรุปการจอง</h2>
                    <dl class="summary-list">
                        <div><dt>มัดจำ</dt><dd><?= h(money($booking['deposit'])) ?></dd></div>
                        <div><dt>จำนวนคน</dt><dd><?= (int) $booking['guest_count'] ?> คน</dd></div>
                        <div><dt>โต๊ะ</dt><dd><?= h($booking['table_name']) ?></dd></div>
                    </dl>
                    <div class="summary-total"><span>ยอดมัดจำรวม</span><strong><?= h(money($booking['deposit'])) ?></strong></div>
                </div>
                <?php endif; ?>
                <div class="panel stack">
                    <h3><?= icon('info') ?> นโยบายการยกเลิก</h3>
                    <ul class="bullet-list">
                        <li><?= h(cancellation_text($settings)) ?></li>
                        <?php if (customer_can_cancel($booking)): ?>
                            <li>ยกเลิกได้ถึง <?= h(long_date($booking['cancel_by'])) ?> เวลา <?= h(clock_time($booking['cancel_by'])) ?> น.</li>
                        <?php endif; ?>
                        <?php if ((float) $booking['deposit'] > 0): ?><li>การคืนมัดจำดำเนินการโดยร้าน และจะแสดงในประวัติการคืนเงิน</li><?php endif; ?>
                    </ul>
                    <?php if (customer_can_cancel($booking)) {
                        action_form('cancel', 'ยกเลิกการจอง', $id, 'danger block', 'ยืนยันการยกเลิกการจองนี้หรือไม่', [], 'trash');
                    } ?>
                </div>
            </aside>
        </div>
    </section>
    <?php
}

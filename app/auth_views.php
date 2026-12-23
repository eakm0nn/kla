<?php

declare(strict_types=1);

function auth_page(PDO $db, array $settings, bool $register): void
{
    $page = $register ? 'register' : 'login';
    $next = login_return(input($_GET, 'next'));
    $feedback = $_SESSION['auth_feedback'] ?? [];
    unset($_SESSION['auth_feedback']);
    $values = ($feedback['page'] ?? '') === $page ? $feedback['values'] : [];
    $errors = ($feedback['page'] ?? '') === $page ? $feedback['errors'] : [];
    $reservation = auth_reservation_summary($db, $next);
    $fields = [
        'name' => ['ชื่อ - นามสกุล', 'text', 'name', 100, 'user', 'กรอกชื่อ - นามสกุล'],
        'phone' => ['เบอร์โทรศัพท์', 'tel', 'tel', 14, 'phone', 'เช่น 081-234-5678'],
        'email' => ['อีเมล', 'email', 'username', 254, 'mail', 'กรอกอีเมลของคุณ'],
        'password' => ['รหัสผ่าน', 'password', $register ? 'new-password' : 'current-password', 72, 'lock',
            $register ? 'ตั้งรหัสผ่าน (อย่างน้อย 8 ตัวอักษร)' : 'กรอกรหัสผ่าน'],
        'password_confirmation' => ['ยืนยันรหัสผ่าน', 'password', 'new-password', 72, 'lock', 'กรอกรหัสผ่านอีกครั้ง'],
    ];
    if (!$register) {
        unset($fields['name'], $fields['phone'], $fields['password_confirmation']);
    }
    ?>
    <section class="account-hero">
        <div class="account-visual">
            <div class="account-visual-copy">
                <?php if ($register): ?>
                    <h1>สมัครสมาชิก<br>กับ <?= BRAND ?></h1>
                    <ul class="check-list">
                        <li><?= icon('check') ?>จองโต๊ะได้รวดเร็วขึ้น</li>
                        <li><?= icon('check') ?>จัดการการจองได้ด้วยตนเอง</li>
                        <li><?= icon('check') ?>รับการแจ้งเตือนสถานะการจอง</li>
                    </ul>
                <?php else: ?>
                    <h1>ยินดีต้อนรับกลับ<br>สู่ <?= BRAND ?></h1>
                    <p>จองโต๊ะร้านโปรดของคุณ ได้ง่ายและสะดวกยิ่งขึ้น</p>
                <?php endif; ?>
            </div>
        </div>
        <div class="account-card">
            <h2><?= $register ? 'สมัครสมาชิก' : 'เข้าสู่ระบบ' ?></h2>
            <?php if (isset($errors['form'])): ?>
                <p class="notice error" role="alert"><?= icon('x-circle') ?><span><?= h($errors['form']) ?></span></p>
            <?php endif; ?>
            <form method="post" class="account-form" data-auth-form>
                <?php csrf_field(); hidden('next', $next); hidden('action', $page); ?>
                <?php foreach ($fields as $key => [$label, $type, $autocomplete, $max, $iconName, $placeholder]): ?>
                    <?php $hasError = isset($errors[$key]); $fieldId = 'auth-' . $key; ?>
                    <div class="auth-field">
                        <label for="<?= h($fieldId) ?>"><?= h($label) ?></label>
                        <div class="input-icon <?= $type === 'password' ? 'password-control' : '' ?>">
                            <?= icon($iconName) ?>
                            <input id="<?= h($fieldId) ?>" name="<?= h($key) ?>" type="<?= h($type) ?>" placeholder="<?= h($placeholder) ?>"
                                autocomplete="<?= h($autocomplete) ?>" required maxlength="<?= $max ?>"
                                <?= $type === 'email' ? 'autocapitalize="none" spellcheck="false"' : '' ?>
                                <?= $type === 'tel' ? 'inputmode="tel"' : '' ?>
                                <?= $register && $key === 'password' ? 'minlength="8"' : '' ?>
                                <?= $type !== 'password' ? 'value="' . h($values[$key] ?? '') . '"' : '' ?>
                                <?= $hasError ? 'aria-invalid="true"' : '' ?>
                                aria-describedby="<?= h($fieldId . '-error') ?>">
                            <?php if ($type === 'password'): ?>
                                <button type="button" class="password-toggle" aria-controls="<?= h($fieldId) ?>"
                                    aria-label="แสดง<?= h($label) ?>" data-password-toggle data-password-label="<?= h($label) ?>" hidden><?= icon('eye') ?></button>
                            <?php endif; ?>
                        </div>
                        <p class="field-error" id="<?= h($fieldId) ?>-error" <?= $hasError ? '' : 'hidden' ?>><?= h($errors[$key] ?? '') ?></p>
                    </div>
                <?php endforeach; ?>
                <button class="button primary block account-submit" type="submit"><?= $register ? 'สมัครสมาชิก' : 'เข้าสู่ระบบ' ?></button>
            </form>
            <p class="account-switch">
                <?php if ($register): ?>มีบัญชีอยู่แล้ว? <a href="<?= h(url('login', ['next' => $next])) ?>">เข้าสู่ระบบ</a>
                <?php else: ?>ยังไม่มีบัญชี? <a href="<?= h(url('register', ['next' => $next])) ?>">สมัครสมาชิก</a><?php endif; ?>
            </p>
            <?php if ($reservation): ?>
                <div class="policy-card">
                    <?= icon('info') ?>
                    <div><strong>คุณได้เลือกโต๊ะไว้แล้ว</strong>
                        <p><?= h($reservation) ?> · เมื่อเข้าสู่ระบบ ระบบจะพาคุณกลับไปยังขั้นตอนยืนยันการจองโดยอัตโนมัติ</p></div>
                </div>
            <?php endif; ?>
        </div>
    </section>
    <?php
}

function auth_reservation_summary(PDO $db, string $target): ?string
{
    if (!str_starts_with($target, '?page=review&')) {
        return null;
    }
    parse_str(substr($target, 1), $choice);
    $date = booking_date(input($choice, 'date'));
    $time = input($choice, 'time');
    $tableId = integer($choice, 'table', 1, PHP_INT_MAX);
    $guests = integer($choice, 'guests', 1, 20);
    if (!$date || !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time) || !$tableId || !$guests) {
        return null;
    }
    $table = run($db, "SELECT name FROM restaurant_tables WHERE id = ? AND state = 'active'", [$tableId])->fetchColumn();
    return $table ? $table . ' · ' . thai_date($date->format('Y-m-d')) . ' · ' . $time . ' น. · ' . $guests . ' คน' : null;
}

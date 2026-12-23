<?php

declare(strict_types=1);

const AUTH_MAX_ATTEMPTS = 8;
const AUTH_DUMMY_HASH = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi';

function auth_destination(string $target, string $role): string
{
    $target = login_return($target);
    if ($role === 'admin') {
        return str_starts_with($target, '?page=admin') || $target === url('notifications')
            ? $target : url('admin-today');
    }
    return str_starts_with($target, '?page=admin') ? url('mine') : $target;
}

function reject_auth(bool $register, string $next, array $values, array $errors): never
{
    $page = $register ? 'register' : 'login';
    $_SESSION['auth_feedback'] = ['page' => $page, 'values' => $values, 'errors' => $errors];
    redirect(url($page, ['next' => $next]));
}

function authenticate(PDO $db, bool $register): never
{
    $name = input($_POST, 'name');
    $phone = input($_POST, 'phone');
    $email = mb_strtolower(input($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $confirmation = is_string($_POST['password_confirmation'] ?? null) ? $_POST['password_confirmation'] : '';
    $next = login_return(input($_POST, 'next'));
    $values = ['name' => mb_substr($name, 0, 100), 'phone' => mb_substr($phone, 0, 20), 'email' => mb_substr($email, 0, 254)];
    $errors = [];

    if ($register && ($name === '' || mb_strlen($name) > 100)) {
        $errors['name'] = 'กรอกชื่อผู้จอง ความยาวไม่เกิน 100 ตัวอักษร';
    }
    if ($register && !valid_phone($phone)) {
        $errors['phone'] = 'กรอกเบอร์โทรศัพท์ 9–10 หลัก';
    }
    if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'กรอกอีเมลในรูปแบบที่ถูกต้อง';
    }
    if ($password === '') {
        $errors['password'] = 'กรอกรหัสผ่าน';
    } elseif (strlen($password) > 72 || str_contains($password, "\0")) {
        $errors['password'] = 'รหัสผ่านยาวเกินกำหนดหรือมีอักขระที่ใช้ไม่ได้';
    } elseif ($register && mb_strlen($password) < 8) {
        $errors['password'] = 'ใช้รหัสผ่านอย่างน้อย 8 ตัวอักษร';
    }
    if ($register && ($confirmation === '' || !hash_equals($password, $confirmation))) {
        $errors['password_confirmation'] = 'กรอกรหัสผ่านยืนยันให้ตรงกัน';
    }
    if ($errors) {
        reject_auth($register, $next, $values, $errors);
    }

    if ($register) {
        try {
            run($db, 'INSERT INTO users (name, phone, email, password_hash) VALUES (?, ?, ?, ?)',
                [$name, preg_replace('/\D/', '', $phone), $email, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $error) {
            if (($error->errorInfo[1] ?? 0) === 1062) {
                reject_auth(true, $next, $values, ['email' => 'อีเมลนี้มีบัญชีแล้ว ใช้แท็บเข้าสู่ระบบได้เลย']);
            }
            throw $error;
        }
        login_as(['id' => $db->lastInsertId()]);
        flash('success', 'สร้างบัญชีและเข้าสู่ระบบแล้ว');
        redirect(auth_destination($next, 'customer'));
    }

    $scope = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? '') . "\0" . $email);
    $result = verify_login($db, $scope, $email, $password);
    if ($result['blocked'] ?? false) {
        reject_auth(false, $next, $values, ['form' => 'ลองเข้าสู่ระบบหลายครั้งเกินไป กรุณารอแล้วลองใหม่ในอีก 10 นาที']);
    }
    $user = $result['user'] ?? null;
    if (!$user) {
        reject_auth(false, $next, $values, ['form' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง']);
    }
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        run($db, 'UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }
    login_as($user);
    flash('success', 'เข้าสู่ระบบแล้ว');
    redirect(auth_destination($next, $user['role']));
}

function verify_login(PDO $db, string $scope, string $email, string $password): array
{
    $result = atomic($db, function () use ($db, $scope, $email, $password): array {
        run($db, 'INSERT INTO auth_login_attempts (scope, attempts, expires_at)
            VALUES (?, 0, NOW() + INTERVAL 10 MINUTE)
            ON DUPLICATE KEY UPDATE attempts = IF(expires_at <= NOW(), 0, attempts),
                expires_at = IF(expires_at <= NOW(), VALUES(expires_at), expires_at)', [$scope]);
        $attempts = (int) run($db, 'SELECT attempts FROM auth_login_attempts WHERE scope = ? FOR UPDATE', [$scope])->fetchColumn();
        if ($attempts >= AUTH_MAX_ATTEMPTS) {
            return ['blocked' => true];
        }
        $user = run($db, 'SELECT id, role, password_hash FROM users WHERE email = ?', [$email])->fetch();
        $valid = password_verify($password, $user ? $user['password_hash'] : AUTH_DUMMY_HASH);
        if ($user && $valid) {
            run($db, 'DELETE FROM auth_login_attempts WHERE scope = ?', [$scope]);
            return ['user' => $user];
        }
        run($db, 'UPDATE auth_login_attempts SET attempts = attempts + 1 WHERE scope = ?', [$scope]);
        return [];
    });
    if (!$result) {
        $db->exec('DELETE FROM auth_login_attempts WHERE expires_at <= NOW() LIMIT 100');
    }
    return $result;
}

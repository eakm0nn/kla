<?php

declare(strict_types=1);

date_default_timezone_set('Asia/Bangkok');

function db(bool $includeDatabase = true): PDO
{
    $config = require __DIR__ . '/config.php';
    $dsn = "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4";
    if ($includeDatabase) {
        $dsn .= ";dbname={$config['database']}";
    }
    $pdo = new PDO($dsn, $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '+07:00'");
    return $pdo;
}

function run(PDO $db, string $sql, array $params = []): PDOStatement
{
    $statement = $db->prepare($sql);
    $statement->execute($params);
    return $statement;
}

function atomic(PDO $db, callable $operation): mixed
{
    $db->beginTransaction();
    try {
        $result = $operation();
        $db->commit();
        return $result;
    } catch (Throwable $error) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $error;
    }
}

class UserError extends RuntimeException {}

/** A form error that keeps what was typed and says which fields are wrong. */
final class FormError extends UserError
{
    public function __construct(public readonly string $form, public readonly array $errors, public readonly array $values)
    {
        parent::__construct('กรุณาแก้ไขข้อมูลที่ไฮไลต์ไว้ (' . count($errors) . ' ช่อง)');
    }
}

function form_feedback(string $form): array
{
    $feedback = $_SESSION['form_feedback'] ?? null;
    if (($feedback['form'] ?? '') !== $form) {
        return ['values' => null, 'errors' => []];
    }
    unset($_SESSION['form_feedback']);
    return $feedback;
}

function field_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true" aria-describedby="' . h($key) . '-error"' : '';
}

function field_error(array $errors, string $key): string
{
    return isset($errors[$key]) ? '<small class="field-error" id="' . h($key) . '-error">' . h($errors[$key]) . '</small>' : '';
}

function input(array $source, string $key, string $default = ''): string
{
    return isset($source[$key]) && is_string($source[$key]) ? trim($source[$key]) : $default;
}

function integer(array $source, string $key, int $min, int $max): ?int
{
    $value = filter_var(input($source, $key), FILTER_VALIDATE_INT, [
        'options' => ['min_range' => $min, 'max_range' => $max],
    ]);
    return $value === false ? null : $value;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'home', array $params = []): string
{
    return '?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $to): never
{
    header('Location: ' . $to, true, 303);
    exit;
}

function flash(string $kind, string $message): void
{
    $_SESSION['flash'] = [$kind, $message];
}

function csrf_field(): void
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    echo '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">';
}

function check_csrf(): void
{
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], input($_POST, 'csrf'))) {
        http_response_code(403);
        exit('คำขอนี้หมดอายุ กรุณาย้อนกลับแล้วโหลดหน้าใหม่');
    }
}

function login_as(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($_SESSION['csrf'], $_SESSION['auth_feedback']);
}

function require_user(?array $user, ?string $role = null): array
{
    if (!$user) {
        flash('info', 'กรุณาเข้าสู่ระบบก่อนดำเนินการ');
        redirect(url('login', ['next' => login_return('?' . http_build_query($_GET))]));
    }
    if ($role && $user['role'] !== $role) {
        forbidden_page($user);
    }
    return $user;
}

function login_return(string $target): string
{
    if (!str_starts_with($target, '?') || strlen($target) > 1000) {
        return url();
    }
    parse_str(substr($target, 1), $query);
    $page = input($query, 'page');
    return match ($page) {
        'review' => url('review', [
            'table' => integer($query, 'table', 1, PHP_INT_MAX),
            'date' => input($query, 'date'),
            'time' => input($query, 'time'),
            'guests' => integer($query, 'guests', 1, 20),
        ]),
        'booking', 'admin-booking' => url($page, ['id' => integer($query, 'id', 1, PHP_INT_MAX)]),
        'mine', 'notifications', 'admin', 'admin-today', 'admin-tables', 'admin-closures', 'admin-settings' => url($page),
        default => url(),
    };
}

function valid_phone(string $phone): bool
{
    return (bool) preg_match('/^[0-9 \-]{9,14}$/D', $phone) && preg_match('/^\d{9,10}$/D', preg_replace('/\D/', '', $phone));
}

function phone_text(?string $phone): string
{
    $digits = preg_replace('/\D/', '', (string) $phone);
    return match (strlen($digits)) {
        10 => substr($digits, 0, 3) . '-' . substr($digits, 3, 3) . '-' . substr($digits, 6),
        9 => substr($digits, 0, 2) . '-' . substr($digits, 2, 3) . '-' . substr($digits, 5),
        default => (string) $phone,
    };
}

function time_ago(string $time): string
{
    $seconds = time() - strtotime($time);
    return match (true) {
        $seconds < 60 => 'เมื่อสักครู่',
        $seconds < 3600 => intdiv($seconds, 60) . ' นาทีที่แล้ว',
        $seconds < 86400 => intdiv($seconds, 3600) . ' ชั่วโมงที่แล้ว',
        $seconds < 172800 => 'เมื่อวาน ' . date('H:i', strtotime($time)) . ' น.',
        default => thai_date($time) . ' ' . date('H:i', strtotime($time)) . ' น.',
    };
}

function thai_weekday(string $date): string
{
    return ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'][(int) (new DateTimeImmutable($date))->format('w')];
}

function money(mixed $amount): string
{
    return number_format((float) $amount, (float) $amount === (float) (int) $amount ? 0 : 2) . ' บาท';
}

function thai_date(string $date): string
{
    $months = ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
    $value = new DateTimeImmutable($date);
    return $value->format('j') . ' ' . $months[(int) $value->format('n') - 1] . ' ' . ((int) $value->format('Y') + 543);
}

function clock_time(string $time): string
{
    return strlen($time) > 8 ? substr($time, 11, 5) : substr($time, 0, 5);
}

function reservation_code(int $id): string
{
    return 'TT-' . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
}

function upload_image(string $field): array
{
    $file = $_FILES[$field] ?? [];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || $file['size'] > 4 * 1024 * 1024) {
        throw new UserError('กรุณาเลือกไฟล์ภาพขนาดไม่เกิน 4 MB');
    }
    $contents = file_get_contents($file['tmp_name']);
    $image = $contents === false ? false : @getimagesizefromstring($contents);
    if (!$image || !in_array($image['mime'], ['image/png', 'image/jpeg', 'image/webp'], true)) {
        throw new UserError('กรุณาเลือกไฟล์ภาพ PNG, JPG หรือ WebP');
    }
    return [$image['mime'], $contents];
}

function settings(PDO $db, bool $lock = false): array
{
    $settings = $db->query('SELECT * FROM settings WHERE id = 1' . ($lock ? ' FOR UPDATE' : ''))->fetch();
    if (!$settings) {
        throw new RuntimeException('Restaurant settings missing');
    }
    return $settings;
}

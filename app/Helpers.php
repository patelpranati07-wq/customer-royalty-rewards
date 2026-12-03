<?php
declare(strict_types=1);
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function verify_csrf(): void {
    $token = $_POST['_csrf'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        http_response_code(419); exit('Your session token expired. Please go back and try again.');
    }
}
function redirect(string $to): never { header('Location: ' . $to); exit; }
function flash(string $message, string $type='success'): void { $_SESSION['_flash'] = [$message,$type]; }
function take_flash(): ?array { $v = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $v; }
function money_points(int $n): string { return number_format($n) . ' pts'; }

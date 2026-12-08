<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Vehicle.php';
require_once __DIR__ . '/models/Booking.php';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$https,'httponly'=>true,'samesite'=>'Lax']);
session_name('rentride_session');
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
if (isset($_SESSION['user'], $_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > 1800) {
    $_SESSION = []; session_regenerate_id(true);
    $_SESSION['flash'] = ['error','Your session expired. Please sign in again.'];
}
if (isset($_SESSION['user'])) $_SESSION['last_activity'] = time();
function e($value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function user(): ?array { return $_SESSION['user'] ?? null; }
function admin(): bool { return (user()['role'] ?? '') === 'admin'; }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function token_field(): string { return '<input type="hidden" name="csrf" value="'.e(csrf()).'">'; }
function verify_csrf(): void { if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(), $_POST['csrf'])) { http_response_code(403); exit('Invalid request token. Return to the page and try again.'); } }
function go(string $page = 'home', array $params = []): never { header('Location: index.php?'.http_build_query(['page'=>$page]+$params), true, 303); exit; }
function flash(string $type, string $message): void { $_SESSION['flash'] = [$type,$message]; }
function require_login(): void { if (!user()) { flash('error','Please sign in first.'); go('login'); } }
function require_admin(): void { require_login(); if (!admin()) { http_response_code(403); exit('Access denied. Administrator only.'); } }
function post(string $key): string { return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : ''; }
function query(string $key): string { return is_string($_GET[$key] ?? null) ? trim($_GET[$key]) : ''; }
function id_value($value): int { $id = filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]); if ($id === false) throw new DomainException('Invalid ID.'); return $id; }
function valid_date(string $value): bool { $d = DateTimeImmutable::createFromFormat('!Y-m-d',$value); return $d && $d->format('Y-m-d') === $value; }
function money($value): string { return '৳'.number_format((float)$value,2); }
function view(string $name, array $data=[]): void { extract($data,EXTR_SKIP); require __DIR__.'/views/layout.php'; }

// Reference photos for the four seeded vehicle models; unknown models use a local illustration.
function vehicle_photo(string $name): array {
    static $photos = null;
    if ($photos === null) $photos = json_decode(file_get_contents(__DIR__.'/../assets/images/photo-sources.json'), true, 512, JSON_THROW_ON_ERROR);
    $photo = $photos[strtolower(trim($name))] ?? null;
    if (!$photo) return ['url'=>'assets/images/vehicle-placeholder.svg','source'=>'','author'=>''];
    if (is_file(__DIR__.'/../assets/images/'.$photo['file'])) $photo['url'] = 'assets/images/'.$photo['file'];
    return $photo;
}

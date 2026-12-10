<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
ini_set('display_errors','0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
session_start();
if (!isset($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/functions.php';
require_once __DIR__.'/auth.php';
require_once __DIR__.'/service.php';
set_exception_handler(function(Throwable $e):void {error_log((string)$e);http_response_code(500);echo '<!doctype html><html lang="id"><meta charset="utf-8"><title>Layanan belum tersedia</title><h1>Layanan belum dapat dibuka</h1><p>Pastikan MySQL aktif dan SQL MySQL dalam ZIP ini sudah diimpor. Periksa konfigurasi database jika perlu.</p><a href="index.php">Coba kembali</a></html>';});

<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo instanceof PDO) return $pdo;
    $env = getenv('APP_ENV') ?: 'development';
    if (!in_array($env, ['development','testing','production'], true)) throw new RuntimeException('Lingkungan aplikasi tidak valid.');
    $path = __DIR__.'/environments/'.($env === 'production' ? 'production.local' : $env).'.php';
    if (!is_file($path)) throw new RuntimeException('Konfigurasi lingkungan belum tersedia.');
    $c = require $path;
    foreach (['host'=>'DB_HOST','port'=>'DB_PORT','name'=>'DB_NAME','user'=>'DB_USER','password'=>'DB_PASSWORD'] as $k=>$e) if (getenv($e)!==false) $c[$k]=getenv($e);
    if ($env === 'production' && (!$c['user'] || $c['user']==='root' || !$c['password'])) throw new RuntimeException('Konfigurasi produksi wajib menggunakan akun database khusus.');
    $pdo = new PDO('mysql:host='.$c['host'].';port='.(int)$c['port'].';dbname='.$c['name'].';charset=utf8mb4', $c['user'], $c['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    return $pdo;
}

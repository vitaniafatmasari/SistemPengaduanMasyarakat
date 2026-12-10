<?php
require __DIR__.'/includes/bootstrap.php';require_admin();
$r=q('SELECT lampiran FROM pengaduan WHERE id=?',[(int)($_GET['id']??0)])->fetch();$name=$r['lampiran']??'';
if(!preg_match('/^[a-f0-9]{48}\.(jpg|png|webp)$/',$name)){http_response_code(404);exit('Foto tidak ditemukan.');}
$path=__DIR__.'/uploads/pengaduan/'.$name;if(!is_file($path)){http_response_code(404);exit('Foto tidak ditemukan.');}
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($path);if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)){http_response_code(404);exit;}
header('Content-Type: '.$mime);header('Cache-Control: private, no-store');header('Content-Disposition: inline; filename="lampiran.'.pathinfo($name,PATHINFO_EXTENSION).'"');readfile($path);

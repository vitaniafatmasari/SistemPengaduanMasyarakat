<?php
require __DIR__.'/includes/bootstrap.php';
$page=(string)($_GET['page']??'home');
$pages=['home','pengaduan','daftar','lacak','detail','login','sukses','password','dashboard','manajemen','admin-detail'];
if(!in_array($page,$pages,true)){http_response_code(404);$page='404';}
if(in_array($page,['password','dashboard','manajemen','admin-detail'],true))$admin=require_admin($page==='password');
if(isset($_GET['action'])){require __DIR__.'/actions/dispatch.php';exit;}
$titles=['home'=>'Sistem Informasi Pengaduan Masyarakat','pengaduan'=>'Buat Pengaduan','daftar'=>'Daftar Pengaduan','lacak'=>'Lacak Pengaduan','detail'=>'Detail Pengaduan','login'=>'Login Admin','sukses'=>'Pengaduan Terkirim','password'=>'Ubah Kata Sandi','dashboard'=>'Dashboard Admin','manajemen'=>'Manajemen Pengaduan','admin-detail'=>'Tindak Lanjut Pengaduan','404'=>'Halaman tidak ditemukan'];
$title=$titles[$page];
require __DIR__.'/includes/header.php';
require __DIR__.'/'.(in_array($page,['dashboard','manajemen','admin-detail'],true)?'admin/':'pages/').$page.'.php';
require __DIR__.'/includes/footer.php';

<?php
require_csrf();$action=(string)$_GET['action'];
try{
 if($action==='submit'){
  $data=[];foreach(['nama_pelapor','nik','nomor_telepon','email','kategori_id','judul','isi_pengaduan','lokasi_kejadian','tanggal_kejadian'] as $k){if(!is_string($_POST[$k]??''))throw new InvalidArgumentException('Isian tidak valid.');$data[$k]=trim($_POST[$k]??'');}
  if(empty($_POST['consent']))throw new InvalidArgumentException('Persetujuan diperlukan.');
  $ticket=submit_complaint($data,$_FILES['foto']??null);unset($_SESSION['old']);$_SESSION['success_ticket']=$ticket;go('sukses');
 }
 if($action==='login'){
  $identity=trim((string)($_POST['identity']??''));$password=(string)($_POST['password']??'');
  if(strlen($identity)>150||strlen($password)>500||!do_login($identity,$password))throw new InvalidArgumentException('Username/email atau kata sandi salah.');go('dashboard');
 }
 if($action==='logout'){require_admin(true);$_SESSION=[];session_destroy();go('login');}
 if($action==='password'){
  $u=require_admin(true);$hash=q('SELECT password FROM users WHERE id=?',[$u['id']])->fetchColumn();
  if(!password_verify((string)($_POST['current_password']??''),$hash))throw new InvalidArgumentException('Kata sandi saat ini salah.');
  $new=(string)($_POST['password']??'');if(strlen($new)<12||strlen($new)>72||$new!==($_POST['confirmation']??''))throw new InvalidArgumentException('Kata sandi baru harus 12–72 karakter dan konfirmasi sama.');
  if(password_verify($new,$hash))throw new InvalidArgumentException('Gunakan kata sandi yang berbeda dari sebelumnya.');
  q('UPDATE users SET password=?,must_change_password=0 WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$u['id']]);session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));flash('success','Kata sandi berhasil diperbarui.');go('dashboard');
 }
 if($action==='status'){
  $u=require_admin();$id=(int)($_POST['id']??0);$r=q('SELECT nomor_tiket,status FROM pengaduan WHERE id=?',[$id])->fetch();if(!$r)throw new InvalidArgumentException('Pengaduan tidak ditemukan.');
  $status=(string)($_POST['status']??'');if($r['status']==='Selesai'&&$status!=='Selesai'&&empty($_POST['correction_confirm']))throw new InvalidArgumentException('Konfirmasi membuka kembali laporan selesai diperlukan.');
  update_status($id,(int)$u['id'],$status,(string)($_POST['catatan']??''),!empty($_POST['tampil_ke_pelapor']));flash('success','Status dan tindak lanjut berhasil disimpan.');go('admin-detail',['ticket'=>$r['nomor_tiket']]);
 }
 http_response_code(404);exit('Tindakan tidak ditemukan.');
}catch(InvalidArgumentException $e){flash('error',$e->getMessage());}
catch(Throwable $e){error_log((string)$e);flash('error','Proses gagal. Periksa isian, koneksi database, dan izin penyimpanan.');}
if($action==='submit'){$_SESSION['old']=$data??[];go('pengaduan');}
if($action==='status')go('admin-detail',['ticket'=>$r['nomor_tiket']??'']);
go($action==='password'?'password':'login');

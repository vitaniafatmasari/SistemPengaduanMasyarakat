<?php
function complaint_errors(array $data): array {
 $errors=[];
 foreach(['nama_pelapor'=>[2,100],'judul'=>[5,160],'isi_pengaduan'=>[20,5000],'lokasi_kejadian'=>[3,300]] as $k=>$limits){$n=mb_strlen(trim((string)($data[$k]??'')));if($n<$limits[0]||$n>$limits[1])$errors[]='Kolom '.str_replace('_',' ',$k).' harus '.$limits[0].'–'.$limits[1].' karakter.';}
 if(!preg_match('/^\+?[0-9]{9,15}$/',(string)($data['nomor_telepon']??'')))$errors[]='Nomor telepon harus 9–15 digit.';
 if(($data['email']??'')!==''&&!filter_var($data['email'],FILTER_VALIDATE_EMAIL))$errors[]='Format email tidak valid.';
 if(($data['nik']??'')!==''&&!preg_match('/^[0-9]{16}$/',$data['nik']))$errors[]='NIK harus 16 digit.';
 $date=(string)($data['tanggal_kejadian']??'');$d=DateTimeImmutable::createFromFormat('!Y-m-d',$date);if(!$d||$d->format('Y-m-d')!==$date||$date>date('Y-m-d'))$errors[]='Tanggal kejadian tidak valid atau berada di masa depan.';
 if(!ctype_digit((string)($data['kategori_id']??'')))$errors[]='Pilih kategori pengaduan.';
 return $errors;
}
function validate_transition(string $old,string $new,string $note): ?string {
 if(!in_array($new,['Menunggu','Diproses','Selesai'],true))return 'Status tidak valid.';
 if($old==='Selesai'&&$new!==$old&&mb_strlen(trim($note))<5)return 'Koreksi laporan selesai wajib memiliki alasan.';
 if($old==='Menunggu'&&$new==='Selesai')return 'Laporan harus diproses sebelum diselesaikan.';
 if(mb_strlen(trim($note))<5||mb_strlen($note)>2000)return 'Catatan wajib 5–2000 karakter.';
 return null;
}
function save_upload(?array $file): ?string {
 if(!$file||$file['error']===UPLOAD_ERR_NO_FILE)return null;
 if($file['error']!==UPLOAD_ERR_OK)throw new InvalidArgumentException('Foto gagal diunggah. Periksa batas upload PHP.');
 if($file['size']>2097152)throw new InvalidArgumentException('Ukuran foto maksimal 2 MB.');
 $mime=(new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);$types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
 if(!isset($types[$mime])||!getimagesize($file['tmp_name']))throw new InvalidArgumentException('Foto harus berupa JPG, PNG, atau WebP yang valid.');
 $ext=strtolower(pathinfo($file['name'],PATHINFO_EXTENSION));if(!in_array($ext,['jpg','jpeg','png','webp'],true)||($types[$mime]!==($ext==='jpeg'?'jpg':$ext)))throw new InvalidArgumentException('Ekstensi foto tidak sesuai isi file.');
 $name=bin2hex(random_bytes(24)).'.'.$types[$mime];$path=__DIR__.'/../uploads/pengaduan/'.$name;
 if(!move_uploaded_file($file['tmp_name'],$path))throw new RuntimeException('Foto tidak dapat disimpan. Periksa izin folder uploads.');return $name;
}
function submit_complaint(array $data,?array $file=null): string {
 $errors=complaint_errors($data);if($errors)throw new InvalidArgumentException(implode(' ',$errors));
 if(!q('SELECT id FROM kategori_pengaduan WHERE id=?',[$data['kategori_id']])->fetchColumn())throw new InvalidArgumentException('Kategori tidak ditemukan.');
 $path=save_upload($file);$pdo=db();$ticket='PGD-'.date('Y').'-'.strtoupper(bin2hex(random_bytes(6)));
 try{$pdo->beginTransaction();q('INSERT INTO pengaduan(nomor_tiket,nama_pelapor,nik,nomor_telepon,email,kategori_id,judul,isi_pengaduan,lokasi_kejadian,tanggal_kejadian,lampiran) VALUES(?,?,?,?,?,?,?,?,?,?,?)',[$ticket,trim($data['nama_pelapor']),$data['nik']?:null,$data['nomor_telepon'],$data['email']?:null,$data['kategori_id'],trim($data['judul']),trim($data['isi_pengaduan']),trim($data['lokasi_kejadian']),$data['tanggal_kejadian'],$path]);$id=$pdo->lastInsertId();q("INSERT INTO riwayat_status(pengaduan_id,status_baru,alasan_perubahan) VALUES(?,'Menunggu','Pengaduan diterima dan menunggu verifikasi.')",[$id]);$pdo->commit();return $ticket;}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();if($path&&is_file(__DIR__.'/../uploads/pengaduan/'.$path))unlink(__DIR__.'/../uploads/pengaduan/'.$path);throw $e;}
}
function update_status(int $id,int $userId,string $status,string $note,bool $public): void {
 $pdo=db();try{$pdo->beginTransaction();$u=q("SELECT id FROM users WHERE id=? AND role='admin'",[$userId])->fetch();if(!$u)throw new InvalidArgumentException('Akses admin diperlukan.');
 $r=q('SELECT status FROM pengaduan WHERE id=? FOR UPDATE',[$id])->fetch();if(!$r)throw new InvalidArgumentException('Pengaduan tidak ditemukan.');$error=validate_transition($r['status'],$status,$note);if($error)throw new InvalidArgumentException($error);
 if($r['status']!==$status){q('UPDATE pengaduan SET status=?,updated_at=NOW() WHERE id=?',[$status,$id]);q('INSERT INTO riwayat_status(pengaduan_id,user_id,status_sebelumnya,status_baru,alasan_perubahan) VALUES(?,?,?,?,?)',[$id,$userId,$r['status'],$status,$public?trim($note):'Status diperbarui; catatan internal disimpan untuk petugas.']);}
 q('INSERT INTO tindak_lanjut(pengaduan_id,user_id,catatan,status,tampil_ke_pelapor) VALUES(?,?,?,?,?)',[$id,$userId,trim($note),$status,$public?1:0]);$pdo->commit();}catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();throw $e;}
}

<?php
function admin_user(): ?array {
 if(!isset($_SESSION['user_id']))return null;
 if(time()-(int)($_SESSION['last_active']??0)>1800){unset($_SESSION['user_id']);return null;}
 $u=q("SELECT id,nama,username,email,role,must_change_password FROM users WHERE id=? AND role='admin'",[$_SESSION['user_id']])->fetch();
 if(!$u){unset($_SESSION['user_id']);return null;}$_SESSION['last_active']=time();return $u;
}
function require_admin(bool $allowPassword=false): array {$u=admin_user();if(!$u){flash('error','Silakan masuk sebagai admin.');go('login');}if(!$allowPassword&&$u['must_change_password'])go('password');return $u;}
function do_login(string $identity,string $password): bool {
 $key=hash('sha256',($_SERVER['REMOTE_ADDR']??'local').'|'.strtolower($identity));
 $recent=(int)q('SELECT COUNT(*) FROM login_attempts WHERE attempt_key=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$key])->fetchColumn();
 if($recent>=5)throw new InvalidArgumentException('Terlalu banyak percobaan. Tunggu 15 menit.');
 $u=q("SELECT * FROM users WHERE (username=? OR email=?) AND role='admin'",[$identity,$identity])->fetch();
 if(!$u||!password_verify($password,$u['password'])){q('INSERT INTO login_attempts(attempt_key) VALUES(?)',[$key]);return false;}
 q('DELETE FROM login_attempts WHERE attempt_key=?',[$key]);session_regenerate_id(true);$_SESSION['user_id']=$u['id'];$_SESSION['last_active']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));return true;
}

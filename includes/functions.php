<?php
function h($value): string { return htmlspecialchars((string)$value, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function url(string $page='home',array $params=[]): string {return 'index.php?'.http_build_query(array_merge(['page'=>$page],$params));}
function go(string $page='home',array $params=[]): void {header('Location: '.url($page,$params));exit;}
function csrf(): string {return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';}
function require_csrf(): void {if($_SERVER['REQUEST_METHOD']!=='POST'||!is_string($_POST['csrf']??null)||!hash_equals($_SESSION['csrf'],$_POST['csrf'])){http_response_code(403);exit('Permintaan tidak valid. Muat ulang halaman dan coba kembali.');}}
function flash(string $kind,string $message): void {$_SESSION['flash']=[$kind,$message];}
function q(string $sql,array $values=[]): PDOStatement {$s=db()->prepare($sql);$s->execute($values);return $s;}
function date_id(string $date): string {return date('d/m/Y H:i',strtotime($date));}
function status_badge(string $status): string {return '<span class="badge '.strtolower($status).'">'.h($status).'</span>';}
function categories(): array {return q('SELECT * FROM kategori_pengaduan ORDER BY id')->fetchAll();}
function stats(): array {$out=['total'=>0,'Menunggu'=>0,'Diproses'=>0,'Selesai'=>0];foreach(q('SELECT status,COUNT(*) n FROM pengaduan GROUP BY status')->fetchAll() as $r){$out[$r['status']]=(int)$r['n'];$out['total']+=(int)$r['n'];}return $out;}
function report_by_ticket(string $ticket): ?array {$r=q('SELECT p.*,k.nama_kategori FROM pengaduan p JOIN kategori_pengaduan k ON k.id=p.kategori_id WHERE p.nomor_tiket=?',[strtoupper(trim($ticket))])->fetch();return $r?:null;}
function public_report(array $r): array {return array_intersect_key($r,array_flip(['id','nomor_tiket','judul','isi_pengaduan','lokasi_kejadian','tanggal_kejadian','status','created_at','updated_at','nama_kategori','is_dummy']));}
function list_reports(array $filters): array {
 $where=[];$values=[];
 $search=trim((string)($filters['q']??''));if($search!==''){$where[]='(p.nomor_tiket LIKE ? OR p.judul LIKE ?)';$safe=str_replace(['!','%','_'],['!!','!%','!_'],$search);$where[count($where)-1]="(p.nomor_tiket LIKE ? ESCAPE '!' OR p.judul LIKE ? ESCAPE '!')";$values[]='%'.$safe.'%';$values[]='%'.$safe.'%';}
 if(ctype_digit((string)($filters['kategori']??''))){$where[]='p.kategori_id=?';$values[]=(int)$filters['kategori'];}
 if(in_array($filters['status']??'',['Menunggu','Diproses','Selesai'],true)){$where[]='p.status=?';$values[]=$filters['status'];}
 $clause=$where?' WHERE '.implode(' AND ',$where):'';
 $count=(int)q('SELECT COUNT(*) FROM pengaduan p'.$clause,$values)->fetchColumn();$pages=max(1,(int)ceil($count/9));$page=max(1,min($pages,(int)($filters['halaman']??1)));$offset=($page-1)*9;
 $rows=q('SELECT p.id,p.nomor_tiket,p.judul,p.isi_pengaduan,p.lokasi_kejadian,p.created_at,p.status,p.is_dummy,k.nama_kategori FROM pengaduan p JOIN kategori_pengaduan k ON k.id=p.kategori_id'.$clause.' ORDER BY p.created_at DESC,p.id DESC LIMIT 9 OFFSET '.$offset,$values)->fetchAll();
 return ['rows'=>$rows,'count'=>$count,'pages'=>$pages,'page'=>$page];
}
function icon(string $name,int $size=20): string {
 $paths=['message'=>'<path d="M21 15a4 4 0 0 1-4 4H7l-4 3V6a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4z"/><path d="M7 8h10M7 12h7"/>','arrow'=>'<path d="M5 12h14m-6-6 6 6-6 6"/>','shield'=>'<path d="m12 3 9 4v6c0 5-9 9-9 9S3 18 3 13V7z"/><path d="m8 12 3 3 5-6"/>','search'=>'<circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/>','clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 6v6l4 2"/>','check'=>'<path d="m5 12 4 4L20 5"/>','send'=>'<path d="m22 2-7 20-4-9-9-4zM11 13 22 2"/>','pin'=>'<path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0z"/><circle cx="12" cy="10" r="3"/>','file'=>'<path d="M14 2H5v20h14V7zM14 2v5h5M8 12h8M8 16h6"/>','menu'=>'<path d="M3 6h18M3 12h18M3 18h18"/>','upload'=>'<path d="M12 16V3m-5 5 5-5 5 5M3 15v6h18v-6"/>','logout'=>'<path d="M9 3H3v18h6M9 12h12m-5-5 5 5-5 5"/>'];
 return '<svg aria-hidden="true" width="'.$size.'" height="'.$size.'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">'.($paths[$name]??$paths['message']).'</svg>';
}

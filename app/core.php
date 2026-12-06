<?php
declare(strict_types=1);
date_default_timezone_set('Asia/Jakarta');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$config=require __DIR__.'/../config/database.php';
try {
    $db=new PDO($config['dsn'],$config['username'],$config['password'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    $db->exec("SET time_zone='+07:00'");
    $store=$db->query('SELECT * FROM settings WHERE id=1')->fetch();
} catch(PDOException $e){http_response_code(503);exit('Database belum siap. Jalankan MySQL, impor database.sql, lalu periksa config/database.php.');}
function query(string $sql,array $args=[]):PDOStatement {global $db;$st=$db->prepare($sql);$st->execute($args);return $st;}
function rows($sql,$args=[]){return query($sql,$args)->fetchAll();}
function one($sql,$args=[]){return query($sql,$args)->fetch();}
function val($sql,$args=[]){return query($sql,$args)->fetchColumn();}
function h($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function rp($v){return 'Rp'.number_format((float)$v,0,',','.');}
function codeNo($id){return sprintf('KW-%06d',$id);}
function url($page,$args=[]){return 'index.php?'.http_build_query(['p'=>$page]+$args);}
function go($page,$args=[]){header('Location: '.url($page,$args),true,303);exit;}
function stopPage($status){http_response_code($status);header('Content-Type: text/html; charset=utf-8');echo '<meta name="viewport" content="width=device-width"><link rel="stylesheet" href="assets/style.css"><main><h1>'.($status===403?'Akses ditolak':'Halaman tidak ditemukan').'</h1><p>Periksa akun atau alamat halaman Anda.</p><a href="index.php">Kembali ke beranda</a></main>';exit;}
$me=isset($_SESSION['uid'])?one("SELECT id,name,role,username FROM users WHERE id=? AND active=1 AND role IN ('owner','admin')",[$_SESSION['uid']]):null;
if(!$me && isset($_SESSION['uid'])){$_SESSION=[];go('login');}
$role=$me['role']??'guest';
function allow(...$roles){global $role;if(!in_array($role,$roles,true))stopPage(403);}
function check($yes,$msg){if(!$yes)throw new DomainException($msg);}
function field($key,$max,$required=true){$v=trim((string)($_POST[$key]??''));check((!$required||$v!=='')&&strlen($v)<=$max,"Periksa isian $key (maksimum $max karakter).");return $v;}
function number($v,$min=0,$max=999999999){$i=filter_var($v,FILTER_VALIDATE_INT);check($i!==false && $i>=$min && $i<=$max,"Masukkan bilangan bulat antara $min dan $max.");return $i;}
function audit($event){global $me;query('INSERT INTO audit(actor,event) VALUES(?,?)',[$me['id'],$event]);}
function basket(){return $_SESSION['cart']??[];}
function cartLines($cart,$lock=false){
    check(count($cart)>0,'Keranjang masih kosong.');
    ksort($cart,SORT_NUMERIC);$lines=[];
    foreach($cart as $id=>$qty){
        $p=one('SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.active=1 AND c.active=1'.($lock?' FOR UPDATE':''),[$id]);
        check($p,'Produk sudah tidak tersedia. Perbarui keranjang.');$p['qty']=number($qty,1,9999);
        check($p['qty']<=$p['stock'],'Stok '.$p['name'].' tersisa '.$p['stock'].'. Kurangi jumlah atau hapus barang.');
        $lines[]=$p;
    }
    return $lines;
}
function moveStock($id,$delta,$reason,$order=null){
    global $me;$p=one('SELECT stock FROM products WHERE id=? FOR UPDATE',[$id]);check($p,'Produk tidak ditemukan.');
    $balance=(int)$p['stock']+$delta;check($balance>=0 && $balance<=999999999,'Saldo stok di luar batas.');
    query('UPDATE products SET stock=? WHERE id=?',[$balance,$id]);query('INSERT INTO movements(product_id,actor,order_id,delta,balance,reason) VALUES(?,?,?,?,?,?)',[$id,$me['id'],$order,$delta,$balance,$reason]);
}
function orderFor($id,$lock=false){
    global $me,$role;$o=one('SELECT * FROM orders WHERE id=?'.($lock?' FOR UPDATE':''),[$id]);
    if(!$o)stopPage(404);
    allow('owner','admin');
    if(!$o['paid_at'] || ($role==='admin' && $o['cashier']!=$me['id']))stopPage(403);
    return $o;
}
function notice($msg){$_SESSION['notice']=$msg;}
function hidden($name,$v){return '<input type="hidden" name="'.h($name).'" value="'.h($v).'">';}
function formStart($action,$attrs=''){echo '<form method="post" '.$attrs.'>'.hidden('action',$action).hidden('csrf',$_SESSION['csrf']);}
function linkTo($label,$page,$args=[],$class='btnx'){echo '<a class="'.h($class).'" href="'.h(url($page,$args)).'">'.h($label).'</a>';}
function input($label,$name,$value='',$type='text',$extra='required'){echo '<label>'.h($label).'<input type="'.h($type).'" name="'.h($name).'" value="'.h($value).'" '.$extra.'></label>';}
function opt($value,$label,$selected=null){echo '<option value="'.h($value).'"'.((string)$selected===(string)$value?' selected':'').'>'.h($label).'</option>';}
function badge($s){
    $icon=match($s){'Selesai'=>'check-circle','Dibatalkan'=>'x-circle','Dikembalikan'=>'arrow-counterclockwise','Sedang diproses'=>'box-seam','Menunggu pembayaran'=>'wallet2',default=>'clock'};
    echo '<span class="pill status-'.h($icon).'"><i class="bi bi-'.h($icon).'" aria-hidden="true"></i> '.h($s).'</span>';
}

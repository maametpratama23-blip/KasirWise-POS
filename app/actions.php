<?php
function handleAction(){
    global $db,$me,$role;
    check(hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??'')),'Sesi formulir berubah. Muat ulang halaman.');
    $a=$_POST['action']??'';$id=(int)($_POST['id']??0);
    if($a==='login'){
        $u=one("SELECT * FROM users WHERE username=? AND active=1 AND role IN ('owner','admin')",[field('username',50)]);check($u && password_verify($_POST['password']??'',$u['password']),'Username atau password salah, atau akun nonaktif.');
        session_regenerate_id(true);$_SESSION=['uid'=>$u['id'],'csrf'=>bin2hex(random_bytes(32))];go('dashboard');
    }
    if(in_array($a,['register','checkout','claim','ready','settle','cancel'],true))stopPage(404);
    allow('owner','admin');
    if($a==='logout'){$_SESSION=[];session_destroy();go('home');}
    if($a==='profile'){
        $name=field('name',100);$pass=field('new_password',72,false);
        check(password_verify($_POST['password']??'',val('SELECT password FROM users WHERE id=?',[$me['id']])),'Password saat ini salah.');
        if($pass!==''){check(strlen($pass)>=8,'Password baru minimal 8 karakter.');query('UPDATE users SET password=? WHERE id=?',[password_hash($pass,PASSWORD_DEFAULT),$me['id']]);}
        query('UPDATE users SET name=? WHERE id=?',[$name,$me['id']]);notice('Profil disimpan.');go('profile');
    }
    $db->beginTransaction();
    if($a==='sale'){
        $token=field('token',64);check(preg_match('/^[a-f0-9]{40}$/D',$token),'Muat ulang keranjang.');
        $old=one('SELECT id,customer,cashier FROM orders WHERE token=?',[$token]);
        if($old){check($old['cashier']==$me['id'],'Kode transaksi tidak sesuai.');$db->commit();go('receipt',['id'=>$old['id']]);}
        check(hash_equals($_SESSION['cart_token']??'',$token),'Keranjang berubah. Periksa kembali.');
        $cart=json_decode($_POST['cart']??'{}',true);check(is_array($cart)&&count($cart)<=500,'Keranjang tidak valid.');
        $lines=cartLines($cart,true);$sum=0;foreach($lines as $p)$sum+=(int)$p['price']*$p['qty'];
        check(number($_POST['expected']??'',1,999999999999)===$sum,'Harga berubah. Periksa total terbaru dan ulangi pembayaran.');
        $method=field('method',10);check(in_array($method,['Tunai','QRIS'],true),'Metode pembayaran tidak valid.');
        $received=paymentAmount($method,$sum);
        query('INSERT INTO orders(token,customer,cashier,channel,status,method,note,total,received,paid_at) VALUES(?,?,?,?,?,?,?,?,?,?)',[$token,null,$me['id'],'POS','Selesai',$method,field('note',500,false),$sum,$received,date('Y-m-d H:i:s')]);
        $id=(int)$db->lastInsertId();
        foreach($lines as $p){
            query('INSERT INTO items VALUES(?,?,?,?,?,?,?)',[$id,$p['id'],$p['name'],$p['category'],$p['cost'],$p['price'],$p['qty']]);
            moveStock($p['id'],-$p['qty'],'Penjualan',$id);
        }
        audit('Pembayaran '.codeNo($id));$db->commit();unset($_SESSION['cart_token']);notice('Pembayaran berhasil.');go('receipt',['id'=>$id,'clear'=>$token]);
    }
    if($a==='refund'){
        allow('owner');
        $o=orderFor($id,true);
        check($o['status']==='Selesai','Transaksi tidak dapat dikembalikan lagi.');
        $reason=field('reason',150);
        foreach(rows('SELECT * FROM items WHERE order_id=? ORDER BY product_id',[$id]) as $p){
            moveStock($p['product_id'],$p['qty'],'Retur: '.$reason,$id);
        }
        query("UPDATE orders SET status='Dikembalikan' WHERE id=?",[$id]);
        audit('Retur '.codeNo($id).' • '.$reason);
        $db->commit();notice('Stok dikembalikan.');go('transaction',['id'=>$id]);
    }
    allow('owner');ownerAction($a,$id);
}
function paymentAmount($method,$sum){
    if($method==='QRIS'){check(($_POST['confirm_qr']??'')==='1','Konfirmasi pembayaran simulasi terlebih dahulu.');return $sum;}
    $v=number($_POST['received']??'',0,999999999999);check($v>=$sum,'Uang kurang '.rp($sum-$v).'.');return $v;
}
function newAccount($role){
    $login=field('username',50);check(preg_match('/^[a-zA-Z0-9_.-]{3,50}$/D',$login),'Username minimal 3 karakter, gunakan huruf, angka, titik, garis atau garis bawah.');
    $password=field('password',72);check(strlen($password)>=8,'Password minimal 8 karakter.');
    query('INSERT INTO users(username,name,password,role) VALUES(?,?,?,?)',[$login,field('name',100),password_hash($password,PASSWORD_DEFAULT),$role]);
}
function ownerAction($a,$id){
    global $db;$page='products';
    switch($a){
    case 'product':
        $cat=number($_POST['category_id']??0,1);check(val('SELECT COUNT(*) FROM categories WHERE id=?',[$cat]),'Kategori tidak ditemukan.');
        $values=[$cat,field('name',140),field('sku',40),field('barcode',32),field('description',500),number($_POST['cost']??0,1),number($_POST['price']??0,1),number($_POST['minimum']??0),field('unit',30)];
        check(preg_match('/^[0-9]+$/D',$values[3]),'Barcode harus numerik.');
        $img='assets/images/fallback.svg';
        if($id){$old=one('SELECT * FROM products WHERE id=? FOR UPDATE',[$id]);check($old,'Produk tidak ditemukan.');$img=$old['image'];}
        if(($_FILES['image']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $file=$_FILES['image'];check($file['error']===0 && $file['size']<=2000000,'Gambar maksimum 2 MB.');
            $info=@getimagesize($file['tmp_name']);$ext=[IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp'][$info[2]??0]??null;check($ext && $info[0]<=5000 && $info[1]<=5000,'Gunakan JPG, PNG, atau WebP hingga 5000 piksel.');
            $img='assets/images/products/'.bin2hex(random_bytes(16)).'.'.$ext;check(move_uploaded_file($file['tmp_name'],__DIR__.'/../'.$img),'Gambar gagal disimpan.');
        }
        $values[]=$img;
        if($id){$values[]=$id;query('UPDATE products SET category_id=?,name=?,sku=?,barcode=?,description=?,cost=?,price=?,minimum=?,unit=?,image=? WHERE id=?',$values);}
        else{query('INSERT INTO products(category_id,name,sku,barcode,description,cost,price,minimum,unit,image,stock) VALUES(?,?,?,?,?,?,?,?,?,?,0)',$values);$id=$db->lastInsertId();moveStock($id,number($_POST['initial']??0),'Stok masuk awal');}
        break;
    case 'product_toggle':query('UPDATE products SET active=1-active WHERE id=?',[$id]);break;
    case 'category':$page='categories';$name=field('name',100);$id?query('UPDATE categories SET name=? WHERE id=?',[$name,$id]):query('INSERT INTO categories(name) VALUES(?)',[$name]);break;
    case 'category_toggle':$page='categories';query('UPDATE categories SET active=1-active WHERE id=?',[$id]);break;
    case 'category_delete':$page='categories';check(!val('SELECT COUNT(*) FROM products WHERE category_id=?',[$id]),'Kategori masih memiliki produk. Nonaktifkan kategori atau pindahkan produknya.');query('DELETE FROM categories WHERE id=?',[$id]);break;
    case 'stock':
        $page='stock';$p=one('SELECT stock FROM products WHERE id=? FOR UPDATE',[$id]);check($p,'Produk tidak ditemukan.');$v=number($_POST['quantity']??'');$adjust=($_POST['kind']??'')==='adjust';
        $delta=$adjust?$v-$p['stock']:$v;check($delta!=0,'Jumlah stok tidak berubah.');moveStock($id,$delta,($adjust?'Koreksi: ':'Stok masuk: ').field('reason',150));break;
    case 'account':$page='users';newAccount('admin');break;
    case 'user_toggle':$page='users';query("UPDATE users SET active=1-active WHERE id=? AND role='admin'",[$id]);break;
    case 'settings':$page='settings';query('UPDATE settings SET name=?,address=?,thanks=? WHERE id=1',[field('name',100),field('address',180),field('thanks',150)]);break;
    default:stopPage(404);
    }
    audit('Perubahan '.$a.' #'.$id);$db->commit();notice('Perubahan berhasil disimpan.');go($page);
}

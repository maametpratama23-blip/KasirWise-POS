<?php
function catalogData(){return rows('SELECT p.id,p.name,p.price,p.stock,p.image,p.barcode,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.active=1 AND c.active=1 ORDER BY p.id');}
function jsonData($id,$data){echo '<script type="application/json" id="'.h($id).'">'.json_encode($data,JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_UNICODE).'</script>';}
function picture($p){echo '<img loading="lazy" src="'.h($p['image']).'" alt="Ilustrasi '.h($p['name']).'">';}
function miniCard($p){echo '<a class="product" href="'.h(url('detail',['id'=>$p['id']])).'">';picture($p);echo '<div><small>'.h($p['category']).'</small><h3>'.h($p['name']).'</h3><b>'.rp($p['price']).'</b></div></a>';}
function homePage(){
    global $me,$store;
    ?><section class="hero"><div><p class="eyebrow light">KASIRWISE POS · MINIMARKET BATAM</p><h1>Sistem kasir<br>minimarket.</h1><p>Pindai barang, terima pembayaran, dan cetak struk di <?=h($store['name'])?>. Penjualan dan stok tercatat dalam satu transaksi.</p><?php
    linkTo($me?'Buka kasir':'Masuk petugas',$me?'pos':'login',[],'ghost');
    ?></div><div class="displayArt" aria-hidden="true"><?php foreach([89,1,72] as $i)echo '<img alt="" src="assets/images/products/'.$i.'.svg">';?></div></section>
    <section class="panel"><h2>Kasir dan pemilik toko</h2><p>Kasir melayani pembeli langsung di meja pembayaran. Owner memantau penjualan, mengelola persediaan, dan melihat laporan toko.</p><?php linkTo('Panduan penggunaan','help',[],'textlink');?></section><?php
}
function posPage(){
    jsonData('catalogData',catalogData());$_SESSION['cart_token']??=bin2hex(random_bytes(20));
    echo '<h1>Kasir toko</h1><div class="poslayout">';
    ?><section><div class="filters"><label>Cari produk<input id="search" placeholder="Nama atau barcode…" value="<?=h($_GET['q']??'')?>"></label><label>Kategori<select id="category"><option value="">Semua kategori</option><?php foreach(rows('SELECT name FROM categories WHERE active=1 ORDER BY name') as $c)opt($c['name'],$c['name'],$_GET['category']??'');?></select></label></div><label>Barcode internal<input inputmode="numeric" id="barcode" autofocus autocomplete="off" placeholder="Ketik atau pindai, lalu Enter"></label><p id="found" aria-live="polite"></p><div id="catalogGrid" class="grid"></div><div class="pages"><button class="ghost" id="prev">← Sebelumnya</button><span id="pageNum"></span><button class="ghost" id="next">Berikutnya →</button></div></section><?php
    ?><section id="basket" class="panel basket"><h2>Keranjang <span class="pill" data-count>0</span></h2><div id="cartItems"></div><button type="button" class="quiet" id="clearCart">Kosongkan keranjang</button><hr><div class="sum"><b>Total</b><strong id="sum">Rp0</strong></div><button id="checkoutOpen">Lanjut pembayaran</button><div id="checkoutBox" hidden><?php formStart('sale','id="payform"');echo hidden('token',$_SESSION['cart_token']).hidden('cart','').hidden('expected','');?><label>Metode pembayaran<select name="method" id="method"><option>Tunai</option><option>QRIS</option></select></label><?php paymentUI();?><button type="submit">Selesaikan pembayaran</button></form></div></section></div><?php echo '<a class="floatCart" href="#basket">Keranjang · <span data-count>0</span></a>';
}
function paymentUI(){?><div id="cashFields"><label>Uang diterima (Rp)<input id="received" name="received" type="number" min="0" step="1" inputmode="numeric"></label><div class="chips"><?php foreach([0,10000,20000,50000,100000] as $v)echo '<button type="button" class="chip amount" data-amount="'.$v.'">'.($v?rp($v):'Uang pas').'</button>';?></div><p id="change" aria-live="polite"></p></div><div id="qrFields" hidden><div class="qr"><i class="bi bi-qr-code"></i></div><b>SIMULASI — BUKAN QRIS PEMBAYARAN ASLI</b><label><input type="checkbox" name="confirm_qr" value="1"> Saya mengonfirmasi pembayaran simulasi.</label></div><?php }
function accountPage($page){
    global $me;
    ?><section class="panel narrow"><p class="eyebrow">KASIRWISE MART</p><h1><?= ['login'=>'Selamat datang','register'=>'Daftar pelanggan','profile'=>'Profil saya'][$page]?></h1><?php formStart($page);
    if($page!=='login')input('Nama lengkap','name',$me['name']??'');
    if($page!=='profile')input('Username','username','','text','required autocomplete="username"');
    input($page==='profile'?'Password saat ini':'Password','password','','password','required maxlength="72"');
    if($page==='profile')input('Password baru (opsional)','new_password','','password','minlength="8" maxlength="72"');
    echo '<button>'.['login'=>'Masuk','register'=>'Buat akun','profile'=>'Simpan perubahan'][$page].'</button></form>';
    if($page==='login'){?><hr><h2>Akun demonstrasi</h2><p>Pilih akun untuk mengisi username dan password.</p><div class="chips"><?php foreach(['owner'=>'Owner123!','admin'=>'Admin123!','kasir2'=>'Kasir123!'] as $n=>$p)echo '<button class="chip" data-login="'.$n.'" data-pass="'.$p.'">'.$n.'</button>';?></div><small>Kredensial untuk demo lokal. Ganti sebelum penggunaan publik.</small><?php }echo '</section>';
}
function infoPage($page){global $role;if($page==='about'){?><div class="panel"><p class="eyebrow">TENTANG APLIKASI</p><h1>KasirWise POS</h1><p>Simple. Fast. Reliable.</p><h2>Perancangan dan Evaluasi UI/UX KasirWise POS Berbasis Website Menggunakan Pendekatan User-Centered Design untuk UMKM di Kota Batam.</h2><p>Slamet Hidayat · 2422043 · Semester 5 · Teknik Komputer · Institut Teknologi Batam (ITEBA)</p><p>Interaksi Manusia dan Komputer (IMK) · Zainul Munir, MeTC · 2026/2027</p><p>Identitas toko, produk, harga, stok, ilustrasi, dan transaksi adalah simulasi akademik.</p></div><?php return;}
    echo '<h1>Panduan penggunaan</h1>';require __DIR__.'/guides.php';foreach($guides as $r=>$topics){if($role==='admin' && $r!=='Kasir')continue;echo '<section class="panel"><h2>'.h($r).'</h2>';foreach($topics as $title=>$steps){echo '<details><summary>'.h($title).'</summary><ol>';foreach($steps as $step)echo '<li>'.h($step).'</li>';echo '</ol></details>';}echo '</section>';}
}

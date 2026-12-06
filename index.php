<?php
require __DIR__.'/app/core.php';
require __DIR__.'/app/actions.php';
require __DIR__.'/app/views.php';
require __DIR__.'/app/manage.php';
$page=$_GET['p']??'home';
$rights=array_fill_keys(['dashboard','pos','transaction','receipt','history','profile'],['owner','admin']);
foreach(['products','edit','categories','stock','movements','users','report','settings','audit','csv'] as $key)$rights[$key]=['owner'];
if(isset($rights[$page]))allow(...$rights[$page]);
if(!isset($rights[$page]) && !in_array($page,['home','login','help','about'],true))stopPage(404);
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    try{handleAction();}
    catch(DomainException|PDOException $e){
        if($db->inTransaction())$db->rollBack();
        $error=$e instanceof DomainException?$e->getMessage():($e->getCode()==='23000'?'Kode, username, atau nama sudah digunakan. Periksa kembali.':'Perubahan gagal disimpan. Muat ulang dan coba lagi.');
        if($e instanceof PDOException)error_log($e->getMessage());
    }
}
if(in_array($page,['receipt','transaction'],true))$order=orderFor((int)($_GET['id']??0));
if($page==='csv'){reportPage(true);exit;}
$internal=in_array($role,['owner','admin']) && !in_array($page,['home','catalog','detail','login','register','about']);
$titles=['home'=>'Beranda','catalog'=>'Katalog produk','detail'=>'Detail produk','login'=>'Masuk','register'=>'Daftar pelanggan','help'=>'Panduan penggunaan','about'=>'Tentang aplikasi','dashboard'=>'Ringkasan toko','pos'=>'Kasir toko','cart'=>'Keranjang belanja','orders'=>'Pesanan pelanggan','transaction'=>'Detail transaksi','receipt'=>'Struk transaksi','history'=>'Riwayat transaksi','profile'=>'Profil saya','products'=>'Produk','edit'=>'Formulir produk','categories'=>'Kategori','stock'=>'Persediaan','movements'=>'Riwayat stok','users'=>'Pengguna','report'=>'Laporan penjualan','settings'=>'Pengaturan toko','audit'=>'Aktivitas petugas'];
function navitem($p,$icon,$title){global $page;echo '<a '.($p===$page?'aria-current="page"':'').' href="'.h(url($p)).'"><i class="bi bi-'.h($icon).'"></i> '.h($title).'</a>';}
function brand(){echo '<a class="brand" href="index.php"><i class="bi bi-basket2-fill"></i> KasirWise<span>Mart</span></a>';}
?><!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title><?=h($titles[$page])?> · KasirWise POS</title><link rel="stylesheet" href="assets/vendor/bootstrap.min.css"><link rel="stylesheet" href="assets/vendor/bootstrap-icons.min.css"><link rel="stylesheet" href="assets/style.css?v=1.1"><script src="assets/vendor/chart.umd.min.js" defer></script><script src="assets/app.js?v=1.1" defer></script></head><body data-uid="<?=h($me['id']??0)?>" data-role="<?=h($role)?>" data-page="<?=h($page)?>"><a class="skip" href="#main">Lewati navigasi</a>
<?php if($internal):?><div class="shell"><aside id="sidebar"><?php brand();?><nav><?php
navitem('dashboard','grid','Dashboard');navitem('pos','upc-scan','Mulai transaksi');navitem('history','receipt','Riwayat transaksi');
if($role==='owner'){foreach(['products'=>['box','Produk'],'categories'=>['tags','Kategori'],'stock'=>['boxes','Persediaan'],'movements'=>['arrow-left-right','Riwayat stok'],'report'=>['bar-chart','Laporan'],'users'=>['people','Pengguna'],'audit'=>['clock-history','Aktivitas'],'settings'=>['gear','Pengaturan']] as $p=>$item)navitem($p,...$item);}
navitem('profile','person','Profil saya');navitem('help','question-circle','Panduan');?></nav><?php formStart('logout');?><button class="ghost">Keluar</button></form></aside><div class="workspace"><header class="bar"><button id="menu" class="ghost">☰ Menu</button><b><?=h($store['name'])?></b><span><?=h($me['name'])?> · <?=h(ucfirst($role))?></span></header>
<?php else:?><header class="public"><?php brand();?><nav><?php navitem('home','house','Beranda');navitem('about','info-circle','Tentang');if($me){navitem('dashboard','grid','Dashboard');navitem('pos','upc-scan','Mulai transaksi');formStart('logout');echo '<button class="ghost">Keluar</button></form>';}else navitem('login','person','Masuk');?></nav></header><?php endif;?>
<main id="main" class="<?= $internal?'internal':'outer' ?>">
<?php if($error):?><p class="error" role="alert"><?=h($error)?></p><?php endif;if(isset($_SESSION['notice'])): ?><p class="notice" role="status"><?=h($_SESSION['notice'])?></p><?php unset($_SESSION['notice']);endif;
if($internal)echo '<p class="eyebrow">KASIRWISE POS &nbsp; / &nbsp; '.h(strtoupper($role)).'</p>';
switch($page){
case 'home':homePage();break;
case 'pos':posPage();break;
case 'login':case 'profile':accountPage($page);break;
case 'help':case 'about':infoPage($page);break;
case 'dashboard':dashboardPage();break;
case 'history':listOrders();break;
case 'transaction':case 'receipt':orderPage($order,$page);break;
case 'report':reportPage(false);break;
default:managePage($page);
}?>
</main><footer>KasirWise POS 1.1 · Simulasi akademik IMK · Batam · Slamet Hidayat, ITEBA</footer><?php if($internal)echo '</div></div>';?><div id="feedback" role="status" aria-live="polite"></div></body></html>

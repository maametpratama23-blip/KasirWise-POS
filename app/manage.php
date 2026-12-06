<?php
function metrics($data){echo '<div class="metrics">';foreach($data as $label=>$v)echo '<div><small>'.h($label).'</small><strong>'.h($v).'</strong></div>';echo '</div>';}
function tableView($headers,$data,$render){echo '<div class="tablebox"><table><thead><tr>';foreach($headers as $h)echo '<th>'.h($h).'</th>';echo '</tr></thead><tbody>';foreach($data as $r){echo '<tr>';$render($r);echo '</tr>';}if(!$data)echo '<tr><td colspan="'.count($headers).'">Belum ada data yang sesuai.</td></tr>';echo '</tbody></table></div>';}
function cells(...$values){foreach($values as $v)echo '<td>'.h($v).'</td>';}
function smallAction($a,$id,$text,$confirm=false){formStart($a,$confirm?'class="inline confirm"':'class="inline"');echo hidden('id',$id).'<button class="ghost">'.h($text).'</button></form>';}
function dashboardPage(){
    global $role,$me;$own=$role==='owner';$days=($_GET['days']??'7')==='30'?30:7;
    echo '<h1>'.($own?'Ringkasan toko':'Meja kasir').'</h1><p>'.h($me['name']).' · '.date('d/m/Y').' · Data simulasi akademik</p>';
    $where="status='Selesai' AND DATE(paid_at)=CURDATE()".($own?'':' AND cashier='.(int)$me['id']);$sum=one("SELECT COUNT(*) n,COALESCE(SUM(total),0) sales FROM orders WHERE $where");
    $stats=['Transaksi hari ini'=>$sum['n']];
    if($own){$month="o.status='Selesai' AND o.paid_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')";$m=one("SELECT COALESCE(SUM(i.qty*i.price),0) total,COALESCE(SUM(i.qty*(i.price-i.cost)),0) profit FROM items i JOIN orders o ON o.id=i.order_id WHERE $month");
        $stats=['Pendapatan hari ini'=>rp($sum['sales']),'Pendapatan bulan ini'=>rp($m['total']),'Keuntungan kotor bulan ini'=>rp($m['profit'])]+$stats+['Produk aktif'=>val('SELECT COUNT(*) FROM products WHERE active=1'),'Kategori'=>val('SELECT COUNT(*) FROM categories'),'Kasir aktif'=>val("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1"),'Stok menipis'=>val('SELECT COUNT(*) FROM products WHERE active=1 AND stock BETWEEN 1 AND minimum'),'Stok habis'=>val('SELECT COUNT(*) FROM products WHERE active=1 AND stock=0')];}
    metrics($stats);echo '<div class="chips">';linkTo('Mulai transaksi','pos');linkTo('Riwayat transaksi','history',[],'ghost');echo '</div>';
    if($own){$start=date('Y-m-d',strtotime('-'.($days-1).' days'));$daily=array_fill_keys(array_map(fn($i)=>date('Y-m-d',strtotime("$start +$i days")),range(0,$days-1)),0);
        foreach(rows("SELECT DATE(paid_at) d,SUM(total) amount FROM orders WHERE status='Selesai' AND paid_at>=? GROUP BY DATE(paid_at)",[$start]) as $r)$daily[$r['d']]=(int)$r['amount'];
        $cat=rows("SELECT i.category label,SUM(i.qty*i.price) amount FROM items i JOIN orders o ON o.id=i.order_id WHERE o.status='Selesai' AND o.paid_at>=? GROUP BY i.category ORDER BY amount DESC",[$start]);
        echo '<section class="panel"><div class="sectionTitle"><h2>Penjualan toko</h2><div>';linkTo('7 hari','dashboard',['days'=>7],'chip');linkTo('30 hari','dashboard',['days'=>30],'chip');echo '</div></div><p>Periode '.$days.' hari · rupiah</p><div class="chart"><canvas id="dailyChart" aria-label="Grafik pendapatan harian"></canvas></div><h3>Penjualan per kategori</h3><div class="chart"><canvas id="catChart" aria-label="Grafik pendapatan per kategori"></canvas></div></section>';
        jsonData('charts',['daily'=>$daily,'categories'=>$cat]);echo '<h2>Produk terlaris</h2>';ranking($start,date('Y-m-d'),'','',true);
        echo '<h2>Aktivitas kasir</h2>';activity(5);
    }else echo '<p class="panel">Pilih Mulai transaksi. Pindai barcode barang, periksa total, lalu terima pembayaran.</p>';
    echo '<h2>Transaksi terbaru</h2>';orderTable(rows("SELECT * FROM orders WHERE paid_at IS NOT NULL".($own?'':' AND cashier='.(int)$me['id']).' ORDER BY paid_at DESC,id DESC LIMIT 6'));
}
function activity($limit){tableView(['Waktu','Petugas','Aktivitas'],rows('SELECT a.*,u.name FROM audit a JOIN users u ON u.id=a.actor ORDER BY a.id DESC LIMIT '.(int)$limit),fn($r)=>cells($r['created_at'],$r['name'],$r['event']));}
function orderTable($list){tableView(['Nomor','Waktu','Status','Total','Detail'],$list,function($o){cells(codeNo($o['id']),$o['paid_at']??$o['created_at']);echo '<td>';badge($o['status']);echo '</td>';cells(rp($o['total']));echo '<td>';linkTo('Buka','transaction',['id'=>$o['id']],'textlink');echo '</td>';});}
function listOrders(){
    global $role,$me;
    $where='paid_at IS NOT NULL';$args=[];
    if($role==='admin'){$where.=' AND cashier=?';$args[]=$me['id'];}
    echo '<h1>Riwayat transaksi</h1>';
    orderTable(rows('SELECT * FROM orders WHERE '.$where.' ORDER BY id DESC',$args));
}
function orderPage($o,$page){
    global $store,$role;$id=$o['id'];$items=rows('SELECT name,qty,price FROM items WHERE order_id=? ORDER BY product_id',[$id]);$receipt=$page==='receipt';if($receipt && !$o['paid_at'])stopPage(404);
    $s=$o['status'];echo '<article class="panel ticket '.($receipt?'thermal':'').'"><p class="eyebrow"><i class="bi bi-basket2-fill"></i> '.h($store['name']).'</p><h1>'.($receipt?'Struk transaksi':'Detail transaksi').'</h1><p>'.h($store['address']).'</p>';badge($s);echo '<h2>'.codeNo($id).'</h2><p>'.h($o['paid_at']??$o['created_at']).' WIB · '.h($o['method']).'</p><p>Kasir: '.h($o['cashier']?val('SELECT name FROM users WHERE id=?',[$o['cashier']]):'Belum ditugaskan').'<br>Pelanggan: '.h($o['customer']?val('SELECT name FROM users WHERE id=?',[$o['customer']]):'Pelanggan Umum').'</p>';
    if($o['note'])echo '<p>Catatan: '.h($o['note']).'</p>';
    tableView(['Produk','Harga','Jml','Subtotal'],$items,fn($i)=>cells($i['name'],rp($i['price']),$i['qty'],rp($i['qty']*$i['price'])));
    echo '<p>Diskon · Rp0</p><div class="sum"><b>Total</b><strong>'.rp($o['total']).'</strong></div>';
    if($o['paid_at'])echo '<p>Diterima · '.rp($o['received']).'<br>Kembalian · '.rp($o['received']-$o['total']).'</p><p>'.h($store['thanks']).'</p>';
    echo '<small>Simulasi akademik · KasirWise POS</small></article><div class="actions noprint">';
    if($o['paid_at']){if($receipt)echo '<button onclick="window.print()">Cetak struk / Simpan PDF</button>';else linkTo('Lihat struk','receipt',['id'=>$id]);}
    if($s==='Selesai' && $role==='owner'){formStart('refund','class="panel confirm"');echo hidden('id',$id);input('Alasan pengembalian penuh','reason');echo '<button class="ghost">Kembalikan transaksi dan stok</button></form>';}
    linkTo('Transaksi baru','pos',[],'ghost');linkTo('Dashboard','dashboard',[],'ghost');echo '</div>';
}
function filtersReport(){
    $period=$_GET['period']??'month';$today=date('Y-m-d');$start=match($period){'today'=>$today,'yesterday'=>date('Y-m-d',strtotime('-1 day')),'week'=>date('Y-m-d',strtotime('-6 days')),'custom'=>$_GET['start']??$today,default=>date('Y-m-01')};$end=$period==='yesterday'?$start:($period==='custom'?($_GET['end']??$today):$today);
    foreach([$start,$end] as $v)if(!is_string($v)||!preg_match('/^\d{4}-\d\d-\d\d$/D',$v)||date('Y-m-d',strtotime($v)?:0)!==$v)stopPage(404);
    return [$start,$end,$_GET['method']??'',(int)($_GET['cashier']??0)];
}
function reportWhere($start,$end,$method,$cashier){
    $w="o.status='Selesai' AND o.paid_at>=? AND o.paid_at<DATE_ADD(?,INTERVAL 1 DAY)";$args=[$start,$end];if($method){$w.=' AND o.method=?';$args[]=$method;}if($cashier){$w.=' AND o.cashier=?';$args[]=$cashier;}return [$w,$args];
}
function ranking($start,$end,$method,$cashier,$only=false){
    [$w,$args]=reportWhere($start,$end,$method,$cashier);
    foreach(($only?['i.name'=>'Produk']:['i.name'=>'Produk','i.category'=>'Kategori','u.name'=>'Kasir']) as $col=>$label){
        $list=rows("SELECT $col label,SUM(i.qty) qty,SUM(i.qty*i.price) amount FROM items i JOIN orders o ON o.id=i.order_id JOIN users u ON u.id=o.cashier WHERE $w GROUP BY $col ORDER BY ".($label==='Kasir'?'amount':'qty').' DESC LIMIT 10',$args);
        tableView([$label,'Unit terjual','Penjualan'],$list,fn($r)=>cells($r['label'],$r['qty'],rp($r['amount'])));
    }
}
function reportPage($csv){
    [$start,$end,$method,$cashier]=filtersReport();[$w,$args]=reportWhere($start,$end,$method,$cashier);
    $data=rows("SELECT o.id,o.paid_at,o.method,u.name,o.total,SUM(i.qty*i.cost) cost FROM orders o JOIN users u ON u.id=o.cashier JOIN items i ON i.order_id=o.id WHERE $w GROUP BY o.id,o.paid_at,o.method,u.name,o.total ORDER BY o.paid_at DESC,o.id DESC",$args);
    if($csv){header('Content-Type: text/csv; charset=utf-8');header('Content-Disposition: attachment; filename=penjualan.csv');$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Nomor','Waktu','Metode','Kasir','Penjualan','HPP','Keuntungan kotor'],';','"','');foreach($data as $r){$name=preg_match('/^[=+@\-\t\r]/',$r['name'])?"'".$r['name']:$r['name'];fputcsv($f,[codeNo($r['id']),$r['paid_at'],$r['method'],$name,$r['total'],$r['cost'],$r['total']-$r['cost']],';','"','');}return;}
    echo '<h1>Laporan penjualan</h1><form class="filters panel" method="get">'.hidden('p','report').'<label>Periode<select name="period">';foreach(['today'=>'Hari ini','yesterday'=>'Kemarin','week'=>'7 hari terakhir','month'=>'Bulan ini','custom'=>'Rentang pilihan'] as $k=>$v)opt($k,$v,$_GET['period']??'month');echo '</select></label>';input('Dari','start',$start,'date');input('Sampai','end',$end,'date');echo '<label>Metode<select name="method">';foreach([''=>'Semua','Tunai'=>'Tunai','QRIS'=>'QRIS simulasi'] as $k=>$v)opt($k,$v,$method);echo '</select></label><label>Kasir<select name="cashier">';opt(0,'Semua');foreach(rows("SELECT id,name FROM users WHERE role IN ('admin','owner')") as $u)opt($u['id'],$u['name'],$cashier);echo '</select></label><button>Terapkan</button></form><p>'.h($start).' hingga '.h($end).' · Transaksi selesai · '.h($method?:'Semua metode').'</p>';
    if($start>$end)echo '<p class="error">Tanggal akhir harus sesudah atau sama dengan tanggal awal.</p>';
    $sum=array_sum(array_column($data,'total'));$cost=array_sum(array_column($data,'cost'));metrics(['Penjualan'=>rp($sum),'Transaksi'=>count($data),'Harga pokok'=>rp($cost),'Keuntungan kotor'=>rp($sum-$cost),'Rata-rata'=>rp($sum/max(1,count($data)))]);
    echo '<div class="chips noprint"><button onclick="print()">Cetak / Simpan PDF</button>';linkTo('Ekspor CSV','csv',array_diff_key($_GET,['p'=>1]),'ghost');echo '</div><h2>Kontribusi penjualan</h2>';ranking($start,$end,$method,$cashier);echo '<h2>Rincian transaksi</h2>';tableView(['Transaksi','Tanggal','Kasir','Total'],$data,function($r){echo '<td>';linkTo(codeNo($r['id']),'receipt',['id'=>$r['id']],'textlink');echo '</td>';cells($r['paid_at'],$r['name'],rp($r['total']));});
}
function managePage($page){
    global $titles,$store;echo '<h1>'.h($titles[$page]).'</h1>';
    $cats=rows('SELECT * FROM categories ORDER BY name');
    if($page==='edit'){
        $id=(int)($_GET['id']??0);$p=$id?one('SELECT * FROM products WHERE id=?',[$id]):[];if($id&&!$p)stopPage(404);
        formStart('product','class="panel formgrid" enctype="multipart/form-data"');echo hidden('id',$id);foreach(['name'=>'Nama produk','sku'=>'SKU unik','barcode'=>'Barcode numerik','description'=>'Deskripsi','unit'=>'Satuan'] as $k=>$l)input($l,$k,$p[$k]??'');echo '<label>Kategori<select name="category_id">';foreach($cats as $c)opt($c['id'],$c['name'],$p['category_id']??0);echo '</select></label>';
        foreach(['cost'=>'Harga beli (Rp)','price'=>'Harga jual (Rp)','minimum'=>'Batas minimum'] as $k=>$l)input($l,$k,$p[$k]??'','number','required min="'.($k==='minimum'?0:1).'"');
        if(!$id)input('Stok awal','initial',0,'number','required min="0"');input('Gambar (opsional, maks. 2 MB)','image','','file','accept="image/png,image/jpeg,image/webp"');echo '<button>Simpan produk</button></form>';return;
    }
    if($page==='products'||$page==='stock'){
        if($page==='products')linkTo('Tambah produk','edit');else linkTo('Lihat riwayat stok','movements');
        echo '<form class="filters panel">'.hidden('p',$page);input('Cari nama, SKU, barcode','q',$_GET['q']??'','search','');echo '<label>Kategori<select name="cat">';opt('','Semua');foreach($cats as $c)opt($c['id'],$c['name'],$_GET['cat']??'');echo '</select></label><label>Stok<select name="level">';foreach([''=>'Semua','low'=>'Menipis','empty'=>'Habis'] as $k=>$v)opt($k,$v,$_GET['level']??'');echo '</select></label><label>Urutkan<select name="sort">';foreach(['name'=>'Nama A–Z','price'=>'Harga terendah','desc'=>'Harga tertinggi'] as $k=>$v)opt($k,$v,$_GET['sort']??'');echo '</select></label><button>Terapkan</button></form>';
        $q='%'.($_GET['q']??'').'%';$args=[$q,$q,$q];$w='(p.name LIKE ? OR p.sku LIKE ? OR p.barcode LIKE ?)';if(!empty($_GET['cat'])){$w.=' AND p.category_id=?';$args[]=(int)$_GET['cat'];}$w.=match($_GET['level']??''){'low'=>' AND stock BETWEEN 1 AND minimum','empty'=>' AND stock=0',default=>''};$sort=match($_GET['sort']??''){'price'=>'price','desc'=>'price DESC',default=>'p.name'};
        $data=rows("SELECT p.*,c.name category FROM products p JOIN categories c ON c.id=p.category_id WHERE $w ORDER BY $sort,p.id",$args);
        tableView(['Produk / SKU','Kategori','Barcode','Saldo / min.',$page==='stock'?'Perubahan stok':'Harga jual','Tindakan'],$data,function($p)use($page){
            echo '<td><b>'.h($p['name']).'</b><br><small>'.h($p['sku']).' · '.($p['active']?'Aktif':'Nonaktif').'</small></td>';cells($p['category'],$p['barcode'],$p['stock'].' / '.$p['minimum'].' · '.(!$p['stock']?'Habis':($p['stock']<=$p['minimum']?'Menipis':'Tersedia')));
            if($page==='stock'){echo '<td colspan="2"><details><summary>Ubah stok</summary>';formStart('stock','class="confirm"');echo hidden('id',$p['id']).'<label>Jenis<select name="kind"><option value="add">Tambah stok masuk</option><option value="adjust">Koreksi ke saldo akhir</option></select></label>';input('Jumlah','quantity','','number','required min="0"');input('Alasan','reason');echo '<button>Simpan stok</button></form></details></td>';}
            else{cells(rp($p['price']));echo '<td>';linkTo('Detail / Edit','edit',['id'=>$p['id']],'textlink');smallAction('product_toggle',$p['id'],$p['active']?'Nonaktifkan':'Aktifkan',true);echo '</td>';}
        });return;
    }
    if($page==='categories'){
        formStart('category','class="panel filters"');input('Nama kategori baru','name');echo '<button>Tambah kategori</button></form>';
        foreach(rows('SELECT c.*,COUNT(p.id) n FROM categories c LEFT JOIN products p ON c.id=p.category_id GROUP BY c.id,c.name,c.active ORDER BY c.name') as $c){echo '<details class="panel"><summary><i class="bi bi-tag"></i> '.h($c['name']).' · '.$c['n'].' produk · '.($c['active']?'Aktif':'Nonaktif').'</summary>';formStart('category');echo hidden('id',$c['id']);input('Nama kategori','name',$c['name']);echo '<button>Simpan nama</button></form>';smallAction('category_toggle',$c['id'],$c['active']?'Nonaktifkan':'Aktifkan',true);smallAction('category_delete',$c['id'],'Hapus kategori kosong',true);echo '</details>';}return;
    }
    if($page==='movements'){tableView(['Waktu','Produk','Perubahan','Saldo','Alasan','Petugas'],rows('SELECT m.*,p.name,u.name actor_name FROM movements m JOIN products p ON p.id=m.product_id JOIN users u ON u.id=m.actor ORDER BY m.id DESC'),fn($r)=>cells($r['created_at'],$r['name'],$r['delta'],$r['balance'],$r['reason'],$r['actor_name']));return;}
    if($page==='users'){
        formStart('account','class="panel filters"');input('Nama kasir','name');input('Username','username');input('Password awal','password','','password','required minlength="8"');echo '<button>Tambah kasir</button></form>';
        tableView(['Nama','Username','Peran','Status','Aksi'],rows("SELECT id,name,username,role,active FROM users WHERE role IN ('owner','admin') ORDER BY id"),function($u){cells($u['name'],$u['username'],$u['role'],$u['active']?'Aktif':'Nonaktif');echo '<td>';if($u['role']!=='owner')smallAction('user_toggle',$u['id'],$u['active']?'Nonaktifkan':'Aktifkan',true);echo '</td>';});return;
    }
    if($page==='audit'){activity(500);return;}
    if($page==='settings'){formStart('settings','class="panel narrow"');foreach(['name'=>'Nama toko','address'=>'Alamat demonstrasi','thanks'=>'Pesan penutup struk'] as $k=>$label)input($label,$k,$store[$k]);echo '<button>Simpan pengaturan</button></form>';}
}

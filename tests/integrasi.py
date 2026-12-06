"""Uji pengembang pada salinan database demo yang baru diimpor. Mengubah data uji.
Versi 1.1, gunakan database pengujian karena skrip melakukan penjualan dan retur.
Memerlukan Python, Playwright, Chromium, dan CLI MariaDB. Tidak diperlukan untuk instalasi."""
import os,re,json,subprocess,sys
from pathlib import Path
from xml.etree import ElementTree
from playwright.sync_api import sync_playwright

root=Path(__file__).resolve().parents[1]
base=os.environ.get('KW_TEST_URL','http://127.0.0.1:18080/kasirwise_pos/')
results={}
def status(n,test):
    assert test,'Gagal T%02d'%n
    results[n]='PASS';print('PASS T%02d'%n,flush=True)
def db(s):
    cmd=['mariadb','-N','-B','--protocol=TCP','-h127.0.0.1','-P'+os.environ.get('KW_TEST_PORT','13306'),'-uroot','kasirwise_pos_db','-e',s]
    return subprocess.check_output(cmd,text=True,stderr=subprocess.DEVNULL).strip()
def at(p,page):return p.goto(base+'?p='+page)
def login(browser,user,pw):
    ctx=browser.new_context(viewport={'width':1280,'height':900})
    p=ctx.new_page();p.set_default_timeout(5000)
    at(p,'login');p.locator('[name=username]').fill(user);p.locator('[name=password]').fill(pw)
    p.locator('form button').first.click();return p
def post(p,a,fields):
    csrf=p.locator('[name=csrf]').first.input_value()
    return p.request.post(p.url,form=dict(csrf=csrf,action=a,**fields),max_redirects=0)
def clean(p):
    assert not re.search(r'Fatal error|Warning:|Deprecated:',p.locator('body').inner_text())
def run():
 with sync_playwright() as api:
    browser=api.chromium.launch(executable_path=os.environ.get('KW_CHROMIUM','/usr/bin/chromium'),args=['--no-sandbox','--disable-dev-shm-usage'])
    owner=login(browser,'owner','Owner123!');status(1,'Ringkasan toko' in owner.locator('h1').inner_text());clean(owner)
    admin=login(browser,'admin','Admin123!');status(2,admin.locator('h1').inner_text()=='Meja kasir')
    legacy=login(browser,'user','User123!');assert legacy.locator('body').get_attribute('data-role')=='guest'
    other=login(browser,'kasir2','Kasir123!');assert other.locator('body').get_attribute('data-role')=='admin'
    status(3,True)
    for actor in [owner,admin,legacy]:
        for page in ['register','orders','order&id=1','cart','catalog','detail&id=1','checkout']:
            assert at(actor,page).status==404
        at(actor,'login')
        for action in ['register','checkout','claim','ready','settle','cancel']:
            assert post(actor,action,{}).status==404
    status(4,True)
    status(5,at(legacy,'dashboard').status==403)
    status(6,at(admin,'products').status==403);status(7,at(admin,'report').status==403)
    at(admin,'pos');assert admin.locator('#barcode').evaluate("e=>e===document.activeElement")
    status(8,admin.locator('#category option').count()==13)
    status(9,db('select count(distinct name) from products')=='150')
    products=json.loads(admin.locator('#catalogData').text_content())
    for prod in products:
        body=admin.request.get(base+prod['image']);assert body.ok and ElementTree.fromstring(body.body()).tag.endswith('svg')
    status(10,len(set(x['image'] for x in products))==150)
    search=admin.locator('#search');search.fill('Pandan Wangi');status(11,admin.locator('#catalogGrid .product').count()==1)
    search.fill('');admin.locator('#category').select_option('Alat Tulis');status(12,admin.locator('#catalogGrid .product').count()==5)
    price=int(products[0]['price']);stock=int(products[0]['stock']);bc=admin.locator('#barcode');bc.fill(products[0]['barcode']);bc.press('Enter');status(13,'Air Mineral' in admin.locator('#cartItems').inner_text())
    admin.locator('#category').select_option('');bc.fill(products[0]['barcode']);bc.press('Enter');assert bc.input_value()=='' and bc.evaluate('e=>e===document.activeElement');status(14,'× 2' in admin.locator('#cartItems').inner_text())
    admin.locator('#cartItems button').first.click();status(15,'× 1' in admin.locator('#cartItems').inner_text());admin.locator('#cartItems').get_by_text('Hapus').click();status(16,'masih kosong' in admin.locator('#cartItems').inner_text())
    admin.locator('.add').first.click();admin.locator('.add').first.click();status(17,admin.locator('#sum').inner_text()=='Rp7.000')
    admin.locator('#checkoutOpen').click();f=admin.locator('#payform');token=f.locator('[name=token]').input_value()
    data=dict(token=token,cart='{"1":2}',method='Tunai',expected=str(price*2),received='5000')
    status(20,'Uang kurang' in post(admin,'sale',data).text())
    data['received']='10000';admin.locator('#received').fill('10000');status(19,'Rp3.000' in admin.locator('#change').inner_text())
    f.locator('button[type=submit]').click();status(18,'p=receipt' in admin.url and 'Pembayaran berhasil' in admin.locator('body').inner_text());status(25,'Rp3.000' in admin.locator('.ticket').inner_text())
    status(22,int(db('select stock from products where id=1'))==stock-2)
    duplicate=post(admin,'sale',data);status(24,duplicate.status==303 and db("select count(*) from orders where token='"+token+"'")=='1' and int(db('select stock from products where id=1'))==stock-2)
    at(admin,'pos');token=admin.locator('[name=token]').input_value()
    status(23,'tersisa' in post(admin,'sale',dict(data,token=token,cart='{"1":9999}')).text())
    admin.locator('.add').first.click();admin.locator('#checkoutOpen').click();admin.locator('#method').select_option('QRIS');admin.locator('[name=confirm_qr]').check();admin.locator('#payform button[type=submit]').click();status(21,'QRIS' in admin.locator('.ticket').inner_text())
    oid=re.search(r'id=(\d+)',admin.url)[1]
    status(26,db('select customer is null and channel="POS" from orders where id='+oid)=='1')
    status(27,at(other,'receipt&id='+oid).status==403)
    status(28,at(owner,'transaction&id=3').ok and 'Pelanggan:' in owner.locator('.ticket').inner_text())
    status(29,at(owner,'transaction&id=81').status==403)
    at(admin,'receipt&id='+oid);admin.emulate_media(media='print');status(30,not admin.locator('#sidebar').is_visible() and admin.pdf(width='80mm',height='250mm').startswith(b'%PDF'));admin.emulate_media(media='screen')
    at(owner,'edit');fields=dict(category_id='1',name='Uji Barang',sku='DEMO-TES',barcode='1234500099',description='Data pengujian lokal',unit='buah',price='8000',cost='6000',minimum='4',initial='7')
    status(31,post(owner,'product',fields).status==303 and db("select stock from products where sku='DEMO-TES'")=='7')
    pid=db("select id from products where sku='DEMO-TES'");status(32,post(owner,'product',dict(fields,id=pid,price='8500')).status==303 and db('select price from products where id='+pid)=='8500')
    status(33,post(owner,'stock',dict(id=pid,kind='add',quantity='5',reason='Uji stok')).status==303 and db('select stock from products where id='+pid)=='12')
    at(owner,'dashboard&days=30');assert owner.evaluate("Chart.getChart(document.querySelector('#dailyChart')).data.labels.length")==30
    at(owner,'report&period=today');nums=db("select sum(i.qty*i.price),sum(i.qty*(i.price-i.cost)) from items i join orders o on i.order_id=o.id where o.status='Selesai' and date(o.paid_at)=date(convert_tz(utc_timestamp(),'+00:00','+07:00'))").split()
    status(34,all('Rp'+format(int(n),',').replace(',','.') in owner.locator('.metrics').inner_text() for n in nums))
    at(owner,'report&period=today&method=QRIS&cashier=2');csv=owner.request.get(base+'?p=csv&period=today&method=QRIS&cashier=2');lines=csv.text().splitlines()
    status(35,len(lines)>1 and all(';QRIS;Ayu;' in x for x in lines[1:]) and len(lines)-1==owner.locator('.tablebox').last.locator('tbody tr').count());status(36,'text/csv' in csv.headers['content-type'] and 'Keuntungan kotor' in lines[0])
    # Pengembalian stok tepat sekali, penolakan per kasir dan CSRF.
    assert at(other,'receipt&id='+oid).status==403
    at(owner,'transaction&id='+oid);before=int(db('select stock from products where id=1'));assert post(owner,'refund',dict(id=oid,reason='Uji retur')).status==303
    assert 'tidak dapat dikembalikan' in post(owner,'refund',dict(id=oid,reason='Uji ulang')).text();assert int(db('select stock from products where id=1'))==before+1
    assert 'Sesi formulir berubah' in owner.request.post(owner.url,form={'action':'stock','csrf':'wrong'}).text()
    for pg in ['home','help','about','dashboard&days=30','products','edit','categories','stock','movements','users','report','settings','audit','history','profile']:
        assert at(owner,pg).ok;clean(owner)
    admin.set_viewport_size({'width':390,'height':844});at(admin,'pos');admin.locator('.add').first.click();admin.locator('.floatCart').click();status(37,admin.locator('#sum').inner_text()=='Rp3.500' and admin.evaluate('document.documentElement.scrollWidth <= innerWidth'))
    at(admin,'profile');admin.locator('#menu').click();admin.get_by_role('button',name='Keluar').click();status(38,at(admin,'pos').status==403)
    assert db('select count(*) from products p where p.stock<>(select coalesce(sum(m.delta),0) from movements m where m.product_id=p.id)')=='0'
    assert db('select count(*) from orders o where o.total<>(select sum(qty*price) from items where order_id=o.id)')=='0'
    assert db('select count(*) from (select balance,sum(delta) over(partition by product_id order by id) calc from movements) m where balance<>calc or balance<0')=='0'
    status(39,True);status(40,db("select count(*) from orders where token like 'demo-%' and paid_at is not null")=='80' and db('select count(*) from items where order_id<=80')=='240')
    browser.close()
if __name__=='__main__':run()

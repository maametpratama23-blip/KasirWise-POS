'use strict';
const $ = s => document.querySelector(s);
const all = s => Array.from(document.querySelectorAll(s));
const load = (id, fallback) => $(id) ? JSON.parse($(id).textContent) : fallback;
const money = n => 'Rp' + Number(n).toLocaleString('id-ID');
const {uid,role,page} = document.body.dataset;
const key = 'kw-cart-' + location.pathname.replace(/index\.php$/, '') + uid;
const catalog = load('#catalogData', []);
const lookup = new Map(catalog.map(p => [String(p.id),p]));
let cart = {};
try {cart = JSON.parse(sessionStorage.getItem(key) || '{}') || {};} catch {}
const clearToken = new URLSearchParams(location.search).get('clear');
if (clearToken && sessionStorage.getItem(key+'-payment') === clearToken) {
    cart = {}; sessionStorage.removeItem(key); sessionStorage.removeItem(key+'-payment');
}
let current = 0;
let total = Number($('#settle')?.dataset.total || 0);
function el(tag, txt, cls) {
    const node=document.createElement(tag);
    if(txt!==undefined) node.textContent=txt;
    if(cls) node.className=cls;
    return node;
}
function action(label, fn, cls='ghost') {
    const b=el('button',label,cls); b.type='button'; b.addEventListener('click',fn);return b;
}
let timer;
function feedback(text) {
    const status=$('#feedback');status.textContent=text;status.classList.add('show');
    clearTimeout(timer);timer=setTimeout(()=>status.classList.remove('show'),2600);
}
function count(){all('[data-count]').forEach(n=>n.textContent=Object.values(cart).reduce((a,b)=>a+Number(b),0));}
function quantity(id,n){
    const p=lookup.get(String(id));
    if(n>0 && (!p || n>Number(p.stock) || n>9999)){feedback('Jumlah melebihi stok yang tersedia.');return;}
    if(n<=0)delete cart[id];else cart[id]=n;
    sessionStorage.setItem(key,JSON.stringify(cart));count();drawBasket();
}
function add(id){if(role==='guest'){location.href='?p=login';return;}
    const before=cart[id]||0;quantity(id,before+1);
    if(cart[id]>before){
        feedback(lookup.get(String(id)).name+' ditambahkan. Jumlah '+cart[id]+'.');
        const barcode=$('#barcode');
        if(barcode){barcode.value='';barcode.focus({preventScroll:true});}
    }
}
function drawGrid(){
    if(!$('#catalogGrid'))return;
    const term=$('#search').value.toLocaleLowerCase().trim(),cat=$('#category').value;
    const match=catalog.filter(p=>(!cat||p.category===cat)&&(p.name.toLowerCase().includes(term)||p.barcode.includes(term)));
    const pages=Math.max(1,Math.ceil(match.length/12));current=Math.min(current,pages-1);
    $('#found').textContent=match.length+' produk';$('#pageNum').textContent=(current+1)+' / '+pages;
    $('#prev').disabled=current===0;$('#next').disabled=current+1>=pages;
    const grid=$('#catalogGrid');grid.replaceChildren();
    match.slice(current*12,current*12+12).forEach(p=>{
        const card=el('article',undefined,'product'),img=el('img'),body=el('div'),title=el('span',p.name);
        img.loading='lazy';img.src=p.image;img.alt='Ilustrasi '+p.name;
        const h=el('h3');h.append(title);body.append(el('small',p.category),h,el('strong',money(p.price)),el('small',Number(p.stock)?'Stok '+p.stock:'Stok habis'));
        const b=action(Number(p.stock)?'+ Tambah':'Habis',()=>add(p.id),'add');b.disabled=!Number(p.stock);body.append(b);card.append(img,body);grid.append(card);
    });
    if(!match.length)grid.append(el('p','Produk tidak ditemukan. Coba nama atau kategori lain.'));
}
function drawBasket(){
    if(!$('#cartItems'))return;
    const area=$('#cartItems');area.replaceChildren();total=0;
    let valid=Object.keys(cart).length>0;
    for(const [id,q] of Object.entries(cart)){
        const p=lookup.get(id),row=el('div',undefined,'cartrow');if(!p||q>p.stock)valid=false;
        row.append(el('b',p?.name||'Produk nonaktif'),el('small',p?money(p.price)+' × '+q:'Hapus produk ini.'));
        if(p && q>p.stock)row.append(el('small','Stok tersedia '+p.stock+'. Kurangi jumlah.'));
        const controls=el('div',undefined,'chips');
        controls.append(action('−',()=>quantity(id,q-1)),el('span',q),action('+',()=>quantity(id,q+1)),action('Hapus',()=>quantity(id,0),'quiet'));
        row.append(controls,el('strong',money((p?.price||0)*q)));area.append(row);total+=(p?.price||0)*q;
    }
    if(!Object.keys(cart).length)area.append(el('p','Keranjang masih kosong. Pilih produk dari katalog.'));
    $('#sum').textContent=money(total);$('#checkoutOpen').disabled=!valid;$('#clearCart').disabled=!Object.keys(cart).length;
    if(!valid)$('#checkoutBox').hidden=true;
    if($('#payform')){$('#payform').elements.cart.value=JSON.stringify(cart);}
    updatePayment();
}
function updatePayment(){
    if(!$('#cashFields'))return;
    const method=$('#method')?.value || $('#settle')?.dataset.method;
    const cash=method==='Tunai';
    $('#cashFields').hidden=!cash;$('#qrFields').hidden=cash;
    $('#received').required=cash;$('#qrFields input').required=!cash;
    const diff=Number($('#received').value)-total;$('#change').textContent=diff<0?'Uang kurang '+money(-diff):'Kembalian '+money(diff);
    $('#received').setCustomValidity(cash && diff<0?'Uang diterima kurang.':'');
}
document.addEventListener('error',e=>{if(e.target instanceof HTMLImageElement&&!e.target.src.endsWith('fallback.svg'))e.target.src='assets/images/fallback.svg';},true);
all('[data-login]').forEach(b=>b.onclick=()=>{const f=$('input[name=username]').form;f.username.value=b.dataset.login;f.password.value=b.dataset.pass;f.querySelector('button').focus();});
all('[data-add]').forEach(b=>b.onclick=()=>add(b.dataset.add));
all('.confirm').forEach(f=>f.addEventListener('submit',e=>{if(!confirm('Lanjutkan perubahan ini?'))e.preventDefault();}));
$('#menu')?.addEventListener('click',()=>$('#sidebar').classList.toggle('open'));
for(const event of ['input','change'])$('#search')?.addEventListener(event,()=>{current=0;drawGrid();});
$('#category')?.addEventListener('change',()=>{current=0;drawGrid();});
$('#prev')?.addEventListener('click',()=>{current--;drawGrid();});
$('#next')?.addEventListener('click',()=>{current++;drawGrid();});
$('#barcode')?.addEventListener('keydown',e=>{
    if(e.key!=='Enter')return;e.preventDefault();
    const p=catalog.find(p=>p.barcode===e.target.value.trim());
    if(p)add(p.id);else feedback('Barcode tidak ditemukan.');e.target.select();
});
$('#clearCart')?.addEventListener('click',()=>{if(confirm('Kosongkan semua barang di keranjang?')){cart={};sessionStorage.removeItem(key);count();drawBasket();}});
$('#checkoutOpen')?.addEventListener('click',()=>{$('#checkoutBox').hidden=false;$('#method').focus();});
$('#method')?.addEventListener('change',updatePayment);
$('#received')?.addEventListener('input',updatePayment);
all('.amount').forEach(b=>b.onclick=()=>{$('#received').value=Number(b.dataset.amount)||total;updatePayment();});
$('#qrFields input')?.addEventListener('change',updatePayment);
for(const f of [$('#payform'),$('#settle')].filter(Boolean))f.addEventListener('submit',()=>{
    if(f.elements.token){sessionStorage.setItem(key+'-payment',f.elements.token.value);f.elements.expected.value=total;}
    const btn=f.querySelector('button[type=submit]') || f.lastElementChild;btn.disabled=true;btn.textContent='Sedang menyimpan…';
});
count();drawGrid();drawBasket();updatePayment();
const charts=load('#charts',null);
if(charts && window.Chart){
    function plot(id,labels,values,type){new Chart($(id),{type,data:{labels,datasets:[{label:'Penjualan (Rp)',data:values,backgroundColor:'#a6d6ba',borderColor:'#047857',borderWidth:2,fill:true,tension:.24}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});}
    plot('#dailyChart',Object.keys(charts.daily),Object.values(charts.daily),'line');
    plot('#catChart',charts.categories.map(x=>x.label),charts.categories.map(x=>x.amount),'bar');
}


<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ArahPay | Sistem Penggajian</title>
<script src="https://cdn.sheetjs.com/xlsx-0.20.3/package/dist/xlsx.full.min.js"></script>
<style>
:root{--g:#258565;--gd:#17664b;--p:#e9f5ef;--bg:#f5f7f6;--line:#e4ebe7;--ink:#24352e;--muted:#819088}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--ink);font:14px "Segoe UI",Arial,sans-serif}
button,input,select{font:inherit}button{cursor:pointer}
.sidebar{position:fixed;inset:0 auto 0 0;width:225px;background:#fff;border-right:1px solid var(--line);padding:22px 14px;z-index:5;display:flex;flex-direction:column}
.brand{display:flex;align-items:center;gap:10px;padding:0 7px 22px;border-bottom:1px solid var(--line)}
.logo{background:var(--g);color:white;width:40px;height:40px;border-radius:12px;display:grid;place-items:center;font-size:22px;font-weight:bold}
.brand small{display:block;color:var(--muted);margin-top:4px}
.menu-label{margin:23px 10px 10px;color:#9aa79f;font-size:10px;letter-spacing:1px}
.nav{display:grid;gap:5px}
.nav button{border:0;background:transparent;text-align:left;padding:12px;border-radius:9px;color:#64746a}
.nav button.active,.nav button:hover{background:var(--p);color:var(--gd)}
.nav-icon{display:inline-block;width:27px}
.side-note{margin-top:auto;background:#f6faf7;padding:12px;border-radius:10px;line-height:1.6;font-size:12px}
main{margin-left:225px}
.topbar{height:70px;position:sticky;top:0;background:#fffffff2;border-bottom:1px solid var(--line);display:flex;align-items:center;justify-content:space-between;padding:0 25px;z-index:3}
.topbar h1{font-size:19px}
.content{padding:24px;max-width:1600px;margin:auto}
.page{display:none}.page.active{display:block}
.heading{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-bottom:20px}
.heading h2{margin:7px 0;font-size:24px}.heading p{margin:0;color:var(--muted);font-size:12px}
.eyebrow{font-size:11px;letter-spacing:1px;color:var(--muted)}
.panel,.stat{background:white;border:1px solid var(--line);border-radius:13px;box-shadow:0 4px 18px #263c3008}
.panel{margin-bottom:16px;overflow:hidden}
.panel-head{padding:16px 18px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap}
.panel-head h3{margin:0;font-size:14px}.panel-head p{margin:5px 0 0;color:var(--muted);font-size:11px}
.panel-body{padding:0 18px 18px}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px;margin-bottom:16px}
.stat{padding:16px;min-width:0}.stat span{color:var(--muted);font-size:12px}
.stat h3{font-size:22px;margin:13px 0 5px;overflow-wrap:anywhere}
.columns{display:grid;grid-template-columns:1fr 1fr;gap:15px}
.btn{border:1px solid var(--line);background:#fff;color:#53645b;padding:9px 12px;border-radius:8px}
.btn.primary{background:var(--g);color:white;border-color:var(--g)}
.btn.soft{background:var(--p);color:var(--gd)}
.btn.danger{color:#a33434;background:#fff7f7;border-color:#f0caca}
.toolbar{display:flex;align-items:center;gap:8px;flex-wrap:wrap}
.toolbar input,.toolbar select{padding:9px 10px;border:1px solid var(--line);border-radius:8px;background:#fff;max-width:100%}
.formgrid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:13px}
.field{display:flex;flex-direction:column;gap:6px;min-width:0}
.field label{font-size:12px;color:#6e7b74;font-weight:600}
.field input,.field select{width:100%;min-width:0;border:1px solid #dfe8e3;border-radius:8px;padding:10px;background:#fff;color:#33453c}
.actions{display:flex;gap:8px;margin-top:15px;flex-wrap:wrap}
.notice{padding:12px;background:#edf7f1;color:#4c7661;border-radius:9px;margin-bottom:15px;font-size:12px;line-height:1.6}
.hint,.small-note{font-size:11px;color:var(--muted);line-height:1.6;margin-top:10px}
.tablewrap{overflow:auto}
table{width:100%;border-collapse:collapse;white-space:nowrap}
th{text-align:left;background:#f7f9f8;color:#7a8780;font-size:11px;padding:12px;border-bottom:1px solid var(--line)}
td{font-size:12px;padding:12px;border-bottom:1px solid #edf1ee;color:#526158}
tbody tr:hover{background:#fbfdfb}
.empty{text-align:center;padding:25px!important;color:#9ba69f!important}
.pill{display:inline-block;border-radius:20px;padding:4px 8px;background:var(--p);color:#247b59;font-size:10px}
.gray{background:#f0f3f1;color:#748078}
.group-head td{background:#edf7f1;font-weight:bold;color:#176447}
.group-total{font-weight:bold;color:#176447}
.chart{display:grid;gap:14px;padding:12px 0}
.chart-row{display:grid;grid-template-columns:85px 1fr auto;gap:8px;align-items:center;font-size:11px}
.track{height:12px;background:#f0f4f1;border-radius:20px;overflow:hidden}
.fill{height:100%;background:var(--g);border-radius:20px}
.fill.orange{background:#eaa36b}
.donut-row{display:flex;gap:18px;align-items:center;padding:15px 0}
.donut{width:130px;height:130px;border-radius:50%;display:grid;place-items:center;flex-shrink:0;background:conic-gradient(var(--g) 0 70%,#eaa36b 70% 85%,#a9c9bd 85%)}
.donut-inner{background:white;width:80px;height:80px;border-radius:50%;display:grid;place-items:center;text-align:center;padding:5px}
.donut-inner strong{font-size:11px;overflow-wrap:anywhere}
.legend{display:grid;gap:12px;flex:1;font-size:11px}
.legend div{display:flex;justify-content:space-between;gap:8px}
.dot{display:inline-block;width:9px;height:9px;border-radius:3px;margin-right:5px}
footer{text-align:center;color:#9aa59e;font-size:11px;margin:25px 0}
@media(max-width:1100px){.stats{grid-template-columns:repeat(2,minmax(0,1fr))}.columns{grid-template-columns:1fr}}
@media(max-width:700px){.sidebar{width:65px;padding:12px 6px}.brand{padding:0 4px 18px}.brand>div:last-child,.menu-label,.nav-text,.side-note{display:none}.nav button{text-align:center;padding:13px 2px}.nav-icon{width:auto}main{margin-left:65px}.topbar{padding:0 12px}.content{padding:12px}.formgrid{grid-template-columns:1fr}.stats{gap:8px}.stat{padding:11px}.stat h3{font-size:17px}.donut-row{flex-wrap:wrap}}
</style>
</head>
<body>
<aside class="sidebar">
  <div class="brand"><div class="logo">A</div><div><b>PT Arah Energi</b><small>ArahPay</small></div></div>
  <div class="menu-label">MENU UTAMA</div>
  <nav class="nav">
    <button class="active" data-page="dashboard"><span class="nav-icon">▦</span><span class="nav-text">Dasbor</span></button>
    <button data-page="pekerja"><span class="nav-icon">♙</span><span class="nav-text">Data Pekerja</span></button>
    <button data-page="presensi"><span class="nav-icon">◷</span><span class="nav-text">Presensi & Lembur</span></button>
    <button data-page="kasbon"><span class="nav-icon">↗</span><span class="nav-text">Kasbon</span></button>
    <button data-page="potongan"><span class="nav-icon">−</span><span class="nav-text">Potongan Lainnya</span></button>
    <button data-page="penggajian"><span class="nav-icon">▤</span><span class="nav-text">Penggajian</span></button>
    <button data-page="laporan"><span class="nav-icon">▧</span><span class="nav-text">Laporan Gaji</span></button>
  </nav>
  <div class="side-note"><b>Informasi</b><br>Sistem penggajian pekerja PT Arah Energi Indonesia.</div>
</aside>
<main>
<header class="topbar"><h1 id="pageTitle">Dasbor</h1><span>Administrasi · ArahPay</span></header>
<div class="content">

<section class="page active" id="page-dashboard">
  <div class="heading"><div><div class="eyebrow">RINGKASAN</div><h2>Dasbor</h2><p>Ringkasan pekerja dan penggajian.</p></div><input type="month" id="dashMonth"></div>
  <div class="stats">
    <div class="stat"><span>Total Pekerja</span><h3 id="sWorkers">0</h3><span>Pekerja aktif</span></div>
    <div class="stat"><span>Gaji Kotor</span><h3 id="sGross">Rp0</h3><span>Sebelum potongan</span></div>
    <div class="stat"><span>Total Potongan</span><h3 id="sDeduct">Rp0</h3><span>Kasbon dan lainnya</span></div>
    <div class="stat"><span>Gaji Bersih</span><h3 id="sNet">Rp0</h3><span>Setelah potongan</span></div>
  </div>
  <div class="columns">
    <div class="panel"><div class="panel-head"><div><h3>Rincian Gaji</h3><p>Komposisi gaji periode terpilih</p></div></div><div class="panel-body"><div class="donut-row"><div class="donut" id="salaryDonut"><div class="donut-inner"><strong id="donutGross">Rp0</strong></div></div><div class="legend" id="salaryLegend"></div></div></div></div>
    <div class="panel"><div class="panel-head"><div><h3>Pendapatan dan Potongan</h3><p>Perbandingan penggajian</p></div></div><div class="panel-body"><div class="chart" id="earningsChart"></div><p class="small-note" id="deductInsight"></p></div></div>
  </div>
  <div class="panel"><div class="panel-head"><h3>Ringkasan Gaji Pekerja</h3><button class="btn soft" onclick="showPage('laporan')">Lihat Laporan</button></div><div class="tablewrap"><table><thead><tr><th>Nama</th><th>NIK</th><th>Jabatan</th><th>Periode</th><th>Gaji Kotor</th><th>Potongan</th><th>Gaji Bersih</th></tr></thead><tbody id="recentPay"></tbody></table></div></div>
</section>

<section class="page" id="page-pekerja">
  <div class="heading"><div><div class="eyebrow">DATA MASTER</div><h2>Data Pekerja</h2><p>Kelola data pekerja dan aturan lembur.</p></div></div>
  <div class="panel"><div class="panel-head"><h3>Form Data Pekerja</h3></div><div class="panel-body">
    <form id="workerForm"><input type="hidden" id="wid">
      <div class="formgrid">
        <div class="field"><label>Nama *</label><input id="wname" required></div>
        <div class="field"><label>NIK *</label><input id="wnik" required></div>
        <div class="field"><label>Alamat</label><input id="waddress"></div>
        <div class="field"><label>Jabatan *</label><select id="wrole" required><option value="">Pilih jabatan</option><option>Welder</option><option>Elektrik</option><option>Tukang</option><option>Helper</option><option>Administrasi</option><option>Supervisor</option><option>Mandor</option><option>Lainnya</option></select></div>
        <div class="field"><label>Gaji harian (Rp) *</label><input id="wwage" type="number" min="0" required></div>
        <div class="field"><label>Kelompok mandor</label><select id="wmandor"><option value="">Tidak ada / Mandor sendiri</option></select></div>
        <div class="field"><label>Aturan lembur khusus</label><select id="wotmode"><option value="">Ikuti mandor</option><option value="six_hour_daily">6 jam = 1 upah harian</option><option value="hourly">Semua lembur per jam</option></select></div>
        <div class="field"><label>Tarif lembur khusus/jam (Rp)</label><input id="wotrate" type="number" min="0"></div>
        <div class="field"><label>Status</label><select id="wstatus"><option>Aktif</option><option>Nonaktif</option></select></div>
      </div>
      <div class="actions"><button class="btn primary" id="wsubmit">Simpan Pekerja</button><button class="btn" type="button" onclick="resetWorker()">Bersihkan</button></div>
    </form>
    <p class="hint">Buat data mandor terlebih dahulu, lalu tautkan anggota melalui pilihan Kelompok mandor. Tarif atau aturan khusus anggota akan mengesampingkan aturan mandor.</p>
  </div></div>
  <div class="panel"><div class="panel-head"><div><h3>Aturan Lembur Mandor</h3><p>Aturan bawaan untuk anggota kelompok.</p></div></div><div class="tablewrap"><table><thead><tr><th>Mandor</th><th>Aturan lembur</th><th>Tarif lembur/jam</th><th>Aksi</th></tr></thead><tbody id="groupRules"></tbody></table></div></div>
  <div class="panel"><div class="panel-head"><div><h3>Daftar Pekerja</h3><p id="wcaption"></p></div><div class="toolbar"><input id="wsearch" placeholder="Cari nama atau NIK"><label class="btn" for="excelFile">Impor Excel</label><input id="excelFile" type="file" accept=".xlsx,.xls,.csv" hidden><button class="btn" onclick="downloadTemplate()">Template Excel</button><button class="btn danger" onclick="deleteAllWorkers()">Hapus Semua Data</button></div></div><div class="tablewrap"><table><thead><tr><th>No</th><th>Nama</th><th>NIK</th><th>Alamat</th><th>Jabatan</th><th>Mandor</th><th>Gaji Harian</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="workers"></tbody></table></div></div>
</section>

<section class="page" id="page-presensi">
  <div class="heading"><div><div class="eyebrow">KEHADIRAN</div><h2>Presensi & Lembur</h2><p>Catat jam kerja dan lembur harian.</p></div><div class="toolbar"><input type="month" id="attMonth"><button class="btn" onclick="exportAtt()">Ekspor CSV</button></div></div>
  <div class="panel"><div class="panel-head"><h3>Input Presensi</h3></div><div class="panel-body">
    <form id="attForm"><input type="hidden" id="aid"><div class="formgrid">
      <div class="field"><label>Tanggal *</label><input type="date" id="adate" required></div>
      <div class="field"><label>Pekerja *</label><select id="aworker" required></select></div>
      <div class="field"><label>Status</label><select id="astatus"><option>Hadir</option><option>Izin</option><option>Sakit</option><option>Alpa</option></select></div>
      <div class="field"><label>Jam masuk</label><input type="time" id="ain" value="08:00"></div>
      <div class="field"><label>Jam pulang</label><input type="time" id="aout" value="17:00"></div>
      <div class="field"><label>Jam kerja dibayar (opsional)</label><input type="number" id="apaidhours" min="0" max="8" step=".25" placeholder="Misal 7"></div>
      <div class="field"><label>Mulai lembur</label><input type="time" id="aotstart"></div>
      <div class="field"><label>Selesai lembur</label><input type="time" id="aotend"></div>
      <div class="field"><label>Catatan</label><input id="anote"></div>
    </div><div class="actions"><button class="btn primary" id="asubmit">Simpan Presensi</button><button type="button" class="btn" onclick="resetAtt()">Bersihkan</button></div></form>
    <p class="hint">Jam kerja reguler maksimal 8 jam sehari. Isi jam kerja dibayar manual jika durasi efektif berbeda. Jam lembur dicatat terpisah.</p>
  </div></div>
  <div class="panel"><div class="panel-head"><h3>Daftar Presensi</h3><input id="asearch" placeholder="Cari nama pekerja"></div><div class="tablewrap"><table><thead><tr><th>Tanggal</th><th>Nama</th><th>Jabatan</th><th>Masuk</th><th>Pulang</th><th>Jam Kerja</th><th>Mulai Lembur</th><th>Selesai Lembur</th><th>Jam Lembur</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="atts"></tbody></table></div></div>
</section>

<section class="page" id="page-kasbon">
  <div class="heading"><div><div class="eyebrow">PINJAMAN PEKERJA</div><h2>Kasbon</h2><p>Catat kasbon yang diperhitungkan sebagai potongan.</p></div></div>
  <div class="panel"><div class="panel-head"><h3>Input Kasbon</h3></div><div class="panel-body"><form id="kasForm"><div class="formgrid">
    <div class="field"><label>Tanggal *</label><input type="date" id="kdate" required></div>
    <div class="field"><label>Pekerja *</label><select id="kworker" required></select></div>
    <div class="field"><label>Jumlah kasbon (Rp) *</label><input type="number" id="kamount" min="1" required></div>
    <div class="field"><label>Keterangan</label><input id="knote"></div>
  </div><div class="actions"><button class="btn primary">Simpan Kasbon</button></div></form></div></div>
  <div class="panel"><div class="panel-head"><h3>Riwayat Kasbon</h3></div><div class="tablewrap"><table><thead><tr><th>Tanggal</th><th>Nama</th><th>Jumlah</th><th>Keterangan</th><th>Aksi</th></tr></thead><tbody id="kasrows"></tbody></table></div></div>
</section>

<section class="page" id="page-potongan">
  <div class="heading"><div><div class="eyebrow">POTONGAN GAJI</div><h2>Potongan Lainnya</h2><p>Catat potongan selain kasbon.</p></div></div>
  <div class="panel"><div class="panel-head"><h3>Input Potongan</h3></div><div class="panel-body"><form id="dedForm"><div class="formgrid">
    <div class="field"><label>Tanggal *</label><input type="date" id="ddate" required></div>
    <div class="field"><label>Pekerja *</label><select id="dworker" required></select></div>
    <div class="field"><label>Jenis potongan *</label><input id="dtype" required></div>
    <div class="field"><label>Jumlah potongan (Rp) *</label><input type="number" id="damount" min="1" required></div>
    <div class="field"><label>Keterangan</label><input id="dnote"></div>
  </div><div class="actions"><button class="btn primary">Simpan Potongan</button></div></form></div></div>
  <div class="panel"><div class="panel-head"><h3>Riwayat Potongan</h3></div><div class="tablewrap"><table><thead><tr><th>Tanggal</th><th>Nama</th><th>Jenis</th><th>Keterangan</th><th>Jumlah</th><th>Aksi</th></tr></thead><tbody id="dedrows"></tbody></table></div></div>
</section>

<section class="page" id="page-penggajian">
  <div class="heading"><div><div class="eyebrow">PERHITUNGAN GAJI</div><h2>Penggajian</h2><p>Perhitungan upah kerja, lembur, kasbon, dan potongan.</p></div><div class="toolbar"><input type="month" id="payMonth"><button class="btn" onclick="exportPay()">Ekspor CSV</button></div></div>
  <div class="notice">Upah kerja = jam kerja dibayar ÷ 8 × gaji harian. Lembur tepat 6 jam dengan aturan khusus dihitung sebagai satu upah harian tambahan, menggantikan hitungan lembur per jam pada hari itu. Durasi lain menggunakan tarif per jam.</div>
  <div class="panel"><div class="panel-body"><div class="formgrid"><div class="field"><label>Tarif lembur umum per jam (Rp)</label><input type="number" min="0" id="generalOtRate"></div></div><div class="actions"><button type="button" class="btn primary" onclick="saveOtRate()">Simpan Tarif Umum</button></div><p class="small-note">Urutan tarif: tarif khusus pekerja, tarif kelompok mandor, lalu tarif umum.</p></div></div>
  <div class="panel"><div class="panel-head"><h3>Rincian Penggajian</h3></div><div class="tablewrap"><table><thead><tr><th>Kelompok Mandor</th><th>Nama</th><th>Jabatan</th><th>Hari Hadir</th><th>Jam Lembur</th><th>Gaji Kotor</th><th>Kasbon</th><th>Potongan Lain</th><th>Gaji Bersih</th></tr></thead><tbody id="payrows"></tbody></table></div></div>
</section>

<section class="page" id="page-laporan">
  <div class="heading"><div><div class="eyebrow">REKAPITULASI</div><h2>Laporan Gaji</h2><p>Rekap gaji berdasarkan periode bulanan.</p></div><div class="toolbar"><input type="month" id="repMonth"><button class="btn primary" onclick="exportPay()">Ekspor CSV</button></div></div>
  <div class="stats">
    <div class="stat"><span>Gaji Kotor</span><h3 id="rgross">Rp0</h3></div>
    <div class="stat"><span>Kasbon</span><h3 id="rkas">Rp0</h3></div>
    <div class="stat"><span>Potongan Lainnya</span><h3 id="rded">Rp0</h3></div>
    <div class="stat"><span>Gaji Bersih</span><h3 id="rnet">Rp0</h3></div>
  </div>
  <div class="panel"><div class="panel-head"><div><h3>Laporan per Kelompok Mandor</h3><p id="repcaption"></p></div></div><div class="panel-body"><p class="small-note">Total kelompok merupakan jumlah gaji mandor dan anggota setelah potongan masing-masing.</p></div><div class="tablewrap"><table><thead><tr><th>Nama / Kelompok</th><th>NIK</th><th>Jabatan</th><th>Hari Hadir</th><th>Jam Lembur</th><th>Gaji Kotor</th><th>Potongan</th><th>Gaji Bersih</th></tr></thead><tbody id="reprows"></tbody></table></div></div>
</section>
<footer>© <span id="year"></span> PT Arah Energi Indonesia · ArahPay</footer>
</div>
</main>

<script>
const $=id=>document.getElementById(id);
const money=n=>new Intl.NumberFormat('id-ID',{style:'currency',currency:'IDR',maximumFractionDigits:0}).format(n||0);
const today=()=>new Date().toLocaleDateString('sv-SE');
const monthNow=()=>today().slice(0,7);
const uid=()=>Date.now().toString(36)+Math.random().toString(36).slice(2,7);
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let db;
try{db=JSON.parse(localStorage.getItem('arahpay-db'))||{};}catch(e){db={};}
db.workers=db.workers||[];db.atts=db.atts||[];db.kas=db.kas||[];db.deds=db.deds||[];db.settings=db.settings||{};
function save(){try{localStorage.setItem('arahpay-db',JSON.stringify(db));}catch(e){alert('Penyimpanan browser penuh. Ekspor data terlebih dahulu.');}refresh();}
function person(id){return db.workers.find(w=>w.id===id);}
function personName(id){return person(id)?.name||'Pekerja tidak ditemukan';}
function personRole(id){return person(id)?.role||'-';}
function monthMatch(date,m){return String(date||'').slice(0,7)===m;}
function hoursBetween(s,e){if(!s||!e)return 0;let [h1,m1]=s.split(':').map(Number),[h2,m2]=e.split(':').map(Number);let d=h2*60+m2-(h1*60+m1);if(d<0)d+=1440;return Math.max(0,d/60);}
function fmtHours(n){return n.toLocaleString('id-ID',{maximumFractionDigits:2})+' jam';}
function workHours(a){return Math.max(0,hoursBetween(a.in,a.out));}
function overtime(a){if(a.status!=='Hadir')return 0;if(a.otStart&&a.otEnd)return hoursBetween(a.otStart,a.otEnd);return Math.max(0,workHours(a)-8);}
function totalKas(id,m){return db.kas.filter(x=>x.wid===id&&monthMatch(x.date,m)).reduce((s,x)=>s+Number(x.amount||0),0);}
function totalDed(id,m){return db.deds.filter(x=>x.wid===id&&monthMatch(x.date,m)).reduce((s,x)=>s+Number(x.amount||0),0);}
function groupKey(w){return String(w.role||'').toLowerCase()==='mandor'?w.id:(w.mandorId||'__tanpa_mandor__');}
function groupLabel(key){if(key==='__tanpa_mandor__')return 'Belum ditetapkan ke mandor';return person(key)?.name||'Mandor tidak ditemukan';}

function payroll(m){
 const general=Math.max(0,Number(db.settings.generalOtRate||0));
 return db.workers.filter(w=>w.status!=='Nonaktif').map(w=>{
  const records=db.atts.filter(a=>a.wid===w.id&&monthMatch(a.date,m)&&a.status==='Hadir');
  const wage=Math.max(0,Number(w.wage)||0);
  const owner=String(w.role||'').toLowerCase()==='mandor'?w:person(w.mandorId);
  const mode=w.otModeOverride||owner?.groupOtMode||'six_hour_daily';
  const rate=w.otRate!==''&&w.otRate!=null?Number(w.otRate):owner?.groupOtRate!==''&&owner?.groupOtRate!=null&&owner?.groupOtRate!==undefined?Number(owner.groupOtRate):general;
  let days=0,wh=0,ot=0,workPay=0,otPay=0;
  records.forEach(a=>{
   const hours=Math.min(8,Math.max(0,a.paidHours!==null&&a.paidHours!==undefined&&a.paidHours!==''?Number(a.paidHours)||0:workHours(a)));
   const oh=overtime(a);days++;wh+=hours;ot+=oh;workPay+=hours/8*wage;
   if(mode==='six_hour_daily'&&Math.abs(oh-6)<0.000001)otPay+=wage;
   else otPay+=oh*Math.max(0,Number(rate)||0);
  });
  const gross=workPay+otPay,kas=totalKas(w.id,m),ded=totalDed(w.id,m);
  return {w,days,workHours:wh,overtime:ot,workPay,overtimePay:otPay,gross,kas,ded,net:Math.max(0,gross-kas-ded),overtimeMode:mode,overtimeRate:rate};
 });
}
function showPage(name){
 document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
 $('page-'+name).classList.add('active');
 document.querySelectorAll('.nav button').forEach(b=>b.classList.toggle('active',b.dataset.page===name));
 const titles={dashboard:'Dasbor',pekerja:'Data Pekerja',presensi:'Presensi & Lembur',kasbon:'Kasbon',potongan:'Potongan Lainnya',penggajian:'Penggajian',laporan:'Laporan Gaji'};
 $('pageTitle').textContent=titles[name]||'Dasbor';window.scrollTo(0,0);refresh();
}
document.querySelectorAll('.nav button').forEach(b=>b.addEventListener('click',()=>showPage(b.dataset.page)));

function fillWorkerSelect(id){
 const el=$(id),old=el.value;
 el.innerHTML='<option value="">Pilih pekerja</option>'+db.workers.filter(w=>w.status!=='Nonaktif').map(w=>`<option value="${w.id}">${esc(w.name)} — ${esc(w.nik)}</option>`).join('');
 if(db.workers.some(w=>w.id===old&&w.status!=='Nonaktif'))el.value=old;
}
function fillMandorSelect(selected=''){
 const el=$('wmandor'),editing=$('wid').value,old=selected||el.value;
 const list=db.workers.filter(w=>w.status!=='Nonaktif'&&String(w.role||'').toLowerCase()==='mandor'&&w.id!==editing);
 el.innerHTML='<option value="">Tidak ada / Mandor sendiri</option>'+list.map(w=>`<option value="${w.id}">${esc(w.name)}</option>`).join('');
 if(list.some(w=>w.id===old))el.value=old;
}
function resetWorker(){$('workerForm').reset();$('wid').value='';$('wsubmit').textContent='Simpan Pekerja';fillMandorSelect('');}
$('wrole').addEventListener('change',()=>{if($('wrole').value==='Mandor')$('wmandor').value='';});
$('workerForm').addEventListener('submit',e=>{
 e.preventDefault();const id=$('wid').value,nik=$('wnik').value.trim();
 if(db.workers.some(w=>w.nik===nik&&w.id!==id)){alert('NIK sudah terdaftar.');return;}
 const old=person(id);
 const w={id:id||uid(),name:$('wname').value.trim(),nik,address:$('waddress').value.trim(),role:$('wrole').value,wage:Number($('wwage').value),mandorId:$('wrole').value==='Mandor'?'':$('wmandor').value,otModeOverride:$('wotmode').value,otRate:$('wotrate').value===''?'':Number($('wotrate').value),status:$('wstatus').value};
 if(old){w.groupOtMode=old.groupOtMode;w.groupOtRate=old.groupOtRate;db.workers=db.workers.map(x=>x.id===id?w:x);}else db.workers.push(w);
 resetWorker();save();
});
function editWorker(id){
 const w=person(id);if(!w)return;showPage('pekerja');$('wid').value=id;
 $('wname').value=w.name;$('wnik').value=w.nik;$('waddress').value=w.address||'';
 $('wrole').value=w.role;$('wwage').value=w.wage;$('wstatus').value=w.status||'Aktif';
 $('wotmode').value=w.otModeOverride||'';$('wotrate').value=w.otRate??'';
 fillMandorSelect(w.mandorId||'');$('wsubmit').textContent='Simpan Perubahan';
}
function deleteWorker(id){
 const w=person(id);if(!w||!confirm('Hapus '+w.name+' beserta catatan presensi, kasbon, dan potongannya?'))return;
 db.workers=db.workers.filter(x=>x.id!==id);db.atts=db.atts.filter(x=>x.wid!==id);db.kas=db.kas.filter(x=>x.wid!==id);db.deds=db.deds.filter(x=>x.wid!==id);
 db.workers.forEach(x=>{if(x.mandorId===id)x.mandorId='';});save();
}
function deleteAllWorkers(){
 if(!db.workers.length){alert('Belum ada data pekerja.');return;}
 if(!confirm('Semua pekerja beserta presensi, kasbon, dan potongan terkait akan dihapus. Sistem akan mengunduh cadangan terlebih dahulu. Lanjutkan?'))return;
 if(prompt('Ketik HAPUS SEMUA untuk konfirmasi:')!=='HAPUS SEMUA'){alert('Dibatalkan.');return;}
 try{
  const blob=new Blob([JSON.stringify({exportedAt:new Date().toISOString(),data:db},null,2)],{type:'application/json'});
  const url=URL.createObjectURL(blob),a=document.createElement('a');a.href=url;a.download='Backup_ArahPay_'+today()+'.json';a.click();URL.revokeObjectURL(url);
 }catch(e){alert('Cadangan gagal dibuat. Data tidak dihapus.');return;}
 db.workers=[];db.atts=[];db.kas=[];db.deds=[];resetWorker();save();alert('Semua data pekerja dan catatan terkait telah dihapus.');
}
function renderWorkers(){
 const q=$('wsearch').value.toLowerCase();
 const rows=db.workers.filter(w=>(w.name+' '+w.nik+' '+(w.address||'')).toLowerCase().includes(q));
 $('wcaption').textContent=rows.length+' ditampilkan dari '+db.workers.length+' pekerja';
 $('workers').innerHTML=rows.map((w,i)=>`<tr><td>${i+1}</td><td><b>${esc(w.name)}</b></td><td>${esc(w.nik)}</td><td>${esc(w.address||'-')}</td><td>${esc(w.role)}</td><td>${String(w.role).toLowerCase()==='mandor'?'Mandor sendiri':esc(person(w.mandorId)?.name||'-')}</td><td>${money(w.wage)}</td><td>${esc(w.status||'Aktif')}</td><td><button class="btn" onclick="editWorker('${w.id}')">Edit</button> <button class="btn danger" onclick="deleteWorker('${w.id}')">Hapus</button></td></tr>`).join('')||'<tr><td class="empty" colspan="9">Belum ada data pekerja.</td></tr>';
}
$('wsearch').addEventListener('input',renderWorkers);

function renderGroupRules(){
 const list=db.workers.filter(w=>String(w.role||'').toLowerCase()==='mandor');
 $('groupRules').innerHTML=list.map(w=>`<tr><td>${esc(w.name)}</td><td><select id="gm-${w.id}"><option value="six_hour_daily" ${(w.groupOtMode||'six_hour_daily')==='six_hour_daily'?'selected':''}>6 jam = 1 upah harian</option><option value="hourly" ${w.groupOtMode==='hourly'?'selected':''}>Semua lembur per jam</option></select></td><td><input type="number" id="gr-${w.id}" min="0" placeholder="Tarif umum" value="${w.groupOtRate??''}"></td><td><button class="btn primary" onclick="saveGroupRule('${w.id}')">Simpan</button></td></tr>`).join('')||'<tr><td class="empty" colspan="4">Belum ada mandor.</td></tr>';
}
function saveGroupRule(id){
 const w=person(id);if(!w)return;
 w.groupOtMode=$('gm-'+id).value;w.groupOtRate=$('gr-'+id).value===''?'':Number($('gr-'+id).value);save();alert('Aturan lembur mandor disimpan.');
}
function saveOtRate(){db.settings.generalOtRate=Math.max(0,Number($('generalOtRate').value)||0);save();alert('Tarif lembur umum disimpan.');}

function resetAtt(){$('attForm').reset();$('aid').value='';$('adate').value=today();$('ain').value='08:00';$('aout').value='17:00';$('asubmit').textContent='Simpan Presensi';}
$('attForm').addEventListener('submit',e=>{
 e.preventDefault();const id=$('aid').value,wid=$('aworker').value,date=$('adate').value;
 if(!wid){alert('Pilih pekerja.');return;}
 if(db.atts.some(a=>a.wid===wid&&a.date===date&&a.id!==id)){alert('Presensi pekerja pada tanggal ini sudah ada. Edit catatan yang sudah ada.');return;}
 const os=$('aotstart').value,oe=$('aotend').value;if((os&&!oe)||(!os&&oe)){alert('Isi kedua waktu lembur atau kosongkan keduanya.');return;}
 const a={id:id||uid(),date,wid,status:$('astatus').value,in:$('ain').value,out:$('aout').value,paidHours:$('apaidhours').value===''?null:Math.min(8,Math.max(0,Number($('apaidhours').value)||0)),otStart:os,otEnd:oe,note:$('anote').value.trim()};
 if(a.status==='Hadir'&&(!a.in||!a.out)){alert('Isi jam masuk dan jam pulang.');return;}
 if(id)db.atts=db.atts.map(x=>x.id===id?a:x);else db.atts.push(a);resetAtt();save();
});
function editAtt(id){
 const a=db.atts.find(x=>x.id===id);if(!a)return;showPage('presensi');$('aid').value=id;$('adate').value=a.date;$('aworker').value=a.wid;$('astatus').value=a.status;$('ain').value=a.in||'';$('aout').value=a.out||'';$('apaidhours').value=a.paidHours??'';$('aotstart').value=a.otStart||'';$('aotend').value=a.otEnd||'';$('anote').value=a.note||'';$('asubmit').textContent='Simpan Perubahan';
}
function deleteAtt(id){if(confirm('Hapus catatan presensi?')){db.atts=db.atts.filter(a=>a.id!==id);save();}}
function renderAtt(){
 const m=$('attMonth').value||monthNow(),q=$('asearch').value.toLowerCase();
 const rows=db.atts.filter(a=>monthMatch(a.date,m)&&personName(a.wid).toLowerCase().includes(q)).sort((a,b)=>b.date.localeCompare(a.date));
 $('atts').innerHTML=rows.map(a=>`<tr><td>${esc(a.date)}</td><td>${esc(personName(a.wid))}</td><td>${esc(personRole(a.wid))}</td><td>${esc(a.in||'-')}</td><td>${esc(a.out||'-')}</td><td>${a.status==='Hadir'?fmtHours(a.paidHours??workHours(a)):'-'}</td><td>${esc(a.otStart||'-')}</td><td>${esc(a.otEnd||'-')}</td><td>${fmtHours(overtime(a))}</td><td>${esc(a.status)}</td><td><button class="btn" onclick="editAtt('${a.id}')">Edit</button> <button class="btn danger" onclick="deleteAtt('${a.id}')">Hapus</button></td></tr>`).join('')||'<tr><td class="empty" colspan="11">Belum ada presensi.</td></tr>';
}
$('asearch').addEventListener('input',renderAtt);$('attMonth').addEventListener('change',refresh);

$('kasForm').addEventListener('submit',e=>{e.preventDefault();db.kas.push({id:uid(),date:$('kdate').value,wid:$('kworker').value,amount:Number($('kamount').value),note:$('knote').value.trim()});$('kasForm').reset();$('kdate').value=today();save();});
$('dedForm').addEventListener('submit',e=>{e.preventDefault();db.deds.push({id:uid(),date:$('ddate').value,wid:$('dworker').value,amount:Number($('damount').value),type:$('dtype').value.trim(),note:$('dnote').value.trim()});$('dedForm').reset();$('ddate').value=today();save();});
function deleteItem(list,id){if(confirm('Hapus catatan ini?')){db[list]=db[list].filter(x=>x.id!==id);save();}}
function renderKas(){$('kasrows').innerHTML=db.kas.slice().sort((a,b)=>b.date.localeCompare(a.date)).map(k=>`<tr><td>${esc(k.date)}</td><td>${esc(personName(k.wid))}</td><td>${money(k.amount)}</td><td>${esc(k.note||'-')}</td><td><button class="btn danger" onclick="deleteItem('kas','${k.id}')">Hapus</button></td></tr>`).join('')||'<tr><td class="empty" colspan="5">Belum ada kasbon.</td></tr>';}
function renderDed(){$('dedrows').innerHTML=db.deds.slice().sort((a,b)=>b.date.localeCompare(a.date)).map(d=>`<tr><td>${esc(d.date)}</td><td>${esc(personName(d.wid))}</td><td>${esc(d.type)}</td><td>${esc(d.note||'-')}</td><td>${money(d.amount)}</td><td><button class="btn danger" onclick="deleteItem('deds','${d.id}')">Hapus</button></td></tr>`).join('')||'<tr><td class="empty" colspan="6">Belum ada potongan.</td></tr>';}

function renderPayroll(){
 const items=payroll($('payMonth').value||monthNow());
 $('payrows').innerHTML=items.map(x=>`<tr><td>${esc(groupLabel(groupKey(x.w)))}</td><td>${esc(x.w.name)}</td><td>${esc(x.w.role)}</td><td>${x.days}</td><td>${fmtHours(x.overtime)}</td><td>${money(x.gross)}</td><td>${money(x.kas)}</td><td>${money(x.ded)}</td><td><b>${money(x.net)}</b></td></tr>`).join('')||'<tr><td class="empty" colspan="9">Belum ada data pekerja aktif.</td></tr>';
}
function groupedPayroll(items){
 const map=new Map();items.forEach(x=>{const k=groupKey(x.w);if(!map.has(k))map.set(k,[]);map.get(k).push(x);});
 return [...map.entries()].map(([key,rows])=>({key,label:groupLabel(key),rows,gross:rows.reduce((s,x)=>s+x.gross,0),kas:rows.reduce((s,x)=>s+x.kas,0),ded:rows.reduce((s,x)=>s+x.ded,0),net:rows.reduce((s,x)=>s+x.net,0)})).sort((a,b)=>a.label.localeCompare(b.label));
}
function renderReport(){
 const items=payroll($('repMonth').value||monthNow()),sum=k=>items.reduce((s,x)=>s+x[k],0);
 $('rgross').textContent=money(sum('gross'));$('rkas').textContent=money(sum('kas'));$('rded').textContent=money(sum('ded'));$('rnet').textContent=money(sum('net'));
 $('repcaption').textContent='Periode '+($('repMonth').value||monthNow())+' · '+items.length+' pekerja aktif';
 $('reprows').innerHTML=groupedPayroll(items).map(g=>`<tr class="group-head"><td colspan="8">Kelompok Mandor: ${esc(g.label)} · ${g.rows.length} pekerja</td></tr>`+g.rows.map(x=>`<tr><td style="padding-left:25px">${String(x.w.role).toLowerCase()==='mandor'?'★ ':'↳ '}${esc(x.w.name)}</td><td>${esc(x.w.nik)}</td><td>${esc(x.w.role)}</td><td>${x.days}</td><td>${fmtHours(x.overtime)}</td><td>${money(x.gross)}</td><td>${money(x.kas+x.ded)}</td><td><b>${money(x.net)}</b></td></tr>`).join('')+`<tr class="group-head"><td colspan="5">TOTAL KELOMPOK</td><td>${money(g.gross)}</td><td>${money(g.kas+g.ded)}</td><td class="group-total">${money(g.net)}</td></tr>`).join('')||'<tr><td class="empty" colspan="8">Belum ada data.</td></tr>';
}
function renderDashboard(){
 const m=$('dashMonth').value||monthNow(),items=payroll(m),sum=k=>items.reduce((s,x)=>s+x[k],0);
 const gross=sum('gross'),kas=sum('kas'),ded=sum('ded'),net=sum('net'),pot=kas+ded;
 $('sWorkers').textContent=db.workers.filter(w=>w.status!=='Nonaktif').length;$('sGross').textContent=money(gross);$('sDeduct').textContent=money(pot);$('sNet').textContent=money(net);$('donutGross').textContent=money(gross);
 const n=gross?Math.min(100,net/gross*100):0,k=gross?Math.min(100,(net+kas)/gross*100):0;
 $('salaryDonut').style.background=`conic-gradient(var(--g) 0 ${n}%,#eaa36b ${n}% ${k}%,#a9c9bd ${k}% 100%)`;
 $('salaryLegend').innerHTML=`<div><span><i class="dot" style="background:var(--g)"></i>Gaji Bersih</span><b>${money(net)}</b></div><div><span><i class="dot" style="background:#eaa36b"></i>Kasbon</span><b>${money(kas)}</b></div><div><span><i class="dot" style="background:#a9c9bd"></i>Potongan lain</span><b>${money(ded)}</b></div>`;
 const max=Math.max(gross,pot,net,1);
 $('earningsChart').innerHTML=[['Pendapatan',gross,''],['Potongan',pot,'orange'],['Gaji Bersih',net,'']].map(([l,v,c])=>`<div class="chart-row"><span>${l}</span><div class="track"><div class="fill ${c}" style="width:${v/max*100}%"></div></div><b>${money(v)}</b></div>`).join('');
 $('deductInsight').textContent=gross?'Potongan sebesar '+(pot/gross*100).toFixed(1)+'% dari gaji kotor.':'Belum ada data gaji.';
 $('recentPay').innerHTML=items.slice().sort((a,b)=>b.net-a.net).slice(0,6).map(x=>`<tr><td>${esc(x.w.name)}</td><td>${esc(x.w.nik)}</td><td>${esc(x.w.role)}</td><td>${esc(m)}</td><td>${money(x.gross)}</td><td>${money(x.kas+x.ded)}</td><td>${money(x.net)}</td></tr>`).join('')||'<tr><td class="empty" colspan="7">Belum ada data pekerja.</td></tr>';
}

function exportCSV(filename,rows){
 const text=rows.map(r=>r.map(v=>'"'+String(v??'').replace(/"/g,'""')+'"').join(',')).join('\r\n');
 const blob=new Blob(['\ufeff'+text],{type:'text/csv;charset=utf-8;'}),url=URL.createObjectURL(blob),a=document.createElement('a');
 a.href=url;a.download=filename;a.click();setTimeout(()=>URL.revokeObjectURL(url),1000);
}
function exportAtt(){
 const m=$('attMonth').value||monthNow();
 exportCSV('Presensi_'+m+'.csv',[['Tanggal','Nama','NIK','Jabatan','Jam Masuk','Jam Pulang','Jam Kerja','Mulai Lembur','Selesai Lembur','Jam Lembur','Status','Catatan'],...db.atts.filter(a=>monthMatch(a.date,m)).map(a=>{const w=person(a.wid)||{};return [a.date,w.name,w.nik,w.role,a.in,a.out,workHours(a),a.otStart,a.otEnd,overtime(a),a.status,a.note];})]);
}
function exportPay(){
 const m=$('payMonth').value||$('repMonth').value||monthNow();
 exportCSV('Laporan_Gaji_'+m+'.csv',[['Kelompok Mandor','Nama','NIK','Jabatan','Hari Hadir','Jam Kerja','Gaji Kerja','Jam Lembur','Aturan Lembur','Tarif Lembur','Upah Lembur','Gaji Kotor','Kasbon','Potongan Lain','Gaji Bersih'],...payroll(m).map(x=>[groupLabel(groupKey(x.w)),x.w.name,x.w.nik,x.w.role,x.days,x.workHours,x.workPay,x.overtime,x.overtimeMode,x.overtimeRate,x.overtimePay,x.gross,x.kas,x.ded,x.net])]);
}

function downloadTemplate(){
 if(!window.XLSX){alert('Excel belum siap. Periksa koneksi internet.');return;}
 const wb=XLSX.utils.book_new();
 const ws=XLSX.utils.aoa_to_sheet([['Nama','NIK','Alamat','Jabatan','Gaji Harian','Nama Mandor','Status'],['Contoh Nama','0000000000000000','Alamat pekerja','Helper',100000,'Contoh Mandor','Aktif']]);
 ws['!cols']=[{wch:25},{wch:22},{wch:35},{wch:18},{wch:18},{wch:25},{wch:14}];
 const guide=XLSX.utils.aoa_to_sheet([['Petunjuk'],['Isi satu pekerja per baris. Kolom Nama dan NIK wajib diisi.'],['Format NIK sebagai teks agar angka nol di depan tidak hilang.'],['Gaji Harian isi angka tanpa Rp.'],['Nama Mandor harus cocok dengan nama pekerja berjabatan Mandor.'],['Status: Aktif atau Nonaktif.']]);
 XLSX.utils.book_append_sheet(wb,ws,'Data Pekerja');XLSX.utils.book_append_sheet(wb,guide,'Petunjuk');XLSX.writeFile(wb,'Template_Data_Pekerja_ArahPay.xlsx');
}
function headerKey(s){return String(s??'').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[^a-z0-9]/g,'');}
function getVal(row,aliases){for(const a of aliases){const k=headerKey(a);if(row[k]!==undefined&&String(row[k]).trim()!=='')return String(row[k]).trim();}return '';}
$('excelFile').addEventListener('change',async e=>{
 const file=e.target.files[0];if(!file)return;
 try{
  if(!window.XLSX)throw Error('Pustaka Excel belum termuat. Periksa internet.');
  if(file.size>10*1024*1024)throw Error('Ukuran file maksimal 10 MB.');
  const ext=file.name.split('.').pop().toLowerCase();if(!['xlsx','xls','csv'].includes(ext))throw Error('Pilih file XLSX, XLS, atau CSV.');
  const wb=XLSX.read(await file.arrayBuffer(),{type:'array'}),rows=XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]],{defval:'',raw:false});
  if(!rows.length)throw Error('Lembar pertama kosong.');
  if(rows.length>5000)throw Error('Maksimal 5.000 baris per impor.');
  const parsed=[],seen=new Set();let skipped=0;
  rows.forEach((r,i)=>{
   const obj={};Object.keys(r).forEach(k=>obj[headerKey(k)]=r[k]);
   const name=getVal(obj,['Nama','Nama Pekerja','Nama Lengkap','Name']),nik=getVal(obj,['NIK','Nomor Induk Kependudukan','ID Pekerja','ID']);
   if(!name||!nik||seen.has(nik)){skipped++;return;}seen.add(nik);
   const address=getVal(obj,['Alamat','Alamat Lengkap','Address']),role=getVal(obj,['Jabatan','Posisi','Pekerjaan','Role']),wageText=getVal(obj,['Gaji Harian','Upah Harian','Gaji Per Hari','Wage']),mandorName=getVal(obj,['Nama Mandor','Mandor','Kelompok Mandor','Foreman']),statusText=getVal(obj,['Status']);
   let wage=null;
   if(wageText!==''){const n=Number(wageText.replace(/rp/ig,'').replace(/\s/g,'').replace(/\.(?=\d{3}(?:\D|$))/g,'').replace(/,/g,'.'));if(!Number.isFinite(n)||n<0)throw Error('Gaji tidak valid pada baris '+(i+2));wage=n;}
   parsed.push({name,nik,address,role,wage,mandorName,status:statusText.toLowerCase().includes('non')?'Nonaktif':'Aktif'});
  });
  if(!parsed.length)throw Error('Tidak ada baris dengan Nama dan NIK yang valid.');
  if(!confirm('Pratinjau impor:\n'+parsed.length+' data valid\n'+skipped+' baris dilewati.\n\nContoh:\n'+parsed.slice(0,5).map(x=>x.name+' | '+x.nik).join('\n')+'\n\nLanjutkan? NIK yang sudah ada akan diperbarui.'))return;
  let added=0,updated=0;
  parsed.forEach(x=>{
   let w=db.workers.find(y=>String(y.nik).trim()===x.nik);
   if(w){w.name=x.name;if(x.address)w.address=x.address;if(x.role)w.role=x.role;if(x.wage!==null)w.wage=x.wage;w.status=x.status;updated++;}
   else{w={id:uid(),name:x.name,nik:x.nik,address:x.address||'',role:x.role||'',wage:x.wage??0,status:x.status,mandorId:'',otRate:'',otModeOverride:''};db.workers.push(w);added++;}
   x.worker=w;
  });
  let linked=0,unlinked=0;
  parsed.forEach(x=>{if(String(x.worker.role).toLowerCase()==='mandor'){x.worker.mandorId='';return;}if(x.mandorName){const m=db.workers.find(w=>String(w.name).toLowerCase()===x.mandorName.toLowerCase()&&String(w.role).toLowerCase()==='mandor');if(m){x.worker.mandorId=m.id;linked++;}else unlinked++;}});
  save();alert('Impor selesai.\nBaru: '+added+'\nDiperbarui: '+updated+'\nDilewati: '+skipped+'\nAnggota tertaut: '+linked+'\nNama mandor tidak cocok: '+unlinked);
 }catch(err){alert('Impor gagal: '+err.message);}finally{e.target.value='';}
});

function refresh(){
 ['aworker','kworker','dworker'].forEach(fillWorkerSelect);
 if(document.activeElement!==$('generalOtRate'))$('generalOtRate').value=db.settings.generalOtRate??'';
 fillMandorSelect($('wmandor').value);
 renderWorkers();renderGroupRules();renderAtt();renderKas();renderDed();renderPayroll();renderReport();renderDashboard();
}
['dashMonth','attMonth','payMonth','repMonth'].forEach(id=>$(id).value=monthNow());
['adate','kdate','ddate'].forEach(id=>$(id).value=today());
['dashMonth','payMonth','repMonth'].forEach(id=>$(id).addEventListener('change',refresh));
$('year').textContent=new Date().getFullYear();
refresh();
</script>
</body>
</html>

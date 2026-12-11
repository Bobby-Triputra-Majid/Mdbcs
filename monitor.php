<?php
// Monitor Log interaktif: semua data dimuat lewat monitor_api.php (fetch/JSON),
// jadi filter, pencarian, grafik, live refresh dan uji banding berjalan tanpa reload halaman.
require __DIR__ . '/lib/app.php';

$title = 'Monitor Log';
require __DIR__ . '/partials/header.php';
?>
<style>
  .mon-banner {
    position: relative; overflow: hidden; color: #fff; border-radius: 22px; padding: 22px 24px;
    background: linear-gradient(125deg, rgba(76, 29, 149, .96), rgba(124, 58, 237, .9));
    box-shadow: 0 18px 40px rgba(76, 29, 149, .22);
  }
  .mon-banner::after { content: ""; position: absolute; right: -60px; top: -90px; width: 280px; height: 280px; border-radius: 50%;
                       background: radial-gradient(circle, rgba(255,255,255,.22), transparent 70%); pointer-events: none; }
  .mon-banner h3 { font-weight: 800; letter-spacing: -.03em; margin: 0; }
  .mon-banner .sub { color: rgba(255,255,255,.78); font-size: .88rem; }
  .glass-dark { background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.22); border-radius: 14px;
                backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); }
  .mon-banner .btn-ghost { color: #fff; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.25); border-radius: 12px; font-weight: 600; }
  .mon-banner .btn-ghost:hover { background: rgba(255,255,255,.22); color: #fff; }
  .mon-banner .btn-light-solid { background: #fff; color: var(--purple-700); border: 0; border-radius: 12px; font-weight: 700; }
  .mon-banner .btn-light-solid:hover { background: var(--purple-50); }
  .mon-banner .form-select { background-color: rgba(255,255,255,.14); color: #fff; border-color: rgba(255,255,255,.25); padding: .35rem 2rem .35rem .7rem; }
  .mon-banner .form-select option { color: var(--ink); }
  .live-dot { width: 8px; height: 8px; border-radius: 50%; background: rgba(255,255,255,.5); display: inline-block; }
  .live-dot.on { background: #86efac; box-shadow: 0 0 0 0 rgba(134,239,172,.6); animation: ping 1.6s infinite; }
  @keyframes ping { 70% { box-shadow: 0 0 0 8px rgba(134,239,172,0); } 100% { box-shadow: 0 0 0 0 rgba(134,239,172,0); } }
  .form-switch .form-check-input { width: 2.4em; height: 1.3em; cursor: pointer; }
  .form-switch .form-check-input:checked { background-color: #86efac; border-color: #86efac; }

  .kpi { padding: 16px 18px; height: 100%; }
  .kpi .stat-value { font-size: 1.55rem; }
  .kpi .hint { font-size: .74rem; color: var(--muted); }
  .kpi-accent { border-left: 3px solid var(--on) !important; }
  .kpi-warm   { border-left: 3px solid var(--off) !important; }

  .section-title { font-weight: 700; font-size: .95rem; margin: 0; }
  .seg { display: inline-flex; padding: 3px; background: rgba(30,27,46,.05); border-radius: 12px; gap: 2px; }
  .seg button { border: 0; background: transparent; padding: 5px 12px; border-radius: 9px; font-size: .8rem; font-weight: 600; color: var(--muted); }
  .seg button.active { background: #fff; color: var(--purple-700); box-shadow: 0 2px 8px rgba(46,16,101,.1); }
  .seg button:hover:not(.active) { color: var(--ink); }

  .vs-num { font-size: 2.6rem; font-weight: 800; letter-spacing: -.04em; color: var(--on); line-height: 1; }
  .legend-dot { width: 10px; height: 10px; border-radius: 3px; display: inline-block; margin-right: 6px; }

  #logTable tbody tr[data-id] { cursor: pointer; }
  #logTable th[data-sort] { cursor: pointer; user-select: none; }
  #logTable th[data-sort]:hover { color: var(--purple-700); }
  #logTable th .arr { opacity: .35; font-size: .7em; }
  #logTable th.sorted .arr { opacity: 1; color: var(--purple-600); }
  .sql-short { max-width: 420px; overflow: hidden; text-overflow: ellipsis; font-family: 'JetBrains Mono', monospace; font-size: .76rem; color: #4b4566; }
  tr.flash-new td { animation: flash 2.4s ease-out; }
  @keyframes flash { 0% { background: rgba(124, 58, 237, .16); } 100% { background: transparent; } }
  .dur-bar { height: 4px; border-radius: 4px; background: rgba(30,27,46,.06); width: 70px; overflow: hidden; margin-top: 3px; }
  .dur-bar > span { display: block; height: 100%; background: var(--on); }
  .dur-bar.off > span { background: var(--off); }
  .search-wrap { position: relative; }
  .search-wrap .form-control { padding-left: 2.1rem; }
  .search-wrap::before { content: "⌕"; position: absolute; left: .8rem; top: 50%; transform: translateY(-50%); color: var(--muted); z-index: 2; }

  .offcanvas { --bs-offcanvas-width: min(620px, 100vw); border-left: 0 !important; }
  .offcanvas-header { background: linear-gradient(125deg, var(--purple-800), var(--purple-500)); color: #fff; }
  .plan-table td, .plan-table th { font-size: .76rem; }
  .skeleton { background: linear-gradient(90deg, rgba(30,27,46,.05), rgba(30,27,46,.1), rgba(30,27,46,.05)); background-size: 200% 100%;
              animation: sk 1.2s infinite; border-radius: 8px; height: 14px; }
  @keyframes sk { to { background-position: -200% 0; } }
  .toast-container { z-index: 1090; }
  .chart-box { position: relative; height: 260px; }
</style>

<!-- ===== Banner ungu ===== -->
<section class="mon-banner mb-3">
  <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 position-relative" style="z-index:1">
    <div>
      <div class="d-flex align-items-center gap-2 mb-1 small text-uppercase fw-bold" style="letter-spacing:.08em; opacity:.85">
        <span class="live-dot" id="liveDot"></span> <span id="liveText">Live nonaktif</span>
      </div>
      <h3>Monitor Log Query</h3>
      <div class="sub mt-1">Bandingkan kecepatan query <b>dengan index</b> vs <b>tanpa index</b> secara langsung. Klik baris log untuk melihat EXPLAIN.</div>
    </div>
    <div class="glass-dark p-2 d-flex flex-wrap gap-2 align-items-center">
      <div class="form-check form-switch m-0 ps-5 pe-1">
        <input class="form-check-input" type="checkbox" role="switch" id="liveToggle">
        <label class="form-check-label small fw-semibold" for="liveToggle">Live</label>
      </div>
      <select class="form-select form-select-sm w-auto" id="interval" title="Interval refresh">
        <option value="2000">2 dtk</option><option value="5000" selected>5 dtk</option><option value="10000">10 dtk</option>
      </select>
      <button class="btn btn-sm btn-ghost" id="btnRefresh" title="Muat ulang data">↻ Refresh</button>
    </div>
  </div>
  <div class="d-flex flex-wrap gap-2 align-items-center mt-3 position-relative" style="z-index:1">
    <div class="glass-dark p-1 d-flex gap-1 align-items-center">
      <select class="form-select form-select-sm w-auto border-0" id="rounds" title="Jumlah putaran">
        <option value="1">1 putaran</option><option value="3" selected>3 putaran</option><option value="5">5 putaran</option>
      </select>
      <button class="btn btn-sm btn-light-solid px-3" id="btnBench">⚡ Jalankan Uji Banding</button>
    </div>
    <button class="btn btn-sm btn-ghost" id="btnExport">⇩ Export CSV</button>
    <button class="btn btn-sm btn-ghost" data-bs-toggle="modal" data-bs-target="#clearModal">✕ Kosongkan Log</button>
    <span class="ms-auto small" style="opacity:.8">Mode saat ini: <b id="curMode">–</b> · diperbarui <span id="updatedAt">–</span></span>
  </div>
</section>

<div id="notReady" class="glass p-4 mb-3 d-none">
  Tabel <code>query_log</code> belum ada. Jalankan <code>database/migrations/001_query_log.sql</code>
  (di VM: <code>sudo bash deploy/update.sh</code>).
</div>

<!-- ===== KPI ===== -->
<div class="row g-3 mb-3">
  <div class="col-6 col-lg"><div class="glass kpi"><div class="stat-label">Total Query</div><div class="stat-value" data-kpi="total">–</div><div class="hint" data-kpi="total_hint">&nbsp;</div></div></div>
  <div class="col-6 col-lg"><div class="glass kpi kpi-accent"><div class="stat-label">Rata-rata · Index ON</div><div class="stat-value grad-text" data-kpi="on">–</div><div class="hint" data-kpi="on_hint">&nbsp;</div></div></div>
  <div class="col-6 col-lg"><div class="glass kpi kpi-warm"><div class="stat-label">Rata-rata · Index OFF</div><div class="stat-value warm-text" data-kpi="off">–</div><div class="hint" data-kpi="off_hint">&nbsp;</div></div></div>
  <div class="col-6 col-lg"><div class="glass kpi"><div class="stat-label">Paling Lambat</div><div class="stat-value" data-kpi="max">–</div><div class="hint">durasi maksimum</div></div></div>
  <div class="col-12 col-lg"><div class="glass kpi"><div class="stat-label">Query Lambat (≥ <?= SLOW_MS ?> ms)</div><div class="stat-value warm-text" data-kpi="slow">–</div><div class="hint" data-kpi="slow_hint">&nbsp;</div></div></div>
</div>

<!-- ===== Grafik ===== -->
<div class="row g-3 mb-3">
  <div class="col-12 col-xl-8">
    <div class="glass p-3 h-100">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <div>
          <h6 class="section-title">Timeline Durasi Query</h6>
          <div class="small text-secondary">150 query terakhir · garis putus-putus = batas lambat <?= SLOW_MS ?> ms · klik titik untuk detail</div>
        </div>
        <div class="seg" id="scaleSeg"><button data-v="linear" class="active">Linear</button><button data-v="logarithmic">Log</button></div>
      </div>
      <div class="chart-box"><canvas id="chTimeline"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-xl-4">
    <div class="glass p-3 h-100 d-flex flex-column">
      <h6 class="section-title mb-3">Perbandingan Index</h6>
      <div class="text-center mb-3">
        <div class="vs-num" id="speedup">–</div>
        <div class="small text-secondary mt-1" id="speedupText">Buka halaman dengan mode ON lalu OFF, atau jalankan uji banding.</div>
      </div>
      <div id="modeBars"></div>
      <div class="mt-auto pt-2">
        <div class="small fw-semibold text-secondary mb-1">Sebaran durasi (jumlah query)</div>
        <div style="height:130px; position:relative"><canvas id="chDist"></canvas></div>
      </div>
    </div>
  </div>
</div>

<div class="row g-3 mb-3">
  <div class="col-12 col-lg-7">
    <div class="glass p-3 h-100">
      <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
        <div>
          <h6 class="section-title">Rata-rata per Halaman</h6>
          <div class="small text-secondary">Klik batang untuk memfilter log berdasarkan halaman</div>
        </div>
        <div class="small text-nowrap"><span class="legend-dot" style="background:var(--on)"></span>ON <span class="legend-dot ms-2" style="background:var(--off)"></span>OFF</div>
      </div>
      <div class="chart-box"><canvas id="chPages"></canvas></div>
    </div>
  </div>
  <div class="col-12 col-lg-5">
    <div class="glass h-100">
      <div class="p-3 pb-2 d-flex justify-content-between align-items-center">
        <h6 class="section-title">Hasil Uji Banding</h6>
        <span class="small text-secondary" id="benchMeta">belum dijalankan</span>
      </div>
      <div class="px-3 pb-3" id="benchBox">
        <div class="text-secondary small">Klik <b>⚡ Jalankan Uji Banding</b> di banner untuk menjalankan 6 query uji,
          masing-masing <b class="grad-text">dengan index</b> dan <b class="warm-text">tanpa index</b>. Hasilnya otomatis masuk ke log (halaman <code>benchmark</code>).</div>
      </div>
    </div>
  </div>
</div>

<!-- ===== Tabel log ===== -->
<div class="glass mb-3">
  <div class="p-3 d-flex flex-wrap gap-2 align-items-center">
    <h6 class="section-title me-2">Log Query <span class="text-secondary fw-normal small" id="logCount"></span></h6>
    <div class="seg" id="modeSeg">
      <button data-v="semua" class="active">Semua</button><button data-v="ON">Index ON</button><button data-v="OFF">Index OFF</button><button data-v="lambat">🐢 Lambat</button>
    </div>
    <select class="form-select form-select-sm w-auto" id="pageSel"><option value="">Semua halaman</option></select>
    <div class="search-wrap flex-grow-1" style="min-width:200px; max-width:340px">
      <input type="search" class="form-control form-control-sm" id="search" placeholder="Cari SQL, parameter, atau IP…">
    </div>
    <select class="form-select form-select-sm w-auto ms-auto" id="limitSel">
      <option value="50">50 baris</option><option value="100" selected>100 baris</option><option value="250">250 baris</option><option value="500">500 baris</option>
    </select>
  </div>
  <div class="table-responsive" style="max-height: 560px">
    <table class="table table-sm table-hover" id="logTable">
      <thead class="sticky-top">
        <tr>
          <th data-sort="id" class="sorted">Waktu <span class="arr">▼</span></th>
          <th data-sort="halaman">Halaman <span class="arr">▲▼</span></th>
          <th data-sort="durasi_ms">Durasi <span class="arr">▲▼</span></th>
          <th data-sort="jumlah_baris">Baris <span class="arr">▲▼</span></th>
          <th data-sort="mode_index">Index <span class="arr">▲▼</span></th>
          <th>IP</th>
          <th>SQL</th>
        </tr>
      </thead>
      <tbody id="logBody">
        <?php for ($i = 0; $i < 6; $i++): ?><tr><td colspan="7"><div class="skeleton"></div></td></tr><?php endfor; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== Detail log (offcanvas) ===== -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="detail">
  <div class="offcanvas-header">
    <div>
      <div class="small text-uppercase fw-bold" style="opacity:.8; letter-spacing:.06em">Detail Query</div>
      <h5 class="offcanvas-title fw-bold" id="detailTitle">–</h5>
    </div>
    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
  </div>
  <div class="offcanvas-body" id="detailBody"></div>
</div>

<!-- ===== Modal konfirmasi kosongkan ===== -->
<div class="modal fade" id="clearModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0" style="border-radius:18px">
      <div class="modal-body p-4">
        <h5 class="fw-bold">Kosongkan semua log?</h5>
        <p class="text-secondary mb-0">Seluruh isi tabel <code>query_log</code> akan dihapus. Tindakan ini tidak bisa dibatalkan.</p>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button class="btn btn-glass" data-bs-dismiss="modal">Batal</button>
        <button class="btn btn-warm" id="btnClear">Ya, kosongkan</button>
      </div>
    </div>
  </div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3" id="toasts"></div>

<?php
$csrf   = json_encode(csrf_token());
$slowMs = (int) SLOW_MS;
$pageScripts = <<<HTML
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>window.MON = { csrf: $csrf, slow: $slowMs, api: 'monitor_api.php' };</script>
<script src="assets/monitor.js?v=1"></script>
HTML;
require __DIR__ . '/partials/footer.php';

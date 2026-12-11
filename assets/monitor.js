/* Monitor Log interaktif — data dari monitor_api.php */
(() => {
  'use strict';
  const { csrf, slow: SLOW, api: API } = window.MON;
  const $ = (s, el = document) => el.querySelector(s);
  const $$ = (s, el = document) => [...el.querySelectorAll(s)];
  const css = getComputedStyle(document.documentElement);
  const C = {
    on: css.getPropertyValue('--on').trim() || '#6d28d9',
    off: css.getPropertyValue('--off').trim() || '#d97706',
    ink: '#1e1b2e', muted: '#6b6880', grid: 'rgba(30,27,46,.06)',
  };
  const nf = new Intl.NumberFormat('id-ID');
  const ms = v => (v === null || v === undefined || v === '') ? '–' : Number(v).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ms';
  const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const store = {
    get: (k, d) => { try { const v = localStorage.getItem('mon.' + k); return v === null ? d : JSON.parse(v); } catch { return d; } },
    set: (k, v) => { try { localStorage.setItem('mon.' + k, JSON.stringify(v)); } catch { /* abaikan */ } },
  };

  const state = {
    f: 'semua', halaman: '', q: '', limit: 100,
    sortKey: 'id', sortDir: -1,
    live: store.get('live', false), interval: store.get('interval', 5000), scale: store.get('scale', 'linear'),
    maxId: null, data: null, timer: null, loading: false,
  };

  // ---------------------------------------------------------------- util UI
  function toast(msg, type = 'ok') {
    const color = type === 'err' ? '#b91c1c' : type === 'warn' ? C.off : C.on;
    const el = document.createElement('div');
    el.className = 'toast align-items-center border-0 shadow';
    el.style.borderLeft = `4px solid ${color}`;
    el.innerHTML = `<div class="d-flex"><div class="toast-body">${msg}</div><button type="button" class="btn-close me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    $('#toasts').appendChild(el);
    const t = new bootstrap.Toast(el, { delay: 3500 });
    el.addEventListener('hidden.bs.toast', () => el.remove());
    t.show();
  }

  function tween(el, to, fmt) {
    const from = Number(el.dataset.v || 0);
    el.dataset.v = to;
    if (!isFinite(to)) { el.textContent = '–'; return; }
    const t0 = performance.now(), dur = 600;
    const step = now => {
      const p = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - p, 3);
      el.textContent = fmt(from + (to - from) * e);
      if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
  }

  async function getJSON(params) {
    const r = await fetch(API + '?' + new URLSearchParams(params), { headers: { Accept: 'application/json' } });
    return r.json();
  }
  async function postJSON(action, extra = {}) {
    const body = new URLSearchParams({ action, csrf, ...extra });
    const r = await fetch(API, { method: 'POST', body });
    return r.json();
  }

  // ---------------------------------------------------------------- grafik
  Chart.defaults.font.family = "'Plus Jakarta Sans', system-ui, sans-serif";
  Chart.defaults.color = C.muted;
  Chart.defaults.plugins.tooltip.backgroundColor = 'rgba(30,27,46,.92)';
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.cornerRadius = 10;

  const timeline = new Chart($('#chTimeline'), {
    type: 'line',
    data: { labels: [], datasets: [
      { label: 'Index ON', data: [], borderColor: C.on, backgroundColor: C.on, showLine: false, pointRadius: 3.5, pointHoverRadius: 6 },
      { label: 'Index OFF', data: [], borderColor: C.off, backgroundColor: C.off, showLine: false, pointRadius: 3.5, pointHoverRadius: 6 },
      { label: `Batas lambat (${SLOW} ms)`, data: [], borderColor: 'rgba(185,28,28,.45)', borderDash: [6, 5], borderWidth: 1.5, pointRadius: 0, pointHoverRadius: 0, fill: false },
    ] },
    options: {
      responsive: true, maintainAspectRatio: false, animation: { duration: 400 },
      interaction: { mode: 'nearest', intersect: true },
      scales: {
        x: { grid: { display: false }, ticks: { maxTicksLimit: 8 } },
        y: { type: state.scale, grid: { color: C.grid }, title: { display: true, text: 'ms' }, beginAtZero: true },
      },
      plugins: {
        legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8 } },
        tooltip: {
          filter: i => i.datasetIndex < 2,
          callbacks: {
            title: items => { const r = state.data?.timeline[items[0].dataIndex]; return r ? `${r.halaman} · ${r.waktu.slice(11, 19)}` : ''; },
            label: i => ` ${i.dataset.label}: ${ms(i.raw)}`,
          },
        },
      },
      onClick: (e, els) => { const el = els.find(x => x.datasetIndex < 2); if (el) openDetail(state.data.timeline[el.index].id); },
    },
  });

  const DIST_LABELS = ['< 1', '1–5', '5–20', '20–50', '50–100', '100–500', '≥ 500'];
  const dist = new Chart($('#chDist'), {
    type: 'bar',
    data: { labels: DIST_LABELS, datasets: [
      { label: 'ON', data: [], backgroundColor: C.on, borderRadius: 4 },
      { label: 'OFF', data: [], backgroundColor: C.off, borderRadius: 4 },
    ] },
    options: {
      responsive: true, maintainAspectRatio: false, animation: { duration: 400 },
      scales: { x: { grid: { display: false }, ticks: { font: { size: 10 } }, title: { display: false } }, y: { display: false } },
      plugins: { legend: { display: false }, tooltip: { callbacks: { title: i => i[0].label + ' ms', label: i => ` ${i.dataset.label}: ${nf.format(i.raw)} query` } } },
    },
  });

  const pages = new Chart($('#chPages'), {
    type: 'bar',
    data: { labels: [], datasets: [
      { label: 'Index ON', data: [], backgroundColor: C.on, borderRadius: 6, maxBarThickness: 28 },
      { label: 'Index OFF', data: [], backgroundColor: C.off, borderRadius: 6, maxBarThickness: 28 },
    ] },
    options: {
      responsive: true, maintainAspectRatio: false, animation: { duration: 400 },
      scales: { x: { grid: { display: false } }, y: { grid: { color: C.grid }, title: { display: true, text: 'rata-rata ms' }, beginAtZero: true } },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: {
          label: i => ` ${i.dataset.label}: ${ms(i.raw)}`,
          afterBody: items => {
            const p = state.data?.by_page[items[0].dataIndex];
            if (!p) return '';
            const lines = [`Query: ${nf.format(p.n_on)} ON · ${nf.format(p.n_off)} OFF`];
            if (p.avg_on && p.avg_off) lines.push(`Index ${(p.avg_off / p.avg_on).toFixed(1)}× lebih cepat`);
            return lines;
          },
        } },
      },
      onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
      onClick: (e, els) => {
        if (!els.length) return;
        const h = state.data.by_page[els[0].index].halaman;
        setPage(state.halaman === h ? '' : h);
        $('#logTable').scrollIntoView({ behavior: 'smooth', block: 'start' });
      },
    },
  });

  // ---------------------------------------------------------------- render
  function render(d) {
    state.data = d;
    $('#notReady').classList.toggle('d-none', d.ready !== false);
    if (!d.ok) { if (d.ready !== false) toast(esc(d.error || 'Gagal memuat data'), 'err'); return; }

    $('#curMode').textContent = d.mode === 'ON' ? 'Index ON' : 'Index OFF';
    $('#updatedAt').textContent = d.now;

    const s = d.summary, on = d.by_mode.ON, off = d.by_mode.OFF;
    const kpi = k => $(`[data-kpi="${k}"]`);
    tween(kpi('total'), Number(s.total), v => nf.format(Math.round(v)));
    kpi('total_hint').textContent = `${nf.format(on?.n ?? 0)} ON · ${nf.format(off?.n ?? 0)} OFF`;
    on ? tween(kpi('on'), Number(on.avg_ms), ms) : (kpi('on').textContent = '–');
    off ? tween(kpi('off'), Number(off.avg_ms), ms) : (kpi('off').textContent = '–');
    kpi('on_hint').textContent = on ? `maks ${ms(on.max_ms)}` : 'belum ada data';
    kpi('off_hint').textContent = off ? `maks ${ms(off.max_ms)}` : 'belum ada data';
    tween(kpi('max'), Number(s.max_ms), ms);
    tween(kpi('slow'), Number(s.lambat), v => nf.format(Math.round(v)));
    kpi('slow_hint').textContent = `${nf.format(on?.lambat ?? 0)} saat ON · ${nf.format(off?.lambat ?? 0)} saat OFF`;

    // perbandingan ON vs OFF
    const aOn = on ? Number(on.avg_ms) : null, aOff = off ? Number(off.avg_ms) : null;
    const mx = Math.max(aOn || 0, aOff || 0, 0.01);
    $('#modeBars').innerHTML = [['ON', aOn, on, ''], ['OFF', aOff, off, 'warm']].map(([m, v, row, cls]) => `
      <div class="mb-3">
        <div class="d-flex justify-content-between small">
          <span><span class="chip chip-${m}">Index ${m}</span> <span class="text-secondary">${nf.format(row?.n ?? 0)} query</span></span>
          <span class="mono">${ms(v)}</span>
        </div>
        <div class="bar mt-1 ${cls}"><span style="width:${v ? Math.max(1.5, v / mx * 100) : 0}%"></span></div>
      </div>`).join('');
    if (aOn && aOff) {
      const x = aOff / aOn;
      $('#speedup').textContent = (x >= 1 ? x : 1 / x).toFixed(1) + '×';
      $('#speedup').style.color = x >= 1 ? C.on : C.off;
      $('#speedupText').innerHTML = x >= 1
        ? `Rata-rata query <b>dengan index</b> lebih cepat dibanding tanpa index`
        : `Rata-rata query <b>tanpa index</b> justru lebih cepat — jumlah sampel mungkin belum seimbang`;
    } else {
      $('#speedup').textContent = '–';
      $('#speedupText').textContent = 'Buka halaman dengan mode ON lalu OFF, atau jalankan uji banding.';
    }

    // timeline
    timeline.data.labels = d.timeline.map(r => r.waktu.slice(11, 19));
    timeline.data.datasets[0].data = d.timeline.map(r => r.mode_index === 'ON' ? Number(r.durasi_ms) : null);
    timeline.data.datasets[1].data = d.timeline.map(r => r.mode_index === 'OFF' ? Number(r.durasi_ms) : null);
    timeline.data.datasets[2].data = d.timeline.map(() => SLOW);
    timeline.update();

    // sebaran
    const distOf = m => { const r = d.dist.find(x => x.mode_index === m); return r ? [0, 1, 2, 3, 4, 5, 6].map(i => Number(r['b' + i])) : DIST_LABELS.map(() => 0); };
    dist.data.datasets[0].data = distOf('ON');
    dist.data.datasets[1].data = distOf('OFF');
    dist.update();

    // per halaman
    pages.data.labels = d.by_page.map(p => p.halaman.replace('.php', ''));
    pages.data.datasets[0].data = d.by_page.map(p => p.avg_on === null ? null : Number(p.avg_on));
    pages.data.datasets[1].data = d.by_page.map(p => p.avg_off === null ? null : Number(p.avg_off));
    pages.data.datasets.forEach(ds => {
      ds.backgroundColor = d.by_page.map(p => !state.halaman || p.halaman === state.halaman ? (ds.label.endsWith('ON') ? C.on : C.off) : (ds.label.endsWith('ON') ? 'rgba(109,40,217,.2)' : 'rgba(217,119,6,.2)'));
    });
    pages.update();

    // pilihan halaman
    const sel = $('#pageSel');
    const opts = ['', ...d.by_page.map(p => p.halaman)];
    if (state.halaman && !opts.includes(state.halaman)) opts.push(state.halaman);
    sel.innerHTML = opts.map(h => `<option value="${esc(h)}" ${h === state.halaman ? 'selected' : ''}>${h ? esc(h) : 'Semua halaman'}</option>`).join('');

    renderTable();
    state.maxId = Number(s.max_id);
  }

  function renderTable() {
    const d = state.data;
    if (!d?.logs) return;
    const k = state.sortKey, dir = state.sortDir;
    const num = ['id', 'durasi_ms', 'jumlah_baris'].includes(k);
    const logs = [...d.logs].sort((a, b) => (num ? Number(a[k]) - Number(b[k]) : String(a[k]).localeCompare(String(b[k]))) * dir);
    const maxDur = Math.max(...logs.map(l => Number(l.durasi_ms)), 1);
    const prev = state.maxId;

    $('#logCount').textContent = `· ${nf.format(logs.length)} dari ${nf.format(d.matched)} cocok`;
    $('#logBody').innerHTML = logs.length ? logs.map(l => {
      const dur = Number(l.durasi_ms), isSlow = dur >= SLOW, isNew = prev !== null && Number(l.id) > prev;
      return `<tr data-id="${l.id}" class="${isSlow ? 'row-slow' : ''} ${isNew ? 'flash-new' : ''}">
        <td class="mono small">${esc(l.waktu.slice(11, 23))}</td>
        <td>${esc(l.halaman)}</td>
        <td><b class="${isSlow ? 'warm-text' : (l.mode_index === 'ON' ? 'grad-text' : '')}">${ms(dur)}</b>
            <div class="dur-bar ${l.mode_index === 'OFF' ? 'off' : ''}"><span style="width:${Math.max(2, dur / maxDur * 100)}%"></span></div></td>
        <td class="mono">${nf.format(l.jumlah_baris)}</td>
        <td><span class="chip chip-${l.mode_index}">${l.mode_index}</span></td>
        <td class="mono small text-secondary">${esc(l.ip)}</td>
        <td><div class="sql-short" title="${esc(l.sql_text)}">${esc(l.sql_text)}</div></td>
      </tr>`;
    }).join('') : `<tr><td colspan="7" class="text-center text-secondary py-5">Belum ada log yang cocok dengan filter.</td></tr>`;

    $$('#logTable th[data-sort]').forEach(th => {
      const on = th.dataset.sort === k;
      th.classList.toggle('sorted', on);
      th.querySelector('.arr').textContent = on ? (dir === 1 ? '▲' : '▼') : '▲▼';
    });
  }

  // ---------------------------------------------------------------- data
  async function load() {
    if (state.loading) return;
    state.loading = true;
    $('#btnRefresh').disabled = true;
    try {
      render(await getJSON({ action: 'data', f: state.f, halaman: state.halaman, q: state.q, limit: state.limit }));
    } catch (e) {
      toast('Gagal menghubungi server: ' + esc(e.message), 'err');
    } finally {
      state.loading = false;
      $('#btnRefresh').disabled = false;
    }
  }

  function setPage(h) { state.halaman = h; load(); }

  // ---------------------------------------------------------------- live refresh
  function applyLive() {
    clearInterval(state.timer);
    $('#liveToggle').checked = state.live;
    $('#interval').value = String(state.interval);
    $('#liveDot').classList.toggle('on', state.live);
    $('#liveText').textContent = state.live ? `Live · tiap ${state.interval / 1000} dtk` : 'Live nonaktif';
    if (state.live) state.timer = setInterval(() => { if (!document.hidden) load(); }, state.interval);
  }

  // ---------------------------------------------------------------- detail + EXPLAIN
  const offcanvas = new bootstrap.Offcanvas('#detail');
  async function openDetail(id) {
    $('#detailTitle').textContent = `Log #${id}`;
    $('#detailBody').innerHTML = '<div class="skeleton mb-2"></div><div class="skeleton mb-2" style="width:70%"></div><div class="skeleton" style="width:85%"></div>';
    offcanvas.show();
    let d;
    try { d = await getJSON({ action: 'explain', id }); } catch (e) { d = { ok: false, error: e.message }; }
    if (!d.ok) { $('#detailBody').innerHTML = `<div class="alert alert-danger">${esc(d.error)}</div>`; return; }
    const l = d.log, slow = Number(l.durasi_ms) >= SLOW;
    const info = [
      ['Waktu', l.waktu], ['Halaman', l.halaman], ['Durasi', `<b class="${slow ? 'warm-text' : 'grad-text'}">${ms(l.durasi_ms)}</b>`],
      ['Baris', nf.format(l.jumlah_baris)], ['Mode index', `<span class="chip chip-${l.mode_index}">${l.mode_index}</span>`], ['IP', `<span class="mono">${esc(l.ip)}</span>`],
    ];
    const planHtml = (d.plans || []).map(p => {
      if (p.error) return `<div class="mb-3"><div class="fw-semibold small mb-1">${esc(p.label)}</div><div class="alert alert-warning small mb-0">${esc(p.error)}</div></div>`;
      const cols = ['table', 'type', 'possible_keys', 'key', 'rows', 'filtered', 'Extra'];
      const full = p.rows.some(r => r.type === 'ALL');
      const est = p.rows.reduce((a, r) => a + Number(r.rows || 0), 0);
      return `<div class="glass p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
          <div class="fw-bold small">${esc(p.label)}</div>
          <span class="chip ${full ? 'chip-OFF' : 'chip-ON'}">${full ? 'Full table scan' : 'Memakai index'} · ±${nf.format(est)} baris dibaca</span>
        </div>
        <div class="table-responsive"><table class="table table-sm plan-table mb-2">
          <thead><tr>${cols.map(c => `<th>${c}</th>`).join('')}</tr></thead>
          <tbody>${p.rows.map(r => `<tr>${cols.map(c => {
            const v = r[c] ?? '–';
            const hl = (c === 'type' && v === 'ALL') ? 'warm-text fw-bold' : (c === 'key' && v !== '–') ? 'grad-text fw-bold' : '';
            return `<td class="${hl}">${esc(v)}</td>`;
          }).join('')}</tr>`).join('')}</tbody>
        </table></div>
        <pre class="sql">${esc(p.sql)}</pre>
      </div>`;
    }).join('');
    $('#detailBody').innerHTML = `
      <div class="row g-2 mb-3">${info.map(([k, v]) => `<div class="col-6 col-sm-4"><div class="glass p-2 h-100"><div class="stat-label" style="font-size:.66rem">${k}</div><div class="small fw-semibold">${v}</div></div></div>`).join('')}</div>
      <div class="d-flex justify-content-between align-items-center mb-1"><div class="fw-bold small">SQL</div><button class="btn btn-sm btn-glass py-0" id="copySql">Salin</button></div>
      <pre class="sql mb-2">${esc(l.sql_text)}</pre>
      ${l.params && l.params !== '[]' ? `<div class="small mb-3">Parameter: <code>${esc(l.params)}</code></div>` : '<div class="mb-3"></div>'}
      <div class="fw-bold mb-2">EXPLAIN · dengan vs tanpa index</div>
      ${d.note ? `<div class="text-secondary small">${esc(d.note)}</div>` : planHtml}
      <div class="small text-secondary">Perhatikan kolom <b>type</b> (<code>ALL</code> = membaca seluruh tabel) dan <b>rows</b> (perkiraan baris yang dibaca MySQL).</div>`;
    $('#copySql').addEventListener('click', () => {
      navigator.clipboard?.writeText(l.sql_text).then(() => toast('SQL disalin ke clipboard'), () => toast('Gagal menyalin', 'err'));
    });
  }

  // ---------------------------------------------------------------- uji banding
  async function runBench() {
    const btn = $('#btnBench'), rounds = $('#rounds').value;
    btn.disabled = true;
    const label = btn.textContent;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Menjalankan…';
    $('#benchMeta').textContent = 'sedang berjalan…';
    try {
      const d = await postJSON('benchmark', { rounds });
      if (!d.ok) throw new Error(d.error || 'gagal');
      const mx = Math.max(...d.results.flatMap(r => [r.on_ms, r.off_ms]), 0.01);
      const totOn = d.results.reduce((a, r) => a + r.on_ms, 0), totOff = d.results.reduce((a, r) => a + r.off_ms, 0);
      $('#benchMeta').innerHTML = `${d.rounds} putaran · total <b class="grad-text">${ms(totOn)}</b> vs <b class="warm-text">${ms(totOff)}</b>`;
      $('#benchBox').innerHTML = d.results.map(r => {
        const x = r.on_ms > 0 ? r.off_ms / r.on_ms : 0;
        return `<div class="mb-3">
          <div class="d-flex justify-content-between align-items-baseline small">
            <span class="fw-semibold">${esc(r.judul)} <code class="ms-1">${esc(r.index)}</code></span>
            <b style="color:${x >= 1 ? C.on : C.off}">${x.toFixed(1)}×</b>
          </div>
          <div class="d-flex align-items-center gap-2 mt-1"><div class="bar flex-grow-1"><span style="width:${Math.max(1, r.on_ms / mx * 100)}%"></span></div><span class="mono small text-end" style="width:84px">${ms(r.on_ms)}</span></div>
          <div class="d-flex align-items-center gap-2 mt-1"><div class="bar warm flex-grow-1"><span style="width:${Math.max(1, r.off_ms / mx * 100)}%"></span></div><span class="mono small text-end" style="width:84px">${ms(r.off_ms)}</span></div>
        </div>`;
      }).join('');
      toast(`Uji banding selesai — index rata-rata <b>${(totOff / Math.max(totOn, 0.01)).toFixed(1)}×</b> lebih cepat`);
      await load();
    } catch (e) {
      $('#benchMeta').textContent = 'gagal';
      toast('Uji banding gagal: ' + esc(e.message), 'err');
    } finally {
      btn.disabled = false;
      btn.textContent = label;
    }
  }

  // ---------------------------------------------------------------- export CSV
  function exportCsv() {
    const logs = state.data?.logs || [];
    if (!logs.length) return toast('Tidak ada log untuk diekspor', 'warn');
    const cols = ['id', 'waktu', 'halaman', 'durasi_ms', 'jumlah_baris', 'mode_index', 'ip', 'sql_text', 'params'];
    const q = v => `"${String(v ?? '').replace(/"/g, '""')}"`;
    const csv = [cols.join(','), ...logs.map(l => cols.map(c => q(l[c])).join(','))].join('\r\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob(['﻿' + csv], { type: 'text/csv;charset=utf-8' }));
    a.download = `query_log_${new Date().toISOString().slice(0, 19).replace(/[:T]/g, '-')}.csv`;
    a.click();
    URL.revokeObjectURL(a.href);
    toast(`${nf.format(logs.length)} baris diekspor`);
  }

  // ---------------------------------------------------------------- event
  $('#liveToggle').addEventListener('change', e => { state.live = e.target.checked; store.set('live', state.live); applyLive(); if (state.live) load(); });
  $('#interval').addEventListener('change', e => { state.interval = Number(e.target.value); store.set('interval', state.interval); applyLive(); });
  $('#btnRefresh').addEventListener('click', load);
  $('#btnBench').addEventListener('click', runBench);
  $('#btnExport').addEventListener('click', exportCsv);
  $('#btnClear').addEventListener('click', async () => {
    const d = await postJSON('clear').catch(e => ({ ok: false, error: e.message }));
    bootstrap.Modal.getInstance('#clearModal')?.hide();
    if (d.ok) { state.maxId = null; toast('Log query dikosongkan'); load(); } else toast(esc(d.error), 'err');
  });

  $$('#modeSeg button').forEach(b => b.addEventListener('click', () => {
    $$('#modeSeg button').forEach(x => x.classList.toggle('active', x === b));
    state.f = b.dataset.v; load();
  }));
  $$('#scaleSeg button').forEach(b => {
    b.classList.toggle('active', b.dataset.v === state.scale);
    b.addEventListener('click', () => {
      $$('#scaleSeg button').forEach(x => x.classList.toggle('active', x === b));
      state.scale = b.dataset.v; store.set('scale', state.scale);
      timeline.options.scales.y.type = state.scale;
      timeline.options.scales.y.beginAtZero = state.scale === 'linear';
      timeline.update();
    });
  });
  $('#pageSel').addEventListener('change', e => setPage(e.target.value));
  $('#limitSel').addEventListener('change', e => { state.limit = Number(e.target.value); load(); });
  let debounce;
  $('#search').addEventListener('input', e => { clearTimeout(debounce); debounce = setTimeout(() => { state.q = e.target.value.trim(); load(); }, 300); });

  $$('#logTable th[data-sort]').forEach(th => th.addEventListener('click', () => {
    const k = th.dataset.sort;
    state.sortDir = state.sortKey === k ? -state.sortDir : (k === 'halaman' || k === 'mode_index' ? 1 : -1);
    state.sortKey = k;
    renderTable();
  }));
  $('#logBody').addEventListener('click', e => { const tr = e.target.closest('tr[data-id]'); if (tr) openDetail(tr.dataset.id); });

  // pintasan keyboard: R = refresh, L = live, / = cari
  document.addEventListener('keydown', e => {
    if (e.target.matches('input, select, textarea') || e.ctrlKey || e.metaKey || e.altKey) return;
    if (e.key === 'r') load();
    if (e.key === 'l') $('#liveToggle').click();
    if (e.key === '/') { e.preventDefault(); $('#search').focus(); }
  });
  document.addEventListener('visibilitychange', () => { if (!document.hidden && state.live) load(); });

  if (state.scale !== 'linear') { timeline.options.scales.y.type = state.scale; timeline.options.scales.y.beginAtZero = false; }
  applyLive();
  load();
})();

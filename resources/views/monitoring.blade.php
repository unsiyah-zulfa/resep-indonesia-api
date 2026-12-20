<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>resep-indonesia-api – Monitoring</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,400..800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        :root {
            --bg: #f3f5f7; --surface: #ffffff; --head: #f7f8fa;
            --ink: #1a2330; --muted: #5f6b78; --rule: #dde2e7;
            --blue: #2f6fd6; --blue-soft: #9cc0f0;
            --good: #2e7d4f; --good-bg: #e4f2e9;
            --warn: #b7791f; --warn-bg: #fbf0dc;
            --bad:  #c0392b; --bad-bg:  #fbe5e2;
            --empty: #e6e9ed;
        }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink);
               font-family: "Archivo", system-ui, sans-serif; font-size: 14px; line-height: 1.45;
               font-variant-numeric: tabular-nums; }
        .wrap { max-width: 1240px; margin: 0 auto; padding: 24px 24px 56px; }
        .good { color: var(--good); } .warn { color: var(--warn); } .bad { color: var(--bad); }

        /* Header */
        .top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 14px;
               padding-bottom: 18px; border-bottom: 1px solid var(--rule); }
        .title { display: flex; align-items: center; gap: 10px; }
        .dot { width: 11px; height: 11px; border-radius: 50%; background: var(--empty); }
        .dot.good { background: var(--good); } .dot.warn { background: var(--warn); } .dot.bad { background: var(--bad); }
        h1 { margin: 0; font-size: 24px; font-weight: 700; font-stretch: 112%; }
        .right { display: flex; align-items: center; gap: 18px; }
        .clock-box { text-align: right; line-height: 1.2; }
        .clock { font-size: 22px; font-weight: 650; font-stretch: 80%; }
        .next { font-size: 12px; color: var(--muted); }
        .range { display: inline-flex; border: 1px solid var(--rule); border-radius: 6px; overflow: hidden; background: var(--surface); }
        .range button { font: inherit; font-size: 13px; font-weight: 500; border: 0; background: none;
                        padding: 7px 14px; color: var(--muted); cursor: pointer; }
        .range button + button { border-left: 1px solid var(--rule); }
        .range button[aria-pressed="true"] { background: var(--blue); color: #fff; }
        .range button:focus-visible, .seg button:focus-visible { outline: 2px solid var(--blue); outline-offset: -2px; }

        .status { margin: 16px 0; font-size: 16px; font-weight: 650; }
        .status span { font-weight: 400; color: var(--ink); }

        /* Panel */
        .panel { background: var(--surface); border: 1px solid var(--rule); border-radius: 6px; margin-bottom: 16px; overflow: hidden; }
        .p-head { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;
                  padding: 10px 16px; background: var(--head); border-bottom: 1px solid var(--rule); }
        .p-head h2 { margin: 0; font-size: 15px; font-weight: 650; }
        .p-body { padding: 14px 16px; }
        .legend { display: flex; flex-wrap: wrap; gap: 14px; font-size: 12.5px; color: var(--muted); }
        .legend i { display: inline-block; width: 9px; height: 9px; border-radius: 50%; margin-right: 5px; vertical-align: -1px; }
        .legend i.dash { width: 14px; height: 0; border-radius: 0; border-top: 2px dashed #9aa5b1; vertical-align: 3px; }

        /* Health strip */
        .strip { display: flex; gap: 3px; height: 30px; }
        .strip span { flex: 1; border-radius: 2px; background: var(--empty); min-width: 3px; }
        .strip span.good { background: #4caf74; } .strip span.warn { background: #e0a73a; } .strip span.bad { background: #d9534f; }
        .strip-axis { display: flex; justify-content: space-between; margin-top: 6px; font-size: 12px; color: var(--muted); }

        /* KPI */
        .kpis { display: grid; grid-template-columns: repeat(4, 1fr); }
        .kpi { padding: 16px 20px; }
        .kpi + .kpi { border-left: 1px solid var(--rule); }
        .k-head { display: flex; justify-content: space-between; font-size: 13.5px; font-weight: 600; }
        .k-state { font-size: 12.5px; font-weight: 600; }
        .k-note { font-weight: 500; color: var(--muted); margin-left: 6px; }
        .k-val { font-size: 40px; font-weight: 700; font-stretch: 72%; line-height: 1.1; margin: 6px 0 10px; }
        .k-val small { font-size: 18px; font-weight: 500; font-stretch: 100%; color: var(--muted); margin-left: 3px; }
        .k-sub { display: grid; grid-template-columns: auto auto; justify-content: space-between;
                 row-gap: 3px; font-size: 12.5px; color: var(--muted); }
        .k-sub b { font-weight: 600; color: var(--ink); text-align: right; }

        /* Grafik */
        .charts { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .charts .panel { margin-bottom: 0; }
        .charts + .panel { margin-top: 16px; }
        .chart { position: relative; height: 210px; }

        /* Tabel */
        .seg { display: inline-flex; border: 1px solid var(--rule); border-radius: 5px; overflow: hidden; }
        .seg button { font: inherit; font-size: 12.5px; border: 0; background: var(--surface); padding: 4px 11px; color: var(--muted); cursor: pointer; }
        .seg button + button { border-left: 1px solid var(--rule); }
        .seg button[aria-pressed="true"] { background: var(--blue); color: #fff; }
        .t-scroll { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 9px 16px; text-align: left; border-bottom: 1px solid var(--rule); white-space: nowrap; }
        tr:last-child td { border-bottom: 0; }
        th { font-size: 12.5px; font-weight: 500; color: var(--muted); }
        .num { text-align: right; }
        .path { font-family: ui-monospace, Consolas, monospace; font-size: 13px; }
        .rid { font-family: ui-monospace, Consolas, monospace; font-size: 12px; color: var(--muted); }
        .m { display: inline-block; min-width: 56px; text-align: center; font-size: 11.5px; font-weight: 700;
             padding: 2px 0; border-radius: 4px; border: 1px solid; }
        .m.GET    { color: #2f6fd6; background: #eef4fd; border-color: #c9daf5; }
        .m.POST   { color: #2e7d4f; background: #e9f5ee; border-color: #c4e2cf; }
        .m.PUT, .m.PATCH { color: #a1661a; background: #fbf3e4; border-color: #efd9b0; }
        .m.DELETE { color: #c0392b; background: #fcebe9; border-color: #f2c7c1; }
        .chip { display: inline-block; padding: 1px 8px; border-radius: 4px; font-size: 12.5px; font-weight: 600; }
        .chip.good { color: var(--good); background: var(--good-bg); }
        .chip.warn { color: var(--warn); background: var(--warn-bg); }
        .chip.bad  { color: var(--bad);  background: var(--bad-bg); }
        .code { font-weight: 700; }
        .empty { color: var(--muted); padding: 18px 16px; }

        @media (max-width: 900px) {
            .kpis { grid-template-columns: repeat(2, 1fr); }
            .kpi:nth-child(3) { border-left: 0; }
            .kpi:nth-child(n+3) { border-top: 1px solid var(--rule); }
            .charts { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<div class="wrap">

    <!-- Header -->
    <div class="top">
        <div class="title">
            <span class="dot" id="dot"></span>
            <h1>resep-indonesia-api</h1>
        </div>
        <div class="right">
            <div class="clock-box">
                <div class="clock" id="clock">--:--:--</div>
                <div class="next" id="next">memuat…</div>
            </div>
            <div class="range" role="group" aria-label="Rentang waktu">
                <button data-min="15">15 mnt</button>
                <button data-min="60" aria-pressed="true">1 jam</button>
                <button data-min="360">6 jam</button>
                <button data-min="1440">24 jam</button>
            </div>
        </div>
    </div>

    <p class="status" id="status">Memuat data…</p>

    <!-- Health strip -->
    <section class="panel">
        <div class="p-head">
            <h2>Health</h2>
            <div class="legend">
                <span><i style="background:#4caf74"></i>Normal</span>
                <span><i style="background:#e0a73a"></i>Waspada</span>
                <span><i style="background:#d9534f"></i>Error tinggi</span>
                <span><i style="background:#e6e9ed"></i>Tidak ada request</span>
            </div>
        </div>
        <div class="p-body">
            <div class="strip" id="strip"></div>
            <div class="strip-axis"><span id="stripStart"></span><span id="stripEnd"></span></div>
        </div>
    </section>

    <!-- KPI -->
    <section class="panel kpis">
        <div class="kpi">
            <div class="k-head"><span>Traffic</span><span class="k-state" id="trState"></span></div>
            <div class="k-val" id="trVal">–</div><div class="k-sub" id="trSub"></div>
        </div>
        <div class="kpi">
            <div class="k-head"><span>Latency<span class="k-note">p95</span></span><span class="k-state" id="latState"></span></div>
            <div class="k-val" id="latVal">–</div><div class="k-sub" id="latSub"></div>
        </div>
        <div class="kpi">
            <div class="k-head"><span>Error rate</span><span class="k-state" id="errState"></span></div>
            <div class="k-val" id="errVal">–</div><div class="k-sub" id="errSub"></div>
        </div>
        <div class="kpi">
            <div class="k-head"><span>Saturation</span><span class="k-state" id="satState"></span></div>
            <div class="k-val" id="satVal">–</div><div class="k-sub" id="satSub"></div>
        </div>
    </section>

    <!-- Grafik -->
    <div class="charts">
        <section class="panel">
            <div class="p-head"><h2>Traffic</h2>
                <div class="legend"><span><i style="background:#2f6fd6"></i>Request</span></div></div>
            <div class="p-body"><div class="chart"><canvas id="cTr"></canvas></div></div>
        </section>
        <section class="panel">
            <div class="p-head"><h2>Latency</h2>
                <div class="legend"><span><i style="background:#2f6fd6"></i>p95</span><span><i style="background:#9cc0f0"></i>Rata-rata</span><span><i class="dash"></i>Batas lambat</span></div></div>
            <div class="p-body"><div class="chart"><canvas id="cLat"></canvas></div></div>
        </section>
        <section class="panel">
            <div class="p-head"><h2>Errors</h2>
                <div class="legend"><span><i style="background:#e0a73a"></i>4xx</span><span><i style="background:#d9534f"></i>5xx</span></div></div>
            <div class="p-body"><div class="chart"><canvas id="cErr"></canvas></div></div>
        </section>
        <section class="panel">
            <div class="p-head"><h2>Saturation</h2>
                <div class="legend"><span><i style="background:#2f6fd6"></i>Memori (MB)</span><span><i style="background:#9aa5b1"></i>Waktu DB (ms)</span></div></div>
            <div class="p-body"><div class="chart"><canvas id="cSat"></canvas></div></div>
        </section>
    </div>

    <!-- Endpoint -->
    <section class="panel">
        <div class="p-head"><h2>Endpoint</h2>
            <div class="seg" role="group" aria-label="Urutkan endpoint">
                <button data-sort="requests" aria-pressed="true">Request</button>
                <button data-sort="avg_ms">Latency</button>
                <button data-sort="errors_5xx">Errors</button>
            </div>
        </div>
        <div class="t-scroll"><table id="tEndpoints"></table></div>
    </section>

    <!-- Log -->
    <section class="panel">
        <div class="p-head"><h2>Log request terbaru</h2>
            <div class="legend"><span class="path">storage/logs/api-monitoring-*.log</span></div></div>
        <div class="t-scroll"><table id="tLog"></table></div>
    </section>
</div>

<script>
const $ = id => document.getElementById(id);
const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
const fmt = (n, d = 0) => (n === null || n === undefined) ? '–'
    : Number(n).toLocaleString('id-ID', { maximumFractionDigits: d });

const COLOR = { blue: '#2f6fd6', blueSoft: '#9cc0f0', gray: '#9aa5b1', warn: '#e0a73a', bad: '#d9534f', grid: '#eceff2' };
const STATE = { good: 'Normal', warn: 'Waspada', bad: 'Bermasalah' };
const RANK  = { good: 0, warn: 1, bad: 2 };
const STATUS_TEXT = {
    200: 'OK', 201: 'Created', 400: 'Bad Request', 401: 'Unauthorized', 403: 'Forbidden',
    404: 'Not Found', 405: 'Method Not Allowed', 422: 'Unprocessable Content', 429: 'Too Many Requests',
    500: 'Internal Server Error', 502: 'Bad Gateway', 503: 'Service Unavailable', 504: 'Gateway Timeout',
};
const REFRESH_SECONDS = 10;
let minutes = 60, sortBy = 'requests', lastData = null, countdown = REFRESH_SECONDS;

// ---------- Grafik ----------
Chart.defaults.font.family = '"Archivo", system-ui, sans-serif';
Chart.defaults.font.size = 11.5;
Chart.defaults.color = '#5f6b78';
const charts = {};

function makeChart(id, type, datasets, { stacked = false, rightAxis = false } = {}) {
    const scales = {
        x: { stacked, grid: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
        y: { stacked, beginAtZero: true, grid: { color: COLOR.grid }, border: { display: false }, ticks: { maxTicksLimit: 5 } },
    };
    if (rightAxis) {
        scales.y1 = { beginAtZero: true, position: 'right', grid: { display: false }, border: { display: false }, ticks: { maxTicksLimit: 5 } };
    }
    charts[id] = new Chart($(id), {
        type,
        data: { labels: [], datasets },
        options: {
            animation: false,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: c => `${c.dataset.label}: ${fmt(c.parsed.y, 1)} ${c.dataset.unit ?? ''}` } },
            },
            scales,
        },
    });
}
function setChart(id, labels, ...series) {
    const c = charts[id];
    c.data.labels = labels;
    series.forEach((s, i) => c.data.datasets[i].data = s);
    c.update();
}
const line = (label, color, unit, extra = {}) =>
    ({ label, unit, data: [], borderColor: color, backgroundColor: color, borderWidth: 2, pointRadius: 2, spanGaps: false, ...extra });

makeChart('cTr', 'bar', [{ label: 'Request', data: [], backgroundColor: COLOR.blue, borderRadius: 2 }]);
makeChart('cLat', 'line', [
    line('p95', COLOR.blue, 'ms'),
    line('Rata-rata', COLOR.blueSoft, 'ms'),
    line('Batas lambat', COLOR.gray, 'ms', { borderDash: [5, 4], borderWidth: 1.5, pointRadius: 0 }),
]);
makeChart('cErr', 'bar', [
    { label: '4xx', data: [], backgroundColor: COLOR.warn, borderRadius: 2 },
    { label: '5xx', data: [], backgroundColor: COLOR.bad, borderRadius: 2 },
], { stacked: true });
makeChart('cSat', 'line', [
    line('Memori', COLOR.blue, 'MB', { yAxisID: 'y' }),
    line('Waktu DB', COLOR.gray, 'ms', { yAxisID: 'y1' }),
], { rightAxis: true });

// ---------- Helper ----------
const latLevel = (ms, t) => ms <= t.warn_latency_ms ? 'good' : ms <= t.slow_request_ms ? 'warn' : 'bad';
const chip = (ms, t) => `<span class="chip ${latLevel(ms, t)}">${fmt(ms)} ms</span>`;
const method = m => `<span class="m ${esc(m)}">${esc(m)}</span>`;

function setKpi(key, level, valueHtml, items) {
    $(key + 'State').className = 'k-state ' + (level ?? '');
    $(key + 'State').textContent = level ? STATE[level] : '';
    $(key + 'Val').innerHTML = valueHtml;
    $(key + 'Sub').innerHTML = items.map(([label, value]) => `<span>${label}</span><b>${value}</b>`).join('');
}

/** Warna kotak health: merah = error 5xx > batas, kuning = sedikit error 5xx / lambat */
function healthLevel(x, t) {
    if (x.requests === 0) return '';
    const rate5xx = x.errors_5xx / x.requests * 100;
    if (rate5xx > t.error_rate_percent) return 'bad';
    if (x.errors_5xx > 0 || x.p95_ms > t.slow_request_ms) return 'warn';
    return 'good';
}

// ---------- Render ----------
function render(d) {
    const t = d.thresholds, total = d.traffic.total_requests;
    const tl = d.timeline, labels = tl.map(x => x.time);

    // Health strip
    $('strip').innerHTML = tl.map(x => {
        const tip = x.requests === 0 ? `${x.time}: tidak ada request`
            : `${x.time}: ${x.requests} request, ${x.errors_5xx} error 5xx, p95 ${fmt(x.p95_ms)} ms`;
        return `<span class="${healthLevel(x, t)}" title="${tip}"></span>`;
    }).join('');
    $('stripStart').textContent = labels[0] ?? '';
    $('stripEnd').textContent = labels[labels.length - 1] ?? '';

    // Grafik
    setChart('cTr',  labels, tl.map(x => x.requests));
    setChart('cLat', labels, tl.map(x => x.p95_ms), tl.map(x => x.avg_ms), tl.map(() => t.slow_request_ms));
    setChart('cErr', labels, tl.map(x => x.errors_4xx), tl.map(x => x.errors_5xx));
    setChart('cSat', labels, tl.map(x => x.avg_memory_mb), tl.map(x => x.avg_db_ms));

    if (total === 0) {
        $('dot').className = 'dot';
        $('status').className = 'status';
        $('status').innerHTML = 'Belum ada request di rentang ini. <span>Jalankan php artisan monitoring:simulate atau pilih rentang lebih panjang.</span>';
        ['tr', 'lat', 'err', 'sat'].forEach(k => setKpi(k, null, '–', []));
        $('tEndpoints').innerHTML = '<tr><td class="empty">Belum ada data.</td></tr>';
        $('tLog').innerHTML = '<tr><td class="empty">Belum ada data.</td></tr>';
        return;
    }

    // Traffic
    const T = d.traffic;
    setKpi('tr', null, `${fmt(total)}<small>req</small>`, [
        ['Puncak', `${fmt(T.peak_per_minute)} req/mnt`],
        ['Menit aktif', fmt(T.active_minutes)],
    ]);

    // Latency
    const L = d.latency, latLvl = latLevel(L.p95_ms, t);
    setKpi('lat', latLvl, `${fmt(L.p95_ms)}<small>ms</small>`, [
        ['Rata-rata', `${fmt(L.avg_ms)} ms`],
        ['Terlama', `${fmt(L.max_ms)} ms`],
    ]);

    // Error rate
    const E = d.errors, rate = E.server_error_rate_percent;
    const errLvl = rate === 0 ? 'good' : rate <= t.error_rate_percent ? 'warn' : 'bad';
    setKpi('err', errLvl, `${fmt(rate, 2)}<small>%</small>`, [
        ['Error 5xx', fmt(E.server_5xx)],
        ['Error 4xx', fmt(E.client_4xx)],
    ]);

    // Saturation
    const S = d.saturation;
    const memPct = S.php_memory_limit_mb ? S.max_memory_mb / S.php_memory_limit_mb * 100 : null;
    let satLvl = 'good';
    if ((memPct ?? 0) >= 85 || S.avg_db_time_ms >= 500) satLvl = 'bad';
    else if ((memPct ?? 0) >= 60 || S.avg_db_time_ms >= 200) satLvl = 'warn';
    const satItems = [['Waktu DB', `${fmt(S.avg_db_time_ms, 1)} ms/req`]];
    if (memPct !== null) satItems.push(['Memori terpakai', `${fmt(memPct)}% dari ${fmt(S.php_memory_limit_mb)} MB`]);
    if (S.cpu_load !== null) satItems.push(['CPU load', fmt(S.cpu_load, 2)]);
    setKpi('sat', satLvl, `${fmt(S.avg_memory_mb, 1)}<small>MB</small>`, satItems);

    // Kesimpulan
    const issues = [];
    if (latLvl !== 'good') issues.push('latency tinggi');
    if (errLvl !== 'good') issues.push(`${fmt(E.server_5xx)} error 5xx`);
    if (satLvl !== 'good') issues.push('saturation tinggi');
    const overall = [latLvl, errLvl, satLvl].reduce((a, b) => RANK[b] > RANK[a] ? b : a, 'good');
    const head = { good: 'Semua normal', warn: 'Perlu perhatian', bad: 'Bermasalah' }[overall];
    $('dot').className = 'dot ' + overall;
    $('status').className = 'status ' + overall;
    $('status').innerHTML = issues.length ? `${head}: <span>${issues.join(', ')}.</span>` : `${head}.`;

    renderEndpoints();

    // Log request terbaru
    $('tLog').innerHTML =
        `<tr><th>Waktu</th><th>Method</th><th>Path</th><th>Status</th><th class="num">Durasi</th><th>Request ID</th></tr>` +
        d.recent_requests.map(r => {
            const cls = r.status_code >= 500 ? 'bad' : r.status_code >= 400 ? 'warn' : 'good';
            return `<tr><td>${r.time}</td><td>${method(r.method)}</td><td class="path">${esc(r.path)}</td>
                <td><span class="code ${cls}">${r.status_code}</span> <span style="color:var(--muted)">${STATUS_TEXT[r.status_code] ?? ''}</span></td>
                <td class="num">${chip(r.duration_ms, t)}</td>
                <td class="rid">${esc(r.request_id)}</td></tr>`;
        }).join('');
}

function renderEndpoints() {
    if (!lastData || !lastData.endpoints.length) return;
    const t = lastData.thresholds;
    const rows = [...lastData.endpoints].sort((a, b) => b[sortBy] - a[sortBy]);
    $('tEndpoints').innerHTML =
        `<tr><th>Method</th><th>Endpoint</th><th class="num">Request</th><th class="num">Avg latency</th>
         <th class="num">p95</th><th class="num">4xx</th><th class="num">5xx</th><th class="num">Error rate</th></tr>` +
        rows.map(ep => `
            <tr><td>${method(ep.method)}</td>
                <td class="path">${esc(ep.route)}</td>
                <td class="num">${fmt(ep.requests)}</td>
                <td class="num">${chip(ep.avg_ms, t)}</td>
                <td class="num">${fmt(ep.p95_ms)} ms</td>
                <td class="num">${fmt(ep.errors_4xx)}</td>
                <td class="num ${ep.errors_5xx ? 'bad' : ''}">${fmt(ep.errors_5xx)}</td>
                <td class="num ${ep.error_rate_percent ? 'bad' : 'good'}">${fmt(ep.error_rate_percent, 2)}%</td></tr>`).join('');
}

// ---------- Ambil data ----------
async function load() {
    countdown = REFRESH_SECONDS;   // reset hitung mundur setiap kali memuat
    try {
        const res = await fetch('/api/metrics?minutes=' + minutes, { headers: { Accept: 'application/json' } });
        const json = await res.json();
        if (!res.ok || !json.data) throw new Error(json.message || ('HTTP ' + res.status));
        lastData = json.data;
        render(lastData);
    } catch (err) {
        $('dot').className = 'dot bad';
        $('status').className = 'status bad';
        $('status').innerHTML = `Gagal memuat /api/metrics: <span>${esc(err.message)}</span>`;
    }
}

// ---------- Jam berjalan + hitung mundur refresh ----------
function tick() {
    $('clock').textContent = new Date().toLocaleTimeString('en-GB');   // format 09:44:31
    $('next').textContent = `refresh dalam ${countdown} dtk`;
    countdown--;
    if (countdown < 0) load();
}

function pressGroup(selector, btn) {
    document.querySelectorAll(selector).forEach(b => b.removeAttribute('aria-pressed'));
    btn.setAttribute('aria-pressed', 'true');
}
document.querySelectorAll('.range button').forEach(btn => btn.addEventListener('click', () => {
    pressGroup('.range button', btn);
    minutes = Number(btn.dataset.min);
    load();
}));
document.querySelectorAll('.seg button').forEach(btn => btn.addEventListener('click', () => {
    pressGroup('.seg button', btn);
    sortBy = btn.dataset.sort;
    renderEndpoints();
}));

load();
tick();
setInterval(tick, 1000);
</script>
</body>
</html>
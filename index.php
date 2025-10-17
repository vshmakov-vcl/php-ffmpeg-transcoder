<?php /* index.php — аккуратный UI, совместим с текущими start/progress/download */ ?>
<!doctype html>
<html lang="ru" data-theme="auto">
<head>
  <meta charset="utf-8">
  <title>Перекодирование видео (HEVC QSV)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <style>
    :root{
      --bg:#0f172a; --fg:#e2e8f0; --muted:#94a3b8; --card:#111827; --accent:#22d3ee; --accent-2:#34d399;
      --danger:#ef4444; --ring:rgba(34,211,238,.3); --ring-2:rgba(52,211,153,.25);
      --border:#1f2937; --shadow:0 10px 25px rgba(0,0,0,.35), 0 2px 5px rgba(0,0,0,.25);
    }
    @media (prefers-color-scheme: light){
      :root{ --bg:#f8fafc; --fg:#0f172a; --muted:#475569; --card:#ffffff; --accent:#06b6d4; --accent-2:#10b981;
             --danger:#dc2626; --ring:rgba(6,182,212,.2); --ring-2:rgba(16,185,129,.2); --border:#e5e7eb;
             --shadow:0 14px 28px rgba(0,0,0,.08), 0 10px 10px rgba(0,0,0,.06); }
    }
    *{box-sizing:border-box}
    html,body{height:100%}
    body{
      margin:0; background:radial-gradient(1200px 600px at -10% -10%, rgba(34,211,238,.12), transparent 40%),
                   radial-gradient(1000px 500px at 110% -10%, rgba(16,185,129,.10), transparent 40%),
                   var(--bg);
      color:var(--fg); font:16px/1.5 system-ui, -apple-system, Segoe UI, Roboto, Inter, "Helvetica Neue", Arial, sans-serif;
      display:grid; place-items:center; padding:32px;
    }
    .wrap{width:min(820px,100%); }
    .card{
      background:var(--card); border:1px solid var(--border); border-radius:18px; box-shadow:var(--shadow);
      overflow:hidden;
    }
    .head{
      display:flex; align-items:center; justify-content:space-between;
      padding:18px 22px; border-bottom:1px solid var(--border);
    }
    .title{font-weight:700; letter-spacing:.2px;}
    .badge{
      font-size:.85rem; padding:.25rem .6rem; border-radius:999px; border:1px solid var(--border); color:var(--muted);
      display:flex; align-items:center; gap:.4rem;
    }
    .body{padding:22px; display:grid; gap:18px;}

    .drop{
      position:relative; border:1.5px dashed var(--border); border-radius:14px; padding:22px; transition:.2s ease;
      background:linear-gradient(180deg, rgba(255,255,255,.02), transparent);
    }
    .drop.dragover{ border-color:var(--accent); box-shadow:0 0 0 6px var(--ring); }
    .drop h3{margin:0 0 8px; font-size:1.05rem;}
    .drop p{margin:2px 0 0; color:var(--muted); font-size:.92rem;}
    .controls{display:flex; gap:12px; flex-wrap:wrap; align-items:center}
    .btn{
      appearance:none; border:1px solid var(--border); background:linear-gradient(180deg, rgba(255,255,255,.06), transparent);
      color:var(--fg); padding:.70rem 1rem; border-radius:12px; font-weight:600; cursor:pointer; transition:.2s ease;
    }
    .btn:disabled{opacity:.6; cursor:not-allowed}
    .btn.primary{ border-color:transparent; background:linear-gradient(180deg, var(--accent), var(--accent-2)); color:#001a1a; }
    .btn.primary:hover{ box-shadow:0 0 0 6px var(--ring-2); transform:translateY(-1px); }
    .btn.secondary:hover{ box-shadow:0 0 0 6px var(--ring); transform:translateY(-1px); }

    .meta{display:flex; gap:14px; align-items:center; color:var(--muted); font-size:.92rem;}
    .meta .dot{width:6px; height:6px; border-radius:50%; background:var(--accent-2);}
    .file-pill{
      max-width:100%; display:inline-flex; align-items:center; gap:.6rem; border:1px solid var(--border);
      border-radius:999px; padding:.35rem .7rem; color:var(--fg); background:linear-gradient(180deg, rgba(255,255,255,.04), transparent);
    }
    .file-pill small{color:var(--muted)}

    .progress{
      display:grid; gap:10px;
    }
    .bar{
      --val: 0%;
      position:relative; height:14px; background:rgba(148,163,184,.18); border-radius:999px; overflow:hidden;
      border:1px solid var(--border);
    }
    .bar::before{
      content:""; position:absolute; inset:0; width:var(--val); background:linear-gradient(90deg, var(--accent), var(--accent-2));
      border-radius:999px; transition:width .35s ease;
    }
    .row{display:flex; align-items:center; justify-content:space-between; color:var(--muted); font-size:.92rem}
    .row strong{color:var(--fg)}

    .foot{padding:16px 22px; border-top:1px solid var(--border); display:flex; align-items:center; justify-content:space-between; gap:12px;}
    .hint{color:var(--muted); font-size:.9rem}
    .err{color:var(--danger); white-space:pre-wrap; font-family:ui-monospace, SFMono-Regular, Menlo, Consolas, "Liberation Mono", monospace;}
    .hide{display:none}
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <div class="head">
        <div class="title">Перекодирование видео → HEVC (QSV)</div>
        <div class="badge" id="state"><span class="dot"></span><span>Ожидание файла</span></div>
      </div>

      <div class="body">
        <div class="drop" id="drop">
          <h3>Перетащи файл сюда или выбери на диске</h3>
          <p>Кодек: <b>HEVC QSV</b>, параметры: <code>-c:v hevc_qsv -preset fast -pix_fmt nv12 -b:v 2M -c:a aac -b:a 96k</code></p>
          <div class="controls" style="margin-top:12px">
            <input type="file" id="file" accept="video/*" hidden>
            <button class="btn secondary" id="choose">Выбрать файл</button>
            <button class="btn primary" id="start" disabled>Запустить перекодирование</button>
            <span class="file-pill hide" id="pill">Файл не выбран</span>
          </div>
        </div>

        <div class="progress">
          <div class="row">
            <div>Статус: <strong id="status">—</strong></div>
            <div><strong id="percent">0%</strong></div>
          </div>
          <div class="bar" id="bar"></div>
          <div class="row">
            <div>Время: <strong id="time">0.00s</strong> / <span id="dur">—</span></div>
            <div>Скорость: <strong id="fps">—</strong></div>
          </div>
        </div>
      </div>

      <div class="foot">
        <div class="hint">Файл скачивается автоматически по завершении. Прогресс обновляется раз в 1s.</div>
        <pre class="err" id="err"></pre>
      </div>
    </div>
  </div>

<script>
(() => {
  const drop = document.getElementById('drop');
  const fileInput = document.getElementById('file');
  const chooseBtn = document.getElementById('choose');
  const startBtn  = document.getElementById('start');
  const pill = document.getElementById('pill');
  const err  = document.getElementById('err');

  const state = document.getElementById('state');
  const statusEl = document.getElementById('status');
  const percentEl= document.getElementById('percent');
  const bar = document.getElementById('bar');
  const timeEl = document.getElementById('time');
  const durEl  = document.getElementById('dur');
  const fpsEl  = document.getElementById('fps');

  let currentFile = null;
  let polling = false;

  function setBadge(txt, good=true){
    state.querySelector('span:nth-child(2)').textContent = txt;
    state.querySelector('.dot').style.background = good ? 'var(--accent-2)' : 'var(--danger)';
  }
  function setProgress(pct){
    bar.style.setProperty('--val', (pct||0) + '%');
    percentEl.textContent = (pct||0) + '%';
  }
  function humanSize(n){
    if (n==null) return '';
    const units = ['B','KB','MB','GB','TB']; let i=0, x=n;
    while (x>=1024 && i<units.length-1){ x/=1024; i++; }
    return x.toFixed(x<10?2:x<100?1:0)+' '+units[i];
  }

  // Drag & drop highlight
  ['dragenter','dragover'].forEach(evt => drop.addEventListener(evt, e => { e.preventDefault(); drop.classList.add('dragover'); }));
  ['dragleave','drop'].forEach(evt => drop.addEventListener(evt, e => { e.preventDefault(); drop.classList.remove('dragover'); }));

  drop.addEventListener('drop', e => {
    const f = e.dataTransfer.files?.[0];
    if (!f) return;
    currentFile = f;
    pill.classList.remove('hide');
    pill.textContent = `${f.name} • ${humanSize(f.size)}`;
    startBtn.disabled = false;
    setBadge('Файл выбран');
    err.textContent = '';
  });

  chooseBtn.addEventListener('click', e => { e.preventDefault(); fileInput.click(); });
  fileInput.addEventListener('change', () => {
    const f = fileInput.files?.[0];
    if (!f) return;
    currentFile = f;
    pill.classList.remove('hide');
    pill.textContent = `${f.name} • ${humanSize(f.size)}`;
    startBtn.disabled = false;
    setBadge('Файл выбран');
    err.textContent = '';
  });

  async function poll(job){
    if (polling) return;
    polling = true;
    const tick = async () => {
      try{
        const r = await fetch('progress.php?id=' + encodeURIComponent(job), {cache:'no-store'});
        const raw = await r.text();
        if (!r.ok) throw new Error(`progress ${r.status}\n${raw.slice(0,300)}`);
        const s = JSON.parse(raw);

        if (typeof s.duration === 'number') durEl.textContent = s.duration.toFixed(2) + 's';
        if (typeof s.time === 'number') timeEl.textContent = s.time.toFixed(2) + 's';
        if (s.fps) fpsEl.textContent = s.fps;

        if (typeof s.percent === 'number') setProgress(s.percent);
        statusEl.textContent = s.done ? 'Готово' : 'Кодирование...';

        if (s.done && s.download) {
          setBadge('Готово'); polling=false;
          setProgress(100);
          setTimeout(()=>{ window.location.href = s.download; }, 300);
          return;
        }
      }catch(e){
        err.textContent = e.message;
        setBadge('Ошибка', false);
      }
      if (polling) setTimeout(tick, 1000);
    };
    setBadge('Кодирование...');
    statusEl.textContent = 'Кодирование...';
    tick();
  }

  startBtn.addEventListener('click', async e => {
    e.preventDefault();
    if (!currentFile){ err.textContent = 'Файл не выбран'; return; }

    err.textContent = '';
    startBtn.disabled = true; chooseBtn.disabled = true;
    setProgress(0); timeEl.textContent='0.00s'; durEl.textContent='—'; fpsEl.textContent='—';
    setBadge('Загрузка...');

    try{
      const fd = new FormData(); fd.append('file', currentFile);
      const r = await fetch('start.php', {method:'POST', body: fd, cache:'no-store'});
      const raw = await r.text();
      if (!r.ok) throw new Error(`start ${r.status}\n${raw.slice(0,500)}`);
      const j = JSON.parse(raw);
      if (!j.job) throw new Error('start: не вернул job id');

      setBadge('Запущено');
      poll(j.job);
    }catch(e){
      err.textContent = e.message;
      setBadge('Ошибка', false);
      startBtn.disabled = false; chooseBtn.disabled = false;
    }
  });
})();
</script>
</body>
</html>

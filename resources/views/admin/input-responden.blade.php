{{-- Kept self-contained (no CDN scripts/styles) so the page also opens without internet. --}}
<!doctype html>
<html lang="id">
<head>
    @include('partials.google-tag')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ea580c">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/assets/logo-bayan.png">
    <title>Input Kuesioner IKM - E-SKM</title>
    <style>
        :root {
            --orange: #ea580c; --orange-soft: #fff7ed; --line: #fed7aa; --text: #1f2937; --muted: #6b7280;
            --ok: #15803d; --ok-bg: #dcfce7; --warn: #b45309; --warn-bg: #fef3c7; --bad: #b91c1c; --bad-bg: #fee2e2;
        }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: system-ui, -apple-system, "Segoe UI", Roboto, sans-serif; color: var(--text); background: #fffaf5; font-size: 15px; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 0 12px 48px; }
        header.top { position: sticky; top: 0; z-index: 20; background: #fff; border-bottom: 1px solid var(--line); }
        header.top .bar { max-width: 760px; margin: 0 auto; padding: 10px 12px; display: flex; align-items: center; gap: 10px; }
        header.top img { width: 34px; height: 34px; border-radius: 8px; border: 1px solid var(--line); padding: 2px; }
        header.top h1 { font-size: 16px; margin: 0; flex: 1; }
        header.top a { color: var(--orange); font-weight: 700; font-size: 13px; text-decoration: none; white-space: nowrap; }
        .status { padding: 9px 12px; font-size: 13px; font-weight: 600; display: flex; gap: 8px; align-items: center; flex-wrap: wrap; }
        .status .dot { width: 10px; height: 10px; border-radius: 50%; flex: none; }
        .status.online { background: var(--ok-bg); color: var(--ok); } .status.online .dot { background: var(--ok); }
        .status.offline { background: var(--bad-bg); color: var(--bad); } .status.offline .dot { background: var(--bad); }
        .status.session { background: var(--warn-bg); color: var(--warn); } .status.session .dot { background: var(--warn); }
        .status .msg { flex: 1; min-width: 200px; }
        .status button { font-size: 12px; padding: 5px 10px; }
        .card { background: #fff; border: 1px solid var(--line); border-radius: 14px; padding: 14px; margin-top: 14px; }
        .card h2 { font-size: 15px; margin: 0 0 10px; display: flex; justify-content: space-between; align-items: center; gap: 8px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .full { grid-column: 1 / -1; }
        .f { display: block; font-size: 12px; font-weight: 700; color: var(--muted); margin-bottom: 4px; }
        input[type=text], input[type=tel], input[type=date], input[type=search], select, textarea {
            width: 100%; font: inherit; font-size: 16px; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 9px; background: #fff; color: var(--text);
        }
        textarea { min-height: 64px; resize: vertical; }
        input:focus, select:focus, textarea:focus { outline: 2px solid #fdba74; border-color: var(--orange); }
        .chips { display: flex; flex-wrap: wrap; gap: 6px; }
        .chips input { position: absolute; opacity: 0; pointer-events: none; }
        .chips label { border: 1px solid #d1d5db; border-radius: 999px; padding: 7px 12px; font-size: 13px; cursor: pointer; background: #fff; user-select: none; }
        .chips input:checked + label { background: var(--orange); border-color: var(--orange); color: #fff; font-weight: 700; }
        .chips input:focus-visible + label { outline: 2px solid #fdba74; }
        .q { padding: 10px 0; border-top: 1px dashed #f3d9c0; }
        .q:first-child { border-top: 0; }
        .q .t { font-size: 13px; font-weight: 700; margin-bottom: 6px; }
        .q .chips label { font-size: 12px; padding: 6px 10px; }
        .q .chips label b { margin-right: 4px; }
        button { font: inherit; font-weight: 700; border: 0; border-radius: 9px; padding: 10px 16px; cursor: pointer; }
        .btn-main { background: var(--orange); color: #fff; }
        .btn-light { background: #f3f4f6; color: var(--text); }
        .btn-danger { background: var(--bad-bg); color: var(--bad); }
        .actions { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
        .actions .btn-main { flex: 1; }
        .editing { background: var(--warn-bg); color: var(--warn); padding: 8px 10px; border-radius: 9px; font-size: 13px; font-weight: 600; margin-bottom: 10px; }
        .flash { padding: 9px 12px; border-radius: 9px; font-size: 13px; font-weight: 600; margin-top: 10px; }
        .flash.ok { background: var(--ok-bg); color: var(--ok); } .flash.warn { background: var(--warn-bg); color: var(--warn); }
        .summary { display: flex; gap: 8px; flex-wrap: wrap; font-size: 12px; margin-bottom: 10px; }
        .summary span { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 999px; padding: 4px 10px; }
        .item { border: 1px solid #f1e3d3; border-radius: 11px; padding: 10px 12px; margin-top: 8px; }
        .item.pending { border-color: #fcd34d; background: #fffdf5; }
        .item.deleting { opacity: .7; }
        .item.deleting .name { text-decoration: line-through; }
        .item .row1 { display: flex; justify-content: space-between; gap: 8px; align-items: flex-start; }
        .item .name { font-weight: 700; }
        .item .meta { font-size: 12px; color: var(--muted); margin-top: 2px; }
        .badge { font-size: 11px; font-weight: 700; padding: 3px 8px; border-radius: 999px; white-space: nowrap; }
        .badge.ok { background: var(--ok-bg); color: var(--ok); }
        .badge.wait { background: var(--warn-bg); color: var(--warn); }
        .badge.bad { background: var(--bad-bg); color: var(--bad); }
        .item .err { font-size: 12px; color: var(--bad); margin-top: 4px; }
        .item .btns { display: flex; gap: 6px; margin-top: 8px; }
        .item .btns button { padding: 6px 12px; font-size: 13px; }
        .empty { text-align: center; color: var(--muted); font-size: 13px; padding: 18px 0; }
        .hint { font-size: 12px; color: var(--muted); margin-top: 8px; }
        .list-title { font-size: 12px; font-weight: 800; color: var(--muted); text-transform: uppercase; letter-spacing: .06em; margin: 14px 0 2px; }
        .pager { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px; margin-top: 12px; font-size: 13px; }
        .pager .nav { display: flex; gap: 6px; align-items: center; }
        .pager button { padding: 7px 12px; font-size: 13px; }
        .pager button:disabled { opacity: .45; cursor: not-allowed; }
        .pager select { width: auto; padding: 6px 8px; font-size: 13px; }
        .note-cache { font-size: 12px; color: var(--warn); background: var(--warn-bg); border-radius: 8px; padding: 6px 10px; margin-top: 8px; }
        .block { border-top: 1px solid #fde4cc; padding-top: 12px; margin-top: 12px; }
        .block:first-of-type { border-top: 0; padding-top: 0; margin-top: 0; }
        .block-title { font-size: 13px; font-weight: 800; color: var(--orange); margin-bottom: 8px; }
        .sub { font-weight: 400; color: var(--muted); font-size: 12px; }
        .qq { font-size: 12px; color: var(--muted); margin: -2px 0 6px; }
        optgroup { font-weight: 700; }
        select:disabled { background: #f9fafb; color: var(--muted); }
        @media (max-width: 520px) { .grid { grid-template-columns: 1fr; } }
        #kuesioner .kq-section { border-top: 1px solid #fde4cc; padding-top: 12px; margin-top: 12px; }
        .legacy { background: var(--warn-bg); color: var(--warn); border-radius: 9px; padding: 9px 12px; font-size: 13px; font-weight: 600; margin-top: 14px; }
        .legacy button { margin-left: 6px; font-size: 12px; padding: 5px 10px; }
    </style>
    @include('partials.kuesioner-ikm.style')
</head>
<body>
<header class="top">
    <div class="bar">
        <img src="/assets/logo-bayan.png" alt="">
        <h1>Input Kuesioner IKM PPM</h1>
        <a href="/kuesioner">← Admin</a>
    </div>
    <div id="status" class="status online" role="status" aria-live="polite">
        <span class="dot"></span><span class="msg" id="statusMsg">Memeriksa koneksi…</span>
        <button type="button" class="btn-light" id="syncBtn">Kirim sekarang</button>
    </div>
</header>

<main class="wrap">
    <div id="legacyNote" class="legacy" hidden></div>
    <section class="card" id="formCard">
        <h2>Form Kuesioner <span class="sub">1 kuesioner = 1 responden × 1 desa × 1 perusahaan</span></h2>
        <div id="editingNote" class="editing" hidden></div>
        <form id="form" novalidate>
            <div class="grid">
                <div>
                    <label class="f" for="tanggal">Tanggal survei</label>
                    <input type="date" id="tanggal" name="tanggal" required>
                    <div class="kq-err" data-err="tanggal" hidden></div>
                </div>
                <div class="sub" id="samaNote" hidden style="align-self:end">Melanjutkan responden yang sama untuk perusahaan lain.</div>
            </div>
            <div id="kuesioner"></div>

            <div class="actions">
                <button type="submit" class="btn-main" id="submitBtn" data-next="baru">Simpan</button>
                <button type="submit" class="btn-light" id="submitLagi" data-next="lagi" title="Identitas, desa & tanggal tetap; tinggal pilih perusahaan lain">Simpan &amp; isi perusahaan lain</button>
                <button type="button" class="btn-light" id="cancelEdit" hidden>Batal ubah</button>
            </div>
            <div id="flash" class="flash" hidden></div>
        </form>
    </section>

    <section class="card">
        <h2>Data Kuesioner <button type="button" class="btn-light" id="refreshBtn" style="padding:6px 10px;font-size:12px">Muat ulang</button></h2>
        <div class="summary" id="summary"></div>
        <input type="search" id="search" placeholder="Cari nama responden…" autocomplete="off">

        <div id="pendingWrap" hidden>
            <div class="list-title">Belum terkirim dari perangkat ini</div>
            <div id="pendingList"></div>
        </div>

        <div class="list-title" id="serverTitle">Data di sistem</div>
        <div id="list"></div>
        <div class="pager" id="pager"></div>

        <p class="hint">Menampilkan data yang Anda input sendiri dan data tanpa keterangan penginput (mis. survei online).
            Data dimuat per halaman dari sistem hanya saat halaman itu dibuka. Agar bisa dipakai tanpa internet, buka halaman ini minimal sekali saat online.</p>
    </section>
</main>

@include('partials.kuesioner-ikm.script')
<script>
(() => {
    const API = '/admin/responden';
    const UNSUR = 9;
    // Daftar pertanyaan & master disisipkan di halaman agar pilihan tetap tersedia saat offline
    const PERTANYAAN = @json($pertanyaan);
    const MASTER = @json($master);
    const IDENTITAS = ['nama_responden', 'usia', 'jenis_kelamin', 'pekerjaan', 'penerima_manfaat'];
    let csrf = document.querySelector('meta[name=csrf-token]').content;

    // ---------- IndexedDB (data kept on the device) ----------
    // Record shape: { key, serverId, data, state, error, savedAt }
    // state: 'synced' | 'create' | 'update' | 'delete'
    // Nama database baru untuk kuesioner v2: antrean format lama tidak ikut terkirim ke endpoint baru.
    const DB_NAME = 'eskm-admin-kuesioner-v2';
    const dbReady = new Promise((resolve, reject) => {
        const req = indexedDB.open(DB_NAME, 1);
        req.onupgradeneeded = () => req.result.createObjectStore('records', { keyPath: 'key' });
        req.onsuccess = () => resolve(req.result);
        req.onerror = () => reject(req.error);
    });
    const tx = async (mode, fn) => {
        const db = await dbReady;
        return new Promise((resolve, reject) => {
            const t = db.transaction('records', mode);
            const store = t.objectStore('records');
            let result;
            Promise.resolve(fn(store)).then((r) => { result = r; });
            t.oncomplete = () => resolve(result);
            t.onerror = () => reject(t.error);
        });
    };
    const reqP = (r) => new Promise((res, rej) => { r.onsuccess = () => res(r.result); r.onerror = () => rej(r.error); });
    const getAll = () => tx('readonly', (s) => reqP(s.getAll()));
    const getOne = (key) => tx('readonly', (s) => reqP(s.get(key)));
    const put = (rec) => tx('readwrite', (s) => { s.put(rec); });
    const del = (key) => tx('readwrite', (s) => { s.delete(key); });

    const uuid = () => (crypto.randomUUID ? crypto.randomUUID()
        : 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
            const r = Math.random() * 16 | 0; return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        }));
    const today = () => new Date().toLocaleDateString('sv-SE');
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    // ---------- Elements ----------
    const $ = (id) => document.getElementById(id);
    const form = $('form');
    const statusEl = $('status'), statusMsg = $('statusMsg');
    let online = navigator.onLine;
    let sessionExpired = false;
    let syncing = false;
    let lastSync = null;
    let editingKey = null;
    let editingServer = null; // baris dari daftar sistem yang sedang diubah

    // ---------- Form kuesioner (A1-A8, B1-B9, C1) ----------
    const kq = KuesionerIkm($('kuesioner'), { pertanyaan: PERTANYAAN, master: MASTER });
    const perusahaanNama = Object.fromEntries(MASTER.perusahaan.map((p) => [p.kode, p.nama]));

    const resetForm = () => {
        kq.reset();
        $('tanggal').value = today();
        $('samaNote').hidden = true;
        editingKey = null;
        editingServer = null;
        $('editingNote').hidden = true;
        $('cancelEdit').hidden = true;
        $('submitBtn').textContent = 'Simpan';
    };
    const readForm = () => ({ tanggal: $('tanggal').value, ...kq.read() });
    const fillForm = (data) => {
        kq.fill(data);
        $('tanggal').value = data.tanggal || today();
    };
    const checkForm = (data) => {
        if (!data.tanggal) return { field: 'tanggal', message: 'Tanggal survei wajib diisi.' };
        if (data.tanggal > today()) return { field: 'tanggal', message: 'Tanggal survei tidak boleh melebihi hari ini.' };
        return kq.check();
    };
    const flash = (msg, type = 'ok') => {
        const el = $('flash');
        el.textContent = msg; el.className = 'flash ' + type; el.hidden = false;
        clearTimeout(flash.t); flash.t = setTimeout(() => { el.hidden = true; }, 6000);
    };
    const showProblem = (problem) => {
        const tgl = form.querySelector('[data-err="tanggal"]');
        tgl.hidden = problem.field !== 'tanggal';
        tgl.textContent = problem.field === 'tanggal' ? problem.message : '';
        if (problem.field !== 'tanggal') kq.showErrors({ [problem.field]: problem.message });
        flash(problem.message, 'warn');
        const target = form.querySelector(`[data-err="${problem.field}"]:not([hidden])`) || form.querySelector(`[data-field="${problem.field}"]`);
        target?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };
    $('tanggal').addEventListener('change', () => { form.querySelector('[data-err="tanggal"]').hidden = true; });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const lanjut = e.submitter?.dataset.next === 'lagi';
        const data = readForm();
        const problem = checkForm(data);
        if (problem) return showProblem(problem);

        if (editingKey) {
            const rec = await getOne(editingKey);
            if (rec) {
                rec.data = { ...rec.data, ...data };
                if (rec.state === 'synced') rec.state = 'update';
                rec.error = null;
                rec.savedAt = Date.now();
                await put(rec);
            } else if (editingServer) {
                // Mengubah data dari daftar sistem: simpan perubahan di perangkat lalu kirim
                await put({ key: editingKey, serverId: editingServer.id, data: { ...editingServer, ...data }, state: 'update', error: null, savedAt: Date.now() });
            }
        } else {
            const key = uuid();
            await put({ key, serverId: null, data: { ...data, client_uuid: key }, state: 'create', error: null, savedAt: Date.now() });
        }

        const wasEdit = !!editingKey;
        resetForm();
        if (lanjut) {
            // Responden yang sama, perusahaan lain: identitas, desa & tanggal tetap
            const keep = { tanggal: data.tanggal, desa_id: data.desa_id };
            for (const k of IDENTITAS) keep[k] = data[k];
            fillForm(keep);
            $('samaNote').hidden = false;
        }
        await render();
        const ok = online && !sessionExpired;
        flash(lanjut
            ? 'Tersimpan. Identitas ' + (data.nama_responden || '') + ' tetap, silakan pilih perusahaan lain.'
            : ok ? (wasEdit ? 'Perubahan disimpan, sedang dikirim ke sistem…' : 'Kuesioner disimpan, sedang dikirim ke sistem…')
                 : 'Kuesioner disimpan di perangkat ini. Akan dikirim otomatis saat internet tersedia.', ok ? 'ok' : 'warn');
        window.scrollTo({ top: 0, behavior: 'smooth' });
        sync();
    });
    $('cancelEdit').addEventListener('click', resetForm);

    // Antrean format lama (sebelum kuesioner v2) yang belum terkirim: tidak bisa dikirim ke
    // endpoint baru, jadi tampilkan peringatan + tombol unduh agar datanya tidak hilang.
    (async () => {
        try {
            if (indexedDB.databases && !(await indexedDB.databases()).some((d) => d.name === 'eskm-admin-responden')) return;
            const req = indexedDB.open('eskm-admin-responden', 1);
            req.onupgradeneeded = () => req.result.createObjectStore('records', { keyPath: 'key' });
            const db = await reqP(req);
            const rows = (await reqP(db.transaction('records').objectStore('records').getAll())).filter((r) => r.state !== 'synced');
            if (!rows.length) return;
            const note = $('legacyNote');
            note.innerHTML = `Ada ${rows.length} data format lama (sebelum kuesioner v2) yang belum terkirim di perangkat ini dan tidak bisa dikirim lagi.`
                + ' <button type="button" class="btn-light" id="legacyDownload">Unduh salinan (JSON)</button>';
            note.hidden = false;
            $('legacyDownload').addEventListener('click', () => {
                const a = document.createElement('a');
                a.href = URL.createObjectURL(new Blob([JSON.stringify(rows.map((r) => r.data), null, 2)], { type: 'application/json' }));
                a.download = 'data-responden-format-lama-' + today() + '.json';
                a.click();
            });
        } catch (_) { /* browser tanpa IndexedDB: abaikan */ }
    })();

    // ---------- Daftar data ----------
    // Data di sistem dimuat per halaman (default 10) hanya saat halaman itu dibuka.
    // Data yang belum terkirim (tersimpan di perangkat) selalu tampil di atas.
    const PER_PAGE_OPTIONS = [10, 25, 50];
    let perPage = 10, page = 1, lastPage = 1, total = 0, rangeFrom = 0, rangeTo = 0;
    let serverRows = [];
    let listState = 'idle'; // idle | loading | ok | error | cache
    let listMessage = '';
    const CACHE_KEY = 'eskm-input-kuesioner-v2-halaman';
    const cacheSet = (v) => { try { localStorage.setItem(CACHE_KEY, JSON.stringify(v)); } catch (_) {} };
    const cacheGet = () => { try { return JSON.parse(localStorage.getItem(CACHE_KEY) || 'null'); } catch (_) { return null; } };

    const ikm = (d) => {
        const vals = Array.from({ length: UNSUR }, (_, i) => Number(d['b' + (i + 1)]) || 0).filter(Boolean);
        return vals.length ? (vals.reduce((a, b) => a + b, 0) / vals.length * 25).toFixed(2) : '-';
    };
    const fmtDate = (s) => s ? new Date(s + 'T00:00:00').toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
    const badgeLocal = (rec) => {
        if (rec.state === 'delete') return '<span class="badge wait">Menunggu dihapus</span>';
        if (rec.error) return '<span class="badge bad">Gagal dikirim</span>';
        if (rec.state === 'update') return '<span class="badge wait">Perubahan belum terkirim</span>';
        return '<span class="badge wait">Belum terkirim (di perangkat)</span>';
    };

    function itemHtml(d, { src, id, pending, deleting, badge, error }) {
        return `
            <div class="item ${pending ? 'pending' : ''} ${deleting ? 'deleting' : ''}">
                <div class="row1">
                    <div>
                        <div class="name">${esc(d.nama_responden || '(tanpa nama)')}</div>
                        <div class="meta">${fmtDate(d.tanggal)} · ${esc(perusahaanNama[d.perusahaan_kode] || d.perusahaan_kode || '-')} · Desa ${esc(MASTER.desa[d.desa_id] || d.desa_nama || '-')}</div>
                        <div class="meta">IKM ${ikm(d)} · A8: ${(d.rincian || []).length} program · C1: ${esc(d.c1 || '-')}${d.penginput ? ' · Input: ' + esc(d.penginput) : ''}</div>
                    </div>
                    ${badge}
                </div>
                ${error ? `<div class="err">${esc(error)}</div>` : ''}
                <div class="btns">
                    ${deleting && src === 'local'
                        ? `<button type="button" class="btn-light" data-src="local" data-act="undo" data-id="${esc(id)}">Batal hapus</button>`
                        : deleting ? ''
                        : `<button type="button" class="btn-light" data-src="${src}" data-act="edit" data-id="${esc(id)}">Ubah</button>
                           <button type="button" class="btn-danger" data-src="${src}" data-act="delete" data-id="${esc(id)}">Hapus</button>`}
                </div>
            </div>`;
    }

    async function pendingRecords() {
        return (await getAll()).filter((r) => r.state !== 'synced');
    }

    async function render() {
        const pending = await pendingRecords();
        const q = $('search').value.trim().toLowerCase();
        const pendingShown = pending
            .filter((r) => !q || (r.data.nama_responden || '').toLowerCase().includes(q))
            .sort((a, b) => (b.savedAt || 0) - (a.savedAt || 0));

        $('pendingWrap').hidden = !pendingShown.length;
        $('pendingList').innerHTML = pendingShown.map((r) => itemHtml(r.data, {
            src: 'local', id: r.key, pending: true, deleting: r.state === 'delete', badge: badgeLocal(r), error: r.error,
        })).join('');

        // Baris sistem yang sedang punya perubahan/penghapusan di perangkat ditandai
        const pendingIds = new Map(pending.filter((r) => r.serverId).map((r) => [r.serverId, r]));
        let html;
        if (listState === 'loading' && !serverRows.length) {
            html = '<div class="empty">Memuat data…</div>';
        } else if (listState === 'error' && !serverRows.length) {
            html = `<div class="empty">${esc(listMessage || 'Daftar data tidak bisa dimuat.')}</div>`;
        } else if (!serverRows.length) {
            html = `<div class="empty">${q ? 'Tidak ada data yang cocok.' : 'Belum ada data.'}</div>`;
        } else {
            html = serverRows.map((row) => {
                const local = pendingIds.get(row.id);
                return itemHtml(local ? { ...row, ...local.data } : row, {
                    src: 'server', id: row.id, pending: !!local, deleting: local?.state === 'delete',
                    badge: local ? badgeLocal(local) : '<span class="badge ok">✓ Tersimpan di sistem</span>',
                    error: local?.error,
                });
            }).join('');
        }
        if (listState === 'cache') {
            html = `<div class="note-cache">${esc(listMessage)}</div>` + html;
        }
        $('list').innerHTML = html;

        $('pager').innerHTML = total || page > 1 ? `
            <span>${rangeFrom ? `${rangeFrom}–${rangeTo} dari <b>${total}</b> data` : `<b>${total}</b> data`}</span>
            <span class="nav">
                <button type="button" class="btn-light" data-page="${page - 1}" ${page <= 1 || listState === 'loading' ? 'disabled' : ''}>‹ Sebelumnya</button>
                <span>Hal. <b>${page}</b> / ${lastPage}</span>
                <button type="button" class="btn-light" data-page="${page + 1}" ${page >= lastPage || listState === 'loading' ? 'disabled' : ''}>Berikutnya ›</button>
            </span>
            <label>Tampilkan <select id="perPage">${PER_PAGE_OPTIONS.map((n) => `<option value="${n}" ${n === perPage ? 'selected' : ''}>${n}</option>`).join('')}</select> per halaman</label>`
            : '';

        $('summary').innerHTML = `<span>Data di sistem: <b>${total}</b></span>`
            + `<span style="${pending.length ? 'background:#fef3c7;border-color:#fcd34d' : ''}">Belum terkirim: <b>${pending.length}</b></span>`;

        updateStatus(pending.length);
    }

    /** Muat satu halaman dari sistem (hanya halaman yang diminta). */
    async function loadPage(p = page) {
        const q = $('search').value.trim();
        listState = 'loading';
        await render();
        try {
            const params = new URLSearchParams({ page: String(Math.max(1, p)), per_page: String(perPage) });
            if (q) params.set('q', q);
            const r = await request('GET', `${API}?${params}`);
            if (!r.ok) {
                listState = 'error';
                listMessage = errorText(r);
                return;
            }
            const m = r.json.meta;
            // Halaman kosong karena data berkurang: mundur ke halaman terakhir yang ada
            if (!r.json.data.length && m.current_page > 1 && m.last_page < m.current_page) {
                return loadPage(m.last_page);
            }
            serverRows = r.json.data;
            page = m.current_page; lastPage = m.last_page; total = m.total; rangeFrom = m.from || 0; rangeTo = m.to || 0;
            listState = 'ok';
            listMessage = '';
            setOnline(true);
            if (!q) cacheSet({ rows: serverRows, page, lastPage, total, rangeFrom, rangeTo, perPage, at: Date.now() });
        } catch (err) {
            if (err instanceof SessionError) {
                sessionExpired = true;
                listState = 'error';
                listMessage = 'Sesi login berakhir. Login ulang untuk melihat data di sistem.';
            } else {
                online = false;
                const c = cacheGet();
                if (c && !q) {
                    ({ rows: serverRows, page, lastPage, total, rangeFrom, rangeTo } = c);
                    listState = 'cache';
                    listMessage = 'Sedang offline. Menampilkan halaman terakhir yang dibuka ('
                        + new Date(c.at).toLocaleString('id-ID', { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' }) + ').';
                } else {
                    listState = 'error';
                    listMessage = 'Sedang offline. Daftar data sistem akan dimuat saat internet tersedia.';
                }
            }
        } finally {
            if (listState === 'loading') listState = 'ok';
            await render();
        }
    }

    function startEdit(key, data, serverRow = null) {
        editingKey = key;
        editingServer = serverRow;
        fillForm(data);
        $('editingNote').textContent = 'Mode ubah: ' + (data.nama_responden || '(tanpa nama)');
        $('editingNote').hidden = false;
        $('cancelEdit').hidden = false;
        $('submitBtn').textContent = 'Simpan perubahan';
        $('formCard').scrollIntoView({ behavior: 'smooth' });
    }

    async function onListClick(e) {
        const btn = e.target.closest('button[data-act]');
        if (!btn) return;
        const act = btn.dataset.act;

        if (btn.dataset.src === 'local') {
            const rec = await getOne(btn.dataset.id);
            if (!rec) return render();
            if (act === 'edit') startEdit(rec.key, rec.data);
            if (act === 'delete') {
                if (!confirm('Hapus kuesioner "' + (rec.data.nama_responden || '') + '"?')) return;
                if (editingKey === rec.key) resetForm();
                if (rec.state === 'create' && !syncing) {
                    await del(rec.key); // belum pernah terkirim, cukup dibuang
                } else {
                    rec.state = 'delete'; rec.error = null; rec.savedAt = Date.now();
                    await put(rec);
                }
                await render();
                sync();
            }
            if (act === 'undo') {
                if (rec.serverId && !rec.data.client_uuid) {
                    await del(rec.key); // hanya batal hapus data sistem: tidak ada perubahan yang perlu dikirim
                } else {
                    rec.state = rec.serverId ? 'update' : 'create'; rec.error = null; rec.savedAt = Date.now();
                    await put(rec);
                }
                await render();
                sync();
            }
            return;
        }

        // Data dari daftar sistem
        const id = Number(btn.dataset.id);
        const row = serverRows.find((r) => r.id === id);
        if (!row) return;
        const local = (await pendingRecords()).find((r) => r.serverId === id);
        if (act === 'edit') {
            if (local) startEdit(local.key, local.data);
            else startEdit('srv-' + id, row, row);
        }
        if (act === 'delete') {
            if (!confirm('Hapus kuesioner "' + (row.nama_responden || '') + '"?')) return;
            if (editingKey === (local?.key || 'srv-' + id)) resetForm();
            await put({ key: local?.key || 'srv-' + id, serverId: id, data: local?.data || row, state: 'delete', error: null, savedAt: Date.now() });
            await render();
            sync();
        }
    }
    $('list').addEventListener('click', onListClick);
    $('pendingList').addEventListener('click', onListClick);
    $('pager').addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-page]');
        if (btn && !btn.disabled) loadPage(Number(btn.dataset.page));
    });
    $('pager').addEventListener('change', (e) => {
        if (e.target.id === 'perPage') { perPage = Number(e.target.value) || 10; loadPage(1); }
    });
    let searchTimer = null;
    $('search').addEventListener('input', () => {
        render();
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadPage(1), 400); // cari di sistem setelah berhenti mengetik
    });

    // ---------- Status bar ----------
    function updateStatus(pendingCount) {
        const n = pendingCount;
        let cls = 'online', msg;
        if (sessionExpired) {
            cls = 'session';
            msg = `Sesi login berakhir. ${n} data belum terkirim tetapi aman di perangkat ini. Silakan login ulang, lalu buka halaman ini lagi untuk mengirim.`;
        } else if (!online) {
            cls = 'offline';
            msg = `Sedang OFFLINE. ${n ? n + ' data belum terkirim, tersimpan aman di perangkat ini dan' : 'Data baru akan disimpan di perangkat ini dan'} dikirim otomatis saat internet kembali.`;
        } else if (syncing && n) {
            msg = `Online. Mengirim ${n} data ke sistem…`;
        } else if (n) {
            cls = 'session';
            msg = `Online, tetapi ${n} data belum terkirim. Lihat keterangan pada data bertanda merah/kuning.`;
        } else {
            msg = 'Online. Semua data sudah tersimpan di sistem.' + (lastSync ? ` (cek terakhir ${lastSync.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' })})` : '');
        }
        statusEl.className = 'status ' + cls;
        statusMsg.textContent = msg;
        $('syncBtn').hidden = !n || syncing;
    }
    const setOnline = (value) => { online = value; };

    // ---------- Server sync ----------
    class SessionError extends Error {}
    async function request(method, url, body) {
        const res = await fetch(url, {
            method,
            credentials: 'same-origin',
            redirect: 'manual', // a redirect here means the login session ended
            cache: 'no-store',
            headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined,
        });
        if (res.type === 'opaqueredirect' || res.status === 401) throw new SessionError();
        let json = null;
        try { json = await res.json(); } catch (_) {}
        return { status: res.status, ok: res.ok, json };
    }
    const errorText = (r) => {
        if (r.status === 422 && r.json?.errors) return 'Data tidak valid: ' + Object.values(r.json.errors).flat()[0];
        if (r.json?.message) return r.json.message;
        return 'Server bermasalah (kode ' + r.status + '). Akan dicoba lagi.';
    };

    /** Kirim satu data; bila berhasil, salinan di perangkat dihapus (data sudah ada di sistem). */
    async function sendOne(rec) {
        const startedAt = rec.savedAt;
        let r;
        if (rec.state === 'create') r = await request('POST', API, rec.data);
        else if (rec.state === 'update') r = await request('PUT', `${API}/${rec.serverId}`, rec.data);
        else if (rec.state === 'delete') {
            if (!rec.serverId) { await del(rec.key); return true; }
            r = await request('DELETE', `${API}/${rec.serverId}`);
        }
        if (r.status === 419) throw new SessionError('csrf');

        const cur = await getOne(rec.key);
        if (!r.ok) {
            if (cur) { cur.error = errorText(r); await put(cur); }
            return false;
        }
        if (rec.state === 'delete') { await del(rec.key); return true; }

        const serverRow = r.json.data;
        if (!cur) {
            // Dihapus di perangkat saat sedang dikirim: hapus juga di sistem.
            await put({ key: rec.key, serverId: serverRow.id, data: serverRow, state: 'delete', error: null, savedAt: Date.now() });
        } else if (cur.savedAt !== startedAt) {
            // Diubah lagi saat sedang dikirim: simpan versi terbaru untuk dikirim berikutnya.
            cur.serverId = serverRow.id;
            if (cur.state === 'create') cur.state = 'update';
            await put(cur);
        } else {
            await del(rec.key);
        }
        return true;
    }

    async function refreshToken() {
        const r = await request('GET', API + '/token');
        if (r.ok && r.json?.token) csrf = r.json.token;
    }

    async function sync({ reload = false } = {}) {
        if (syncing) return;
        syncing = true;
        let sent = 0;
        await render();
        try {
            await refreshToken(); // also tells us if we are online and still logged in
            setOnline(true);
            sessionExpired = false;
            const queue = (await pendingRecords()).sort((a, b) => a.savedAt - b.savedAt);
            for (const rec of queue) {
                try {
                    if (await sendOne(rec)) sent++;
                } catch (err) {
                    if (err instanceof SessionError && err.message === 'csrf') {
                        await refreshToken();
                        if (await sendOne(rec)) sent++;
                    } else {
                        throw err;
                    }
                }
            }
            lastSync = new Date();
        } catch (err) {
            if (err instanceof SessionError) sessionExpired = true;
            else online = false; // network failure: treat as offline
        } finally {
            syncing = false;
            await render();
        }
        // Muat ulang halaman yang sedang dibuka hanya bila ada data terkirim atau diminta
        if (online && !sessionExpired && (sent || reload || listState === 'cache' || listState === 'error')) {
            await loadPage(page);
        }
    }

    $('syncBtn').addEventListener('click', () => sync());
    $('refreshBtn').addEventListener('click', () => sync({ reload: true }));
    window.addEventListener('online', () => { online = true; sync(); });
    window.addEventListener('offline', () => { setOnline(false); render(); });
    // Kirim data tertunda di latar belakang; daftar tidak dimuat ulang bila tidak ada perubahan.
    setInterval(() => { if (!syncing) sync(); }, 30000);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') sync(); });

    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('/sw.js').catch(() => {});
    }

    (async () => {
        // Versi lama menyimpan salinan data sistem di perangkat; sekarang hanya data tertunda yang disimpan.
        for (const r of await getAll()) if (r.state === 'synced') await del(r.key);
        resetForm();
        await render();
        await sync();
        if (listState === 'idle') await loadPage(1);
    })();
})();
</script>
</body>
</html>

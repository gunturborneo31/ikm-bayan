@php
    $errorMap = collect($errors->getMessages())->map(fn ($m) => $m[0])->all();
    $old = session()->getOldInput();
    unset($old['_token']);
@endphp
<!doctype html>
<html lang="id">
<head>
    @include('partials.google-tag')
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#ea580c">
    <link rel="manifest" href="/manifest.webmanifest">
    <link rel="icon" href="/assets/logo-bayan.png">
    <title>Kuesioner IKM PPM Bayan Group</title>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;600;700;800&display=swap" rel="stylesheet">
    @include('partials.kuesioner-ikm.style')
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; font-family: 'Manrope', system-ui, sans-serif; color: #1f2937;
            background: linear-gradient(135deg, #ff8800 0%, #ff9e3d 52%, #ffb366 100%); }
        .wrap { max-width: 720px; margin: 0 auto; padding: 16px 12px 40px; }
        .top { display: flex; align-items: center; gap: 12px; color: #fff; margin-bottom: 14px; }
        .top img { width: 44px; height: 44px; border-radius: 12px; background: #fff; padding: 4px; }
        .top h1 { margin: 0; font-size: 18px; font-weight: 800; line-height: 1.2; }
        .top p { margin: 2px 0 0; font-size: 12px; font-weight: 600; opacity: .92; }
        .top .home { margin-left: auto; color: #fff; font-size: 12px; font-weight: 800; text-decoration: none; background: rgba(255,255,255,.18); padding: 7px 12px; border-radius: 999px; white-space: nowrap; }
        .card { background: #fff; border-radius: 22px; padding: 18px 16px 16px; box-shadow: 0 18px 40px rgba(146, 76, 0, .18); }
        .progress { height: 6px; background: #ffedd5; border-radius: 999px; overflow: hidden; }
        .progress > div { height: 100%; background: #ea580c; width: 0; transition: width .25s ease; }
        .steplabel { display: flex; justify-content: space-between; font-size: 12px; font-weight: 700; color: #9a3412; margin: 8px 0 14px; }
        .lanjut { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 12px; padding: 10px 12px; font-size: 13px; margin-bottom: 12px; }
        .lanjut a { color: #065f46; font-weight: 800; }
        .summary { background: #fee2e2; color: #991b1b; border-radius: 12px; padding: 10px 12px; font-size: 13px; font-weight: 600; margin-bottom: 12px; }
        .nav { display: flex; gap: 10px; margin-top: 16px; }
        .nav button { font: inherit; font-weight: 800; font-size: 15px; border: 0; border-radius: 14px; padding: 13px 18px; cursor: pointer; }
        .nav .back { background: #f3f4f6; color: #374151; }
        .nav .next { flex: 1; background: #ea580c; color: #fff; box-shadow: 0 6px 14px rgba(234, 88, 12, .25); }
        .nav button:disabled { opacity: .5; cursor: not-allowed; }
        .kq-section[hidden] { display: none; }
        .foot { text-align: center; color: #fff; font-size: 11px; margin-top: 14px; opacity: .9; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <img src="/assets/logo-bayan.png" alt="">
        <div>
            <h1>Kuesioner IKM PPM Bayan Group</h1>
            <p>Indeks Kepuasan Masyarakat · per Desa per Perusahaan</p>
        </div>
        <a class="home" href="/">Beranda</a>
    </div>

    <div class="card">
        <div class="progress"><div id="bar"></div></div>
        <div class="steplabel"><span id="stepName"></span><span id="stepNo"></span></div>

        @if ($prefill)
            <div class="lanjut">
                Melanjutkan responden <b>{{ $prefill['nama_responden'] }}</b>: identitas sudah terisi,
                silakan pilih perusahaan lain di desa yang sama.
                <a href="{{ route('skm.baru') }}">Ganti responden</a>
            </div>
        @endif
        @if ($errorMap)
            <div class="summary" id="summary">Ada isian yang perlu diperbaiki: {{ reset($errorMap) }}</div>
        @endif

        <form id="form" method="POST" action="{{ route('skm.store') }}" novalidate>
            @csrf
            <div id="kuesioner"></div>
            <input type="hidden" name="c1_isian" id="c1Isian">
            <div class="nav">
                <button type="button" class="back" id="back">Kembali</button>
                <button type="button" class="next" id="next">Lanjut</button>
            </div>
        </form>
    </div>
    <p class="foot">E-SKM PPM Bayan Group</p>
</div>

@include('partials.kuesioner-ikm.script')
<script>
(() => {
    const NAMA_LANGKAH = { a12: 'Perusahaan & Desa', identitas: 'Identitas Responden', program: 'Program yang Diketahui', c1: 'Pertanyaan Tambahan' };
    const form = document.getElementById('form');
    const kq = KuesionerIkm(document.getElementById('kuesioner'), {
        pertanyaan: @json($pertanyaan),
        master: @json($master),
        sudah: @json($sudah),
    });
    const old = @json($old ?: null);
    const prefill = @json($prefill);
    const serverErrors = @json($errorMap ?: null);
    if (old) kq.fill(old); else if (prefill) kq.fill(prefill);

    const steps = kq.sections();
    const sectionEls = Object.fromEntries(steps.map((s) => [s, form.querySelector(`[data-section="${s}"]`)]));
    let index = 0;
    const back = document.getElementById('back'), next = document.getElementById('next');

    function show(i) {
        index = Math.max(0, Math.min(steps.length - 1, i));
        for (const [s, el] of Object.entries(sectionEls)) el.hidden = s !== steps[index];
        const s = steps[index];
        document.getElementById('stepName').textContent = NAMA_LANGKAH[s] || ('Unsur ' + s.slice(1) + ' dari 9');
        document.getElementById('stepNo').textContent = `Langkah ${index + 1} / ${steps.length}`;
        document.getElementById('bar').style.width = ((index + 1) / steps.length * 100) + '%';
        back.disabled = index === 0;
        next.textContent = index === steps.length - 1 ? 'Kirim Kuesioner' : 'Lanjut';
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }
    function stop(problem) {
        kq.showErrors({ [problem.field]: problem.message });
        if (problem.section && problem.section !== steps[index]) show(steps.indexOf(problem.section));
        const el = form.querySelector(`[data-err="${problem.field}"]:not([hidden])`);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    next.addEventListener('click', () => {
        const problem = kq.check(steps[index]);
        if (problem) return stop(problem);
        if (index < steps.length - 1) return show(index + 1);
        const all = kq.check();
        if (all) return stop(all);
        document.getElementById('c1Isian').value = kq.read().c1_isian;
        next.disabled = true;
        next.textContent = 'Mengirim…';
        form.submit();
    });
    back.addEventListener('click', () => show(index - 1));
    // Enter di isian teks = lanjut, bukan kirim form
    form.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && e.target.tagName !== 'TEXTAREA') { e.preventDefault(); next.click(); }
    });
    // Pilihan jawaban B: lanjut otomatis bila tidak perlu alasan
    form.addEventListener('change', (e) => {
        if (/^b\d+$/.test(e.target.name) && !kq.check(steps[index])) setTimeout(() => show(index + 1), 250);
    });

    show(0);
    if (serverErrors) {
        const first = kq.showErrors(serverErrors);
        if (first?.section) show(steps.indexOf(first.section));
        kq.showErrors(serverErrors);
    }
})();
</script>
</body>
</html>

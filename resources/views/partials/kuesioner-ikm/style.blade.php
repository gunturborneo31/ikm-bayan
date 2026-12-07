{{-- Gaya form kuesioner IKM v2 (lihat partials/kuesioner-ikm/script). Tanpa CDN agar jalan offline. --}}
<style>
    .kq-section { display: block; }
    .kq-section-title { font-size: 11px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: #c2410c; margin-bottom: 8px; display: flex; justify-content: space-between; gap: 8px; }
    .kq-step { color: #9a3412; opacity: .8; }
    .kq-konteks { background: #fff7ed; border: 1px solid #fed7aa; color: #9a3412; border-radius: 10px; padding: 8px 12px; font-size: 13px; font-weight: 800; margin-bottom: 10px; }
    .kq-q { padding: 10px 0; }
    .kq-q + .kq-q { border-top: 1px dashed #f3d9c0; }
    .kq-label { display: block; font-size: 14px; font-weight: 700; color: #1f2937; margin-bottom: 6px; line-height: 1.4; }
    .kq-label-big { font-size: 16px; }
    .kq-kode { display: inline-block; min-width: 26px; padding: 1px 6px; margin-right: 4px; border-radius: 6px; background: #ea580c; color: #fff; font-size: 11px; font-weight: 800; text-align: center; vertical-align: 1px; }
    .kq-ket { font-size: 12px; color: #6b7280; font-weight: 500; margin: -2px 0 6px; }
    .kq-wajib { font-size: 11px; color: #b91c1c; font-weight: 700; }
    .kq-input, .kq-q textarea { width: 100%; font: inherit; font-size: 16px; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 9px; background: #fff; color: #1f2937; box-sizing: border-box; }
    .kq-input.kq-usia { width: 110px; display: inline-block; }
    .kq-q textarea { resize: vertical; min-height: 70px; }
    .kq-input:focus, .kq-q textarea:focus { outline: 2px solid #fdba74; border-color: #ea580c; }
    .kq-input:disabled { background: #f9fafb; color: #9ca3af; }
    .kq-chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .kq-chips input, .kq-opsi input { position: absolute; opacity: 0; pointer-events: none; }
    .kq-chips label { border: 1px solid #d1d5db; border-radius: 999px; padding: 8px 14px; font-size: 14px; cursor: pointer; background: #fff; user-select: none; }
    .kq-chips input:checked + label { background: #ea580c; border-color: #ea580c; color: #fff; font-weight: 700; }
    .kq-chips input:focus-visible + label, .kq-opsi input:focus-visible + label { outline: 2px solid #fdba74; }
    .kq-opsi { display: grid; gap: 8px; }
    .kq-opsi label { display: flex; align-items: center; gap: 10px; border: 1px solid #e5e7eb; border-radius: 12px; padding: 11px 12px; cursor: pointer; background: #fff; font-size: 15px; font-weight: 600; }
    .kq-opsi label:hover { border-color: #fdba74; }
    .kq-nilai { flex: none; width: 26px; height: 26px; border-radius: 50%; background: #fff7ed; color: #c2410c; font-size: 13px; font-weight: 800; display: flex; align-items: center; justify-content: center; }
    .kq-opsi input:checked + label { background: #fff7ed; border-color: #ea580c; color: #9a3412; box-shadow: inset 0 0 0 1px #ea580c; }
    .kq-opsi input:checked + label .kq-nilai { background: #ea580c; color: #fff; }
    .kq-a8 { display: grid; gap: 8px; }
    .kq-kat { border: 1px solid #e5e7eb; border-radius: 12px; padding: 8px 12px; background: #fff; }
    .kq-kat.kq-on { border-color: #fdba74; background: #fffaf5; }
    .kq-kat > input { width: 18px; height: 18px; accent-color: #ea580c; vertical-align: -3px; margin: 0 6px 0 0; }
    .kq-kat-label { font-weight: 700; font-size: 14px; cursor: pointer; }
    .kq-rincian { display: grid; gap: 6px; margin: 8px 0 2px 24px; }
    .kq-cek { display: flex; gap: 8px; align-items: flex-start; font-size: 13px; cursor: pointer; line-height: 1.35; }
    .kq-cek input { width: 17px; height: 17px; flex: none; margin-top: 1px; accent-color: #ea580c; }
    .kq-kosong { font-size: 13px; color: #6b7280; background: #f9fafb; border-radius: 9px; padding: 10px 12px; }
    .kq-alasan, .kq-lanjutan { border-top: 0 !important; padding-top: 4px; }
    .kq-err { margin-top: 6px; font-size: 12px; font-weight: 700; color: #b91c1c; }
    .kq-salah .kq-input, .kq-salah textarea { border-color: #ef4444; }
    .kq-salah .kq-chips label, .kq-salah .kq-opsi label { border-color: #fca5a5; }
</style>

{{--
    Form kuesioner IKM PPM v2 (A1-A8, B1-B9, C1), dipakai survei publik (/skm)
    dan input petugas (/admin/input-responden). Disisipkan langsung di halaman
    (tanpa file/CDN terpisah) supaya tetap jalan saat offline.

    Pemakaian:
        const kq = KuesionerIkm(document.getElementById('kuesioner'), {
            pertanyaan: IkmKuesioner::forForm(), master: IkmMaster::forForm(),
            sudah: ['TA'],          // opsional: perusahaan yang sudah diisi responden ini
            onChange: () => {},     // opsional
        });
        kq.read()                   -> data siap kirim (nama field = KuesionerService)
        kq.fill(data)               -> isi form (data dari server / old input)
        kq.check(sectionId?)        -> masalah pertama {field, section, message} atau null
        kq.showErrors({field: msg}) -> tampilkan error dari server
        kq.reset()
--}}
<script>
window.KuesionerIkm = function (root, cfg) {
    const P = cfg.pertanyaan, M = cfg.master;
    const sudah = cfg.sudah || [];
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    const uid = 'kq' + Math.random().toString(36).slice(2, 7);
    const perusahaanByKode = Object.fromEntries(M.perusahaan.map((p) => [p.kode, p]));
    const unsurNos = Object.keys(P.unsur).map(Number).sort((a, b) => a - b);

    const chips = (name, options, type = 'radio') => '<div class="kq-chips">' + options.map((o, i) => {
        const [value, label] = Array.isArray(o) ? o : [o, o];
        return `<input type="${type}" id="${uid}-${name}-${i}" name="${name}" value="${esc(value)}">`
            + `<label for="${uid}-${name}-${i}">${esc(label)}</label>`;
    }).join('') + '</div>';
    const q = (kode, label, body, opts = {}) => `
        <div class="kq-q" data-field="${opts.field || ''}">
            <div class="kq-label"><span class="kq-kode">${esc(kode)}</span> ${esc(label)}${opts.opsional ? ' <span class="kq-ket">(opsional)</span>' : ''}</div>
            ${opts.ket ? `<div class="kq-ket">${esc(opts.ket)}</div>` : ''}
            ${body}
            <div class="kq-err" data-err="${opts.field || ''}" hidden></div>
        </div>`;

    const A = P.a;
    const unsurHtml = unsurNos.map((no) => {
        const u = P.unsur[no];
        return `
        <section class="kq-section" data-section="b${no}">
            <div class="kq-section-title">${esc(P.judul.B)} <span class="kq-step">${no} / ${unsurNos.length}</span></div>
            <div class="kq-konteks" data-konteks></div>
            <div class="kq-q" data-field="b${no}">
                <div class="kq-label kq-label-big"><span class="kq-kode">${esc(u.kode)}</span> ${esc(u.teks)}</div>
                ${u.keterangan ? `<div class="kq-ket">${esc(u.keterangan)}</div>` : ''}
                <div class="kq-opsi">
                    ${u.opsi.map((o, i) => `
                        <input type="radio" id="${uid}-b${no}-${i}" name="b${no}" value="${o.nilai}" data-label="${esc(o.label)}">
                        <label for="${uid}-b${no}-${i}"><span class="kq-nilai">${o.nilai}</span><span>${esc(o.label)}</span></label>`).join('')}
                </div>
                <div class="kq-err" data-err="b${no}" hidden></div>
            </div>
            <div class="kq-q kq-alasan" data-field="b${no}_alasan" hidden>
                <label class="kq-label" for="${uid}-b${no}-alasan">Alasan <span class="kq-wajib">wajib diisi</span></label>
                <textarea id="${uid}-b${no}-alasan" name="b${no}_alasan" maxlength="2000" rows="3" placeholder="Tuliskan alasan jawaban Anda"></textarea>
                <div class="kq-err" data-err="b${no}_alasan" hidden></div>
            </div>
        </section>`;
    }).join('');

    const c1Opsi = Object.entries(P.c1.opsi);
    root.innerHTML = `
        <section class="kq-section" data-section="a12">
            <div class="kq-section-title">${esc(P.judul.A)}</div>
            ${q('A1', A.perusahaan.label, `
                <select class="kq-input" name="perusahaan_kode" id="${uid}-perusahaan">
                    <option value="">— Pilih perusahaan —</option>
                    ${M.perusahaan.map((p) => `<option value="${esc(p.kode)}">${esc(p.nama)}${sudah.includes(p.kode) ? ' (sudah diisi)' : ''}</option>`).join('')}
                </select>`, { field: 'perusahaan_kode', ket: A.perusahaan.keterangan })}
            ${q('A2', A.desa.label, `
                <select class="kq-input" name="desa_id" id="${uid}-desa" disabled>
                    <option value="">— Pilih perusahaan dulu —</option>
                </select>`, { field: 'desa_id', ket: 'Hanya desa binaan perusahaan terpilih.' })}
        </section>

        <section class="kq-section" data-section="identitas">
            <div class="kq-section-title">${esc(P.judul.A)}</div>
            ${q('A3', A.nama.label, `<input class="kq-input" type="text" name="nama_responden" maxlength="150" autocomplete="off">`, { field: 'nama_responden' })}
            ${q('A4', A.usia.label, `<input class="kq-input kq-usia" type="number" name="usia" min="${A.usia.min || 15}" max="${A.usia.max || 100}" inputmode="numeric"> <span class="kq-ket">tahun (${A.usia.min || 15}–${A.usia.max || 100})</span>`, { field: 'usia' })}
            ${q('A5', A.jenis_kelamin.label, chips('jenis_kelamin', A.jenis_kelamin.opsi), { field: 'jenis_kelamin' })}
            ${q('A6', A.pekerjaan.label, `<input class="kq-input" type="text" name="pekerjaan" maxlength="100" autocomplete="off" placeholder="mis. Petani, Guru, Ibu rumah tangga">`, { field: 'pekerjaan' })}
            ${q('A7', A.penerima_manfaat.label, chips('penerima_manfaat', A.penerima_manfaat.opsi), { field: 'penerima_manfaat' })}
        </section>

        <section class="kq-section" data-section="program">
            <div class="kq-section-title">${esc(P.judul.A)}</div>
            ${q('A8', A.program.label, '<div class="kq-a8" data-a8></div>', { field: 'kategori', ket: 'Bisa pilih lebih dari 1. Centang kategori, lalu centang program yang diketahui.', opsional: true })}
        </section>

        ${unsurHtml}

        <section class="kq-section" data-section="c1">
            <div class="kq-section-title">${esc(P.judul.C)}</div>
            ${q('C1', P.c1.teks, chips('c1', c1Opsi.map(([v]) => v)), { field: 'c1' })}
            ${c1Opsi.map(([v, o], i) => `
                <div class="kq-q kq-lanjutan" data-field="c1_isian" data-c1="${esc(v)}" hidden>
                    <label class="kq-label" for="${uid}-c1-${i}">${esc(o.label)}</label>
                    <textarea id="${uid}-c1-${i}" data-c1-isian="${esc(v)}" maxlength="2000" rows="3"></textarea>
                    <div class="kq-err" data-err="c1_isian" hidden></div>
                </div>`).join('')}
        </section>`;

    const $ = (sel) => root.querySelector(sel);
    const $$ = (sel) => [...root.querySelectorAll(sel)];
    const perusahaanSel = $(`#${uid}-perusahaan`), desaSel = $(`#${uid}-desa`), a8 = $('[data-a8]');
    let desaPreferensi = null; // desa yang ingin dipilih otomatis bila tersedia (prefill)

    // ---------- A1 -> A2 ----------
    function isiDesa() {
        const p = perusahaanByKode[perusahaanSel.value];
        const sebelumnya = desaSel.value || desaPreferensi;
        if (!p) {
            desaSel.innerHTML = '<option value="">— Pilih perusahaan dulu —</option>';
            desaSel.disabled = true;
        } else {
            desaSel.innerHTML = '<option value="">— Pilih desa —</option>'
                + p.desa.map((d) => `<option value="${d.id}">${esc(d.nama)}</option>`).join('');
            desaSel.disabled = false;
            if (sebelumnya && p.desa.some((d) => String(d.id) === String(sebelumnya))) desaSel.value = String(sebelumnya);
        }
        isiProgram();
    }

    // ---------- A2 -> A8 ----------
    function pilihan() {
        return ((M.program[perusahaanSel.value] || {})[desaSel.value]) || {};
    }
    function isiProgram(keep = null) {
        const data = pilihan();
        const kategori = P.kategori.filter((k) => (data[k] || []).length);
        const dipilih = keep || { kategori: read().kategori, rincian: read().rincian };
        if (!perusahaanSel.value || !desaSel.value) {
            a8.innerHTML = '<div class="kq-kosong">Pilih perusahaan dan desa dulu.</div>';
        } else if (!kategori.length) {
            a8.innerHTML = '<div class="kq-kosong">Belum ada program perusahaan ini yang tercatat di desa ini.</div>';
        } else {
            a8.innerHTML = kategori.map((k, i) => `
                <div class="kq-kat" data-kat="${esc(k)}">
                    <input type="checkbox" id="${uid}-kat-${i}" name="kategori[]" value="${esc(k)}">
                    <label for="${uid}-kat-${i}" class="kq-kat-label">${esc((M.kategori_nama || {})[k] || k)} <span class="kq-ket">(${data[k].length} program)</span></label>
                    <div class="kq-rincian" hidden>
                        ${data[k].map((r, j) => `
                            <label class="kq-cek"><input type="checkbox" name="rincian[]" value="${esc(r.id)}"> <span>${esc(r.nama)}</span></label>`).join('')}
                    </div>
                </div>`).join('');
            for (const el of $$('[name="kategori[]"]')) el.checked = dipilih.kategori.includes(el.value);
            for (const el of $$('[name="rincian[]"]')) el.checked = dipilih.rincian.includes(el.value);
            // Rincian yang tercentang ikut mencentang kategorinya
            for (const box of $$('.kq-kat')) {
                if (box.querySelector('[name="rincian[]"]:checked')) box.querySelector('[name="kategori[]"]').checked = true;
            }
        }
        tampilRincian();
        konteks();
    }
    function tampilRincian() {
        for (const box of $$('.kq-kat')) {
            const on = box.querySelector('[name="kategori[]"]').checked;
            box.querySelector('.kq-rincian').hidden = !on;
            box.classList.toggle('kq-on', on);
            if (!on) for (const c of box.querySelectorAll('[name="rincian[]"]')) c.checked = false;
        }
    }

    // ---------- Konteks bagian B ----------
    function konteks() {
        const p = perusahaanByKode[perusahaanSel.value];
        const d = p && p.desa.find((x) => String(x.id) === String(desaSel.value));
        const teks = p && d ? P.konteks.replace('{perusahaan}', p.nama).replace('{desa}', d.nama) : '';
        for (const el of $$('[data-konteks]')) { el.textContent = teks; el.hidden = !teks; }
    }

    // ---------- Alasan B & lanjutan C1 ----------
    function tampilAlasan(no) {
        const sel = root.querySelector(`[name="b${no}"]:checked`);
        const perlu = !!sel && P.unsur[no].alasan_untuk.includes(sel.dataset.label);
        const box = root.querySelector(`[data-field="b${no}_alasan"]`);
        box.hidden = !perlu;
    }
    function tampilC1() {
        const v = (root.querySelector('[name="c1"]:checked') || {}).value || '';
        for (const box of $$('[data-c1]')) box.hidden = box.dataset.c1 !== v;
    }

    // Desa pilihan (atau desa prefill) dipertahankan bila juga desa binaan perusahaan yang baru dipilih
    perusahaanSel.addEventListener('change', () => isiDesa());
    desaSel.addEventListener('change', () => { desaPreferensi = null; isiProgram({ kategori: [], rincian: [] }); });
    root.addEventListener('change', (e) => {
        const t = e.target;
        if (t.name === 'kategori[]') tampilRincian();
        const m = /^b(\d+)$/.exec(t.name || '');
        if (m) tampilAlasan(Number(m[1]));
        if (t.name === 'c1') tampilC1();
        clearError(t.name);
        cfg.onChange && cfg.onChange(t);
    });
    root.addEventListener('input', (e) => clearError(e.target.name || (e.target.dataset.c1Isian !== undefined ? 'c1_isian' : '')));

    // ---------- Baca / isi ----------
    const val = (name) => {
        const els = $$(`[name="${name}"]`);
        if (!els.length) return '';
        if (els[0].type === 'radio') return (els.find((e) => e.checked) || {}).value || '';
        return els[0].value;
    };
    function read() {
        const data = {
            perusahaan_kode: perusahaanSel.value,
            desa_id: desaSel.value ? Number(desaSel.value) : null,
            nama_responden: val('nama_responden').trim(),
            usia: val('usia') === '' ? null : Number(val('usia')),
            jenis_kelamin: val('jenis_kelamin'),
            pekerjaan: val('pekerjaan').trim(),
            penerima_manfaat: val('penerima_manfaat'),
            kategori: $$('[name="kategori[]"]:checked').map((e) => e.value),
            rincian: $$('[name="rincian[]"]:checked').map((e) => e.value),
            c1: val('c1'),
            c1_isian: '',
        };
        for (const no of unsurNos) {
            const b = val('b' + no);
            data['b' + no] = b ? Number(b) : null;
            const box = root.querySelector(`[data-field="b${no}_alasan"]`);
            data['b' + no + '_alasan'] = box.hidden ? '' : val('b' + no + '_alasan').trim();
        }
        const isian = root.querySelector(`[data-c1-isian="${CSS.escape(data.c1)}"]`);
        data.c1_isian = isian ? isian.value.trim() : '';
        return data;
    }
    function setRadio(name, v) {
        for (const el of $$(`[name="${name}"]`)) el.checked = v !== null && v !== undefined && String(el.value) === String(v);
    }
    function fill(d = {}) {
        reset(false);
        perusahaanSel.value = d.perusahaan_kode || '';
        desaPreferensi = d.desa_id ? String(d.desa_id) : null;
        isiDesa();
        isiProgram({ kategori: d.kategori || [], rincian: d.rincian || [] });
        for (const k of ['nama_responden', 'usia', 'pekerjaan']) {
            const el = root.querySelector(`[name="${k}"]`); if (el) el.value = d[k] ?? '';
        }
        setRadio('jenis_kelamin', d.jenis_kelamin);
        setRadio('penerima_manfaat', d.penerima_manfaat === true ? 'Ya' : d.penerima_manfaat === false ? 'Tidak' : d.penerima_manfaat);
        for (const no of unsurNos) {
            setRadio('b' + no, d['b' + no]);
            root.querySelector(`[name="b${no}_alasan"]`).value = d['b' + no + '_alasan'] || '';
            tampilAlasan(no);
        }
        setRadio('c1', d.c1);
        for (const t of $$('[data-c1-isian]')) t.value = t.dataset.c1Isian === d.c1 ? (d.c1_isian || '') : '';
        tampilC1();
    }
    function reset(full = true) {
        for (const el of $$('input[type=text], input[type=number], textarea')) el.value = '';
        for (const el of $$('input[type=radio], input[type=checkbox]')) el.checked = false;
        perusahaanSel.value = '';
        desaPreferensi = null;
        isiDesa();
        unsurNos.forEach(tampilAlasan);
        tampilC1();
        clearError();
    }

    // ---------- Validasi (sama dengan KuesionerService) ----------
    function problems() {
        const d = read();
        const out = [];
        const add = (field, section, message) => out.push({ field, section, message });
        if (!d.perusahaan_kode) add('perusahaan_kode', 'a12', 'A1 Perusahaan pemberi bantuan wajib dipilih.');
        if (!d.desa_id) add('desa_id', 'a12', 'A2 Nama desa wajib dipilih.');
        if (!d.nama_responden) add('nama_responden', 'identitas', 'A3 Nama responden wajib diisi.');
        const min = A.usia.min || 15, max = A.usia.max || 100;
        if (d.usia === null || Number.isNaN(d.usia)) add('usia', 'identitas', 'A4 Usia wajib diisi.');
        else if (!Number.isInteger(d.usia) || d.usia < min || d.usia > max) add('usia', 'identitas', `A4 Usia harus angka ${min}–${max}.`);
        if (!d.jenis_kelamin) add('jenis_kelamin', 'identitas', 'A5 Jenis kelamin wajib dipilih.');
        if (!d.pekerjaan) add('pekerjaan', 'identitas', 'A6 Pekerjaan wajib diisi.');
        if (!d.penerima_manfaat) add('penerima_manfaat', 'identitas', 'A7 Penerima manfaat wajib dipilih.');
        for (const no of unsurNos) {
            if (!d['b' + no]) { add('b' + no, 'b' + no, `B${no} belum dijawab.`); continue; }
            const box = root.querySelector(`[data-field="b${no}_alasan"]`);
            if (!box.hidden && !d['b' + no + '_alasan']) add('b' + no + '_alasan', 'b' + no, `Alasan B${no} wajib diisi untuk jawaban ini.`);
        }
        if (!d.c1) add('c1', 'c1', 'C1 belum dijawab.');
        else if (!d.c1_isian) add('c1_isian', 'c1', 'Isian lanjutan C1 wajib diisi.');
        return out;
    }
    function check(section = null) {
        const list = problems().filter((p) => !section || p.section === section);
        return list[0] || null;
    }

    // ---------- Pesan error ----------
    function clearError(field) {
        for (const el of $$('.kq-err')) {
            if (!field || el.dataset.err === field || (field === 'kategori[]' && el.dataset.err === 'kategori')) { el.hidden = true; el.textContent = ''; }
        }
        for (const el of $$('.kq-q.kq-salah')) {
            if (!field || el.dataset.field === field) el.classList.remove('kq-salah');
        }
    }
    function showErrors(errors) {
        clearError();
        let first = null;
        for (const [field, msg] of Object.entries(errors || {})) {
            const key = field.replace(/\.\d+$/, '');
            const target = key === 'rincian' ? 'kategori' : key;
            // Pilih kotak pesan yang wadahnya tidak tersembunyi (C1 punya dua isian lanjutan);
            // mulai dari induknya karena kotak pesan itu sendiri ber-atribut hidden.
            const candidates = [...root.querySelectorAll(`[data-err="${target}"]`)];
            const err = candidates.find((e) => !e.parentElement.closest('.kq-q[hidden]')) || candidates[0];
            if (!err) continue;
            err.textContent = Array.isArray(msg) ? msg[0] : msg;
            err.hidden = false;
            err.closest('.kq-q')?.classList.add('kq-salah');
            const section = err.closest('[data-section]')?.dataset.section;
            if (!first) first = { field: target, section, el: err };
        }
        return first;
    }
    function sectionOf(field) {
        const el = root.querySelector(`[data-field="${field}"]`);
        return el ? el.closest('[data-section]').dataset.section : null;
    }

    reset();
    return {
        read, fill, reset, check, problems, showErrors, clearError, sectionOf,
        sections: () => $$('[data-section]').map((s) => s.dataset.section),
        konteksTeks: () => (root.querySelector('[data-konteks]') || {}).textContent || '',
    };
};
</script>

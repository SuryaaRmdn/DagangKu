(function () {
  'use strict';
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
  const nf = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });
  const rp = (n) => (n < 0 ? '-' : '') + 'Rp' + nf.format(Math.abs(Math.round(n || 0)));
  const val = (el) => parseFloat(el && el.value) || 0;
  const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

  /* ---- tema terang/gelap ---- */
  const root = document.documentElement;
  try { const t = localStorage.getItem('dk-theme'); if (t) root.dataset.theme = t; } catch (e) {}
  document.addEventListener('click', (e) => {
    if (e.target.closest('[data-theme-toggle]')) {
      const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
      root.dataset.theme = next;
      try { localStorage.setItem('dk-theme', next); } catch (e2) {}
      renderCharts();
    }
    if (e.target.closest('.burger')) $('.side')?.classList.toggle('open');
  });

  /* ---- konfirmasi untuk aksi penting ---- */
  document.addEventListener('submit', (e) => {
    const msg = e.target.dataset.confirm;
    if (msg && !window.confirm(msg)) e.preventDefault();
  });

  /* ---- grafik SVG sederhana ---- */
  const short = (n) => {
    const a = Math.abs(n);
    if (a >= 1e9) return (n / 1e9).toFixed(1).replace('.0', '') + ' M';
    if (a >= 1e6) return (n / 1e6).toFixed(1).replace('.0', '') + ' jt';
    if (a >= 1e3) return Math.round(n / 1e3) + ' rb';
    return String(Math.round(n));
  };
  function renderCharts() {
    $$('[data-chart]').forEach((el) => {
      let data = [];
      try { data = JSON.parse(el.dataset.chart); } catch (e) {}
      const W = Math.max(el.clientWidth, 320), H = 240, m = { l: 52, r: 10, t: 10, b: 28 };
      const all = data.flatMap((d) => [d.omzet, d.expense, d.profit]);
      if (!data.length || all.every((v) => v === 0)) {
        el.innerHTML = '<div class="empty">Belum ada transaksi pada periode ini.</div>';
        return;
      }
      const max = Math.max(0, ...all), min = Math.min(0, ...all);
      const y = (v) => m.t + (H - m.t - m.b) * (1 - (v - min) / ((max - min) || 1));
      const step = (W - m.l - m.r) / data.length, bw = Math.max(2, Math.min(18, step / 3));
      let s = `<svg viewBox="0 0 ${W} ${H}" width="100%" height="${H}" role="img" aria-label="Grafik omzet, pengeluaran, dan laba per tanggal">`;
      for (let i = 0; i <= 4; i++) {
        const v = min + ((max - min) * i) / 4, yy = y(v);
        s += `<line x1="${m.l}" x2="${W - m.r}" y1="${yy}" y2="${yy}" stroke="var(--line)"/><text x="${m.l - 6}" y="${yy + 4}" text-anchor="end" font-size="10" fill="var(--muted)">${short(v)}</text>`;
      }
      const every = Math.ceil(data.length / 10);
      data.forEach((d, i) => {
        const cx = m.l + step * i + step / 2;
        s += `<rect x="${cx - bw - 1}" y="${Math.min(y(d.omzet), y(0))}" width="${bw}" height="${Math.abs(y(d.omzet) - y(0))}" fill="var(--blue)" rx="2"><title>${d.date} omzet ${rp(d.omzet)}</title></rect>`;
        s += `<rect x="${cx + 1}" y="${Math.min(y(d.expense), y(0))}" width="${bw}" height="${Math.abs(y(d.expense) - y(0))}" fill="var(--amber)" rx="2"><title>${d.date} pengeluaran ${rp(d.expense)}</title></rect>`;
        if (i % every === 0) s += `<text x="${cx}" y="${H - 8}" text-anchor="middle" font-size="10" fill="var(--muted)">${d.date}</text>`;
      });
      const pts = data.map((d, i) => `${m.l + step * i + step / 2},${y(d.profit)}`).join(' ');
      s += `<polyline points="${pts}" fill="none" stroke="var(--green)" stroke-width="2.2" stroke-linejoin="round"/>`;
      data.forEach((d, i) => { s += `<circle cx="${m.l + step * i + step / 2}" cy="${y(d.profit)}" r="3" fill="var(--green)"><title>${d.date} laba ${rp(d.profit)}</title></circle>`; });
      el.innerHTML = s + '</svg>';
    });
  }
  window.addEventListener('resize', renderCharts);
  document.addEventListener('DOMContentLoaded', renderCharts);

  /* ---- form multi-item: penjualan & pembelian ---- */
  function initItems() {
    const box = $('#items');
    if (!box) return;
    const mode = box.dataset.mode; // sale | purchase
    const products = window.PRODUCTS || [];
    const priceKey = mode === 'sale' ? 'unit_price' : 'unit_cost';
    const priceLabel = mode === 'sale' ? 'Harga jual' : 'Harga beli';
    let idx = 0;

    const options = '<option value="">Pilih produk…</option>' +
      products.map((p) => `<option value="${p.id}">${esc(p.name)}${p.sku ? ' (' + esc(p.sku) + ')' : ''}</option>`).join('');

    function addRow(pre) {
      const i = idx++;
      const div = document.createElement('div');
      div.className = 'it';
      div.innerHTML = `
        <div class="p"><label>Produk</label><select name="items[${i}][product_id]" required>${options}</select><div class="hint stock-hint"></div></div>
        <div><label>Jumlah</label><input type="number" step="any" min="0.01" name="items[${i}][quantity]" value="1" required></div>
        <div><label>${priceLabel}</label><input type="number" step="any" min="0" name="items[${i}][${priceKey}]" required></div>
        <div><label>Diskon (Rp)</label><input type="number" step="any" min="0" name="items[${i}][discount]" value="0"></div>
        <div class="sub">Rp0</div>
        <button type="button" class="btn ghost danger sm rm" aria-label="Hapus baris">Hapus</button>`;
      box.appendChild(div);
      if (pre) {
        div.querySelector('select').value = pre.product_id || '';
        div.querySelector('[name$="[quantity]"]').value = pre.quantity ?? 1;
        div.querySelector(`[name$="[${priceKey}]"]`).value = pre[priceKey] ?? '';
        div.querySelector('[name$="[discount]"]').value = pre.discount ?? 0;
        onProduct(div, false);
      }
      calc();
    }

    function onProduct(row, fill = true) {
      const p = products.find((x) => String(x.id) === row.querySelector('select').value);
      const hint = row.querySelector('.stock-hint');
      if (!p) { hint.textContent = ''; return; }
      const price = row.querySelector(`[name$="[${priceKey}]"]`);
      if (fill && !price.value) price.value = mode === 'sale' ? p.price : Math.round(p.cost);
      hint.textContent = `Stok ${nf.format(p.stock)} ${p.unit}` + (mode === 'purchase' ? ` · biaya rata-rata ${rp(p.cost)}` : '');
      if (fill) price.value = mode === 'sale' ? p.price : Math.round(p.cost);
    }

    function calc() {
      let subtotal = 0;
      $$('.it', box).forEach((row) => {
        const q = val(row.querySelector('[name$="[quantity]"]'));
        const pr = val(row.querySelector(`[name$="[${priceKey}]"]`));
        const d = Math.min(val(row.querySelector('[name$="[discount]"]')), q * pr);
        const sub = Math.max(0, q * pr - d);
        row.querySelector('.sub').textContent = rp(sub);
        subtotal += sub;
      });
      const trx = mode === 'sale' ? Math.min(val($('#discount')), subtotal) : 0;
      const total = subtotal - trx;
      $('#subtotal') && ($('#subtotal').textContent = rp(subtotal));
      $('#grand').textContent = rp(total);
      if (mode === 'sale') {
        const pay = $('#payment_method').value;
        const credit = pay === 'piutang';
        $('#cash-box').style.display = pay === 'tunai' || credit ? '' : 'none';
        const cb = $('#credit-box');
        if (cb) cb.style.display = credit ? '' : 'none';
        const lbl = $('#paid-label');
        if (lbl) lbl.textContent = credit ? 'Uang muka (Rp, boleh 0)' : 'Uang diterima (Rp)';
        const cl = $('#change-label');
        if (cl) cl.textContent = credit ? 'Sisa piutang' : 'Kembalian';
        const paid = val($('#paid'));
        const diff = paid - total;
        const out = $('#change');
        if (credit) {
          out.textContent = rp(Math.max(0, total - paid));
          out.className = '';
        } else {
          out.textContent = diff >= 0 ? rp(diff) : 'Kurang ' + rp(-diff);
          out.className = diff >= 0 ? 'pos' : 'neg';
        }
      }
    }

    box.addEventListener('input', calc);
    box.addEventListener('change', (e) => { if (e.target.tagName === 'SELECT') { onProduct(e.target.closest('.it')); calc(); } });
    box.addEventListener('click', (e) => {
      if (e.target.closest('.rm')) {
        if ($$('.it', box).length > 1) { e.target.closest('.it').remove(); calc(); }
      }
    });
    ['#discount', '#paid', '#payment_method'].forEach((s) => { $(s)?.addEventListener('input', calc); $(s)?.addEventListener('change', calc); });
    $('#add-row').addEventListener('click', () => addRow());
    const old = window.OLD_ITEMS && Object.values(window.OLD_ITEMS);
    if (old && old.length) old.forEach(addRow); else addRow();
  }
  document.addEventListener('DOMContentLoaded', initItems);

  /* ---- pembelian: tampilkan kolom utang bila dipilih ---- */
  document.addEventListener('DOMContentLoaded', () => {
    const sel = $('#payment_type');
    if (!sel) return;
    const sync = () => {
      const on = sel.value === 'utang';
      ['#debt-paid', '#debt-due'].forEach((id) => { const el = $(id); if (el) el.style.display = on ? '' : 'none'; });
    };
    sel.addEventListener('change', sync);
    sync();
  });

  /* ---- kalkulator keuangan ---- */
  const calcs = {
    modal: (f) => {
      const total = f.awal + f.tambahan, need = f.sewa + f.alat + f.stok + f.lain;
      const gap = total - need;
      return `Total setoran modal: <b>${rp(total)}</b><br>Kebutuhan dana: <b>${rp(need)}</b><br>` +
        (gap >= 0 ? `Dana mencukupi, sisa <b class="pos">${rp(gap)}</b>` : `Kekurangan dana <b class="neg">${rp(-gap)}</b>`);
    },
    harga: (f) => {
      const cost = f.hpp + f.biaya;
      if (cost <= 0) return 'Isi HPP per unit lebih dari 0.';
      if (f.mode === 'margin' && f.persen >= 100) return 'Margin harus di bawah 100%.';
      const price = f.mode === 'margin' ? cost / (1 - f.persen / 100) : cost * (1 + f.persen / 100);
      return `Saran harga jual: <b>${rp(price)}</b><br>Laba per unit: <b>${rp(price - cost)}</b>`;
    },
    diskon: (f) => {
      const cut = f.potongan > 0 ? f.potongan : f.harga * f.persen / 100;
      const after = Math.max(0, f.harga - cut);
      return `Potongan: <b>${rp(Math.min(cut, f.harga))}</b><br>Harga setelah diskon: <b>${rp(after)}</b>`;
    },
    laba: (f) => {
      const gross = f.omzet - f.hpp, net = gross - f.opex;
      const m = f.omzet > 0 ? (net / f.omzet * 100).toFixed(2).replace('.', ',') + '%' : '-';
      return `Laba kotor: <b>${rp(gross)}</b><br>` + (net >= 0 ? `Laba bersih: <b class="pos">${rp(net)}</b>` : `Rugi: <b class="neg">${rp(-net)}</b>`) + `<br>Margin laba bersih: <b>${m}</b>`;
    },
    margin: (f) => f.omzet > 0 ? `Margin laba: <b>${(f.laba / f.omzet * 100).toFixed(2).replace('.', ',')}%</b>` : 'Omzet harus lebih dari 0.',
    kembalian: (f) => {
      const d = f.diterima - f.tagihan;
      return d >= 0 ? `Kembalian: <b class="pos">${rp(d)}</b>` : `Kurang bayar: <b class="neg">${rp(-d)}</b>`;
    },
    impas: (f) => {
      const c = f.harga - f.variabel;
      if (c <= 0) return 'Harga jual harus lebih besar dari biaya variabel per unit.';
      const u = Math.ceil(f.tetap / c);
      return `Kontribusi per unit: <b>${rp(c)}</b><br>Titik impas: <b>${nf.format(u)} unit</b> (omzet ${rp(u * f.harga)})`;
    },
    biaya: (f, form) => {
      const lines = (form.querySelector('[name=daftar]').value || '').split('\n');
      const map = {}; let sum = 0;
      lines.forEach((l) => {
        const m = l.trim().match(/^(.*?)[\s:=-]*([\d.,]+)$/);
        if (!m) return;
        const n = parseFloat(m[2].replace(/\./g, '').replace(',', '.')) || 0;
        const k = (m[1].trim() || 'Lainnya').toLowerCase();
        map[k] = (map[k] || 0) + n; sum += n;
      });
      const rows = Object.entries(map).map(([k, v]) => `${esc(k)}: <b>${rp(v)}</b>`).join('<br>');
      return (rows || 'Tulis satu biaya per baris, mis. "Listrik 150000".') + (sum ? `<br><br>Total: <b>${rp(sum)}</b>` : '');
    },
  };
  function runCalc(form) {
    const f = {};
    $$('input,select', form).forEach((el) => { f[el.name] = el.type === 'number' ? val(el) : el.value; });
    $('.result', form).innerHTML = calcs[form.dataset.calc](f, form);
  }
  document.addEventListener('DOMContentLoaded', () => {
    $$('form[data-calc]').forEach((form) => {
      form.addEventListener('input', () => runCalc(form));
      form.addEventListener('submit', (e) => e.preventDefault());
      runCalc(form);
    });
    $$('.tabs button').forEach((b) => b.addEventListener('click', () => {
      $$('.tabs button').forEach((x) => x.classList.toggle('on', x === b));
      $$('.calc').forEach((c) => c.classList.toggle('on', c.dataset.calc === b.dataset.tab));
    }));
  });
})();

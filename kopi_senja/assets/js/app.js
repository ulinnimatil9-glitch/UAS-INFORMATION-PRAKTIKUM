// ============================================================
//  Halaman Transaksi Baru: tab kategori, pencarian, keranjang
// ============================================================
(function () {
    const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
    const tabs = document.querySelectorAll('#tabs .tab');
    const sections = document.querySelectorAll('.kat-section');
    const cari = document.getElementById('cari');
    const qtyInputs = document.querySelectorAll('.qty');
    const bayar = document.getElementById('bayar');
    let katAktif = 'all';

    // --- Filter tab + pencarian (jumlah yang sudah diisi tidak hilang) ---
    function filter() {
        const q = cari.value.trim().toLowerCase();
        let adaTampil = false;
        sections.forEach(sec => {
            const cocokTab = katAktif === 'all' || sec.dataset.kat === katAktif;
            let adaCard = false;
            sec.querySelectorAll('.menu-card').forEach(card => {
                const tampil = !q || card.dataset.nama.includes(q);
                card.classList.toggle('hidden', !tampil);
                if (tampil) adaCard = true;
            });
            const tampilSec = cocokTab && adaCard;
            sec.classList.toggle('hidden', !tampilSec);
            if (tampilSec) adaTampil = true;
        });
        document.getElementById('kosong').classList.toggle('hidden', adaTampil);
    }
    tabs.forEach(t => t.addEventListener('click', () => {
        tabs.forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        katAktif = t.dataset.kat;
        filter();
    }));
    cari.addEventListener('input', filter);

    // --- Hitung total & ringkasan pesanan ---
    function hitung() {
        let total = 0, html = '';
        qtyInputs.forEach(inp => {
            let qty = parseInt(inp.value) || 0;
            if (qty < 0) qty = 0;
            inp.closest('.menu-card').classList.toggle('dipilih', qty > 0);
            if (qty > 0) {
                const sub = qty * parseInt(inp.dataset.harga);
                total += sub;
                html += `<div class="ringkas-row"><span>${inp.dataset.nama} × ${qty}</span><span>${rp(sub)}</span></div>`;
            }
        });
        document.getElementById('ringkasan').innerHTML =
            html || '<div class="empty-note" style="padding:10px 0;">Belum ada item dipilih.</div>';
        document.getElementById('total').textContent = rp(total);
        const b = parseInt(bayar.value) || 0;
        document.getElementById('kembalian').textContent = rp(Math.max(0, b - total));
        document.getElementById('btnSimpan').disabled = !(total > 0 && b >= total);
        hitung.total = total;
    }
    qtyInputs.forEach(inp => {
        inp.addEventListener('input', hitung);
        const card = inp.closest('.menu-card');
        card.querySelector('.btn-plus').addEventListener('click', () => {
            inp.value = Math.min(99, (parseInt(inp.value) || 0) + 1); hitung();
        });
        card.querySelector('.btn-min').addEventListener('click', () => {
            inp.value = Math.max(0, (parseInt(inp.value) || 0) - 1); hitung();
        });
    });
    bayar.addEventListener('input', hitung);
    document.querySelectorAll('[data-cepat]').forEach(btn => btn.addEventListener('click', () => {
        bayar.value = btn.dataset.cepat === 'pas' ? (hitung.total || 0) : btn.dataset.cepat;
        hitung();
    }));
    hitung();
})();

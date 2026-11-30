const searchBox = document.getElementById('searchBox');
const filterJenis = document.getElementById('filterJenis');
const rows = document.querySelectorAll('#tabelInventaris tbody tr');

function filterTabel() {
    const keyword = (searchBox?.value || '').toLowerCase();
    const jenis   = (filterJenis?.value || '').toLowerCase();
    rows.forEach(row => {
        const nama = row.querySelector('.nama')?.textContent.toLowerCase() || '';
        const jns  = row.querySelector('.jenis')?.textContent.toLowerCase() || '';
        row.style.display = (nama.includes(keyword) && (!jenis || jns === jenis)) ? '' : 'none';
    });
}
searchBox?.addEventListener('input', filterTabel);
filterJenis?.addEventListener('change', filterTabel);

const formPinjam = document.getElementById('formPinjam');
if (formPinjam) {
    formPinjam.addEventListener('submit', function (e) {
        const tp = document.getElementById('tanggal_pinjam').value;
        const tk = document.getElementById('tanggal_kembali').value;
        const jm = document.getElementById('jam_mulai').value;
        const js = document.getElementById('jam_selesai').value;
        const today = new Date().toISOString().split('T')[0];

        if (!tp || !tk) { alert('Tanggal wajib diisi!'); e.preventDefault(); return; }
        if (tp < today) { alert('Tanggal pinjam tidak boleh di masa lalu!'); e.preventDefault(); return; }
        if (tk < tp) { alert('Tanggal kembali tidak boleh sebelum tanggal pinjam!'); e.preventDefault(); return; }
        if (js <= jm) { alert('Jam selesai harus lebih besar dari jam mulai!'); e.preventDefault(); return; }
    });
}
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
        const jumlahInput = document.getElementById('jumlah');
        const now = new Date();
        const today = now.getFullYear() + '-' +
        String(now.getMonth() + 1).padStart(2, '0') + '-' +
        String(now.getDate()).padStart(2, '0');

        if (!tp || !tk) { alert('Tanggal wajib diisi!'); e.preventDefault(); return; }
        if (tp < today) {alert('Tanggal pinjam tidak boleh sebelum hari ini!');e.preventDefault(); return; }
        if (tk < tp) { alert('Tanggal kembali tidak boleh sebelum tanggal pinjam!'); e.preventDefault(); return; }

        const startDateTime = new Date(tp + 'T' + jm);
        const endDateTime   = new Date(tk + 'T' + js);
        if (endDateTime <= startDateTime) {
            alert('Waktu selesai harus lebih besar dari waktu mulai!');
            e.preventDefault();
            return;
        }

        if (jumlahInput) {
            const val = parseInt(jumlahInput.value, 10);
            const max = parseInt(jumlahInput.getAttribute('max'), 10);
            if (isNaN(val) || val < 1) {
                alert('Jumlah pinjam minimal 1 unit!');
                e.preventDefault();
                return;
            }
            if (!isNaN(max) && val > max) {
                alert('Jumlah pinjam tidak boleh melebihi stok tersedia (' + max + ' unit)!');
                e.preventDefault();
                return;
            }
        }
    });
}

{{--
    Dipakai Barang Masuk dan Stok Keluar. Tautan "+ Supplier baru" (#supplier-baru) dibuka di tab baru supaya isian form ini
    tidak hilang. Saat kembali ke tab ini, pilihan #pemasok-id diambil ulang dari halaman yang sama dan supplier yang baru
    ditambahkan langsung terpilih. Isian lain tidak disentuh.
--}}
@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const tautan = document.getElementById('supplier-baru');
            const pilih = document.getElementById('pemasok-id');
            let menunggu = false;
            tautan.addEventListener('click', () => { menunggu = true; });

            window.addEventListener('focus', async function () {
                if (!menunggu) return;
                try {
                    const res = await fetch(location.pathname, { headers: { Accept: 'text/html' } });
                    if (!res.ok) return;
                    const segar = new DOMParser().parseFromString(await res.text(), 'text/html').getElementById('pemasok-id');
                    if (!segar) return;
                    const lama = new Set([...pilih.options].map((o) => o.value));
                    const tambahan = [...segar.options].filter((o) => !lama.has(o.value));
                    if (!tambahan.length) return; // belum disimpan di tab sebelah; coba lagi saat tab ini dibuka berikutnya
                    tambahan.forEach((o) => pilih.add(document.importNode(o, true)));
                    pilih.value = tambahan[tambahan.length - 1].value;
                    pilih.dispatchEvent(new Event('change', { bubbles: true }));
                    menunggu = false;
                } catch (e) { /* jaringan putus: isian tetap aman, pilihan bisa dimuat ulang nanti */ }
            });
        });
    </script>
@endpush

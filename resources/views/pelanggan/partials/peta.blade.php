{{--
    Leaflet + OpenStreetMap (G1) lewat CDN unpkg, versi 1.9.4 dikunci dengan SRI. Tanpa npm (disetujui Cakra 9 Des).
    Peta hanya untuk menghitung jarak garis lurus, BUKAN pelacakan.
    Pakai: @include('pelanggan.partials.peta') di halaman yang butuh peta (Checkout, Akun → alamat).
    Penanda memakai circleMarker (tanpa file gambar ikon).
--}}
@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="">
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
        <script>
            // Jarak garis lurus (Haversine) dalam km. Rumus yang sama WAJIB dipakai di backend (server yang menentukan ongkir).
            window.jarakKm = function (lat1, lng1, lat2, lng2) {
                const R = 6371, rad = (d) => d * Math.PI / 180;
                const dLat = rad(lat2 - lat1), dLng = rad(lng2 - lng1);
                const a = Math.sin(dLat / 2) ** 2 + Math.cos(rad(lat1)) * Math.cos(rad(lat2)) * Math.sin(dLng / 2) ** 2;
                return 2 * R * Math.asin(Math.sqrt(a));
            };
            // [Asumsi] ongkir dibulatkan ke atas per Rp1.000 (Hal terbuka #12, diputuskan di MODE BACKEND)
            window.hitungOngkir = function (km, tarifPerKm) {
                return Math.ceil(km * tarifPerKm / 1000) * 1000;
            };
            window.buatPeta = function (elId, lat, lng, zoom) {
                if (!window.L) return null; // CDN gagal dimuat → halaman tetap jalan tanpa peta
                const peta = L.map(elId, { scrollWheelZoom: false }).setView([lat, lng], zoom || 13);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                }).addTo(peta);
                return peta;
            };
        </script>
    @endpush
@endonce

<footer class="footer">
    <div class="footer__grid container">
        <div class="footer__about">
            <x-brand size="sm" :href="route('beranda')" title="Pusat Layanan Kesehatan" :subtitle="null" />
            <p class="footer__lead">Melayani sivitas akademika UPN "Veteran" Jawa Timur dengan pelayanan medis prima, humanis, dan terintegrasi.</p>
            <span class="footer__badge"><x-icon name="shield-check-green" :size="14" /> Terintegrasi SIAKAD UPN</span>
        </div>

        <div>
            <h2 class="footer__heading"><x-icon name="map-pin" :size="16" /> Lokasi Kampus</h2>
            <address class="footer__body">
                <span class="footer__line">Gedung Wahidin UPN "Veteran" Jawa Timur</span>
                <span class="footer__line">Jl. Raya Rungkut Madya, Gunung Anyar,</span>
                <span class="footer__line">Surabaya</span>
            </address>
        </div>

        <div>
            <h2 class="footer__heading"><x-icon name="clock" :size="16" /> Jam Pelayanan</h2>
            <div class="footer__body">
                <span class="footer__line">Senin - Jumat: {{ \App\Support\Constants::JAM_MULAI }} - {{ \App\Support\Constants::JAM_SELESAI }} WIB</span>
                <span class="footer__line">Sabtu, Minggu &amp; Libur Nasional: Tutup</span>
            </div>
        </div>

        <div>
            <h2 class="footer__heading">Kontak &amp; Darurat</h2>
            <ul class="footer__contacts">
                <li class="footer__contact footer__contact--danger"><x-icon name="siren" :size="16" /> Darurat Kampus: (031) 870 6369</li>
                <li class="footer__contact"><x-icon name="mail" :size="16" /> <a href="mailto:klinik@upnjatim.ac.id">klinik@upnjatim.ac.id</a></li>
                <li class="footer__contact"><x-icon name="phone" :size="16" /> Ext. Poliklinik: 142 / 144</li>
            </ul>
        </div>
    </div>

    <div class="footer__bar">
        <div class="footer__bar-inner container">
            <p>&copy; 2026 Klinik UPN "Veteran" Jawa Timur. Hak Cipta Dilindungi.</p>
            <div class="footer__links">
                <a href="#">Standar Operasional Medis</a>
                <a href="#">Privasi Rekam Medis</a>
            </div>
        </div>
    </div>
</footer>

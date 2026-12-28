import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function LicensePage(props) {
    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page public-license-page">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">INFORMASI LISENSI</span>
                        <h1>Lisensi &amp; Harga</h1>
                        <p>Desain dan aplikasi Inlinesia adalah karya © 2026 Damai digital creative. Halaman ini berisi aturan pakai, pilihan paket event, dan ruang kerja sama sponsor. Tarif paket sudah ditetapkan dan pembayarannya dikonfirmasi manual.</p>
                    </div>
                    <a className="account-edit-link" href={props.routes.home}>Kembali ke beranda</a>
                </header>

                <section className="account-table-card license-section" aria-labelledby="license-comparison-heading">
                    <h2 id="license-comparison-heading">Perbandingan paket event</h2>
                    <div className="license-price-grid license-comparison-grid">
                        <article className="license-price-card license-tier-card">
                            <span className="license-price-tag">GRATIS</span>
                            <h3>Iklan event — Gratis (Rp 0)</h3>
                            <p className="license-price">Rp 0</p>
                            <p>Untuk pengelola yang hanya ingin memasang iklan dan menyebarkan informasi kejuaraan.</p>
                            <p className="license-tier-label">Yang bisa dilakukan</p>
                            <ul className="license-tier-list license-tier-list--yes">
                                <li>Tampil di beranda pada Agenda kejuaraan.</li>
                                <li>Tampil di halaman Jelajahi kejuaraan (/lomba) sebagai informasi event.</li>
                                <li>Rincian event sederhana: nama, tanggal, venue, alamat, skala, deskripsi singkat, WhatsApp pengelola, dan tautan grup WA.</li>
                                <li>Event ditampilkan setelah disetujui admin.</li>
                            </ul>
                            <p className="license-tier-label">Pembatasan</p>
                            <ul className="license-tier-list license-tier-list--no">
                                <li>Tidak dapat membuka pendaftaran atlet.</li>
                                <li>Tidak dapat mengatur KU (kriteria usia).</li>
                                <li>Tidak dapat mengatur perlombaan.</li>
                                <li>Tidak dapat mengelola peserta.</li>
                                <li>Tidak dapat mengelola keuangan.</li>
                            </ul>
                        </article>
                        <article className="license-price-card license-tier-card">
                            <span className="license-price-tag">BERBAYAR</span>
                            <h3>Kelola penuh — Berbayar</h3>
                            <p className="license-price">Rp 149.000/event</p>
                            <p>Untuk organizer yang menjalankan kejuaraan lengkap dengan sistem Inlinesia.</p>
                            <p className="license-tier-label">Yang bisa dilakukan</p>
                            <ul className="license-tier-list license-tier-list--yes">
                                <li>Semua fitur iklan event pada paket gratis.</li>
                                <li>Membuka dan mengelola pendaftaran atlet.</li>
                                <li>Mengatur KU (kriteria usia) dan kategori.</li>
                                <li>Mengatur perlombaan dan jadwalnya.</li>
                                <li>Mengelola data peserta.</li>
                                <li>Mengelola keuangan dan pembayaran.</li>
                                <li>Aktif setelah event disetujui admin.</li>
                            </ul>
                            <p className="license-tier-note">Tarif berlaku per event dan dibayar manual setelah disetujui. Upgrade dari paket iklan tidak perlu mengajukan event baru.</p>
                        </article>
                    </div>
                </section>

                <section className="account-table-card license-section" aria-labelledby="license-price-heading">
                    <h2 id="license-price-heading">Harga &amp; kerja sama</h2>
                    <div className="license-price-grid">
                        <article className="license-price-card">
                            <span className="license-price-tag">BERBAYAR</span>
                            <h3>Kelola penuh</h3>
                            <p className="license-price">Rp 149.000/event</p>
                            <p>Berjangka untuk satu event. Aktif setelah event disetujui Admin; pembayaran dikonfirmasi manual lewat WhatsApp.</p>
                        </article>
                        <article className="license-price-card">
                            <span className="license-price-tag">SPONSOR</span>
                            <h3>Sponsor website &amp; event</h3>
                            <p className="license-price">Website Rp 250.000–1.000.000/bulan · Event Rp 150.000–300.000/event</p>
                            <p>Ruang sponsor bagi brand yang ingin mendukung platform Inlinesia dan/atau kejuaraan tertentu.</p>
                            <ul className="license-tier-list license-tier-list--yes">
                                <li>Banner website Rp 250.000/bulan · Sponsor utama website Rp 1.000.000/bulan.</li>
                                <li>Logo event Rp 150.000/event · Sponsor utama event Rp 300.000/event.</li>
                                <li>Logo pada halaman beranda dan Jelajahi kejuaraan.</li>
                                <li>Penempatan pada kartu event yang disponsori.</li>
                                <li>Pencantuman nama sponsor pada materi dan daftar peserta event.</li>
                            </ul>
                        </article>
                    </div>
                    <p className="license-note">Tarif paket kelola penuh Rp 149.000/event, sponsor website mulai Rp 250.000/bulan, dan sponsor event mulai Rp 150.000/event. Gunakan kontak di bawah untuk mendiskusikan kerja sama.</p>
                </section>

                <section className="account-table-card license-section" aria-labelledby="license-terms-heading">
                    <h2 id="license-terms-heading">Lisensi penggunaan</h2>
                    <ol className="license-terms">
                        <li>Seluruh desain, kode program, teks, dan gambar dalam aplikasi Inlinesia adalah hak cipta © 2026 Damai digital creative, dilindungi Undang-Undang Hak Cipta No. 28 Tahun 2014.</li>
                        <li><strong>Lisensi 1x Beli (Source Code):</strong> Pembeli boleh memakai dan mengubah untuk 1 (satu) website di organisasinya sendiri. Pembeli DILARANG menyalin, menjual kembali, menyebar, atau memberikan source code kepada pihak ketiga.</li>
                        <li><strong>Lisensi Langganan (SaaS):</strong> Pembeli hanya boleh mengakses aplikasi selama langganan aktif dan dibayar. Jika berhenti membayar, akses akan dihentikan.</li>
                        <li>Pembeli DILARANG menghilangkan tulisan copyright © 2026 Damai digital creative dan mengubah nama pembuat.</li>
                        <li>Untuk website ke-2 dan seterusnya, pembeli wajib membeli lisensi tambahan.</li>
                        <li>Pelanggaran lisensi dapat dikenakan sanksi sesuai Undang-Undang Hak Cipta No. 28 Tahun 2014.</li>
                    </ol>
                </section>

                <section className="account-table-card license-section" aria-labelledby="license-ad-heading">
                    <h2 id="license-ad-heading">Iklan &amp; sponsor</h2>
                    <div className="license-price-grid">
                        <article className="license-price-card">
                            <span className="license-price-tag">WEBSITE</span>
                            <h3>Sponsor website</h3>
                            <p className="license-price">Rp 250.000–1.000.000/bulan</p>
                            <p>Pasang banner atau logo brand Anda di beranda dan halaman Jelajahi kejuaraan.</p>
                            <a className="account-edit-link" href={props.routes.sponsorWeb}>Ajukan sponsor website</a>
                        </article>
                        <article className="license-price-card">
                            <span className="license-price-tag">EVENT</span>
                            <h3>Sponsor event</h3>
                            <p className="license-price">Rp 150.000–300.000/event</p>
                            <p>Tampil pada kartu event dan halaman pendaftaran atlet untuk kejuaraan tertentu.</p>
                            <a className="account-edit-link" href={props.routes.sponsorEvent}>Ajukan sponsor event</a>
                        </article>
                    </div>
                </section>

                <section className="account-table-card license-section" aria-labelledby="license-contact-heading">
                    <h2 id="license-contact-heading">Kontak lisensi</h2>
                    <p>Karya <a className="license-contact-link" href="https://damai.kilatschool.my.id/" target="_blank" rel="noopener noreferrer">Damai digital creative</a> — kunjungi portofolio untuk informasi lisensi, harga, dan kerja sama. Pertanyaan juga bisa dikirim ke WhatsApp 085800006248.</p>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default LicensePage;

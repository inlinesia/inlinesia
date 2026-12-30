function AdminDashboardPage(props) {
    const {
        dateLabel,
        activeEventCount,
        athleteCount,
        clubCount,
        pendingApplicationCount,
        events,
        routes,
    } = props;

    const stats = [
        { label: 'KEJUARAAN AKTIF', value: String(activeEventCount).padStart(2, '0'), foot: 'Event disetujui yang belum selesai', color: 'stat-purple', spark: 'spark-purple' },
        { label: 'ATLET TERDAFTAR', value: athleteCount, foot: 'Pendaftaran pada event aktif', color: 'stat-blue', spark: 'spark-blue' },
        { label: 'KLUB BERPARTISIPASI', value: clubCount, foot: 'Klub terwakili pada event aktif', color: 'stat-orange', spark: 'spark-orange' },
        { label: 'PENGAJUAN EVENT PERLU CEK', value: pendingApplicationCount, foot: 'Tinjau pengajuan', href: routes.eventSubmissions, color: 'stat-green', spark: 'spark-green' },
    ];

    return (
        <div className="page-content">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> {dateLabel}</div>
                    <h1>Selamat datang, Panitia <span className="wave">👋</span></h1>
                    <p className="page-subtitle">Pantau event sepatu roda yang dikelola tim Anda dari satu tempat.</p>
                </div>
                <a className="button button-primary" href={routes.guestDashboard}>Kelola event</a>
            </section>

            <section className="hero-banner" aria-label="Ringkasan musim lomba">
                <div className="hero-copy">
                    <span className="hero-kicker"><span /> MUSIM LOMBA 2026</span>
                    <h2>Satu musim,<br />lebih banyak prestasi.</h2>
                    <p>Kelola kejuaraan, atlet, dan hasil lomba dengan lebih rapi—dari pendaftaran sampai podium.</p>
                    <a href="#kejuaraan" className="hero-link">Jelajahi kejuaraan</a>
                </div>
                <div className="hero-art" aria-hidden="true">
                    <div className="art-orbit orbit-one" />
                    <div className="art-orbit orbit-two" />
                    <div className="art-sun" />
                    <div className="art-number">26<span>—</span>06</div>
                    <div className="art-track"><i /><i /><i /><i /><i /></div>
                    <div className="art-caption">KEDIRI<br />ON WHEELS</div>
                </div>
                <span className="hero-decoration decoration-one" />
                <span className="hero-decoration decoration-two" />
            </section>

            <section className="stats-grid" aria-label="Ringkasan data">
                {stats.map((stat) => (
                    <article className="stat-card" key={stat.label}>
                        <div className="stat-top"><span className="stat-label">{stat.label}</span><span className={`stat-icon ${stat.color}`}>✦</span></div>
                        <div className="stat-value">{stat.value}</div>
                        <div className="stat-foot">{stat.href ? <a href={stat.href}>{stat.foot}</a> : stat.foot}</div>
                        <span className={`stat-spark ${stat.spark}`} aria-hidden="true"><i /><i /><i /><i /><i /><i /><i /></span>
                    </article>
                ))}
            </section>

            <div className="content-grid">
                <section className="panel events-panel" id="kejuaraan">
                    <div className="panel-heading">
                        <div>
                            <span className="section-kicker">KALENDER KOMPETISI</span>
                            <h2>Kejuaraan mendatang</h2>
                        </div>
                        <a className="text-link" href={routes.events}>Kelola event</a>
                    </div>
                    <div className="event-list">
                        {events.length === 0 ? (
                            <div className="guest-dashboard-empty"><strong>Belum ada kejuaraan aktif.</strong><p>Event akan tampil setelah disetujui Admin.</p></div>
                        ) : events.map((event) => (
                            <article className="event-row" key={event.id}>
                                <div className="event-date"><strong>{event.day}</strong><span>{event.month}</span></div>
                                <div className="event-info">
                                    <div className="event-name-line"><h3>{event.name}</h3>
                                        <span className={`status ${event.registrationClosed ? 'status-draft' : 'status-open'}`}>
                                            {event.registrationClosed ? 'Pendaftaran ditutup' : 'Disetujui'}
                                        </span>
                                    </div>
                                    <p><span className="event-pin">📍</span> {event.venue}, {event.venueAddress} <span className="event-divider">—</span> <span>{event.raceCount} mata lomba</span></p>
                                </div>
                                <div className="event-participants"><strong>{event.registrationsCount}</strong><span>atlet</span></div>
                                <span className="row-arrow" aria-hidden="true">→</span>
                            </article>
                        ))}
                    </div>
                    <div className="panel-footer"><span className="demo-dot" /> Data kejuaraan dan pendaftaran terbaru</div>
                </section>

                <aside className="panel right-panel" id="peserta">
                    <div className="panel-heading">
                        <div>
                            <span className="section-kicker">YANG PERLU DITINDAKLANJUTI</span>
                            <h2>Agenda panitia</h2>
                        </div>
                        <span className="agenda-count">{pendingApplicationCount}</span>
                    </div>
                    <div className="agenda-list">
                        {pendingApplicationCount > 0 ? (
                            <article className="agenda-item">
                                <span className="agenda-marker marker-violet" />
                                <div><strong>{pendingApplicationCount} pengajuan menunggu tinjauan</strong><p>Periksa data event dari pengelola.</p><a className="agenda-time" href={routes.eventSubmissions}>BUKA PENGAJUAN</a></div>
                            </article>
                        ) : (
                            <div className="guest-dashboard-empty"><strong>Tidak ada pengajuan tertunda.</strong><p>Pengajuan baru akan muncul setelah dikirim pengelola.</p></div>
                        )}
                    </div>
                    <a className="agenda-link" href={routes.events}>Lihat kejuaraan aktif</a>
                </aside>
            </div>

            <section className="module-strip" id="perlombaan">
                <div className="module-intro"><span className="section-kicker">SATU TEMPAT UNTUK SEMUANYA</span><h2>Semua bagian lomba, saling terhubung.</h2></div>
                <div className="module-list">
                    <a className="module-item" id="hasil" href={routes.eventSubmissions}><span className="module-icon module-medal">🏅</span><span><strong>Hasil &amp; podium</strong><small>Catat hasil dan juara</small></span><span className="module-arrow">→</span></a>
                    <a className="module-item" href={routes.events}><span className="module-icon module-race">🛼</span><span><strong>Mata lomba &amp; KU</strong><small>Atur nomor dan kelompok usia</small></span><span className="module-arrow">→</span></a>
                    <a className="module-item" id="keuangan" href={routes.guestDashboard}><span className="module-icon module-money">Rp</span><span><strong>Keuangan</strong><small>Biaya, pembayaran, laporan</small></span><span className="module-arrow">→</span></a>
                </div>
            </section>

            <footer className="page-footer"><span>Ac 2026 - Damai digital creative — <a href={routes.license}>Lisensi</a></span><span>Operasional event sepatu roda <span className="footer-heart">💜</span></span></footer>
        </div>
    );
}

export default AdminDashboardPage;

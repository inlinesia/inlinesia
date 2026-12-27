import { useState } from 'react';

function Logo({ imageUrl, footer = false }) {
    return (
        <span className={`inlinesia-logo${footer ? ' footer-brand-logo' : ''}`}>
            <img className="inlinesia-logo-image" src={imageUrl} alt="" width="62" height="79" />
            <span className="inlinesia-logo-copy">
                <strong>IN<span className="logo-accent">LI</span>NESIA</strong>
                <small>SKATING ORGANIZER</small>
            </span>
        </span>
    );
}

function PublicHeader({ props }) {
    const { routes, user, mainWebSponsors, logoUrl, csrfToken } = props;
    const canManageEvents = user?.canManageEvents;

    return (
        <header className={`public-header${canManageEvents ? ' public-header-account' : ''}`}>
            <a className="public-brand" href={`${routes.home}#beranda`} aria-label="Inlinesia, beranda">
                <Logo imageUrl={logoUrl} />
            </a>
            <nav className="public-nav" aria-label="Navigasi utama">
                <a className="is-current" href={routes.home}>Beranda utama</a>
                <a href={`${routes.home}#kejuaraan`}>Daftar kejuaraan</a>
                <a href={`${routes.home}#layanan`}>Fitur platform</a>
                <a href={`${routes.home}#layanan`}>Alur penggunaan</a>
                <a href={`${routes.home}#kontak`}>Kontak</a>
                <a href={`${routes.home}#tentang`}>Tentang kami</a>
            </nav>
            {mainWebSponsors.length > 0 && (
                <div className="public-header-sponsors" aria-label="Sponsor utama">
                    {mainWebSponsors.map((sponsor) => (
                        <a
                            className="sponsor-web-main-logo"
                            href={sponsor.websiteUrl}
                            key={sponsor.id}
                            target="_blank"
                            rel="noopener noreferrer"
                            title={sponsor.name}
                        >
                            <img src={sponsor.imageUrl} alt={sponsor.name} />
                        </a>
                    ))}
                </div>
            )}
            <div className="public-header-actions">
                {user ? (
                    <>
                        <a className="public-button public-button-account" href={routes.profile}>Profil</a>
                        {canManageEvents && (
                            <>
                                <a className="public-button public-button-account" href={routes.dashboard}>Buka dasbor</a>
                                <a className="public-button public-button-account" href={routes.eventApplication}>Daftarkan event</a>
                            </>
                        )}
                        <form method="POST" action={routes.logout}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <button className="public-login public-logout" type="submit">Keluar</button>
                        </form>
                    </>
                ) : (
                    <>
                        <a className="public-login" href={routes.login}>Masuk</a>
                        <a className="public-button public-button-dark" href={routes.register}>Buat akun</a>
                    </>
                )}
            </div>
        </header>
    );
}

function HomeAuthPanel({ props }) {
    const [activeTab, setActiveTab] = useState(props.activeAuthTab);
    const { routes, roleOptions, csrfToken, oldInput, validationErrors } = props;
    const errors = validationErrors.map((error, index) => <span key={`${index}-${error}`}>{error}</span>);

    return (
        <section className="home-auth" aria-label="Masuk atau daftar akun Inlinesia">
            <input
                className="home-auth-radio"
                type="radio"
                name="home_auth_tab"
                id="home-auth-tab-login"
                checked={activeTab === 'login'}
                onChange={() => setActiveTab('login')}
            />
            <input
                className="home-auth-radio"
                type="radio"
                name="home_auth_tab"
                id="home-auth-tab-register"
                checked={activeTab === 'register'}
                onChange={() => setActiveTab('register')}
            />
            <div className="home-auth-tabs" role="group" aria-label="Pilih masuk atau daftar">
                <label className="home-auth-tab" htmlFor="home-auth-tab-login">Masuk</label>
                <label className="home-auth-tab" htmlFor="home-auth-tab-register">Daftar</label>
            </div>
            <div className="home-auth-panels">
                <div className="home-auth-panel home-auth-panel-login">
                    {activeTab === 'login' && errors.length > 0 && (
                        <div className="home-auth-errors" role="alert">{errors}</div>
                    )}
                    <form method="POST" action={routes.loginStore}>
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="_form" value="login" />
                        <label className="home-auth-field">Email
                            <input
                                name="email"
                                type="email"
                                defaultValue={oldInput.email}
                                autoComplete="username"
                                maxLength="255"
                                placeholder="nama@email.com"
                                required
                            />
                        </label>
                        <label className="home-auth-field">Kata sandi
                            <input
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                placeholder="••••••••"
                                required
                            />
                        </label>
                        <label className="home-auth-remember">
                            <input type="checkbox" name="remember" value="1" />
                            Tetap masuk di perangkat ini
                        </label>
                        <button className="home-auth-submit" type="submit">Masuk ke akun</button>
                    </form>
                </div>
                <div className="home-auth-panel home-auth-panel-register">
                    {activeTab === 'register' && errors.length > 0 && (
                        <div className="home-auth-errors" role="alert">{errors}</div>
                    )}
                    <form method="POST" action={routes.registerStore}>
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="_form" value="register" />
                        <label className="home-auth-field">Nama lengkap
                            <input
                                name="name"
                                type="text"
                                defaultValue={oldInput.name}
                                autoComplete="name"
                                maxLength="120"
                                placeholder="Nama Anda"
                                required
                            />
                        </label>
                        <label className="home-auth-field">Email
                            <input
                                name="email"
                                type="email"
                                defaultValue={oldInput.email}
                                autoComplete="email"
                                maxLength="255"
                                placeholder="nama@email.com"
                                required
                            />
                        </label>
                        <label className="home-auth-field">Nomor WhatsApp <span className="home-auth-optional">opsional</span>
                            <input
                                name="phone"
                                type="tel"
                                defaultValue={oldInput.phone}
                                autoComplete="tel"
                                maxLength="40"
                                placeholder="08xx xxxx xxxx"
                            />
                        </label>
                        <label className="home-auth-field">Sebagai
                            <select name="role" defaultValue={oldInput.role || roleOptions[0]?.value || ''} required>
                                {roleOptions.map((role) => (
                                    <option key={role.value} value={role.value}>{role.label}</option>
                                ))}
                            </select>
                        </label>
                        <label className="home-auth-field">Kata sandi
                            <input
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                minLength="8"
                                placeholder="Minimal 8 karakter"
                                required
                            />
                        </label>
                        <label className="home-auth-field">Ulangi kata sandi
                            <input
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                minLength="8"
                                placeholder="Ulangi kata sandi"
                                required
                            />
                        </label>
                        <button className="home-auth-submit" type="submit">Buat akun</button>
                    </form>
                    <p className="home-auth-note">Setelah daftar, verifikasi email dulu sebelum mengikuti event.</p>
                </div>
            </div>
        </section>
    );
}

// Kartu agenda: ubah struktur dan aksi daftar event pada komponen ini.
function EventCard({ event }) {
    return (
        <article className="listing-event-card">
            <div className="listing-event-date">
                <span>{event.month}</span>
                <strong>{event.day}</strong>
                <small>{event.year}</small>
            </div>
            <div className="listing-event-body">
                <div className="listing-event-meta">
                    <span className="listing-event-type">{event.scale}</span>
                    <span className={`listing-status ${event.registrationIsOpen ? 'listing-status-open' : 'listing-status-preparing'}`}>
                        {event.registrationStatus}
                    </span>
                </div>
                <h3>{event.name}</h3>
                {event.eventSponsor && <span className="sponsor-event-badge">Didukung oleh {event.eventSponsor}</span>}
                {event.shortDescription && <p className="listing-event-summary">{event.shortDescription}</p>}
                <p>{event.venueAddress}</p>
                <div className="listing-event-facts">
                    <span><span aria-hidden="true">⌖</span>{event.venue}</span>
                    <span><span aria-hidden="true">▤</span>{event.raceCount} mata lomba</span>
                    <span><span aria-hidden="true">◷</span>{event.dateRange}</span>
                </div>
            </div>
            {event.registrationAction.url ? (
                <a
                    className="listing-register-link"
                    href={event.registrationAction.url}
                    target={event.registrationAction.external ? '_blank' : undefined}
                    rel={event.registrationAction.external ? 'noopener noreferrer' : undefined}
                >
                    {event.registrationAction.label}
                </a>
            ) : (
                <span className="guest-event-closed">{event.registrationAction.label}</span>
            )}
            {event.whatsappGroupLink && (
                <a className="listing-group-link" href={event.whatsappGroupLink} target="_blank" rel="noopener noreferrer">
                    Gabung grup WA
                </a>
            )}
        </article>
    );
}

// Kartu kontak: ubah kanal dan tautan kontak Inlinesia pada komponen ini.
function ContactCard({ contact }) {
    const contactItems = [
        {
            label: 'EMAIL',
            value: contact.email || 'Belum diisi',
            href: contact.emailUrl,
            action: contact.email ? 'Kirim pesan' : null,
            actionHref: contact.emailMessageUrl,
            icon: '✉',
            isEmpty: !contact.email,
        },
        contact.whatsappUrl && {
            label: 'WHATSAPP',
            value: contact.whatsapp,
            href: contact.whatsappUrl,
            action: 'Chat via WhatsApp',
            actionHref: contact.whatsappMessageUrl,
            icon: '◍',
            external: true,
        },
        contact.phoneUrl && {
            label: 'TELEPON',
            value: contact.phone,
            href: contact.phoneUrl,
            action: 'Hubungi via telepon',
            icon: '☎',
        },
        contact.address && {
            label: 'ALAMAT',
            value: contact.address,
            href: contact.mapsUrl,
            external: true,
            icon: '⌖',
        },
        contact.instagram && {
            label: 'INSTAGRAM',
            value: contact.instagram,
            href: contact.instagramUrl,
            action: 'Lihat profil kami',
            external: true,
            icon: '◎',
        },
        contact.hours && {
            label: 'JAM LAYANAN',
            value: contact.hours,
            icon: '◷',
        },
    ].filter(Boolean);

    return (
        <section className="public-contact" id="kontak" aria-labelledby="contact-heading">
            <div className="contact-heading">
                <span className="public-section-label">HUBUNGI KAMI</span>
                <h2 id="contact-heading">Kontak <span>Inlinesia.</span></h2>
                <p>Butuh informasi kejuaraan, ingin jadi pengelola event, atau ingin bekerja sama? Sampaikan lewat salah satu kanal di bawah ini.</p>
            </div>
            <div className="contact-grid">
                {contactItems.map((item) => (
                    <article className="contact-item" key={item.label}>
                        <span className="contact-icon" aria-hidden="true">{item.icon}</span>
                        <div>
                            <span className="contact-label">{item.label}</span>
                            {item.href ? (
                                <a className="contact-value" href={item.href} target={item.external ? '_blank' : undefined} rel={item.external ? 'noopener noreferrer' : undefined}>
                                    {item.value}
                                </a>
                            ) : (
                                <span className={`contact-value${item.isEmpty ? ' is-empty' : ''}`}>{item.value}</span>
                            )}
                            {item.action && (
                                <a
                                    className={`contact-action${item.actionHref ? '' : ' is-static'}`}
                                    href={item.actionHref || undefined}
                                    target={item.external && item.actionHref ? '_blank' : undefined}
                                    rel={item.external && item.actionHref ? 'noopener noreferrer' : undefined}
                                >
                                    {item.action}
                                </a>
                            )}
                        </div>
                    </article>
                ))}
            </div>
        </section>
    );
}

function PublicFooter({ props }) {
    const { logoUrl, mainWebSponsors, routes } = props;

    return (
        <footer className="public-footer">
            <a className="public-brand footer-brand" href={`${routes.home}#beranda`}>
                <Logo imageUrl={logoUrl} footer />
            </a>
            {mainWebSponsors.length > 0 && (
                <div className="public-footer-sponsors" aria-label="Didukung oleh">
                    <span>Didukung oleh</span>
                    {mainWebSponsors.map((sponsor) => (
                        <a className="sponsor-web-main-logo" href={sponsor.websiteUrl} key={sponsor.id} target="_blank" rel="noopener noreferrer" title={sponsor.name}>
                            <img src={sponsor.imageUrl} alt={sponsor.name} />
                        </a>
                    ))}
                </div>
            )}
            <span className="footer-tagline">Event sepatu roda, dari ide sampai garis finis.</span>
            <span className="footer-copyright">
                © 2026 - Damai digital creative
                <a className="footer-license-link" href={routes.champions}>Histori juara</a>
                <a className="footer-license-link" href={routes.license}>Lisensi</a>
            </span>
        </footer>
    );
}

function HomePage(props) {
    const { routes, user, events, webSponsors, inlinesiaWhatsappUrl, contact, statusMessage, warningMessage } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            {statusMessage && <div className="public-flash" role="status">{statusMessage}</div>}
            {warningMessage && <div className="public-flash public-flash-warning" role="status">{warningMessage}</div>}
            <main id="beranda">
                <section className="public-hero">
                    <div className="public-hero-copy">
                        <div className="public-overline"><span />PLATFORM EVENT INLINE SKATE</div>
                        <h1>Kejuaraan sepatu roda,<br /><span>semua terhubung.</span></h1>
                        <p className="public-hero-lead">Jelajahi agenda kejuaraan, daftarkan atlet, dan kelola event dari satu tempat. Inlinesia menghubungkan kebutuhan peserta dan penyelenggara.</p>
                        {!user && <HomeAuthPanel props={props} />}
                        <div className="public-hero-actions">
                            <a className="public-button public-button-orange" href={routes.events}>Jelajahi kejuaraan</a>
                            <a className="public-text-link" href="#layanan">Lihat fitur platform</a>
                        </div>
                        <div className="public-community-note">
                            <div className="organizer-mark" aria-hidden="true">I</div>
                            <p><strong>Untuk atlet dan penyelenggara.</strong><br />Agenda · pendaftaran · pengelolaan event</p>
                        </div>
                    </div>
                    {/* Kartu akses cepat: tautan utama untuk peserta dan pengelola event. */}
                    <aside className="public-hero-art platform-preview" aria-label="Fitur utama platform Inlinesia">
                        <span className="platform-preview-label">FITUR YANG TERSEDIA</span>
                        <a className="platform-preview-link" href={routes.events}>
                            <span className="platform-preview-number">01</span>
                            <span><small>JELAJAHI</small><strong>Agenda kejuaraan</strong><em>Tanggal, lokasi, mata lomba</em></span>
                        </a>
                        <a className="platform-preview-link" href={routes.events}>
                            <span className="platform-preview-number">02</span>
                            <span><small>UNTUK ATLET</small><strong>Pendaftaran lomba</strong><em>Atlet, KU, dan nomor lomba</em></span>
                        </a>
                        <a className="platform-preview-link" href={user?.canManageEvents ? routes.dashboard : user ? routes.verification : routes.register}>
                            <span className="platform-preview-number">03</span>
                            <span><small>UNTUK PENGELOLA</small><strong>Dasbor event</strong><em>Event, KU, peserta</em></span>
                        </a>
                        <a className="platform-preview-link" href={routes.directory}>
                            <span className="platform-preview-number">04</span>
                            <span><small>DIREKTORI</small><strong>Daftar club &amp; peserta</strong><em>Daftar klub dan atlet ke server</em></span>
                        </a>
                        <a className="platform-preview-link" href={routes.champions}>
                            <span className="platform-preview-number">05</span>
                            <span><small>ARSIP PRESTASI</small><strong>Histori juara</strong><em>Lihat juara setiap event dan KU</em></span>
                        </a>
                    </aside>
                    <div className="hero-bottom-note"><span>01 /</span> JELAJAHI · DAFTAR · KELOLA</div>
                </section>
                {webSponsors.length > 0 && (
                    <div className="sponsor-web-strip" aria-label="Sponsor website">
                        {webSponsors.map((sponsor) => (
                            <a href={sponsor.websiteUrl} key={sponsor.id} target="_blank" rel="noopener noreferrer" title={sponsor.name}>
                                <img src={sponsor.imageUrl} alt={sponsor.name} />
                                <span>{sponsor.message}</span>
                            </a>
                        ))}
                    </div>
                )}
                <section className="public-championships" id="kejuaraan">
                    <div className="public-section-heading">
                        <div><span className="public-section-label">AGENDA KOMPETISI</span><h2>Kejuaraan yang akan datang.</h2></div>
                        <a className="public-text-link" href={routes.events}>Lihat semua lomba</a>
                    </div>
                    <div className="public-championship-list">
                        {events.length > 0 ? events.map((event) => <EventCard event={event} key={event.name} />) : (
                            <div className="listing-empty-state">
                                <span aria-hidden="true">◎</span>
                                <h3>Belum ada kejuaraan mendatang</h3>
                                <p>Kejuaraan yang disetujui akan tampil di sini. Lihat daftar untuk informasi terbaru.</p>
                            </div>
                        )}
                    </div>
                </section>
                <section className="public-events" id="layanan">
                    <div className="public-section-heading">
                        <div><span className="public-section-label">FITUR PLATFORM</span><h2>Komponen event dalam satu alur.</h2></div>
                        <a className="public-text-link" href={routes.events}>Buka daftar kejuaraan</a>
                    </div>
                    <div className="service-cards">
                        {/* Kartu agenda, pendaftaran, dan pengelolaan diperbarui di blok kartu layanan ini. */}
                        <article className="service-card">
                            <span className="service-number">01</span><span className="service-icon">↗</span>
                            <div><span className="public-event-tag">AGENDA PUBLIK</span><h3>Temukan kejuaraan</h3><p>Lihat event yang disetujui, jadwal, lokasi, mata lomba, dan status pendaftarannya.</p><a className="public-text-link" href={routes.events}>Jelajahi agenda</a></div>
                        </article>
                        <article className="service-card">
                            <span className="service-number">02</span><span className="service-icon">◎</span>
                            <div><span className="public-event-tag">PENDAFTARAN ATLET</span><h3>Daftar mata lomba</h3><p>Daftarkan atlet ke kejuaraan yang membuka pendaftaran dan ikuti KU yang sesuai.</p><a className="public-text-link" href={routes.events}>Cari lomba terbuka</a></div>
                        </article>
                        <article className="service-card">
                            <span className="service-number">03</span><span className="service-icon">✳</span>
                            <div>
                                <span className="public-event-tag">DASBOR PENGELOLA</span><h3>Kelola event</h3><p>Ajukan event, atur KU dan mata lomba, lalu pantau data peserta dari dasbor.</p>
                                <a className="public-text-link" href={user?.canManageEvents ? routes.dashboard : user ? routes.verification : routes.register}>
                                    {user?.canManageEvents ? 'Buka dasbor' : user ? 'Verifikasi akun' : 'Buat akun pengelola'}
                                </a>
                            </div>
                        </article>
                    </div>
                </section>
                {/* Kartu kemitraan: ubah pilihan iklan dan sponsor event di bagian ini. */}
                <section className="public-sponsor" id="sponsor" aria-labelledby="sponsor-heading">
                    <div className="sponsor-card">
                        <div className="sponsor-card-intro">
                            <span className="public-section-label">KEMITRAAN &amp; IKLAN</span>
                            <h2 id="sponsor-heading">Jangkau komunitas sepatu roda.</h2>
                            <p>Promosikan brand Anda melalui website Inlinesia atau dukung kejuaraan sebagai sponsor event.</p>
                            <div className="sponsor-card-actions">
                                <a className="public-button public-button-orange" href={inlinesiaWhatsappUrl} target={inlinesiaWhatsappUrl.startsWith('https://wa.me/') ? '_blank' : undefined} rel={inlinesiaWhatsappUrl.startsWith('https://wa.me/') ? 'noopener noreferrer' : undefined}>Hubungi Inlinesia</a>
                                <a className="public-button public-button-dark" href={routes.sponsorWebForm}>Form iklan website</a>
                                <a className="public-button public-button-dark" href={routes.sponsorEventForm}>Form sponsor event</a>
                            </div>
                        </div>
                        {/* Kartu opsi sponsor: ubah penjelasan iklan website dan sponsor event di sini. */}
                        <div className="sponsor-card-options">
                            <article><span className="sponsor-option-number">01</span><div><h3>Iklan di website</h3><p>Tampilkan brand kepada pengunjung yang mencari agenda dan informasi kejuaraan.</p></div></article>
                            <article><span className="sponsor-option-number">02</span><div><h3>Sponsor event</h3><p>Dukung penyelenggaraan event dan promosikan brand kepada peserta serta komunitas.</p></div></article>
                        </div>
                    </div>
                </section>
                <section className="club-cta" id="rencana-event">
                    <div><span className="public-section-label">PENGELOLA EVENT</span><h2>Siapkan kejuaraan berikutnya.</h2><p>Buat akun untuk mengajukan event dan mengelola KU, pendaftaran, serta data peserta melalui dasbor Inlinesia.</p></div>
                    <div className="club-cta-actions">
                        {user?.canManageEvents ? (
                            <>
                                <a className="public-button public-button-orange" href={routes.eventApplication}>Ajukan event</a>
                                <a className="public-button public-button-light" href={routes.dashboard}>Buka dasbor</a>
                            </>
                        ) : user ? (
                            <a className="public-button public-button-orange" href={routes.verification}>Verifikasi akun</a>
                        ) : (
                            <>
                                <a className="public-button public-button-orange" href={routes.register}>Buat akun pengelola</a>
                                <a className="public-button public-button-light" href={routes.login}>Masuk</a>
                            </>
                        )}
                    </div>
                    <div className="cta-sun" aria-hidden="true" />
                </section>
                <ContactCard contact={contact} />
                <section className="about-inlinesia" id="tentang">
                    <span className="public-section-label">TENTANG INLINESIA</span>
                    <p>Inlinesia menyediakan agenda kejuaraan, pendaftaran atlet, dan pengelolaan event inline skate dalam satu platform.</p>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default HomePage;

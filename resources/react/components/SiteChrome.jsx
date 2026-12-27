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

export function PublicHeader({ props, minimal = false }) {
    const { routes, user, logoUrl, csrfToken } = props;
    const mainWebSponsors = props.mainWebSponsors ?? [];
    const canManageEvents = user?.canManageEvents;

    return (
        <header className={`public-header${canManageEvents ? ' public-header-account' : ''}`}>
            <a className="public-brand" href={`${routes.home}#beranda`} aria-label="Inlinesia, beranda">
                <Logo imageUrl={logoUrl} />
            </a>
            <nav className={`public-nav${minimal ? ' is-minimal' : ''}`} aria-label="Navigasi utama">
                <a className={minimal ? undefined : 'is-current'} href={routes.home}>Beranda utama</a>
                {!minimal && (
                    <>
                        <a href={`${routes.home}#kejuaraan`}>Daftar kejuaraan</a>
                        <a href={`${routes.home}#layanan`}>Fitur platform</a>
                        <a href={`${routes.home}#layanan`}>Alur penggunaan</a>
                        <a href={`${routes.home}#kontak`}>Kontak</a>
                        <a href={`${routes.home}#tentang`}>Tentang kami</a>
                    </>
                )}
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

export function PublicFooter({ props }) {
    const { logoUrl, routes } = props;
    const mainWebSponsors = props.mainWebSponsors ?? [];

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

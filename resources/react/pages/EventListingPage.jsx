import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function EventActions({ event }) {
    const { registrationAction, rosterAction, floorPlanUrl, filesUrl } = event;

    return (
        <div className="listing-event-actions">
            {registrationAction.url ? (
                <a
                    className="listing-register-link"
                    href={registrationAction.url}
                    target={registrationAction.external ? '_blank' : undefined}
                    rel={registrationAction.external ? 'noopener noreferrer' : undefined}
                >
                    {registrationAction.label}
                </a>
            ) : (
                <span className="guest-event-closed">{registrationAction.label}</span>
            )}
            {rosterAction && (
                <a className="listing-roster-link" href={rosterAction.url}>{rosterAction.label}</a>
            )}
            {floorPlanUrl && (
                <a className="listing-roster-link" href={floorPlanUrl}>
                    {event.canEditFloorPlan ? 'Atur denah venue' : 'Lihat denah venue'}
                </a>
            )}
            {filesUrl && (
                <a className="listing-roster-link" href={filesUrl}>Daftar file event</a>
            )}
            {event.googleMapsLink && (
                <a className="listing-roster-link" href={event.googleMapsLink} target="_blank" rel="noopener noreferrer">
                    Lihat di Google Maps
                </a>
            )}
            {event.whatsappGroupLink && (
                <a className="listing-group-link" href={event.whatsappGroupLink} target="_blank" rel="noopener noreferrer">
                    Gabung grup WA
                </a>
            )}
            <a className="listing-roster-link" href={event.sponsorUrl}>Sponsori event ini</a>
        </div>
    );
}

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
                    {event.organizerWhatsapp && (
                        <span><span aria-hidden="true">☎</span>WhatsApp pengelola: {event.organizerWhatsapp}</span>
                    )}
                </div>
            </div>
            <EventActions event={event} />
            <span className="listing-card-number" aria-hidden="true">{event.number}</span>
        </article>
    );
}

function Pagination({ pagination }) {
    if (pagination.lastPage <= 1) {
        return null;
    }

    return (
        <div className="account-pagination">
            <nav aria-label="Navigasi halaman kejuaraan">
                <div className="compact-pager">
                    {pagination.previousUrl ? (
                        <a className="pager-arrow" href={pagination.previousUrl}>Sebelumnya</a>
                    ) : (
                        <span className="pager-arrow is-disabled">Sebelumnya</span>
                    )}
                    <span className="pager-status">Halaman {pagination.currentPage} dari {pagination.lastPage}</span>
                    {pagination.nextUrl ? (
                        <a className="pager-arrow" href={pagination.nextUrl}>Selanjutnya</a>
                    ) : (
                        <span className="pager-arrow is-disabled">Selanjutnya</span>
                    )}
                </div>
            </nav>
        </div>
    );
}

function EventListingPage(props) {
    const {
        events,
        pagination,
        webSponsors,
        user,
        routes,
        isVerified,
        isAdmin,
        isAuthenticated,
        statusMessage,
        warningMessage,
    } = props;

    const organizerAction = isVerified || isAdmin
        ? { label: 'Ajukan event', href: routes.eventApplication }
        : isAuthenticated
            ? { label: 'Verifikasi email', href: routes.verification }
            : { label: 'Buat akun', href: routes.register };
    const managementUrl = isVerified || isAdmin
        ? routes.dashboard
        : isAuthenticated
            ? routes.verification
            : routes.register;
    const managementLabel = isVerified || isAdmin
        ? 'Kelola event'
        : isAuthenticated
            ? 'Verifikasi email'
            : 'Buat akun untuk mengajukan event';

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            {statusMessage && <div className="public-flash" role="status">{statusMessage}</div>}
            {warningMessage && <div className="public-flash public-flash-warning" role="status">{warningMessage}</div>}
            <main className="event-listing-main">
                <section className="listing-intro">
                    <a className="listing-back-link" href={routes.home}>Kembali ke beranda</a>
                    <div className="public-overline"><span />AGENDA EVENT SEPATU RODA</div>
                    <h1>Jelajahi <span>kejuaraan.</span></h1>
                    <p>Daftar kejuaraan yang telah disetujui Admin. Pengelolaan event dan pengajuan hanya tersedia dari dasbor akun terverifikasi.</p>
                    {events.length === 0 && (
                        <div className="listing-demo-notice">
                            <span aria-hidden="true">i</span>
                            <p><strong>Belum ada kejuaraan yang tersedia.</strong> Kejuaraan akan tampil di sini setelah disetujui.</p>
                        </div>
                    )}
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

                <section className="listing-results" aria-labelledby="listing-heading">
                    <div className="listing-toolbar">
                        <div>
                            <span className="public-section-label">KALENDER SEPATU RODA</span>
                            <h2 id="listing-heading">Daftar kejuaraan <span>{pagination.total}</span></h2>
                        </div>
                        <a className="listing-sort-label" href={managementUrl}>{managementLabel}</a>
                    </div>

                    {events.length > 0 ? events.map((event) => <EventCard event={event} key={event.id} />) : (
                        <div className="listing-empty-state">
                            <span aria-hidden="true">◎</span>
                            <h3>Belum ada kejuaraan</h3>
                            <p>Kejuaraan yang tersedia akan tampil di sini setelah disetujui.</p>
                        </div>
                    )}
                    <Pagination pagination={pagination} />
                </section>

                <section className="listing-organizer-cta">
                    <div>
                        <span className="public-section-label">ANDA PENYELENGGARA EVENT?</span>
                        <h2>Ajukan event Anda di sini.</h2>
                        <p>Daftar atau masuk, verifikasi email, lalu ajukan event dari dasbor akun.</p>
                    </div>
                    <a className="public-button public-button-orange" href={organizerAction.href}>{organizerAction.label}</a>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EventListingPage;

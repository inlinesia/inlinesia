function AdminSponsorsPage(props) {
    const { csrfToken, sponsors, routes } = props;

    return (
        <div className="page-content account-admin-page">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> NOTIFIKASI ADMIN</div>
                    <h1>Pengajuan sponsor</h1>
                    <p className="page-subtitle">Tinjau iklan sponsor website dan event. Sponsor yang disetujui tampil otomatis sesuai periode.</p>
                </div>
                <a className="form-back-link" href={routes.dashboard}>Kembali ke panel</a>
            </section>

            <div className="submission-list">
                {sponsors.length === 0 ? (
                    <div className="listing-empty-state"><h3>Belum ada pengajuan sponsor</h3><p>Pengajuan baru akan muncul di sini untuk ditinjau.</p></div>
                ) : sponsors.map((sponsor) => (
                    <article className="submission-card" key={sponsor.id}>
                        <header className="submission-heading">
                            <div>
                                <span className="account-eyebrow">DIAJUKAN {sponsor.submittedAt}</span>
                                <h2>{sponsor.brandName}</h2>
                                <p>{sponsor.typeLabel} — {sponsor.priceLabel}{sponsor.amountLabel ? ` — ${sponsor.amountLabel}` : ''}</p>
                                <p>Kontak: <strong>{sponsor.contactName}</strong> — {sponsor.phone}{sponsor.email ? ` — ${sponsor.email}` : ''}</p>
                            </div>
                            <span className={`event-admin-status status-${sponsor.status}`}>{sponsor.statusLabel}</span>
                        </header>
                        <div className="submission-facts">
                            <span><strong>Paket</strong>{sponsor.package}</span>
                            {sponsor.eventName && <span><strong>Event</strong>{sponsor.eventName}</span>}
                            {sponsor.period && <span><strong>Periode</strong>{sponsor.period}</span>}
                            <span><strong>Link</strong>{sponsor.websiteUrl}</span>
                        </div>
                        {sponsor.logoUrl && (
                            <details className="submission-details">
                                <summary>Lihat logo/banner</summary>
                                <div className="submission-description">
                                    <img src={sponsor.logoUrl} alt={`Logo ${sponsor.brandName}`} style={{ maxWidth: '100%', maxHeight: '180px' }} />
                                </div>
                            </details>
                        )}
                        {sponsor.message && <p className="submission-description"><strong>Catatan:</strong> {sponsor.message}</p>}
                        {sponsor.status === 'pending' ? (
                            <div className="submission-actions">
                                <form method="POST" action={sponsor.approveUrl}>
                                    <input type="hidden" name="_token" value={csrfToken} />
                                    <button className="submission-approve" type="submit">Setujui &amp; tampilkan</button>
                                </form>
                                <form className="submission-reject-form" method="POST" action={sponsor.rejectUrl}>
                                    <input type="hidden" name="_token" value={csrfToken} />
                                    <button className="submission-reject" type="submit">Tolak pengajuan</button>
                                </form>
                            </div>
                        ) : (
                            <p className="submission-description">Ditinjau oleh {sponsor.reviewedBy} pada {sponsor.reviewedAt ?? '-'}.</p>
                        )}
                    </article>
                ))}
            </div>
        </div>
    );
}

export default AdminSponsorsPage;

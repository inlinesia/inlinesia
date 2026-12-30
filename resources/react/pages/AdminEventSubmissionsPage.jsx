function AdminEventSubmissionsPage(props) {
    const { csrfToken, events, pagination, routes } = props;

    return (
        <div className="page-content account-admin-page">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> NOTIFIKASI ADMIN</div>
                    <h1>Pengajuan event</h1>
                    <p className="page-subtitle">Tinjau pengajuan event. Pengelolaan event berlangsung di dasbor bersama.</p>
                </div>
                <a className="form-back-link" href={routes.dashboard}>Kembali ke panel</a>
            </section>

            <div className="submission-list">
                {events.length === 0 ? (
                    <div className="listing-empty-state"><h3>Tidak ada pengajuan yang menunggu</h3><p>Pengajuan baru akan muncul di sini untuk ditinjau.</p></div>
                ) : events.map((event) => (
                    <article className="submission-card" key={event.id}>
                        <header className="submission-heading">
                            <div>
                                <span className="account-eyebrow">DIAJUKAN {event.submittedAt}</span>
                                <h2>{event.name}</h2>
                                <p>Pengaju: <strong>{event.submitterName}</strong> — {event.submitterEmail}{event.submitterPhone ? ` — ${event.submitterPhone}` : ''}</p>
                            </div>
                            <span className="submission-pending">Menunggu</span>
                        </header>
                        <div className="submission-facts">
                            <span><strong>Tanggal</strong>{event.dateRange}</span>
                            <span><strong>Skala</strong>{event.scale}</span>
                            <span><strong>Venue</strong>{event.venue} — {event.venueAddress}</span>
                            <span><strong>Batas pendaftaran</strong>{event.registrationDeadline}</span>
                        </div>
                        <details className="submission-details">
                            <summary>Lihat seluruh informasi pengajuan</summary>
                            <div className="submission-description">
                                <p><strong>Peraturan:</strong> {event.regulations}</p>
                                <p><strong>Official:</strong> {event.officials}</p>
                                <p><strong>Kondisi venue:</strong> {event.venueConditions}</p>
                                <p><strong>KU:</strong> {event.categories}</p>
                                <p><strong>Mata lomba:</strong> {event.races}</p>
                                <p><strong>Pendaftaran:</strong> {event.registrationInfo}</p>
                                <p><strong>Biaya:</strong> {event.fees}</p>
                                <p><strong>Hadiah:</strong> {event.awards}</p>
                                <p><strong>Force majeure:</strong> {event.forceMajeure}</p>
                                <p><strong>Jadwal:</strong></p>
                                <ul>{event.schedule.map((item, index) => <li key={`${index}-${item}`}>{item}</li>)}</ul>
                            </div>
                        </details>
                        <div className="submission-actions">
                            <form method="POST" action={event.approveUrl}>
                                <input type="hidden" name="_token" value={csrfToken} />
                                <input type="hidden" name="_method" value="PATCH" />
                                <button className="submission-approve" type="submit">Setujui &amp; tampilkan</button>
                            </form>
                            <form className="submission-reject-form" method="POST" action={event.rejectUrl}>
                                <input type="hidden" name="_token" value={csrfToken} />
                                <input type="hidden" name="_method" value="PATCH" />
                                <label className="visually-hidden" htmlFor={`note-${event.id}`}>Catatan penolakan</label>
                                <input id={`note-${event.id}`} name="decision_note" maxLength="2000" placeholder="Catatan jika ditolak" required />
                                <button className="submission-reject" type="submit">Tolak pengajuan</button>
                            </form>
                        </div>
                    </article>
                ))}
            </div>

            {pagination.lastPage > 1 && (
                <div className="account-pagination">
                    {pagination.previousUrl
                        ? <a className="pager-arrow" href={pagination.previousUrl}>Sebelumnya</a>
                        : <span className="pager-arrow is-disabled">Sebelumnya</span>}
                    <span className="pager-status">Halaman {pagination.currentPage} dari {pagination.lastPage}</span>
                    {pagination.nextUrl
                        ? <a className="pager-arrow" href={pagination.nextUrl}>Selanjutnya</a>
                        : <span className="pager-arrow is-disabled">Selanjutnya</span>}
                </div>
            )}
        </div>
    );
}

export default AdminEventSubmissionsPage;

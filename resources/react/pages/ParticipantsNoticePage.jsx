function ParticipantsNoticePage(props) {
    const { event, routes } = props;

    return (
        <div className="public-site">
            <main className="profile-page event-registration-management">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">DAFTAR PESERTA</span>
                        <h1>Daftar peserta belum dirilis</h1>
                        <p>{event.name}</p>
                    </div>
                    <div className="event-registration-heading-actions no-print">
                        <a className="account-edit-link" href={routes.back}>Kembali</a>
                    </div>
                </header>

                <section className="account-table-card event-roster-table-card" aria-label="Daftar peserta belum dirilis">
                    <div className="listing-empty-state">
                        <span aria-hidden="true">⋯</span>
                        <h3>Belum dirilis</h3>
                        <p>Pemilik event belum merilis daftar peserta ke akun terverifikasi. Silakan kembali lagi nanti atau hubungi panitia kejuaraan.</p>
                    </div>
                </section>
            </main>
        </div>
    );
}

export default ParticipantsNoticePage;

import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function AthleteDetails({ athlete }) {
    const details = [athlete.birthYear, athlete.gender].filter(Boolean).join(' · ');

    return (
        <li className="public-directory-skater">
            <div className="public-directory-skater-details">
                <strong>{athlete.name}</strong>
                {details && <small>{details}</small>}
            </div>
            <span className="public-directory-nik">NIK {athlete.nik}</span>
        </li>
    );
}

function ClubCard({ club, canSeeAthletes }) {
    return (
        <article className="public-directory-entry">
            <div className="public-directory-entry-main">
                {club.logoUrl && <img className="public-directory-logo" src={club.logoUrl} alt={`Logo ${club.name}`} />}
                <strong>{club.name}</strong>
                <small>
                    {club.city || 'Kota belum diisi'}
                    {club.athleteCount > 0 && ` · ${club.athleteCount} peserta tercatat`}
                </small>
                {club.description && <p>{club.description}</p>}
                {canSeeAthletes && club.athletes.length > 0 && (
                    <ul className="public-directory-skater-list" aria-label={`Skater di club ${club.name}`}>
                        {club.athletes.map((athlete) => (
                            <AthleteDetails athlete={athlete} key={`${club.id}-${athlete.name}-${athlete.nik}`} />
                        ))}
                    </ul>
                )}
            </div>
            <div className="public-directory-entry-contact">
                {club.contactName && <span><strong>{club.contactName}</strong></span>}
                {club.contactPhone && club.whatsappUrl && (
                    <a href={club.whatsappUrl} target="_blank" rel="noopener noreferrer">
                        WhatsApp {club.contactPhone}
                    </a>
                )}
                {club.contactEmail && <a href={`mailto:${club.contactEmail}`}>{club.contactEmail}</a>}
                {club.canManage && club.editUrl && (
                    <a className="public-directory-manage" href={club.editUrl}>Ubah data klub</a>
                )}
            </div>
        </article>
    );
}

function DirectoryPage(props) {
    const { clubs, unassignedAthletes, term, canSeeAthletes, statusMessage, routes } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            {statusMessage && <div className="public-flash" role="status">{statusMessage}</div>}
            <main className="profile-page public-directory">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">DIREKTORI INLINESIA</span>
                        <h1>Klub &amp; peserta</h1>
                        <p>Cari klub yang ingin diikuti, atau klub yang sedang mencari atlet baru. Klub dan peserta bisa terdaftar di sini, termasuk yang belum ikut lomba apa pun.</p>
                    </div>
                    <div className="public-directory-actions">
                        <a className="account-edit-link" href={routes.directoryCreateClub}>Daftarkan club</a>
                        {props.isAuthenticated ? (
                            <a className="account-edit-link" href={routes.directoryCreateAthlete}>Daftarkan peserta</a>
                        ) : (
                            <a className="account-edit-link" href={routes.login}>Masuk untuk daftar peserta</a>
                        )}
                    </div>
                </header>

                <form method="GET" action={routes.directory} className="public-directory-search" role="search">
                    <label htmlFor="directory-search">{canSeeAthletes ? 'Cari nama club atau nama peserta' : 'Cari nama club'}</label>
                    <div className="public-directory-search-row">
                        <input
                            id="directory-search"
                            type="search"
                            name="q"
                            defaultValue={term}
                            placeholder="Contoh: Roller, Skater, Budi…"
                            autoComplete="off"
                        />
                        <button className="submission-approve" type="submit">Cari</button>
                        {term !== '' && <a className="account-edit-link" href={routes.directory}>Reset</a>}
                    </div>
                    <small className="field-hint">
                        {canSeeAthletes
                            ? 'Kolom satu untuk dua hal sekaligus. NIK sengaja tidak bisa dicari dan hanya terlihat oleh pemilik akun atau pemilik klubnya.'
                            : 'Daftar peserta tidak dicari dari halaman ini karena hanya pemilik klub, pemilik akun, dan admin Inlinesia yang boleh melihatnya.'}
                    </small>
                </form>

                <section className="account-table-card public-directory-card" aria-labelledby="directory-clubs-heading">
                    <div className="account-table-heading">
                        <span className="account-eyebrow">KLUB</span>
                        <h2 id="directory-clubs-heading">{clubs.length} club terdaftar</h2>
                    </div>
                    {clubs.length > 0 ? clubs.map((club) => (
                        <ClubCard club={club} canSeeAthletes={canSeeAthletes} key={club.id} />
                    )) : (
                        <p className="public-directory-empty">
                            {term !== '' ? `Tidak ada club bernama “${term}”.` : 'Belum ada club yang terdaftar.'}
                        </p>
                    )}
                </section>

                <section className="account-table-card public-directory-card" aria-labelledby="directory-unassigned-athletes-heading">
                    <div className="account-table-heading">
                        <span className="account-eyebrow">SKATER TANPA CLUB</span>
                        <h2 id="directory-unassigned-athletes-heading">
                            {canSeeAthletes ? `${unassignedAthletes.length} skater tanpa club` : 'Skater tanpa club'}
                        </h2>
                    </div>
                    {canSeeAthletes ? (
                        unassignedAthletes.length > 0 ? unassignedAthletes.map((athlete) => (
                            <article className="public-directory-entry" key={`${athlete.name}-${athlete.nik}`}>
                                <div className="public-directory-entry-main">
                                    <strong>{athlete.name}</strong>
                                    <small>{[athlete.birthYear, athlete.gender].filter(Boolean).join(' · ')}</small>
                                </div>
                                <div className="public-directory-entry-contact">
                                    <span className="public-directory-nik">NIK {athlete.nik}</span>
                                </div>
                            </article>
                        )) : (
                            <p className="public-directory-empty">
                                {term !== '' ? `Tidak ada skater tanpa club bernama “${term}”.` : 'Belum ada skater tanpa club.'}
                            </p>
                        )
                    ) : (
                        <p className="public-directory-empty">
                            Daftar skater hanya terlihat oleh pemilik klub, pemilik akun, dan admin Inlinesia.
                        </p>
                    )}
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default DirectoryPage;

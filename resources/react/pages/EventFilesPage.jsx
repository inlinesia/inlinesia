import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';
import '../../css/event-files.css';

function EventFileItem({ file }) {
    return (
        <li className="event-files-item">
            <div className="event-files-item-info">
                <strong>{file.originalName}</strong>
                <small>Diunggah oleh {file.uploadedBy} · {file.uploadedAt}</small>
            </div>
            <a className="listing-roster-link event-files-download" href={file.downloadUrl}>Unduh</a>
        </li>
    );
}

export default function EventFilesPage(props) {
    const {
        event,
        files,
        canUpload,
        storeUrl,
        validationErrors,
        statusMessage,
        csrfToken,
        routes,
    } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page event-files-page">
                <header className="profile-heading">
                    <div>
                        <span className="account-eyebrow">BERKAS KEJUARAAN</span>
                        <h1>File event</h1>
                        <p>{event.name} · {event.dateRange} · {event.venue}</p>
                    </div>
                    <a className="account-back-link" href={routes.events}>Kembali ke daftar event</a>
                </header>

                {statusMessage && <div className="public-flash" role="status">{statusMessage}</div>}

                {canUpload && (
                    <section className="account-card event-files-upload-panel" aria-labelledby="event-files-upload-heading">
                        <div className="account-card-heading">
                            <h2 id="event-files-upload-heading">Tambahkan file</h2>
                            <p>File yang diunggah akan dapat diunduh siapa saja.</p>
                        </div>
                        {validationErrors.length > 0 && (
                            <div className="form-errors" role="alert">
                                <strong>File belum diunggah.</strong>
                                <ul>
                                    {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                                </ul>
                            </div>
                        )}
                        <form className="account-form event-files-upload-form" method="POST" action={storeUrl} encType="multipart/form-data">
                            <input type="hidden" name="_token" value={csrfToken} />
                            <label>
                                Pilih file
                                <input
                                    name="file"
                                    type="file"
                                    required
                                />
                                <small>Format file apa pun, termasuk Word. Maksimal 50 MB. Nama file akan digunakan sebagai nama berkas.</small>
                            </label>
                            <button className="account-submit" type="submit">Unggah berkas</button>
                        </form>
                    </section>
                )}

                <section className="account-card event-files-list-panel" aria-labelledby="event-files-list-heading">
                    <div className="account-card-heading">
                        <h2 id="event-files-list-heading">Berkas yang tersedia</h2>
                        <p>{files.length} file untuk {event.name}.</p>
                    </div>
                    {files.length > 0 ? (
                        <ul className="event-files-list">
                            {files.map((file) => <EventFileItem file={file} key={file.id} />)}
                        </ul>
                    ) : (
                        <p className="event-files-empty">Belum ada file untuk event ini.</p>
                    )}
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

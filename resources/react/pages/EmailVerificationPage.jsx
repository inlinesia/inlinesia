import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function EmailVerificationPage(props) {
    const { email, validationErrors, routes, warningMessage } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="account-page account-page-login">
                <section className="account-intro">
                    <span className="account-eyebrow">VERIFIKASI AKUN</span>
                    <h1>Satu langkah lagi <span>sebelum mulai.</span></h1>
                    <p>Untuk mengajukan event atau mendaftar lomba, verifikasi alamat email akun Anda terlebih dahulu.</p>
                </section>

                <section className="account-card">
                    <div className="account-card-heading">
                        <span className="account-eyebrow">TAUTAN VERIFIKASI</span>
                        <h2>Periksa email Anda</h2>
                        <p>
                            {warningMessage ? 'Email verifikasi belum berhasil dikirim ke ' : 'Kami mengirim tautan verifikasi ke '}
                            <strong>{email}</strong>. Buka email itu untuk menyelesaikan verifikasi. Tautan hanya berlaku sementara.
                        </p>
                    </div>

                    {props.statusMessage && (
                        <div className="account-success" role="status">{props.statusMessage}</div>
                    )}

                    {warningMessage && (
                        <div className="account-errors" role="alert">{warningMessage}</div>
                    )}

                    {validationErrors.length > 0 && (
                        <div className="account-errors" role="alert">{validationErrors[0]}</div>
                    )}

                    <form method="POST" action={routes.resend}>
                        <input type="hidden" name="_token" value={props.csrfToken} />
                        <button className="account-submit" type="submit">Kirim ulang tautan</button>
                    </form>

                    <p className="account-switch">
                        <a href={routes.profile}>Kembali ke profil</a>
                    </p>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EmailVerificationPage;

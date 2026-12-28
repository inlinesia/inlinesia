import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function LoginPage(props) {
    const { oldInput, errors, validationErrors, routes } = props;

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="account-page account-page-login">
                <section className="account-intro">
                    <span className="account-eyebrow">SENANG MELIHAT ANDA KEMBALI</span>
                    <h1>Semua kegiatan, <span>dalam kendali.</span></h1>
                    <p>Masuk untuk melanjutkan pengelolaan event, informasi klub, dan profil Anda.</p>
                    <a className="account-back-link" href={routes.events}>Lihat daftar lomba</a>
                </section>

                <section className="account-card">
                    <div className="account-card-heading">
                        <span className="account-eyebrow">AKUN INLINESIA</span>
                        <h2>Masuk</h2>
                        <p>Gunakan email dan kata sandi akun Anda.</p>
                    </div>

                    {props.statusMessage && (
                        <div className="account-success" role="status">{props.statusMessage}</div>
                    )}

                    {validationErrors.length > 0 && (
                        <div className="account-errors" role="alert">
                            <strong>Email atau kata sandi perlu diperiksa.</strong>
                            <ul>
                                {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                            </ul>
                        </div>
                    )}

                    <form className="account-form" method="POST" action={routes.store}>
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        <label htmlFor="email">Email
                            <input
                                id="email"
                                name="email"
                                type="email"
                                defaultValue={oldInput.email}
                                autoComplete="username"
                                maxLength="255"
                                required
                                autoFocus
                                aria-invalid={Boolean(errors.email?.length)}
                                aria-describedby={errors.email?.length ? 'email-error' : undefined}
                            />
                            {renderFieldError('email')}
                        </label>

                        <label htmlFor="password">Kata sandi
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                aria-invalid={Boolean(errors.password?.length)}
                                aria-describedby={errors.password?.length ? 'password-error' : undefined}
                            />
                            {renderFieldError('password')}
                        </label>

                        <label className="remember-option">
                            <input
                                type="checkbox"
                                name="remember"
                                value="1"
                                defaultChecked={Boolean(oldInput.remember)}
                            />
                            {' '}Tetap masuk di perangkat ini
                        </label>

                        <button className="account-submit" type="submit">Masuk ke akun</button>
                    </form>

                    <p className="account-switch">
                        Belum memiliki akun? <a href={routes.register}>Daftar sekarang</a>
                    </p>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default LoginPage;

import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function RegisterPage(props) {
    const { roles, oldInput, errors, validationErrors, routes } = props;

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="field-error" id={`${name}-error`}>{message}</small> : null;
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="account-page">
                <section className="account-intro">
                    <span className="account-eyebrow">BERGABUNG DENGAN INLINESIA</span>
                    <h1>Mulai kelola kegiatan <span>sepatu roda.</span></h1>
                    <p>Buat akun untuk menyiapkan event, mengatur informasi klub, atau mengikuti kegiatan sepatu roda bersama Inlinesia.</p>
                    <div className="account-note">
                        <strong>Akun Admin</strong>
                        <span>Dibuat khusus oleh admin utama melalui panel pengelolaan akun.</span>
                    </div>
                </section>

                <section className="account-card">
                    <div className="account-card-heading">
                        <span className="account-eyebrow">AKUN BARU</span>
                        <h2>Daftar sekarang</h2>
                        <p>Isi data dasar Anda. Informasi lain dapat dilengkapi di halaman profil.</p>
                    </div>

                    {validationErrors.length > 0 && (
                        <div className="account-errors" role="alert">
                            <strong>Periksa kembali data Anda.</strong>
                            <ul>
                                {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                            </ul>
                        </div>
                    )}

                    <form className="account-form" method="POST" action={routes.store}>
                        <input type="hidden" name="_token" value={props.csrfToken} />

                        <label htmlFor="name">Nama lengkap
                            <input
                                id="name"
                                name="name"
                                type="text"
                                defaultValue={oldInput.name}
                                autoComplete="name"
                                maxLength="120"
                                required
                                autoFocus
                                aria-invalid={Boolean(errors.name?.length)}
                                aria-describedby={errors.name?.length ? 'name-error' : undefined}
                            />
                            {renderFieldError('name')}
                        </label>

                        <label htmlFor="email">Email
                            <input
                                id="email"
                                name="email"
                                type="email"
                                defaultValue={oldInput.email}
                                autoComplete="email"
                                maxLength="255"
                                required
                                aria-invalid={Boolean(errors.email?.length)}
                                aria-describedby={errors.email?.length ? 'email-error' : undefined}
                            />
                            {renderFieldError('email')}
                        </label>

                        <label htmlFor="phone">Nomor WhatsApp <span className="optional-label">opsional</span>
                            <input
                                id="phone"
                                name="phone"
                                type="tel"
                                defaultValue={oldInput.phone}
                                autoComplete="tel"
                                maxLength="40"
                                placeholder="08xx xxxx xxxx"
                                aria-invalid={Boolean(errors.phone?.length)}
                            />
                            {renderFieldError('phone')}
                        </label>

                        <label htmlFor="organization">Nama klub / instansi <span className="optional-label">opsional</span>
                            <input
                                id="organization"
                                name="organization"
                                type="text"
                                defaultValue={oldInput.organization}
                                maxLength="180"
                                placeholder="Nama klub atau instansi"
                                aria-invalid={Boolean(errors.organization?.length)}
                            />
                            {renderFieldError('organization')}
                        </label>

                        <fieldset className="role-options">
                            <legend>Daftar sebagai</legend>
                            {roles.map((role) => (
                                <label className="role-option" key={role.value}>
                                    <input
                                        type="radio"
                                        name="role"
                                        value={role.value}
                                        defaultChecked={(oldInput.role || 'individual') === role.value}
                                        required
                                    />
                                    <span>
                                        <strong>{role.label}</strong>
                                        <small>{role.description}</small>
                                    </span>
                                </label>
                            ))}
                            {renderFieldError('role')}
                        </fieldset>

                        <label htmlFor="password">Kata sandi
                            <input
                                id="password"
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required
                                aria-invalid={Boolean(errors.password?.length)}
                                aria-describedby={errors.password?.length ? 'password-error' : undefined}
                            />
                            {renderFieldError('password')}
                        </label>

                        <label htmlFor="password_confirmation">Ulangi kata sandi
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required
                            />
                        </label>

                        <button className="account-submit" type="submit">Buat akun</button>
                    </form>

                    <p className="account-switch">
                        Sudah memiliki akun? <a href={routes.login}>Masuk di sini</a>
                    </p>
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default RegisterPage;

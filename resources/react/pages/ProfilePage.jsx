import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function ProfilePage(props) {
    const { account, oldInput, errors, validationErrors, submissions, notifications, routes, clubOptions } = props;

    function renderFieldError(name) {
        const message = errors[name]?.[0];
        return message ? <small className="helper-text is-error" id={`${name}-error`}>{message}</small> : null;
    }

    function fieldClass(name) {
        return errors[name]?.length ? 'input-field is-error' : 'input-field';
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page">
                <header className="profile-heading">
                    <span className="account-eyebrow">AKUN INLINESIA</span>
                    <h1>Profil Anda</h1>
                    <p>Kelola informasi akun dan data kontak yang digunakan saat mengikuti atau mengelola event.</p>
                </header>

                {props.statusMessage && (
                    <div className="public-flash" role="status">{props.statusMessage}</div>
                )}

                {!account.hasVerifiedEmail && account.role !== 'admin' && (
                    <div className="profile-verification-notice" role="status">
                        <div>
                            <strong>Email belum diverifikasi</strong>
                            <p>Verifikasi email untuk mengajukan event atau mendaftar lomba.</p>
                        </div>
                        <a className="public-button public-button-dark" href={routes.verification}>Verifikasi email</a>
                    </div>
                )}

                {notifications.length > 0 && (
                    <section className="profile-notifications" aria-label="Notifikasi akun">
                        <h2>Notifikasi</h2>
                        {notifications.map((message, index) => <p key={`${index}-${message}`}>{message}</p>)}
                    </section>
                )}

                {submissions.length > 0 && (
                    <section className="profile-submissions">
                        <h2>Pengajuan event saya</h2>
                        {submissions.map((submission) => (
                            <article key={submission.id}>
                                <strong>{submission.name}</strong>
                                <span className={`profile-submission-status status-${submission.status}`}>{submission.statusLabel}</span>
                                {submission.decisionNote && <p>Catatan Admin: {submission.decisionNote}</p>}
                            </article>
                        ))}
                    </section>
                )}

                <div className="profile-grid">
                    <aside className="profile-summary">
                        <span className="profile-avatar">{account.initial}</span>
                        <h2>{account.name}</h2>
                        <p>{account.email}</p>
                        <span className="profile-role">{account.roleLabel}</span>
                        {account.isPrimaryAdmin && <span className="primary-admin-label">Admin utama</span>}
                        {account.role === 'admin' && (
                            <>
                                <a className="profile-panel-link" href={routes.adminDashboard}>Buka panel admin</a>
                                <a className="profile-panel-link" href={routes.dashboard}>Kelola event</a>
                            </>
                        )}
                    </aside>

                    <section className="profile-edit-card">
                        <div className="account-card-heading">
                            <span className="account-eyebrow">INFORMASI AKUN</span>
                            <h2>Data profil</h2>
                            <p>
                                Email dan jenis akun tidak dapat diubah dari halaman profil.
                                {account.isPrimaryAdmin && ' Email admin utama Inlinesia bersifat tetap.'}
                            </p>
                        </div>

                        {validationErrors.length > 0 && (
                            <div className="account-errors" role="alert">
                                <strong>Periksa kembali data Anda.</strong>
                                <ul>
                                    {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                                </ul>
                            </div>
                        )}

                        <form className="account-form form-grid" method="POST" action={routes.update}>
                            <input type="hidden" name="_token" value={props.csrfToken} />
                            <input type="hidden" name="_method" value="PUT" />

                            <label className="form-group">
                                <span className="form-label">Nama lengkap</span>
                                <input
                                    className={fieldClass('name')}
                                    name="name"
                                    type="text"
                                    defaultValue={oldInput.name}
                                    maxLength="120"
                                    autoComplete="name"
                                    required
                                    aria-invalid={Boolean(errors.name?.length)}
                                    aria-describedby={errors.name?.length ? 'name-error' : undefined}
                                />
                                {renderFieldError('name')}
                            </label>

                            <label className="form-group">
                                <span className="form-label">Email</span>
                                <input className="input-field" type="email" value={account.email} readOnly />
                                <small className="helper-text">Email tidak dapat diubah.</small>
                            </label>

                            <label className="form-group">
                                <span className="form-label">Jenis akun</span>
                                <input className="input-field" type="text" value={account.roleLabel} readOnly />
                            </label>

                            <label className="form-group">
                                <span className="form-label">Nomor WhatsApp</span>
                                <input
                                    className={fieldClass('phone')}
                                    name="phone"
                                    type="tel"
                                    defaultValue={oldInput.phone}
                                    maxLength="40"
                                    autoComplete="tel"
                                    aria-invalid={Boolean(errors.phone?.length)}
                                    aria-describedby={errors.phone?.length ? 'phone-error' : undefined}
                                />
                                {renderFieldError('phone')}
                            </label>

                            <label className="form-group">
                                <span className="form-label">Nama klub / instansi</span>
                                <input
                                    className={fieldClass('organization')}
                                    name="organization"
                                    type="text"
                                    defaultValue={oldInput.organization}
                                    maxLength="180"
                                    list="organization-options"
                                    aria-invalid={Boolean(errors.organization?.length)}
                                    aria-describedby={errors.organization?.length ? 'organization-error' : undefined}
                                />
                                <datalist id="organization-options">
                                    {clubOptions.map((clubOption, index) => (
                                        <option
                                            key={`${clubOption.name}-${index}`}
                                            value={clubOption.name}
                                            label={`${clubOption.name} — ${clubOption.roleLabel}`}
                                        />
                                    ))}
                                </datalist>
                                <small className="helper-text">Pilih klub yang sudah terdaftar atau ketik nama baru.</small>
                                {renderFieldError('organization')}
                            </label>

                            <label className="form-group">
                                <span className="form-label">Alamat / domisili</span>
                                <textarea
                                    className={errors.address?.length ? 'textarea-field is-error' : 'textarea-field'}
                                    name="address"
                                    rows="3"
                                    maxLength="500"
                                    defaultValue={oldInput.address}
                                    aria-invalid={Boolean(errors.address?.length)}
                                    aria-describedby={errors.address?.length ? 'address-error' : undefined}
                                />
                                {renderFieldError('address')}
                            </label>

                            <fieldset className="password-change-fields">
                                <legend>Ubah kata sandi <span className="optional-label">opsional</span></legend>
                                <p>Kosongkan jika tidak ingin mengubah kata sandi. Kata sandi sementara dari Admin sebaiknya segera diganti.</p>

                                <label className="form-group">
                                    <span className="form-label">Kata sandi saat ini</span>
                                    <input
                                        className={fieldClass('current_password')}
                                        name="current_password"
                                        type="password"
                                        autoComplete="current-password"
                                        aria-invalid={Boolean(errors.current_password?.length)}
                                        aria-describedby={errors.current_password?.length ? 'current_password-error' : undefined}
                                    />
                                    {renderFieldError('current_password')}
                                </label>

                                <label className="form-group">
                                    <span className="form-label">Kata sandi baru</span>
                                    <input
                                        className={fieldClass('password')}
                                        name="password"
                                        type="password"
                                        autoComplete="new-password"
                                        aria-invalid={Boolean(errors.password?.length)}
                                        aria-describedby={errors.password?.length ? 'password-error' : undefined}
                                    />
                                    {renderFieldError('password')}
                                </label>

                                <label className="form-group">
                                    <span className="form-label">Ulangi kata sandi baru</span>
                                    <input
                                        className="input-field"
                                        name="password_confirmation"
                                        type="password"
                                        autoComplete="new-password"
                                    />
                                </label>
                            </fieldset>

                            <button className="account-submit" type="submit">Simpan perubahan</button>
                        </form>
                    </section>
                </div>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default ProfilePage;

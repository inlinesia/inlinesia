function AdminAccountFormPage(props) {
    const {
        csrfToken,
        isEditing,
        isPrimaryAdmin,
        primaryAdminEmail,
        roles,
        validationErrors,
        old,
        account,
        routes,
    } = props;

    const field = (key, fallback = '') => old[key] ?? (account ? (account[key] ?? '') : fallback);

    return (
        <div className="page-content account-admin-page">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> PENGGUNA INLINESIA</div>
                    <h1>{isEditing ? 'Edit akun' : 'Buat akun pengguna'}</h1>
                    <p className="page-subtitle">{isEditing
                        ? `Perbarui informasi akun ${account?.name ?? ''}.`
                        : 'Akun yang dibuat admin dapat memiliki jenis Admin, pengelola klub, individu, atau pemerintah.'}</p>
                </div>
                <a className="form-back-link" href={routes.index}>Kembali ke daftar akun</a>
            </section>

            <section className="account-edit-card">
                {validationErrors.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Periksa kembali data.</strong>
                        <ul>{validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}</ul>
                    </div>
                )}
                <form
                    className="account-form"
                    method="POST"
                    action={isEditing ? account.updateUrl : routes.store}
                >
                    <input type="hidden" name="_token" value={csrfToken} />
                    {isEditing && <input type="hidden" name="_method" value="PUT" />}
                    <label>Nama lengkap
                        <input name="name" type="text" defaultValue={field('name')} maxLength={120} required />
                    </label>
                    <label>Email
                        <input
                            name="email"
                            type="email"
                            defaultValue={field('email')}
                            maxLength={255}
                            required={!isPrimaryAdmin}
                            readOnly={isPrimaryAdmin}
                        />
                    </label>
                    <label>Nomor WhatsApp
                        <input name="phone" type="tel" defaultValue={field('phone')} maxLength={40} />
                    </label>
                    <label>Nama klub / instansi
                        <input name="organization" type="text" defaultValue={field('organization')} maxLength={180} />
                    </label>
                    <label>Alamat / domisili
                        <textarea name="address" rows="3" maxLength={500} defaultValue={field('address')} />
                    </label>
                    <label>Jenis akun
                        {isPrimaryAdmin ? (
                            <input type="text" value="Admin utama (tetap)" readOnly />
                        ) : (
                            <select name="role" defaultValue={field('role', 'individual')} required>
                                {Object.entries(roles).map(([value, label]) => (
                                    <option value={value} key={value}>{label}</option>
                                ))}
                            </select>
                        )}
                    </label>
                    <label>{isEditing ? 'Kata sandi baru' : 'Kata sandi sementara'}
                        {' '}<span className="optional-label">{isEditing ? 'kosongkan jika tidak diubah' : ''}</span>
                        <input name="password" type="password" autoComplete="new-password" required={!isEditing} />
                    </label>
                    <label>{isEditing ? 'Ulangi kata sandi baru' : 'Ulangi kata sandi'}
                        <input name="password_confirmation" type="password" autoComplete="new-password" required={!isEditing} />
                    </label>
                    {isPrimaryAdmin ? (
                        <p className="account-admin-note">Email admin utama Inlinesia dikunci ke {primaryAdminEmail} dan jenis akunnya tidak dapat diubah.</p>
                    ) : isEditing ? (
                        <p className="account-admin-note">Jika email diganti, akun akan diminta memverifikasi alamat email yang baru. Kata sandi dikosongkan jika tidak ingin menggantinya.</p>
                    ) : (
                        <p className="account-admin-note">Berikan kata sandi sementara ini kepada pemilik akun secara aman. Fitur pengaturan ulang kata sandi melalui email belum diaktifkan.</p>
                    )}
                    <button className="account-submit" type="submit">{isEditing ? 'Simpan perubahan' : 'Buat akun'}</button>
                </form>
            </section>
        </div>
    );
}

export default AdminAccountFormPage;

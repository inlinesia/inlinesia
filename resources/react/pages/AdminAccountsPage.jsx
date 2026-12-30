import { useState } from 'react';

function AccountEditModal({ account, roles, csrfToken, primaryAdminEmail, onClose }) {
    const [password, setPassword] = useState('');
    const [passwordConfirmation, setPasswordConfirmation] = useState('');
    const isPrimary = account.isPrimaryAdmin;

    return (
        <dialog
            className="event-registration-modal"
            open
            aria-labelledby="account-modal-title-react"
            onClick={(event) => { if (event.target === event.currentTarget) onClose(); }}
        >
            <div className="event-registration-edit-card">
                <header className="event-registration-modal-heading">
                    <h2 id="account-modal-title-react">Edit akun</h2>
                    <button className="event-registration-modal-close" type="button" onClick={onClose} aria-label="Tutup dialog">×</button>
                </header>
                <form className="account-form account-form-modal" method="POST" action={account.updateUrl}>
                    <input type="hidden" name="_token" value={csrfToken} />
                    <input type="hidden" name="_method" value="PUT" />
                    <input type="hidden" name="account_id" value={account.id} />
                    <label>Nama lengkap
                        <input name="name" type="text" defaultValue={account.name} maxLength={120} required />
                    </label>
                    <label>Email
                        <input name="email" type="email" defaultValue={account.email} maxLength={255} required readOnly={isPrimary} />
                    </label>
                    <label>Nomor WhatsApp
                        <input name="phone" type="tel" defaultValue={account.phone ?? ''} maxLength={40} />
                    </label>
                    <label>Nama klub / instansi
                        <input name="organization" type="text" defaultValue={account.organization ?? ''} maxLength={180} />
                    </label>
                    <label>Alamat / domisili
                        <textarea name="address" rows="2" maxLength={500} defaultValue={account.address ?? ''} />
                    </label>
                    <label>Jenis akun
                        {isPrimary ? (
                            <input type="text" value="Admin utama (tetap)" readOnly />
                        ) : (
                            <select name="role" defaultValue={account.role} required>
                                {Object.entries(roles).map(([value, label]) => (
                                    <option value={value} key={value}>{label}</option>
                                ))}
                            </select>
                        )}
                    </label>
                    <label>Kata sandi baru <span className="optional-label">kosongkan jika tidak diubah</span>
                        <input name="password" type="password" autoComplete="new-password" value={password} onChange={(event) => setPassword(event.target.value)} />
                    </label>
                    <label>Ulangi kata sandi baru
                        <input name="password_confirmation" type="password" autoComplete="new-password" value={passwordConfirmation} onChange={(event) => setPasswordConfirmation(event.target.value)} />
                    </label>
                    {isPrimary && (
                        <p className="account-admin-note">Email admin utama Inlinesia dikunci ke {primaryAdminEmail} dan jenis akunnya tidak dapat diubah.</p>
                    )}
                    <p className="account-admin-note">Jika email diganti, akun diminta memverifikasi alamat email yang baru. Kata sandi dikosongkan bila tidak ingin diganti.</p>
                    <button className="account-submit" type="submit">Simpan perubahan</button>
                </form>
            </div>
        </dialog>
    );
}

function AdminAccountsPage(props) {
    const {
        csrfToken,
        filters,
        sort,
        sortOptions,
        statusOptions,
        roles,
        primaryAdminEmail,
        total,
        shown,
        hasAccountFilter,
        accounts,
        pagination,
        routes,
        validationErrors,
        old,
    } = props;

    const [editing, setEditing] = useState(
        validationErrors.length > 0 && old.account_id
            ? accounts.find((item) => String(item.id) === String(old.account_id)) ?? null
            : null
    );

    const sortUrl = (key) => {
        const params = new URLSearchParams();
        if (filters.q) params.set('q', filters.q);
        if (filters.role) params.set('role', filters.role);
        if (filters.status) params.set('status', filters.status);
        params.set('sort', key);
        params.set('direction', sort.key === key && sort.direction === 'asc' ? 'desc' : 'asc');
        return `${routes.index}?${params.toString()}`;
    };

    const sortTitle = (key, label) =>
        `Urutkan ${label} ${sort.key === key && sort.direction === 'asc' ? 'turun' : 'naik'}`;

    return (
        <div className="page-content account-admin-page">
            <section className="welcome-row">
                <div>
                    <div className="eyebrow"><span className="eyebrow-line" /> PENGGUNA INLINESIA</div>
                    <h1>Kelola akun</h1>
                    <p className="page-subtitle">Buat akun untuk admin, pengelola klub, individu, dan instansi pemerintah.</p>
                </div>
                <div className="welcome-row-actions">
                    <button className="button button-primary" type="button" onClick={() => window.print()}>Cetak halaman ini</button>
                    <a className="button button-primary" href={routes.reactCreate}>+ Tambah akun</a>
                </div>
            </section>

            {validationErrors.length > 0 && !editing && (
                <div className="account-errors account-page-errors" role="alert">
                    <strong>Perubahan belum dapat disimpan.</strong>
                    <ul>{validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}</ul>
                </div>
            )}

            <section className="account-table-card">
                <div className="account-table-heading">
                    <div>
                        <span className="account-eyebrow">DAFTAR PENGGUNA</span>
                        <h2>{total} akun terdaftar</h2>
                        {hasAccountFilter && <p className="account-filter-summary">Menampilkan {shown} dari {total} akun sesuai filter aktif.</p>}
                    </div>
                </div>

                <form method="GET" action={routes.index} className="event-roster-filters account-table-filters">
                    <label className="event-roster-filter event-roster-filter-search">
                        <span>Cari</span>
                        <input type="search" name="q" defaultValue={filters.q} placeholder="Nama, email, WhatsApp, atau instansi" autoComplete="off" />
                    </label>
                    <label className="event-roster-filter">
                        <span>Jenis akun</span>
                        <select name="role" defaultValue={filters.role}>
                            <option value="">Semua</option>
                            {Object.entries(roles).map(([value, label]) => <option value={value} key={value}>{label}</option>)}
                        </select>
                    </label>
                    <label className="event-roster-filter">
                        <span>Status email</span>
                        <select name="status" defaultValue={filters.status}>
                            <option value="">Semua</option>
                            {Object.entries(statusOptions).map(([value, label]) => <option value={value} key={value}>{label}</option>)}
                        </select>
                    </label>
                    <label className="event-roster-filter">
                        <span>Urutkan</span>
                        <select name="sort" defaultValue={sort.key}>
                            {Object.entries(sortOptions).map(([value, label]) => <option value={value} key={value}>{label}</option>)}
                        </select>
                    </label>
                    <label className="event-roster-filter event-roster-filter-narrow">
                        <span>Arah</span>
                        <select name="direction" defaultValue={sort.direction}>
                            <option value="asc">Naik</option>
                            <option value="desc">Turun</option>
                        </select>
                    </label>
                    <div className="event-roster-filter-actions">
                        <button className="submission-approve" type="submit">Terapkan</button>
                        {(hasAccountFilter || sort.key !== 'terbaru' || sort.direction !== 'desc') && (
                            <a className="event-roster-filter-reset" href={routes.index}>Reset</a>
                        )}
                    </div>
                </form>

                <div className="account-table-wrap">
                    <table className="account-table account-table-compact">
                        <thead>
                            <tr>
                                <th><a className={`event-roster-sort ${sort.key === 'nama' ? 'is-active' : ''}`} href={sortUrl('nama')} title={sortTitle('nama', 'nama')} aria-label={sortTitle('nama', 'nama')}><span>Nama</span></a></th>
                                <th><a className={`event-roster-sort ${sort.key === 'email' ? 'is-active' : ''}`} href={sortUrl('email')} title={sortTitle('email', 'email')} aria-label={sortTitle('email', 'email')}><span>Email</span></a></th>
                                <th>WhatsApp</th>
                                <th>Klub / instansi</th>
                                <th><a className={`event-roster-sort ${sort.key === 'peran' ? 'is-active' : ''}`} href={sortUrl('peran')} title={sortTitle('peran', 'jenis akun')} aria-label={sortTitle('peran', 'jenis akun')}><span>Jenis akun</span></a></th>
                                <th>Status email</th>
                                <th>Status admin</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            {accounts.length === 0 ? (
                                <tr><td colSpan={8} className="account-empty">
                                    {hasAccountFilter
                                        ? 'Tidak ada akun yang cocok dengan pencarian atau filter Anda.'
                                        : 'Belum ada akun terdaftar.'}
                                </td></tr>
                            ) : accounts.map((account) => (
                                <tr key={account.id}>
                                    <td><strong>{account.name}</strong></td>
                                    <td>{account.email}</td>
                                    <td className="account-wa-cell">
                                        {account.phoneUrl
                                            ? <a className="account-wa-link" href={account.phoneUrl} target="_blank" rel="noopener">{account.phone}</a>
                                            : <span className="account-empty-inline">—</span>}
                                    </td>
                                    <td>{account.organization || '—'}</td>
                                    <td><span className="profile-role">{account.roleLabel}</span></td>
                                    <td>
                                        <span className={`email-verification-badge ${account.verified ? 'is-verified' : 'is-unverified'}`}>
                                            {account.verified ? 'Terverifikasi' : 'Belum verifikasi'}
                                        </span>
                                    </td>
                                    <td>{account.isPrimaryAdmin ? 'Admin utama' : '—'}</td>
                                    <td>
                                        <div className="account-row-actions">
                                            <button className="account-edit-link" type="button" onClick={() => setEditing(account)}>Edit akun</button>
                                            {!account.verified && (
                                                <>
                                                    <form method="POST" action={account.resendUrl} className="account-inline-form">
                                                        <input type="hidden" name="_token" value={csrfToken} />
                                                        <button className="account-edit-link" type="submit">Kirim email</button>
                                                    </form>
                                                    <form method="POST" action={account.verifyUrl} className="account-inline-form">
                                                        <input type="hidden" name="_token" value={csrfToken} />
                                                        <button className="account-verify-link" type="submit">Verifikasi manual</button>
                                                    </form>
                                                </>
                                            )}
                                        </div>
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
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
            </section>

            {editing && (
                <AccountEditModal
                    account={editing}
                    roles={roles}
                    csrfToken={csrfToken}
                    primaryAdminEmail={primaryAdminEmail}
                    onClose={() => setEditing(null)}
                />
            )}
        </div>
    );
}

export default AdminAccountsPage;

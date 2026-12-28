import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

const ELIGIBILITY_LABELS = {
    birth_date: 'Rentang tanggal lahir',
    birth_year: 'Tahun lahir',
    age: 'Rentang usia',
};

const GENDER_LABELS = {
    male: 'Putra',
    female: 'Putri',
};

const OVERRIDE_LABELS = {
    auto: 'Otomatis mengikuti batas peserta',
    open: 'Dibuka paksa',
    closed: 'Ditutup paksa',
};

function formatRupiah(amount) {
    return `Rp ${new Intl.NumberFormat('id-ID').format(amount ?? 0)}`;
}

function EligibilitySummary({ rule }) {
    if (rule.eligibilityType === 'birth_year') {
        return <span>Tahun lahir {rule.birthYears?.join(', ') || '—'}</span>;
    }

    if (rule.eligibilityType === 'age') {
        const min = rule.minimumAge;
        const max = rule.maximumAge;
        if (min != null && max != null) return <span>Usia {min}–{max} tahun</span>;
        if (min != null) return <span>Usia minimal {min} tahun</span>;
        if (max != null) return <span>Usia maksimal {max} tahun</span>;

        return <span>Usia belum diatur</span>;
    }

    return (
        <span>
            {rule.birthDateFrom || '—'} s.d. {rule.birthDateTo || '—'}
        </span>
    );
}

function PricingSummary({ rule, isFree }) {
    if (isFree) {
        return <span className="field-hint">Event gratis — semua harga Rp 0.</span>;
    }

    return (
        <ul className="category-summary-pricing">
            <li>Harga paket: <strong>{formatRupiah(rule.packageFee)}</strong></li>
            <li>Biaya mata lomba tambahan: {formatRupiah(rule.extraRaceFee)}</li>
            <li>Biaya luar KU: {formatRupiah(rule.outsideRaceFee)}</li>
            {rule.discountPercent != null && <li>Diskon persen: {rule.discountPercent}%</li>}
            {rule.discountAmount != null && <li>Potongan tetap: {formatRupiah(rule.discountAmount)}</li>}
            {rule.pricingWaves?.length > 0 && (
                <li>
                    Gelombang tarif:
                    <ul>
                        {rule.pricingWaves.map((wave, index) => (
                            <li key={`${wave.label}-${index}`}>
                                {wave.label} ({wave.starts_on || 'tanpa batas'}–{wave.ends_on || 'tanpa batas'})
                                {wave.package_fee != null && ` · paket ${formatRupiah(wave.package_fee)}`}
                            </li>
                        ))}
                    </ul>
                </li>
            )}
        </ul>
    );
}

function EventCategoriesPage(props) {
    const { event, isAdmin, rules, routes } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="public-application-page event-category-page">
                <section className="event-form-heading">
                    <div>
                        <div className="account-eyebrow">{isAdmin ? 'PENGELOLAAN ADMIN' : 'PENGATURAN PENGELOLA'}</div>
                        <h1>Atur KU (Kelompok Usia) kejuaraan</h1>
                        <p className="page-subtitle">{event.name} · Aturan ini menentukan KU atlet saat pendaftaran.</p>
                    </div>
                    <div>
                        <a className="account-edit-link btn-primary" href={routes.editForm}>Ubah aturan KU</a>
                        <a className="form-back-link" href={routes.dashboard}>Kembali ke kelola event</a>
                    </div>
                </section>

                <p className="field-hint">
                    Halaman ini menampilkan ringkasan aturan KU. Untuk mengubah aturan (tambah/hapus KU,
                    metode kelayakan, harga, gelombang tarif), gunakan tombol <strong>Ubah aturan KU</strong>.
                </p>

                <section className="form-section">
                    <div className="form-section-heading">
                        <span className="form-step">01</span>
                        <div>
                            <h2>KU (Kelompok Usia) dan kelayakan atlet</h2>
                            <p>{rules.length} KU terdaftar · {event.races.length} mata lomba tersedia.</p>
                        </div>
                    </div>

                    {rules.length === 0 ? (
                        <div className="listing-empty-state">
                            <h3>Belum ada aturan KU</h3>
                            <p>Atur KU agar kejuaraan bisa menerima pendaftaran atlet.</p>
                        </div>
                    ) : (
                        <div className="account-table-wrap category-table-wrap">
                            <table className="account-table category-editor-table">
                                <thead>
                                    <tr>
                                        <th scope="col">No.</th>
                                        <th scope="col">Nama KU</th>
                                        <th scope="col">Persyaratan usia</th>
                                        <th scope="col">Gender</th>
                                        <th scope="col">Mata lomba</th>
                                        <th scope="col">Wajib ikut</th>
                                        <th scope="col">Batas peserta</th>
                                        <th scope="col">Status pendaftaran</th>
                                        <th scope="col">Harga</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {rules.map((rule, index) => (
                                        <tr key={`${rule.name}-${index}`}>
                                            <td>{index + 1}</td>
                                            <td>
                                                <strong>{rule.name}</strong>
                                                {rule.outsideObligation && (
                                                    <small className="field-hint"> Tambahan di luar kewajiban paket</small>
                                                )}
                                                <br />
                                                <small>{ELIGIBILITY_LABELS[rule.eligibilityType] ?? rule.eligibilityType}</small>
                                            </td>
                                            <td><EligibilitySummary rule={rule} /></td>
                                            <td>{rule.genders.map((g) => GENDER_LABELS[g] ?? g).join(' & ') || '—'}</td>
                                            <td>{rule.races.join(', ') || '—'}</td>
                                            <td>{rule.requiredRaces} mata lomba</td>
                                            <td>
                                                {rule.maxRegistrants ? `${rule.maxRegistrants} peserta` : 'Tanpa batas'}
                                                {rule.quotaStatus && (
                                                    <>
                                                        <br />
                                                        <small>{rule.quotaStatus}</small>
                                                    </>
                                                )}
                                            </td>
                                            <td>{OVERRIDE_LABELS[rule.registrationOverride] ?? rule.registrationOverride}</td>
                                            <td><PricingSummary rule={rule} isFree={event.isFree} /></td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    )}
                </section>

                {event.status === 'approved' && (
                    <section className="form-section registration-readiness-section">
                        <div className="form-section-heading">
                            <span className="form-step">02</span>
                            <div>
                                <h2>Kesiapan pendaftaran</h2>
                                <p>
                                    Pendaftaran kejuaraan saat ini{' '}
                                    <strong>{event.registrationOpen ? 'dibuka' : 'ditutup'}</strong>.
                                    Perubahan dilakukan di form <strong>Ubah aturan KU</strong>.
                                </p>
                            </div>
                        </div>
                    </section>
                )}
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default EventCategoriesPage;

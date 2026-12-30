import { Fragment, useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function EditParticipantDialog({ registration, races, csrfToken, validationErrors }) {
    const [open, setOpen] = useState(false);
    const edit = registration.edit;
    const [isForeign, setIsForeign] = useState(Boolean(edit?.isForeignNational));
    const [selectedRaces, setSelectedRaces] = useState(edit?.races ?? []);
    const errors = validationErrors?.[String(registration.id)] ?? [];

    if (!edit || !registration.updateUrl) {
        return null;
    }

    const close = () => setOpen(false);

    const toggleRace = (race) => {
        setSelectedRaces((current) => current.includes(race)
            ? current.filter((item) => item !== race)
            : [...current, race]);
    };

    return (
        <>
            <button className="event-registration-edit-link" type="button" onClick={() => setOpen(true)}>
                Edit data (React)
            </button>
            {open && (
                <dialog
                    className="event-registration-modal"
                    open
                    aria-labelledby={`ubah-peserta-react-${registration.id}`}
                    onClick={(event) => { if (event.target === event.currentTarget) close(); }}
                >
                    <section className="account-edit-card event-registration-edit-card">
                        <header className="event-registration-modal-heading">
                            <div>
                                <span className="account-eyebrow">Ubah data atlet</span>
                                <h2 id={`ubah-peserta-react-${registration.id}`}>{registration.participantName}</h2>
                                <p>KU: {registration.category ?? 'Menunggu konfirmasi pembayaran'}</p>
                            </div>
                            <button className="event-registration-modal-close" type="button" onClick={close} aria-label="Tutup">×</button>
                        </header>
                        {errors.length > 0 && (
                            <div className="account-errors" role="alert">
                                <strong>Periksa kembali data atlet.</strong>
                                <ul>{errors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}</ul>
                            </div>
                        )}
                        {registration.proofUrl && (
                            <p className="event-registration-proof-link">
                                <a className="account-edit-link" href={registration.proofUrl} target="_blank" rel="noopener">Lihat bukti pembayaran</a>
                            </p>
                        )}
                        <form className="account-form event-registration-edit-form" method="POST" action={registration.updateUrl}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <input type="hidden" name="_method" value="PUT" />
                            <label>Kewarganegaraan
                                <select name="is_foreign_national" value={isForeign ? '1' : '0'} onChange={(event) => setIsForeign(event.target.value === '1')}>
                                    <option value="0">Warga negara Indonesia (punya NIK)</option>
                                    <option value="1">Warga negara lain (punya paspor)</option>
                                </select>
                            </label>
                            <label>
                                <span>{isForeign ? 'Nomor paspor' : 'NIK'}</span>
                                <input
                                    name={isForeign ? 'passport_number' : 'nik'}
                                    autoComplete="off"
                                    defaultValue={isForeign ? (edit.passportNumber ?? '') : (edit.nik ?? '')}
                                    maxLength={60}
                                    required
                                    inputMode={isForeign ? undefined : 'numeric'}
                                    minLength={isForeign ? undefined : 16}
                                    pattern={isForeign ? undefined : '[0-9]{16}'}
                                />
                                <small className="field-hint">
                                    {isForeign
                                        ? 'Nomor paspor sesuai dokumen yang Anda miliki. Nomor ini disimpan terenkripsi.'
                                        : '16 digit. Wilayah, jenis kelamin, dan tanggal lahir akan terisi otomatis. Nomor ini disimpan terenkripsi.'}
                                </small>
                            </label>
                            {isForeign && (
                                <label>Negara asal
                                    <input name="nationality" defaultValue={edit.nationality ?? ''} maxLength={80} placeholder="Contoh: Singapura" required />
                                </label>
                            )}
                            <label>Nama lengkap
                                <input name="participant_name" defaultValue={edit.participantName} maxLength={120} required />
                            </label>
                            <label>Nama panggilan <span className="optional-label">opsional</span>
                                <input name="nickname" defaultValue={edit.nickname ?? ''} maxLength={80} />
                            </label>
                            <label>Jenis kelamin
                                <select name="gender" defaultValue={edit.gender} required>
                                    <option value="male">Laki-laki</option>
                                    <option value="female">Perempuan</option>
                                </select>
                            </label>
                            <label>Tanggal lahir
                                <input name="date_of_birth" type="date" defaultValue={edit.dateOfBirth} required />
                            </label>
                            <label>Nama orang tua / wali
                                <input name="guardian_name" defaultValue={edit.guardianName ?? ''} maxLength={120} required />
                            </label>
                            <label>WhatsApp
                                <input name="whatsapp" type="tel" defaultValue={edit.whatsapp ?? ''} maxLength={40} required />
                            </label>
                            <label>Klub <span className="optional-label">opsional</span>
                                <input name="club_name" defaultValue={edit.clubName ?? ''} maxLength={180} />
                            </label>
                            <label className="event-registration-full-width">Alamat lengkap terbaru
                                <textarea name="address" rows="3" maxLength={1000} autoComplete="street-address" defaultValue={edit.address ?? ''} required />
                            </label>
                            <fieldset className="role-options event-registration-races">
                                <legend>Mata lomba</legend>
                                {races.map((race) => (
                                    <label className="role-option" key={race}>
                                        <input
                                            type="checkbox"
                                            name="races[]"
                                            value={race}
                                            checked={selectedRaces.includes(race)}
                                            onChange={() => toggleRace(race)}
                                        />
                                        <span><strong>{race}</strong></span>
                                    </label>
                                ))}
                            </fieldset>
                            <label>Status pendaftaran
                                <select name="status" defaultValue={edit.status} required>
                                    <option value="pending">Menunggu panitia</option>
                                    <option value="approved">Diterima</option>
                                    <option value="rejected">Perlu ditinjau</option>
                                </select>
                            </label>
                            <button className="account-submit" type="submit">Simpan data atlet</button>
                        </form>
                    </section>
                </dialog>
            )}
        </>
    );
}

function RaceOrderCard({ items, url, csrfToken, paidWithoutCategory }) {
    const [order, setOrder] = useState(items);

    if (items.length === 0) {
        return paidWithoutCategory > 0 ? (
            <section className="event-category-assign race-order-card" aria-label="Urutan perlombaan">
                <p className="event-category-assign-warning" role="alert">
                    {paidWithoutCategory} peserta sudah lunas tetapi belum memiliki KU, jadi belum masuk urutan.
                </p>
            </section>
        ) : null;
    }

    const move = (index, direction) => {
        const target = index + direction;
        if (target < 0 || target >= order.length) {
            return;
        }
        setOrder((current) => {
            const next = [...current];
            [next[index], next[target]] = [next[target], next[index]];
            return next;
        });
    };

    return (
        <section className="event-category-assign race-order-card" aria-label="Urutan perlombaan">
            <div className="event-category-assign-copy">
                <span className="account-eyebrow">PEMBAGIAN KU</span>
                <h2>Urutan perlombaan</h2>
            </div>
            <form method="POST" action={url} className="race-order-form">
                <input type="hidden" name="_token" value={csrfToken} />
                <input type="hidden" name="_method" value="PUT" />
                <ol className="race-order-list" data-race-order-list data-sortable="true">
                    {order.map((item, index) => (
                        <li
                            className="race-order-item"
                            key={item.key}
                            draggable="false"
                            data-race-order-item
                            data-race-order-key={item.key}
                        >
                            <span className="race-order-position">{index + 1}.</span>
                            <span className="race-order-copy">
                                <strong>{item.category}</strong>
                                <span>{item.genderLabel}</span>
                                <span>{item.raceLabel}</span>
                            </span>
                            <span className="race-order-count">{item.count} peserta</span>
                            {item.bracketUrl && (
                                <a className="race-order-scheme-link" href={item.bracketUrl}>Bagan Turnamen</a>
                            )}
                            <span className="race-order-controls">
                                <button
                                    type="button"
                                    data-race-order-move="up"
                                    disabled={index === 0}
                                    onClick={() => move(index, -1)}
                                    aria-label={`Naikkan ${item.category} ${item.genderLabel} ${item.raceLabel}`}
                                >▲</button>
                                <button
                                    type="button"
                                    data-race-order-move="down"
                                    disabled={index === order.length - 1}
                                    onClick={() => move(index, 1)}
                                    aria-label={`Turunkan ${item.category} ${item.genderLabel} ${item.raceLabel}`}
                                >▼</button>
                            </span>
                            <input type="hidden" name={`order[${index}][category]`} value={item.category} />
                            <input type="hidden" name={`order[${index}][gender]`} value={item.gender} />
                            <input type="hidden" name={`order[${index}][race]`} value={item.race} />
                        </li>
                    ))}
                </ol>
                <div className="race-order-actions">
                    <button className="submission-approve" type="submit">Simpan</button>
                    <small className="race-order-hint">Paling atas dilombakan lebih dulu.</small>
                </div>
            </form>
            {paidWithoutCategory > 0 && (
                <p className="event-category-assign-warning" role="alert">
                    {paidWithoutCategory} peserta sudah lunas tetapi belum memiliki KU, jadi belum masuk urutan.
                </p>
            )}
        </section>
    );
}

function RosterFilters({ filters, filterOptions, sort, canManage, routes, csrfToken }) {
    const preserveSort = sort.key !== 'nama' || sort.direction !== 'asc';

    return (
        <form method="GET" action={routes.bladeIndex} className="event-roster-filters">
            {preserveSort && (
                <>
                    <input type="hidden" name="sort" value={sort.key} />
                    <input type="hidden" name="direction" value={sort.direction} />
                </>
            )}
            <label className="event-roster-filter event-roster-filter-search">
                <span>{canManage ? 'Cari' : 'Cari peserta'}</span>
                <input
                    type="search"
                    name="q"
                    defaultValue={filters.q}
                    placeholder={canManage ? 'Nama, klub, atau email' : 'Nama atlet atau klub'}
                    autoComplete="off"
                />
            </label>

            <label className="event-roster-filter">
                <span>KU (Kelompok Usia)</span>
                <select name="category" defaultValue={filters.category}>
                    <option value="">Semua</option>
                    <option value="__none__">Belum memiliki KU</option>
                    {filterOptions.categories.map((category) => (
                        <option value={category} key={category}>{category}</option>
                    ))}
                </select>
            </label>

            <label className="event-roster-filter">
                <span>Mata lomba</span>
                <select name="race" defaultValue={filters.race}>
                    <option value="">Semua</option>
                    {filterOptions.races.map((race) => (
                        <option value={race} key={race}>{race}</option>
                    ))}
                </select>
            </label>

            {canManage && (
                <>
                    <label className="event-roster-filter">
                        <span>Tahun lahir</span>
                        <select name="birth_year" defaultValue={filters.birth_year}>
                            <option value="">Semua</option>
                            {filterOptions.birth_years.map((year) => (
                                <option value={String(year)} key={year}>{year}</option>
                            ))}
                        </select>
                    </label>

                    <label className="event-roster-filter">
                        <span>Gender</span>
                        <select name="gender" defaultValue={filters.gender}>
                            <option value="">Semua</option>
                            {Object.entries(filterOptions.genders ?? {}).map(([value, label]) => (
                                <option value={value} key={value}>{label}</option>
                            ))}
                        </select>
                    </label>

                    <label className="event-roster-filter">
                        <span>Pembayaran</span>
                        <select name="payment" defaultValue={filters.payment}>
                            <option value="">Semua</option>
                            {Object.entries(filterOptions.payments ?? {}).map(([value, label]) => (
                                <option value={value} key={value}>{label}</option>
                            ))}
                        </select>
                    </label>

                    <label className="event-roster-filter">
                        <span>Status</span>
                        <select name="status" defaultValue={filters.status}>
                            <option value="">Semua</option>
                            {Object.entries(filterOptions.statuses ?? {}).map(([value, label]) => (
                                <option value={value} key={value}>{label}</option>
                            ))}
                        </select>
                    </label>
                </>
            )}

            {!canManage && (
                <label className="event-roster-filter">
                    <span>Gender</span>
                    <select name="gender" defaultValue={filters.gender}>
                        <option value="">Semua</option>
                        {Object.entries(filterOptions.genders ?? {}).map(([value, label]) => (
                            <option value={value} key={value}>{label}</option>
                        ))}
                    </select>
                </label>
            )}

            <div className="event-roster-filter-actions">
                <button className="submission-approve" type="submit">Terapkan</button>
                {Object.values(filters).some((value) => value !== '') && (
                    <a className="event-roster-filter-reset" href={routes.bladeIndex}>Reset</a>
                )}
            </div>
            {csrfToken && <input type="hidden" name="_token" value="" aria-hidden="true" />}
        </form>
    );
}

function ManageParticipantRow({ registration, event, raceColumns, csrfToken, races, validationErrors }) {
    const isRequested = registration.participantChangeStatus === 'pending'
        || registration.cancellationStatus === 'pending';

    return (
        <tr className={isRequested ? 'event-roster-row-requested' : undefined}>
            <td>{registration.number}</td>
            <td>{registration.bib ?? '—'}</td>
            <th scope="row"><strong>{registration.participantName}</strong></th>
            <td>{registration.nickname ?? '—'}</td>
            <td>{registration.email}</td>
            <td>
                {registration.isForeignNational && <span className="event-roster-identity-tag">Paspor</span>}
                {registration.identity}
                {registration.nationality && <small> {registration.nationality}</small>}
            </td>
            <td>{registration.dateOfBirth ?? '—'}</td>
            <td>{registration.genderLabel}</td>
            <td>{registration.address ?? '—'}</td>
            <td>
                {registration.whatsappUrl ? (
                    <a className="event-roster-contact-link" href={registration.whatsappUrl} target="_blank" rel="noopener">
                        {registration.whatsapp}
                    </a>
                ) : '—'}
            </td>
            <td>{registration.guardianName ?? '—'}</td>
            <td>{registration.clubName}</td>
            <td>{registration.category ?? '—'}</td>
            {raceColumns.length > 0 ? raceColumns.map((race) => (
                <td key={race}>
                    <input
                        type="checkbox"
                        className="event-roster-race-check"
                        disabled
                        checked={registration.races.includes(race)}
                        readOnly
                        aria-label={`${registration.participantName} ${registration.races.includes(race) ? 'mengikuti' : 'tidak mengikuti'} ${race}`}
                    />
                </td>
            )) : <td>—</td>}
            <td>{registration.birthYear ?? '—'}</td>
            <td>
                <strong className={`event-roster-payment-state ${registration.paymentStatus === 'paid' ? 'is-paid' : 'is-unpaid'}`}>
                    {registration.paymentLabel}
                </strong>
                {registration.paymentChannel && <small> {registration.paymentChannel}</small>}
                {registration.proofUrl && (
                    <>
                        {' '}<a className="event-roster-proof-link" href={registration.proofUrl}>Lihat bukti</a>
                    </>
                )}
            </td>
            <td>
                <span className={`guest-registration-status status-${registration.status}`}>{registration.statusLabel}</span>

                {registration.participantChangeStatus === 'pending' && (
                    <div className="event-roster-review-panel is-requested">
                        <strong>Permintaan perubahan data</strong>
                        {registration.profileChanges && (
                            <details>
                                <summary>Lihat perubahan</summary>
                                <span>Nama: {registration.profileChanges.participantName}</span>{' '}
                                <span>Gender: {registration.profileChanges.gender}</span>{' '}
                                <span>Tanggal lahir: {registration.profileChanges.dateOfBirth}</span>{' '}
                                <span>Mata lomba: {registration.profileChanges.races}</span>
                            </details>
                        )}
                        <div className="event-roster-review-actions">
                            {['approve', 'reject'].map((decision) => (
                                <form method="POST" action={registration.changeReviewUrl} key={decision}>
                                    <input type="hidden" name="_token" value={csrfToken} />
                                    <input type="hidden" name="decision" value={decision} />
                                    <button className="event-payment-confirm-button" type="submit">
                                        {decision === 'approve' ? 'Setujui' : 'Tolak'}
                                    </button>
                                </form>
                            ))}
                        </div>
                    </div>
                )}
                {registration.participantChangeStatus === 'rejected' && (
                    <small className="event-roster-review-outcome is-rejected">Perubahan terakhir ditolak</small>
                )}
                {registration.participantChangeStatus === 'approved' && (
                    <small className="event-roster-review-outcome is-approved">Perubahan terakhir disetujui</small>
                )}

                {registration.cancellationStatus === 'pending' && (
                    <div className="event-roster-review-panel is-requested">
                        <strong>Permintaan pembatalan</strong>
                        <form method="POST" action={registration.cancellationReviewUrl}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <input type="hidden" name="decision" value="approve" />
                            <label>
                                Refund (0 berarti tanpa refund)
                                <input type="number" name="refund_amount" min="0" max={registration.amountPaid} defaultValue={0} required />
                            </label>
                            <button className="event-payment-confirm-button" type="submit">Setujui pembatalan</button>
                        </form>
                        <form method="POST" action={registration.cancellationReviewUrl}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            <input type="hidden" name="decision" value="reject" />
                            <button className="event-registration-edit-link" type="submit">Tolak pembatalan</button>
                        </form>
                    </div>
                )}
                {registration.cancellationStatus === 'approved' && (
                    <small className="event-roster-review-outcome is-rejected">
                        Dibatalkan{registration.refundLabel ? ` · refund ${registration.refundLabel}` : ''}
                    </small>
                )}
                {registration.cancellationStatus === 'rejected' && (
                    <small className="event-roster-review-outcome is-rejected">Pembatalan terakhir ditolak</small>
                )}

                {registration.paymentStatus === 'pending'
                    && !['pending', 'approved'].includes(registration.cancellationStatus)
                    && (event.isFree
                        ? registration.paymentChannel === 'Whatsapp'
                        : (registration.proofUrl || registration.paymentChannel === 'Whatsapp')) && (
                        <form method="POST" action={registration.paymentConfirmUrl}>
                            <input type="hidden" name="_token" value={csrfToken} />
                            {registration.feeTotal > 0 && (
                                <>
                                    {registration.paymentPricingChoice && registration.paymentPricingChoice.locked != null && registration.paymentPricingChoice.current != null ? (
                                        <>
                                            <label className="event-payment-amount-field">
                                                <span>Harga yang dipakai</span>
                                                <select name="pricing_basis" defaultValue="auto">
                                                    <option value="auto">Otomatis</option>
                                                    <option value="registration">Harga saat daftar</option>
                                                    <option value="current">Harga periode berjalan</option>
                                                    <option value="manual">Tentukan sendiri</option>
                                                </select>
                                            </label>
                                            <label className="event-payment-amount-field">
                                                <span>Nominal yang ditetapkan</span>
                                                <input type="number" name="manual_fee" min="0" step="1000" defaultValue={registration.paymentPricingChoice.current} />
                                            </label>
                                        </>
                                    ) : (
                                        <input type="hidden" name="pricing_basis" value="auto" />
                                    )}
                                    <label className="event-payment-amount-field">
                                        <span>Jumlah diterima</span>
                                        <input type="number" name="paid_amount" min="0" step="1000" max={registration.amountDue} defaultValue={registration.amountDue} />
                                    </label>
                                </>
                            )}
                            <button className="event-payment-confirm-button" type="submit">
                                {registration.amountPaid > 0 ? 'Konfirmasi pelunasan' : 'Konfirmasi pembayaran'}
                            </button>
                        </form>
                    )}
            </td>
            <td>
                {registration.feeLabel && <strong>{registration.feeLabel}</strong>}
                {registration.feeExtraTotal && <small> Tambahan {registration.feeExtraTotal}</small>}
                {registration.feeOutsideTotal && <small> Luar KU {registration.feeOutsideTotal}</small>}
                {registration.feeDiscountTotal && <small> Diskon −{registration.feeDiscountTotal}</small>}
            </td>
            <td>
                <EditParticipantDialog
                    registration={registration}
                    races={races}
                    csrfToken={csrfToken}
                    validationErrors={validationErrors}
                />
            </td>
        </tr>
    );
}

function PublicParticipantRow({ registration, raceColumns }) {
    return (
        <tr>
            <td>{registration.bib ?? '—'}</td>
            <th scope="row">{registration.participantName}</th>
            <td>{registration.genderLabel}</td>
            <td>{registration.category}</td>
            {raceColumns.length > 0 ? raceColumns.map((race) => (
                <td key={race}>
                    <input
                        type="checkbox"
                        disabled
                        checked={registration.races.includes(race)}
                        readOnly
                        aria-label={`${registration.participantName} ${registration.races.includes(race) ? 'mengikuti' : 'tidak mengikuti'} ${race}`}
                    />
                </td>
            )) : <td>—</td>}
            <td>{registration.clubName}</td>
        </tr>
    );
}

function ParticipantsPage(props) {
    const {
        event,
        canManage,
        groupByCategory,
        raceColumns,
        filters,
        filterOptions,
        sort,
        total,
        pagination,
        registrations,
        publication,
        exportUrl,
        races,
        raceOrderUrl,
        raceOrder,
        paidWithoutCategory,
        routes,
        csrfToken,
        validationErrors,
    } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page event-registration-management">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">{canManage ? 'PENGELOLAAN KEJUARAAN' : 'DAFTAR PESERTA DIRILIS'}</span>
                        <h1>{canManage ? 'Daftar peserta' : 'Peserta kejuaraan'}</h1>
                        <p>{event.name} · {event.dateRange} · {event.venue}</p>
                    </div>
                    <div className="event-registration-heading-actions no-print">
                        <a className="account-edit-link" href={routes.bladeIndex}>Buka tampilan lengkap (Blade)</a>
                        <a className="account-edit-link" href={routes.dashboard}>Kembali ke kelola event</a>
                    </div>
                </header>

                {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}

                {validationErrors.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Permintaan peserta belum dapat diproses.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                {publication && (
                    <form method="POST" action={publication.url} className="event-roster-publication">
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="_method" value="PATCH" />
                        <input type="hidden" name="participants_published" value={publication.released ? '0' : '1'} />
                        <p>
                            {publication.released
                                ? 'Daftar ini dapat dilihat akun terverifikasi.'
                                : 'Daftar saat ini hanya dapat dilihat oleh pengelola.'}
                            {!publication.released && publication.registrationClosed && (
                                <>
                                    <br />Masa pendaftaran sudah habis, jadi daftar ini otomatis terbuka.
                                </>
                            )}
                        </p>
                        <button className="submission-approve" type="submit">{publication.label}</button>
                    </form>
                )}

                {raceOrderUrl && (
                    <RaceOrderCard
                        items={raceOrder}
                        url={raceOrderUrl}
                        csrfToken={csrfToken}
                        paidWithoutCategory={paidWithoutCategory}
                    />
                )}

                <section className="account-table-card event-roster-table-card" aria-label="Daftar peserta kejuaraan">
                    <div className="account-table-heading event-roster-table-heading">
                        <div>
                            <span className="account-eyebrow">PESERTA KEJUARAAN</span>
                            <h2>{total} {canManage ? 'atlet terdaftar' : 'peserta terdaftar'}</h2>
                            {!canManage && (
                                <p>Informasi kontak, identitas, dan pembayaran tidak ditampilkan. <span className="event-registration-readonly-label">Read-only</span></p>
                            )}
                        </div>
                        <div className="event-roster-print-actions no-print">
                            <a className="account-edit-link" href={exportUrl}>Simpan sebagai PDF</a>
                        </div>
                    </div>

                    <RosterFilters
                        filters={filters}
                        filterOptions={filterOptions}
                        sort={sort}
                        canManage={canManage}
                        routes={routes}
                        csrfToken={csrfToken}
                    />

                    <div className="event-roster-table-wrap">
                        <table className="event-roster-table">
                            <thead>
                                <tr>
                                    {canManage ? (
                                        <>
                                            <th scope="col">No.</th>
                                            <th scope="col">BIB</th>
                                            <th scope="col">Nama lengkap</th>
                                            <th scope="col">Nama panggilan</th>
                                            <th scope="col">Email</th>
                                            <th scope="col">NIK / paspor</th>
                                            <th scope="col">Tanggal lahir</th>
                                            <th scope="col">Gender</th>
                                            <th scope="col">Asal daerah</th>
                                            <th scope="col">Kontak</th>
                                            <th scope="col">Wali</th>
                                            <th scope="col">Klub</th>
                                            <th scope="col">KU (Kelompok Usia)</th>
                                            {raceColumns.length > 0
                                                ? raceColumns.map((race) => <th scope="col" key={race}>{race}</th>)
                                                : <th scope="col">Mata lomba</th>}
                                            <th scope="col">Tahun lahir</th>
                                            <th scope="col">Pembayaran</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Biaya</th>
                                            <th scope="col">Aksi</th>
                                        </>
                                    ) : (
                                        <>
                                            <th scope="col">BIB</th>
                                            <th scope="col">Nama lengkap</th>
                                            <th scope="col">Gender</th>
                                            <th scope="col">KU (Kelompok Usia)</th>
                                            {raceColumns.length > 0
                                                ? raceColumns.map((race) => <th scope="col" key={race}>{race}</th>)
                                                : <th scope="col">Mata lomba</th>}
                                            <th scope="col">Klub</th>
                                        </>
                                    )}
                                </tr>
                            </thead>
                            <tbody>
                                {registrations.length === 0 ? (
                                    <tr>
                                        <td colSpan={20}>
                                            <div className="guest-dashboard-empty event-registration-empty">
                                                <strong>Belum ada atlet yang terdaftar.</strong>
                                                <p>Pendaftaran atlet akan muncul di sini setelah peserta mengirimkan formulir.</p>
                                            </div>
                                        </td>
                                    </tr>
                                ) : registrations.map((registration, index) => (
                                    <Fragment key={registration.id}>
                                        {groupByCategory && (index === 0 || registrations[index - 1].category !== registration.category) && (
                                            <tr className="event-roster-group-row">
                                                <th scope="colgroup" colSpan={20}>
                                                    {registration.category || 'Belum memiliki KU'}
                                                    <span className="event-roster-group-meta">
                                                        {' '}{registrations.filter((item) => item.category === registration.category).length} peserta di halaman ini
                                                    </span>
                                                </th>
                                            </tr>
                                        )}
                                        {canManage ? (
                                            <ManageParticipantRow
                                                registration={registration}
                                                event={event}
                                                raceColumns={raceColumns}
                                                csrfToken={csrfToken}
                                                races={races}
                                                validationErrors={validationErrors}
                                            />
                                        ) : (
                                            <PublicParticipantRow registration={registration} raceColumns={raceColumns} />
                                        )}
                                    </Fragment>
                                ))}
                            </tbody>
                        </table>
                    </div>

                    {pagination.lastPage > 1 && (
                        <div className="account-pagination">
                            <nav aria-label="Navigasi halaman peserta">
                                <div className="compact-pager">
                                    {pagination.previousUrl
                                        ? <a className="pager-arrow" href={pagination.previousUrl}>Sebelumnya</a>
                                        : <span className="pager-arrow is-disabled">Sebelumnya</span>}
                                    <span className="pager-status">Halaman {pagination.currentPage} dari {pagination.lastPage}</span>
                                    {pagination.nextUrl
                                        ? <a className="pager-arrow" href={pagination.nextUrl}>Selanjutnya</a>
                                        : <span className="pager-arrow is-disabled">Selanjutnya</span>}
                                </div>
                            </nav>
                        </div>
                    )}
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default ParticipantsPage;

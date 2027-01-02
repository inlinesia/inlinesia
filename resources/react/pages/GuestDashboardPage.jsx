import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function EventDateBadge({ month, day, year }) {
    return (
        <div className="guest-event-date">
            <span>{month}</span>
            <strong>{day}</strong>
            <small>{year}</small>
        </div>
    );
}

function ActionLink({ action }) {
    if (action.type === 'link') {
        return (
            <a
                className="listing-register-link"
                href={action.url}
                target={action.external ? '_blank' : undefined}
                rel={action.external ? 'noopener noreferrer' : undefined}
            >
                {action.label}
            </a>
        );
    }

    return <span className="guest-event-closed">{action.label}</span>;
}

function GuestDashboardPage(props) {
    const {
        isAdmin,
        account,
        csrfToken,
        cancellationRequests,
        decisionNotifications,
        submissions,
        transferableEventOwners,
        ownedEvents,
        registrations,
        events,
        registrationView,
        validationErrors,
        routes,
    } = props;

    const raceColumns = registrations.length > 0
        ? (registrations[0].races ?? [])
        : [];

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page guest-dashboard">
                <header className="profile-heading">
                    <span className="account-eyebrow">{isAdmin ? 'PENGELOLAAN EVENT ADMIN' : 'DASBOR AKUN TERVERIFIKASI'}</span>
                    <h1>{isAdmin ? 'Kelola event.' : `Halo, ${account.name}.`}</h1>
                    <p>
                        {isAdmin
                            ? 'Kelola event dan pendaftaran dari halaman bersama ini. Tinjauan pengajuan tersedia di notifikasi Admin.'
                            : 'Pantau pendaftaran Anda dan temukan kejuaraan sepatu roda yang sedang membuka pendaftaran.'}
                    </p>
                    <a className="account-back-link" href={routes.profile}>Kembali ke profil</a>
                    <a className="account-edit-link" href={routes.dashboard}>Buka tampilan lengkap</a>
                    <a className="public-button public-button-orange" href={routes.eventApplication}>Ajukan event</a>
                </header>

                {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}

                {validationErrors.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Periksa kembali permintaan atau data pendaftaran.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                {cancellationRequests.length > 0 && (
                    <section className="profile-notifications cancellation-requests" aria-label="Notifikasi permintaan pembatalan">
                        <h2>Permintaan pembatalan peserta</h2>
                        {cancellationRequests.map((item) => (
                            <article className="cancellation-request-item" key={`${item.participantName}-${item.eventName}-${item.requestedAt}`}>
                                <p>
                                    <strong>{item.participantName}</strong> — {item.eventName}
                                    {item.requestedAt && <small>{item.requestedAt}</small>}
                                </p>
                                <p>Alasan: {item.reason}</p>
                                <div className="cancellation-request-actions">
                                    <form method="POST" action={item.reviewUrl}>
                                        <input type="hidden" name="_token" value={csrfToken} />
                                        <input type="hidden" name="decision" value="approve" />
                                        <input type="hidden" name="refund_amount" value="0" />
                                        <button className="account-edit-link btn-primary" type="submit">Setujui</button>
                                    </form>
                                    <form method="POST" action={item.reviewUrl}>
                                        <input type="hidden" name="_token" value={csrfToken} />
                                        <input type="hidden" name="decision" value="reject" />
                                        <button className="account-edit-link btn-berry" type="submit">Tolak</button>
                                    </form>
                                    <a className="account-edit-link btn-grape" href={item.contactUrl}>Hubungi official</a>
                                </div>
                            </article>
                        ))}
                    </section>
                )}

                {decisionNotifications.length > 0 && (
                    <section className="profile-notifications" aria-label="Notifikasi keputusan event">
                        <h2>Notifikasi pengajuan event</h2>
                        {decisionNotifications.map((notification) => (
                            <p key={notification.id}>
                                <strong>{notification.eventName}:</strong>
                                {' '}{notification.message}
                                {notification.createdAt && <small>{notification.createdAt}</small>}
                            </p>
                        ))}
                    </section>
                )}

                {submissions.length > 0 && (
                    <section className="profile-submissions" aria-label="Status pengajuan event">
                        <h2>Status pengajuan event Anda</h2>
                        {submissions.map((submission) => (
                            <article key={submission.id}>
                                <strong>{submission.name}</strong>
                                <span className={`profile-submission-status status-${submission.status}`}>{submission.statusLabel}</span>
                                {submission.status === 'pending' && <p>Pengajuan Anda sudah diterima dan sedang ditinjau Admin.</p>}
                                {submission.status !== 'pending' && submission.decisionNote && (
                                    <p>Catatan Admin: {submission.decisionNote}</p>
                                )}
                                <div className="profile-submission-actions">
                                    <a className="account-edit-link" href={submission.editUrl}>Ubah event</a>
                                </div>
                            </article>
                        ))}
                    </section>
                )}

                {ownedEvents.length > 0 && (
                    <section className="guest-dashboard-section" aria-labelledby="owned-events-heading">
                        <div className="guest-dashboard-section-heading">
                            <div>
                                <span className="account-eyebrow">{isAdmin ? 'PENGELOLAAN TERPUSAT' : 'PENGELOLAAN KEJUARAAN'}</span>
                                <h2 id="owned-events-heading">{isAdmin ? 'Semua event' : 'Event saya'}</h2>
                            </div>
                            <span className="guest-dashboard-count">{ownedEvents.length} event</span>
                        </div>

                        {ownedEvents.map((ownedEvent) => (
                            <article className="guest-event-card guest-owned-event-card" key={ownedEvent.id}>
                                <EventDateBadge month={ownedEvent.month} day={ownedEvent.day} year={ownedEvent.year} />
                                <div className="guest-event-info">
                                    {ownedEvent.isAdvertisementOnly
                                        ? <span className="event-tier-badge">Iklan (Gratis)</span>
                                        : <span>{ownedEvent.registrationsCount} atlet terdaftar</span>}
                                    <h3>{ownedEvent.name}</h3>
                                    {ownedEvent.sponsorName && (
                                        <span className="sponsor-event-badge">Didukung oleh {ownedEvent.sponsorName}</span>
                                    )}
                                    {ownedEvent.shortDescription && (
                                        <p className="listing-event-summary">{ownedEvent.shortDescription}</p>
                                    )}
                                    <p>{ownedEvent.venue} · {ownedEvent.venueAddress}</p>
                                    {ownedEvent.googleMapsLink && (
                                        <a className="listing-roster-link" href={ownedEvent.googleMapsLink} target="_blank" rel="noopener noreferrer">
                                            Lihat di Google Maps
                                        </a>
                                    )}
                                    <div className="guest-event-meta">
                                        <small>WhatsApp pengelola: {ownedEvent.organizerWhatsapp}</small>
                                        {!ownedEvent.isAdvertisementOnly && (
                                            <small>
                                                Rekening pembayaran:{' '}
                                                {ownedEvent.hasPaymentAccount
                                                    ? `${ownedEvent.paymentAccountNumber} ${ownedEvent.paymentBankName ? `(${ownedEvent.paymentBankName})` : ''}`.trim()
                                                    : 'Belum diisi'}
                                            </small>
                                        )}
                                        {isAdmin && <small>Pemilik: {ownedEvent.submitterName}</small>}
                                        {ownedEvent.isAdvertisementOnly ? (
                                            <small>{ownedEvent.statusLabel} · tayang sebagai iklan</small>
                                        ) : (
                                            <small>{ownedEvent.statusLabel} · {ownedEvent.categoryCount} KU · {ownedEvent.raceCount} mata lomba</small>
                                        )}
                                    </div>
                                </div>
                                <div className="guest-event-actions">
                                    {ownedEvent.canViewRoster && (
                                        <a className="account-edit-link" href={ownedEvent.rosterUrl}>{ownedEvent.rosterLabel}</a>
                                    )}
                                    {ownedEvent.canToggleRegistration && (
                                        <form method="POST" action={ownedEvent.toggleUrl}>
                                            <input type="hidden" name="_token" value={props.csrfToken} />
                                            <input type="hidden" name="_method" value="PATCH" />
                                            <input type="hidden" name="registration_open" value={ownedEvent.registrationOpen ? '0' : '1'} />
                                            <button className="account-edit-link" type="submit">
                                                {ownedEvent.registrationOpen ? 'Tutup pendaftaran event' : 'Buka pendaftaran event'}
                                            </button>
                                        </form>
                                    )}
                                    {ownedEvent.isAdvertisementOnly && (
                                        <a className="account-edit-link btn-primary" href={ownedEvent.editUrl}>Upgrade ke berbayar</a>
                                    )}
                                    <a className="account-edit-link" href={ownedEvent.editUrl}>Ubah event</a>
                                    {ownedEvent.sponsorUrl && (
                                        <a className="account-edit-link" href={ownedEvent.sponsorUrl}>Sponsori event ini</a>
                                    )}
                                    <form method="POST" action={ownedEvent.deleteUrl}>
                                        <input type="hidden" name="_token" value={props.csrfToken} />
                                        <input type="hidden" name="_method" value="DELETE" />
                                        <button className="account-edit-link event-delete-button" type="submit">Hapus event</button>
                                    </form>
                                    {ownedEvent.canManageCategories && (
                                        <a className="account-edit-link" href={ownedEvent.categoriesUrl}>Atur KU &amp; Kategori</a>
                                    )}
                                    {ownedEvent.raceOrderUrl && (
                                        <a className="account-edit-link" href={ownedEvent.raceOrderUrl}>Urutan lomba</a>
                                    )}
                                    {ownedEvent.canManageFinance && ownedEvent.financeUrl && (
                                        <a className="account-edit-link" href={ownedEvent.financeUrl}>Kelola keuangan</a>
                                    )}
                                    {ownedEvent.floorPlanUrl && (
                                        <a className="account-edit-link" href={ownedEvent.floorPlanUrl}>
                                            {ownedEvent.canEditFloorPlan ? 'Atur denah venue' : 'Lihat denah venue'}
                                        </a>
                                    )}
                                    {ownedEvent.filesUrl && (
                                        <a className="account-edit-link" href={ownedEvent.filesUrl}>Daftar file event</a>
                                    )}
                                    {ownedEvent.canTransferOwnership && (
                                        <form
                                            className="event-ownership-transfer"
                                            method="POST"
                                            action={ownedEvent.transferUrl}
                                            onSubmit={(event) => {
                                                const ownerName = event.currentTarget.elements.owner_id.selectedOptions[0]?.textContent;
                                                if (!window.confirm(`Alihkan kepemilikan event "${ownedEvent.name}" kepada ${ownerName}?`)) {
                                                    event.preventDefault();
                                                }
                                            }}
                                        >
                                            <input type="hidden" name="_token" value={csrfToken} />
                                            <input type="hidden" name="_method" value="PATCH" />
                                            <label htmlFor={`react-event-owner-${ownedEvent.id}`}>Alihkan kepemilikan</label>
                                            <select
                                                id={`react-event-owner-${ownedEvent.id}`}
                                                name="owner_id"
                                                defaultValue={props.oldInput.owner_id}
                                                required
                                                aria-invalid={Boolean(props.errors.owner_id?.length)}
                                                aria-describedby={props.errors.owner_id?.length ? `react-event-owner-error-${ownedEvent.id}` : undefined}
                                            >
                                                <option value="">Pilih akun penerima</option>
                                                {transferableEventOwners.map((owner) => (
                                                    <option value={owner.id} key={owner.id}>
                                                        {owner.name} · {owner.roleLabel} ({owner.email})
                                                    </option>
                                                ))}
                                            </select>
                                            {props.errors.owner_id?.[0] && (
                                                <small className="event-ownership-error" id={`react-event-owner-error-${ownedEvent.id}`} role="alert">
                                                    {props.errors.owner_id[0]}
                                                </small>
                                            )}
                                            <button className="account-edit-link" type="submit">Alihkan event</button>
                                        </form>
                                    )}
                                </div>
                            </article>
                        ))}
                    </section>
                )}

                <section id="pendaftaran-saya" className="guest-dashboard-section" aria-labelledby="guest-registrations-heading">
                    <div className="guest-dashboard-section-heading">
                        <div>
                            <span className="account-eyebrow">AKTIVITAS ANDA</span>
                            <h2 id="guest-registrations-heading">Pendaftaran saya</h2>
                        </div>
                        <div className="guest-dashboard-section-actions">
                            {registrationView.available && registrationView.eventUrl && (
                                <a className="account-edit-link btn-primary" href={registrationView.eventUrl}>+ Tambah peserta</a>
                            )}
                            <span className="guest-dashboard-count">{registrations.length} peserta</span>
                            {registrationView.rosterUrl && (
                                <a className="account-edit-link" href={registrationView.rosterUrl}>Lihat semua peserta</a>
                            )}
                        </div>
                    </div>

                    {registrations.length > 0 ? (
                        <div className="account-table-wrap guest-registration-table-wrap">
                            <table className="account-table guest-registration-table">
                                <thead>
                                    <tr>
                                        <th scope="col">No.</th>
                                        <th scope="col">BIB</th>
                                        <th scope="col">Aksi</th>
                                        <th scope="col">Nama panggilan</th>
                                        <th scope="col">Nama lengkap</th>
                                        <th scope="col">NIK</th>
                                        <th scope="col">Gender</th>
                                        <th scope="col">Tanggal lahir</th>
                                        <th scope="col">KU</th>
                                        <th scope="col">Mata Lomba</th>
                                        <th scope="col">Harga</th>
                                        <th scope="col">Status bayar</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {registrations.map((registration, index) => (
                                        <tr key={registration.id}>
                                            <td className="guest-registration-number">{index + 1}</td>
                                            <td className="guest-registration-bib">{registration.bibNumber ?? '—'}</td>
                                            <td className="guest-registration-actions">
                                                {registration.bracketUrl && (
                                                    <a className="account-edit-link" href={registration.bracketUrl}>Bagan</a>
                                                )}
                                                {registration.whatsappUrl && (
                                                    <form method="POST" action={registration.whatsappUrl}>
                                                        <input type="hidden" name="_token" value={props.csrfToken} />
                                                        <button className="account-edit-link btn-grape btn-icon" type="submit" title={registration.whatsappLabel}>
                                                            {registration.whatsappLabel}
                                                        </button>
                                                    </form>
                                                )}
                                                {!registration.bracketUrl && !registration.whatsappUrl && <span>—</span>}
                                            </td>
                                            <td>{registration.nickname ?? '—'}</td>
                                            <td>{registration.participantName}</td>
                                            <td>{registration.identity}</td>
                                            <td>{registration.genderLabel}</td>
                                            <td>{registration.dateOfBirth ?? '—'}</td>
                                            <td>{registration.category}</td>
                                            <td>{registration.races.length > 0 ? registration.races.join(', ') : '—'}</td>
                                            <td>{registration.feeTotal}</td>
                                            <td>
                                                <span className={`event-payment-status payment-${registration.isPaid ? 'paid' : 'unpaid'}`}>
                                                    {registration.isPaid ? 'Lunas' : 'Belum bayar'}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    ) : (
                        <div className="guest-dashboard-empty">
                            <strong>Belum ada pendaftaran.</strong>
                            <p>Pilih event yang tersedia di bawah untuk mulai mendaftarkan peserta.</p>
                        </div>
                    )}

                    {registrations.length > 0 && (
                        <p className="field-hint">
                            Untuk mengubah biodata, mata lomba, atau mengajukan pembatalan, gunakan{' '}
                            <a href={routes.dashboard}>tampilan lengkap dasbor</a>.
                        </p>
                    )}
                </section>

                <section className="guest-dashboard-section" aria-labelledby="guest-events-heading">
                    <div className="guest-dashboard-section-heading">
                        <div>
                            <span className="account-eyebrow">AGENDA TERBUKA</span>
                            <h2 id="guest-events-heading">Event tersedia</h2>
                        </div>
                        <a className="guest-dashboard-all-events" href={routes.events}>Lihat semua event</a>
                    </div>

                    {events.length > 0 ? events.map((event) => (
                        <article className="guest-event-card guest-open-event-card" key={event.id}>
                            <EventDateBadge month={event.month} day={event.day} year={event.year} />
                            <div className="guest-event-info">
                                <span>
                                    {event.isAdvertisementOnly
                                        ? 'Iklan event (Gratis)'
                                        : `${event.scale} · ${event.raceCount} mata lomba`}
                                </span>
                                <h3>{event.name}</h3>
                                {event.sponsorName && (
                                    <span className="sponsor-event-badge">Didukung oleh {event.sponsorName}</span>
                                )}
                                {event.shortDescription && <p className="listing-event-summary">{event.shortDescription}</p>}
                                <p>{event.venue} · {event.venueAddress}</p>
                                <div className="guest-event-meta">
                                    <small>
                                        {event.dateRange}
                                        {event.registrationDeadline && ` · Batas daftar ${event.registrationDeadline}`}
                                    </small>
                                </div>
                            </div>
                            <div className="guest-event-actions">
                                <ActionLink action={event.action} />
                                {event.whatsappGroupLink && (
                                    <a className="listing-group-link" href={event.whatsappGroupLink} target="_blank" rel="noopener noreferrer">Gabung grup WA</a>
                                )}
                                {event.rosterUrl && (
                                    <a className="listing-roster-link" href={event.rosterUrl}>{event.rosterLabel}</a>
                                )}
                                {event.floorPlanUrl && (
                                    <a className="listing-roster-link" href={event.floorPlanUrl}>
                                        {event.canEditFloorPlan ? 'Atur denah venue' : 'Lihat denah venue'}
                                    </a>
                                )}
                                {event.googleMapsLink && (
                                    <a className="listing-roster-link" href={event.googleMapsLink} target="_blank" rel="noopener noreferrer">
                                        Lihat di Google Maps
                                    </a>
                                )}
                                {event.filesUrl && (
                                    <a className="listing-roster-link" href={event.filesUrl}>Daftar file event</a>
                                )}
                                <a className="listing-roster-link" href={event.sponsorUrl}>Sponsori event ini</a>
                            </div>
                        </article>
                    )) : (
                        <div className="guest-dashboard-empty">
                            <strong>Belum ada event yang membuka pendaftaran.</strong>
                            <p>Event baru akan muncul di sini setelah disetujui Admin.</p>
                        </div>
                    )}
                </section>
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default GuestDashboardPage;

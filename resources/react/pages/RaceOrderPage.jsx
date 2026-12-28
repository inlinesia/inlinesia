import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function RaceOrderPage(props) {
    const { event, schedule, sections, routes } = props;

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="public-application-page event-race-page event-race-order-page">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">DAFTAR URUTAN LOMBA</span>
                        <h1>Urutan lomba</h1>
                        <p>{event.name} · {event.dateRange} · {event.venue}</p>
                    </div>
                    <div className="event-registration-heading-actions">
                        <a className="account-edit-link" href={routes.dashboard}>Dasbor</a>
                    </div>
                </header>

                {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}

                <p className="race-format-note">
                    Susunan ini dirilis panitia sebelum hari lomba, jadi kamu bisa melihat siapa lawanmu
                    dan di babak keberapa kamu start. Grup yang bertanda{' '}
                    <span className="race-badge is-running">Sedang berlangsung</span> sedang dilombakan sekarang.
                </p>

                {schedule.length > 0 && (
                    <section className="race-order-schedule" aria-label="Jadwal urutan perlombaan">
                        <div className="form-section-heading">
                            <span className="form-step">01</span>
                            <div>
                                <h2>Jadwal urutan perlombaan</h2>
                                <p>Paling atas dilombakan lebih dulu, lalu turun sampai yang terakhir.</p>
                            </div>
                        </div>
                        <ol className="race-order-schedule-list">
                            {schedule.map((item, index) => (
                                <li key={item.key ?? `${item.category}-${item.race}-${index}`}>
                                    <span className="race-order-schedule-number">{index + 1}</span>
                                    <strong>{item.category}</strong>
                                    <span>{item.gender_label}</span>
                                    <span>{item.race_label}</span>
                                    <small>{item.count} peserta</small>
                                </li>
                            ))}
                        </ol>
                    </section>
                )}

                {sections.length === 0 ? (
                    <div className="listing-empty-state">
                        <span aria-hidden="true">🏁</span>
                        <h3>Belum ada urutan lomba yang dirilis</h3>
                        <p>Panitia akan menampilkan urutan lomba di sini setelah KU disusun dan dirilis.</p>
                    </div>
                ) : sections.map((section) => (
                    <section
                        className="race-order-section"
                        aria-label={`${section.category} ${section.race}`}
                        key={`${section.category}-${section.race}`}
                    >
                        <div className="form-section-heading">
                            <span className="form-step">01</span>
                            <div>
                                <h2>{section.category} · {section.race}</h2>
                                <p>
                                    {section.heatCount} babak · {section.groupCount} grup · {section.athleteCount} atlet{' '}
                                    {section.stageLabel}
                                    {section.running && <> · <strong>sedang berlangsung</strong></>}
                                </p>
                            </div>
                        </div>

                        <div className="race-order-groups">
                            {section.groups.map((group) => (
                                <details
                                    className={`race-heat race-order-group${group.running ? ' is-running' : ''}`}
                                    key={group.id}
                                    open={group.running || undefined}
                                >
                                    <summary>
                                        <span className="race-heat-label">{group.label}</span>
                                        <span className="race-heat-meta">
                                            {group.stageLabel} · {group.athleteCount} atlet
                                        </span>
                                        <span className={`race-badge race-group-status is-${group.status}`}>{group.statusLabel}</span>
                                        <span className="race-heat-toggle" aria-hidden="true">▸</span>
                                    </summary>

                                    <ol className="race-order-heats">
                                        {group.heats.map((heat) => (
                                            <li className="race-order-heat" key={heat.id}>
                                                <strong>{heat.label}</strong>
                                                <ol className="race-order-lanes">
                                                    {heat.entries.map((entry) => (
                                                        <li key={entry.id}>
                                                            <span className="race-lane-number">{entry.lane}</span>
                                                            <span className="race-bib">{entry.bib}</span>
                                                            <strong>{entry.name}</strong>
                                                            <span className="race-order-club">{entry.club}</span>
                                                        </li>
                                                    ))}
                                                </ol>
                                            </li>
                                        ))}
                                    </ol>
                                </details>
                            ))}
                        </div>
                    </section>
                ))}
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default RaceOrderPage;

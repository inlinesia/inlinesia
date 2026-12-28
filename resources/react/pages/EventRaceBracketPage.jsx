import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function BracketPage(props) {
    const {
        canManage,
        event,
        categories,
        category,
        races,
        race,
        gender,
        genderLabel,
        released,
        stageSettings,
        currentSystem,
        columns,
        podium,
        hasBracketData,
        bracketUrl,
        dayUrl,
        raceOrderUrl,
    } = props;

    function bracketUrlFor(nextCategory, nextRace, nextGender = gender) {
        const params = new URLSearchParams();
        params.set('kategori', nextCategory);
        params.set('mata_lomba', nextRace ?? race);
        if (nextGender) params.set('gender', nextGender);
        return `${bracketUrl.split('?')[0]}?${params.toString()}`;
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="public-application-page event-race-page">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">BAGAN TURNAMEN</span>
                        <h1>{category} · {race}{genderLabel ? ` · ${genderLabel}` : ''}</h1>
                        <p>{event.name} · {event.startDate} · {event.venue}</p>
                    </div>
                    <div className="event-registration-heading-actions">
                        <a className="account-edit-link" href={routes(props).bladeBracket}>Buka tampilan lengkap (Blade)</a>
                        <a className="account-edit-link" href={dayUrl}>Hari lomba</a>
                        <a className="account-edit-link" href={raceOrderUrl}>Urutan lomba</a>
                    </div>
                </header>

                {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}

                {props.validationErrors?.length > 0 && (
                    <div className="account-errors" role="alert">
                        <strong>Pengaturan bagan belum tersimpan.</strong>
                        <ul>
                            {props.validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <p className="field-hint">
                    Halaman ini menampilkan bagan (penyisihan → perempat final → semifinal → final → juara).
                    {canManage
                        ? ' Untuk mengubah pengaturan babak, merilis bagan, atau mengisi hasil heat, gunakan tombol “Buka tampilan lengkap (Blade)”.'
                        : ' Bagan ini sudah dirilis panitia.'}
                </p>

                <nav className="race-category-tabs" aria-label="Pilih KU">
                    {categories.map((name) => (
                        <a className={`race-category-tab ${name === category ? 'is-active' : ''}`.trim()} href={bracketUrlFor(name, race)} key={name}>{name}</a>
                    ))}
                </nav>

                <nav className="race-category-tabs race-mata-lomba-tabs" aria-label="Pilih mata lomba">
                    {races.map((name) => (
                        <a className={`race-category-tab ${name === race ? 'is-active' : ''}`.trim()} href={bracketUrlFor(category, name)} key={name}>{name}</a>
                    ))}
                </nav>

                <section className="race-format-summary" aria-label="Pengaturan babak">
                    {stageSettings.map((stage) => (
                        <span className="race-format-summary-item" key={stage.key}>
                            <small>{stage.label}</small>
                            <strong>{props.modes?.[stage.mode] ?? stage.mode}</strong>
                            <small>{stage.per_heat} / heat · {stage.advance} lolos</small>
                        </span>
                    ))}
                    {currentSystem && (
                        <span className="race-format-summary-item">
                            <small>Sistem</small>
                            <strong>{props.systems?.[currentSystem] ?? currentSystem}</strong>
                        </span>
                    )}
                </section>

                {!released && (
                    <p className="race-warnings" role="status">Bagan belum dirilis — peserta belum bisa melihatnya.</p>
                )}

                {!hasBracketData ? (
                    <div className="listing-empty-state">
                        <span aria-hidden="true">🏁</span>
                        <h3>Belum ada bagan</h3>
                        <p>Atlet untuk kategori dan mata lomba ini belum tersusun ke dalam babak.</p>
                    </div>
                ) : (
                    <div className="race-bracket-columns">
                        {columns.map((column) => (
                            <section className={`race-bracket-column${column.isUsed ? '' : ' is-skipped'}`.trim()} key={column.key}>
                                <div className="race-bracket-column-head">
                                    <h2>{column.label}</h2>
                                    <span className="race-badge">{column.badge}</span>
                                    <small>{column.summary}</small>
                                </div>

                                {column.heats.map((heat, heatIndex) => (
                                    <article className="race-bracket-heat" key={`${column.key}-${heatIndex}`}>
                                        <header>
                                            <strong>{heat.label}</strong>
                                            <small>{heat.quota}</small>
                                        </header>
                                        <ol className="race-bracket-slots">
                                            {heat.slots.map((slot) => (
                                                <li
                                                    className={`race-bracket-slot${slot.empty ? ' is-empty' : ''}${slot.qualified ? ' is-qualified' : ''}`.trim()}
                                                    key={slot.number}
                                                >
                                                    <span className="race-lane-number">{slot.number}</span>
                                                    {slot.empty ? (
                                                        <span className="race-bracket-empty">Kosong</span>
                                                    ) : (
                                                        <>
                                                            <span className="race-bib">{slot.bib ?? '—'}</span>
                                                            <strong>{slot.name}</strong>
                                                            {slot.place != null && <span className="race-bracket-place">#{slot.place}</span>}
                                                            {slot.time && <span className="race-bracket-time">{slot.time}</span>}
                                                            {slot.qualified && <span className="race-badge is-qualified">Lolos</span>}
                                                        </>
                                                    )}
                                                </li>
                                            ))}
                                        </ol>
                                    </article>
                                ))}
                            </section>
                        ))}

                        <section className="race-bracket-column race-bracket-podium">
                            <div className="race-bracket-column-head">
                                <h2>Juara</h2>
                            </div>
                            <ol className="race-bracket-podium-list">
                                {podium.map((winner) => (
                                    <li key={winner.rank} className={winner.empty ? 'is-empty' : undefined}>
                                        <span className="race-bracket-place">#{winner.rank}</span>
                                        {winner.empty ? (
                                            <span className="race-bracket-empty">Belum ada</span>
                                        ) : (
                                            <>
                                                <span className="race-bib">{winner.bib ?? '—'}</span>
                                                <strong>{winner.name}</strong>
                                            </>
                                        )}
                                    </li>
                                ))}
                            </ol>
                        </section>
                    </div>
                )}
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default BracketPage;

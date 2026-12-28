import { useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

function HeatForm({ heat, event, csrfToken, entryStatuses }) {
    const [rows, setRows] = useState(() => Object.fromEntries(
        heat.entries.map((entry) => [entry.id, {
            status: entry.status,
            place: entry.isFinished && entry.place != null ? String(entry.place) : '',
            time: entry.time ?? '',
            note: entry.note ?? '',
        }]),
    ));
    const maxPlace = Math.max(1, heat.entries.length);

    function setRow(entryId, patch) {
        setRows((current) => ({ ...current, [entryId]: { ...current[entryId], ...patch } }));
    }

    function quick(entryId, status) {
        if (status === 'win') {
            setRow(entryId, { status: 'finished' });
            return;
        }
        setRow(entryId, { status, place: status === 'finished' ? rows[entryId].place : '' });
    }

    return (
        <details className="race-heat" open={heat.status === 'done' || heat.editable ? undefined : undefined}>
            <summary>
                <span className="race-heat-label">{heat.label}</span>
                <span className="race-heat-meta">
                    {heat.entries.length} atlet · {heat.statusLabel}
                    {heat.finishedAt && ` · selesai ${heat.finishedAt}`}
                </span>
                <span className="race-heat-toggle" aria-hidden="true">▸</span>
            </summary>

            {heat.editable ? (
                <>
                    <form className="race-heat-form" method="POST" action={heat.updateUrl}>
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="_method" value="PATCH" />

                        <div className="race-heat-table-wrap">
                            <table className="account-table race-heat-table">
                                <caption className="sr-only">Hasil {heat.label}</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Lane</th>
                                        <th scope="col">Atlet</th>
                                        <th scope="col">Klub</th>
                                        <th scope="col">Hasil</th>
                                        <th scope="col" className="race-numeric">Urutan</th>
                                        <th scope="col">Waktu</th>
                                        <th scope="col">Catatan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {heat.entries.map((entry) => {
                                        const field = `entries[${entry.id}]`;
                                        const row = rows[entry.id];
                                        const selectId = `status-${heat.id}-${entry.id}`;

                                        return (
                                            <tr className="race-lane-row" key={entry.id}>
                                                <td data-label="Lane" className="race-numeric">
                                                    <span className="race-lane-number">{entry.lane}</span>
                                                </td>
                                                <td data-label="Atlet">
                                                    <strong>{entry.name}</strong>
                                                    {entry.isQualified && <span className="race-badge is-qualified"> Lolos</span>}
                                                    {entry.isChampion && <span className="race-badge is-champion"> Juara {entry.championPlace}</span>}
                                                </td>
                                                <td data-label="Klub">{entry.club}</td>
                                                <td data-label="Hasil">
                                                    <select
                                                        id={selectId}
                                                        name={`${field}[status]`}
                                                        value={row.status}
                                                        onChange={(e) => setRow(entry.id, { status: e.target.value })}
                                                        aria-label={`Hasil ${entry.name}`}
                                                    >
                                                        {Object.entries(entryStatuses).map(([value, label]) => (
                                                            <option value={value} key={value}>{label}</option>
                                                        ))}
                                                    </select>
                                                    <div className="race-quick-actions">
                                                        <button type="button" className="race-quick is-win" onClick={() => quick(entry.id, 'finished')}>Menang</button>
                                                        <button type="button" className="race-quick is-no-show" onClick={() => quick(entry.id, 'no_show')}>Tidak muncul</button>
                                                        <button type="button" className="race-quick is-dnf" onClick={() => quick(entry.id, 'dnf')}>DNF</button>
                                                        <button type="button" className="race-quick is-dsq" onClick={() => quick(entry.id, 'dsq')}>DSQ</button>
                                                        <button type="button" className="race-quick is-clear" onClick={() => quick(entry.id, 'pending')}>Ulangi</button>
                                                        <button type="submit" className="race-quick is-postpone" form={`race-postpone-${entry.id}`}>Tunda</button>
                                                    </div>
                                                </td>
                                                <td data-label="Urutan" className="race-numeric">
                                                    <input
                                                        name={`${field}[place]`}
                                                        type="number"
                                                        min="1"
                                                        max={maxPlace}
                                                        inputMode="numeric"
                                                        value={row.place}
                                                        placeholder="kosong"
                                                        onChange={(e) => setRow(entry.id, { place: e.target.value })}
                                                        aria-label={`Urutan finis ${entry.name}`}
                                                    />
                                                </td>
                                                <td data-label="Waktu">
                                                    <input
                                                        name={`${field}[time]`}
                                                        value={row.time}
                                                        placeholder="1:23.45"
                                                        maxLength={20}
                                                        inputMode="numeric"
                                                        onChange={(e) => setRow(entry.id, { time: e.target.value })}
                                                        aria-label={`Waktu finis ${entry.name}`}
                                                    />
                                                </td>
                                                <td data-label="Catatan">
                                                    <input
                                                        name={`${field}[note]`}
                                                        value={row.note}
                                                        maxLength={255}
                                                        placeholder="opsional"
                                                        onChange={(e) => setRow(entry.id, { note: e.target.value })}
                                                        aria-label={`Catatan ${entry.name}`}
                                                    />
                                                </td>
                                            </tr>
                                        );
                                    })}
                                </tbody>
                            </table>
                        </div>

                        <div className="race-heat-actions">
                            <p>Tombol cepat mengisi status tanpa perlu mengetik. Setelah semua lane terisi, orang pertama sampai dengan urutan sesuai kuota lolos sesuai aturan.</p>
                            <button className="account-submit" type="submit">Simpan hasil babak</button>
                        </div>
                    </form>

                    {heat.entries.map((entry) => (
                        <form id={`race-postpone-${entry.id}`} key={entry.id} method="POST" action={entry.postponeUrl} hidden>
                            <input type="hidden" name="_token" value={csrfToken} />
                        </form>
                    ))}
                </>
            ) : (
                <div className="race-heat-table-wrap">
                    <table className="account-table race-heat-table">
                        <caption className="sr-only">Susunan {heat.label}</caption>
                        <thead>
                            <tr>
                                <th scope="col">Lane</th>
                                <th scope="col">Atlet</th>
                                <th scope="col">Klub</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            {heat.entries.map((entry) => (
                                <tr key={entry.id}>
                                    <td data-label="Lane" className="race-numeric"><span className="race-lane-number">{entry.lane}</span></td>
                                    <td data-label="Atlet">
                                        <strong>{entry.name}</strong>
                                        {entry.isQualified && <span className="race-badge is-qualified"> Lolos</span>}
                                        {entry.isChampion && <span className="race-badge is-champion"> Juara {entry.championPlace}</span>}
                                    </td>
                                    <td data-label="Klub">{entry.club}</td>
                                    <td data-label="Status"><span className="race-badge">{entry.statusLabel}</span></td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}
        </details>
    );
}

function EventRaceDayPage(props) {
    const {
        event,
        categories,
        races,
        category,
        race,
        entrants,
        released,
        format,
        stageMeta,
        groups,
        standings,
        entryStatuses,
        raceOrderUrl,
        bracketUrl,
        dayUrl,
        advanceUrl,
        csrfToken,
        validationErrors,
        warnings,
    } = props;

    const arranged = groups.filter((group) => group.heats.length > 0);
    const stageEntries = Object.values(stageMeta ?? {});

    function dayUrlFor(nextCategory, nextRace) {
        const params = new URLSearchParams({ kategori: nextCategory, mata_lomba: nextRace ?? race });
        return `${dayUrl}?${params.toString()}`;
    }

    return (
        <div className="public-site">
            <PublicHeader props={props} />
            <main className="public-application-page event-race-page event-race-day-page">
                <section className="event-form-heading">
                    <div>
                        <div className="account-eyebrow">{props.isAdmin ? 'PENGELOLAAN ADMIN' : 'PANITIA LOMBA'}</div>
                        <h1>Hari lomba</h1>
                        <p className="page-subtitle">{event.name} · {event.startDate} · {event.venue}</p>
                    </div>
                    <div className="event-form-heading-links">
                        <a className="form-back-link" href={props.routes.bladeDay}>Buka tampilan lengkap (Blade)</a>
                        <a className="form-back-link" href={raceOrderUrl}>Urutan lomba →</a>
                        <a className="form-back-link" href={bracketUrl}>Bagan turnamen →</a>
                    </div>
                </section>

                {props.statusMessage && <div className="public-flash" role="status">{props.statusMessage}</div>}

                {warnings.length > 0 && (
                    <div className="race-warnings" role="alert">
                        <strong>Perlu dibaca panitia.</strong>
                        <ul>
                            {warnings.map((warning, index) => <li key={`${index}-${warning}`}>{warning}</li>)}
                        </ul>
                    </div>
                )}

                {validationErrors.length > 0 && (
                    <div className="form-errors" role="alert">
                        <strong>Hasil belum tersimpan.</strong>
                        <ul>
                            {validationErrors.map((message, index) => <li key={`${index}-${message}`}>{message}</li>)}
                        </ul>
                    </div>
                )}

                <nav className="race-category-tabs" aria-label="Pilih KU">
                    {categories.map((categoryName) => (
                        <a
                            className={`race-category-tab ${categoryName === category ? 'is-active' : ''}`.trim()}
                            href={dayUrlFor(categoryName, race)}
                            key={categoryName}
                        >
                            {categoryName}
                        </a>
                    ))}
                </nav>

                <nav className="race-category-tabs race-mata-lomba-tabs" aria-label="Pilih mata lomba">
                    {races.map((raceName) => (
                        <a
                            className={`race-category-tab ${raceName === race ? 'is-active' : ''}`.trim()}
                            href={dayUrlFor(category, raceName)}
                            key={raceName}
                        >
                            {raceName}
                        </a>
                    ))}
                </nav>

                <section className="race-format-summary" aria-label="Aturan KU terpilih">
                    <span className="race-format-summary-item"><small>Mata lomba</small><strong>{format.race}</strong></span>
                    <span className="race-format-summary-item"><small>Per babak</small><strong>{format.runnersPerHeat} orang</strong></span>
                    <span className="race-format-summary-item"><small>Per grup</small><strong>{format.athletesPerGroup} atlet</strong></span>
                    <span className="race-format-summary-item"><small>Lolos per babak</small><strong>{format.qualifyCount} orang</strong></span>
                    <span className="race-format-summary-item"><small>Penilaian</small><strong>{format.scoringLabel}</strong></span>
                    <span className="race-format-summary-item"><small>Tahapan</small><strong>{format.stageLabel}</strong></span>
                    <span className="race-format-summary-item"><small>Lawan</small><strong>{format.opponentLabel}</strong></span>
                    <span className="race-format-summary-item"><small>Juara</small><strong>{format.championCount} orang</strong></span>
                </section>

                {!released && (
                    <p className="race-warnings" role="status">
                        Urutan lomba untuk {category} · {race} belum dirilis, jadi peserta dan klub belum bisa melihatnya.
                    </p>
                )}

                {arranged.length === 0 ? (
                    <div className="listing-empty-state">
                        <span aria-hidden="true">🏁</span>
                        <h3>Belum ada urutan lomba</h3>
                        <p>Urutan lomba {category} · {race} belum disusun. Peserta akan melihat lawannya setelah panitia menyiapkan dan merilis susunan.</p>
                    </div>
                ) : (
                    <>
                        <section className="race-control" aria-label="Cara memakai halaman hari lomba">
                            <div className="race-control-copy">
                                <span className="form-step">01</span>
                                <div>
                                    <h2>Jalankan grup satu per satu</h2>
                                    <p>
                                        {entrants} peserta layak masuk, tersusun menjadi {arranged.length} grup dan{' '}
                                        {arranged.reduce((sum, group) => sum + group.heatCount, 0)} babak.
                                        Tekan “Siapkan peserta” pada grup yang akan dilombakan; tombol hasil
                                        (Menang, Tidak muncul, DNF, DSQ, Ulangi, Tunda) baru muncul setelah itu,
                                        dan grupnya ditandai sedang berjalan di halaman urutan lomba.
                                    </p>
                                </div>
                            </div>
                            <div className="race-control-actions">
                                <a className="form-cancel-button" href={raceOrderUrl}>Lihat tampilan peserta</a>
                            </div>
                        </section>

                        {groups.map((group, index) => (
                            <GroupBlock
                                key={group.id}
                                group={group}
                                index={index}
                                event={event}
                                csrfToken={csrfToken}
                                entryStatuses={entryStatuses}
                                category={category}
                                race={race}
                                advanceUrl={advanceUrl}
                                raceOrderUrl={raceOrderUrl}
                                stageEntries={stageEntries}
                                stageMeta={stageMeta}
                            />
                        ))}
                    </>
                )}

                {standings.length > 0 && (
                    <StandingsSection
                        standings={standings}
                        category={category}
                        race={race}
                        format={format}
                        groupCount={groups.length}
                    />
                )}
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

function StandingsSection({ standings, category, race, format, groupCount }) {
    const multipleGenders = new Set(standings.map((row) => row.gender).filter(Boolean)).size > 1;

    return (
        <section className="race-standings" aria-label="Papan hasil">
            <div className="form-section-heading">
                <span className="form-step">{String(groupCount + 1).padStart(2, '0')}</span>
                <div>
                    <h2>Papan hasil {category} — {race}</h2>
                    <p>
                        Diurutkan dengan sistem {String(format.scoringLabel).toLowerCase()}.
                        Kolom skor berisi {format.usesPoints ? 'total poin' : 'jumlah urutan finis (makin kecil makin baik)'}.
                        {format.decidingStage === 'heat'
                            ? ' Aturan tanpa final: juara diumumkan dari tiap babak, jadi juara 1 bisa lebih dari satu anak.'
                            : ` Juara diambil dari urutan akhir babak ${format.decidingStage}.`}
                        {multipleGenders && ' Peringkat dihitung terpisah untuk tiap gender.'}
                    </p>
                </div>
            </div>

            <div className="race-standings-table-wrap">
                <table className="account-table race-standings-table">
                    <caption className="sr-only">Papan hasil KU {category} mata lomba {race}</caption>
                    <thead>
                        <tr>
                            <th scope="col">#</th>
                            <th scope="col">Atlet</th>
                            <th scope="col">Gender</th>
                            <th scope="col">Klub</th>
                            <th scope="col" className="race-numeric">Babak</th>
                            <th scope="col" className="race-numeric">Menang</th>
                            <th scope="col" className="race-numeric">Podium</th>
                            <th scope="col" className="race-numeric">Skor</th>
                            <th scope="col">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        {standings.map((row) => (
                            <tr className={row.is_champion ? 'is-champion' : undefined} key={`${row.rank}-${row.name}`}>
                                <td className="race-numeric">{row.rank}</td>
                                <td data-label="Atlet"><strong>{row.name}</strong></td>
                                <td data-label="Gender">{row.gender_label}</td>
                                <td data-label="Klub">{row.club}</td>
                                <td data-label="Babak" className="race-numeric">{row.heats_finished}/{row.heats_entered}</td>
                                <td data-label="Menang" className="race-numeric">{row.wins}</td>
                                <td data-label="Podium" className="race-numeric">{row.podiums}</td>
                                <td data-label="Skor" className="race-numeric"><strong>{row.score}</strong></td>
                                <td data-label="Status">
                                    {row.is_champion ? (
                                        <span className="race-badge is-champion">
                                            {format.decidingStage === 'heat'
                                                ? 'Juara'
                                                : `Juara ${row.rank <= format.championCount ? row.rank : ''}`}
                                        </span>
                                    ) : row.qualified ? (
                                        <span className="race-badge is-qualified">Lolos</span>
                                    ) : (
                                        <span className="race-badge">—</span>
                                    )}
                                    {row.no_shows > 0 && <small className="race-row-note"> {row.no_shows}× tidak muncul</small>}
                                    {row.dnfs > 0 && <small className="race-row-note"> {row.dnfs}× DNF/DSQ</small>}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function GroupBlock({ group, index, event, csrfToken, entryStatuses, category, race, advanceUrl, raceOrderUrl, stageEntries, stageMeta }) {
    if (group.heats.length === 0) {
        const meta = stageMeta?.[group.stage] ?? stageEntries.find((entry) => entry.stage === group.stage);
        if (!meta) return null;

        return (
            <section className="race-stage-next" aria-label={meta.label}>
                <div className="race-control-copy">
                    <span className="form-step">{String(index + 2).padStart(2, '0')}</span>
                    <div>
                        <h2>{meta.label}</h2>
                        <p>
                            {meta.progress.total > 0
                                ? `${meta.progress.done} dari ${meta.progress.total} ${String(meta.label).toLowerCase()} sudah selesai.`
                                : `${meta.seats} kursi, diisi dari hasil babak sebelumnya.`}
                        </p>
                    </div>
                </div>
                <div className="race-control-actions">
                    <form method="POST" action={advanceUrl}>
                        <input type="hidden" name="_token" value={csrfToken} />
                        <input type="hidden" name="kategori" value={category} />
                        <input type="hidden" name="mata_lomba" value={race} />
                        <input type="hidden" name="stage" value={meta.stage} />
                        <button className="button button-primary" type="submit">Susun {String(meta.label).toLowerCase()} →</button>
                    </form>
                </div>
            </section>
        );
    }

    const heats = group.heats;

    return (
        <section className={`race-group ${group.running ? 'is-running' : ''}`.trim()} aria-label={`${group.label} ${group.stageLabel}`}>
            <div className="race-control">
                <div className="race-control-copy">
                    <span className="form-step">{String(index + 2).padStart(2, '0')}</span>
                    <div>
                        <h2>{group.label} · {group.stageLabel}</h2>
                        <p>
                            {group.athleteCount} atlet dalam {group.heatCount} babak.{' '}
                            <span className={`race-badge race-group-status is-${group.status}`}>{group.statusLabel}</span>
                        </p>
                    </div>
                </div>
                <div className="race-control-actions">
                    {!group.isPrepared ? (
                        <>
                            <form method="POST" action={group.prepareUrl}>
                                <input type="hidden" name="_token" value={csrfToken} />
                                <button className="button button-primary" type="submit">Siapkan peserta {group.label} →</button>
                            </form>
                            <small className="field-hint">Tombol hasil baru muncul setelah grup disiapkan.</small>
                        </>
                    ) : (
                        <a className="form-cancel-button" href={raceOrderUrl}>Lihat tampilan umum</a>
                    )}
                </div>
            </div>

            <section className="race-heat-list" aria-label={`Babak ${group.label}`}>
                {heats.map((heat) => (
                    <HeatForm
                        heat={heat}
                        key={heat.id}
                        event={event}
                        csrfToken={csrfToken}
                        entryStatuses={entryStatuses}
                    />
                ))}
            </section>
        </section>
    );
}

export default EventRaceDayPage;

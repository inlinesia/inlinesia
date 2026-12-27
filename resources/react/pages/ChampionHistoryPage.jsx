import { useMemo, useState } from 'react';
import { PublicFooter, PublicHeader } from '../components/SiteChrome.jsx';

const initialFilters = {
    year: '',
    event: '',
    category: '',
    race: '',
    search: '',
};

function ChampionFilters({ props, filters, setFilters }) {
    function updateFilter(event) {
        const { name, value } = event.target;
        setFilters((current) => ({ ...current, [name]: value }));
    }

    return (
        <section className="account-table-card champion-filters" aria-label="Filter histori juara">
            <div className="form-fields">
                <label className="form-field"><span>Tahun</span>
                    <select name="year" value={filters.year} onChange={updateFilter}>
                        <option value="">Semua tahun</option>
                        {props.years.map((year) => <option value={year} key={year}>{year}</option>)}
                    </select>
                </label>
                <label className="form-field"><span>Event</span>
                    <select name="event" value={filters.event} onChange={updateFilter}>
                        <option value="">Semua event</option>
                        {props.eventOptions.map((event) => <option value={event.id} key={event.id}>{event.name}</option>)}
                    </select>
                </label>
                <label className="form-field"><span>KU</span>
                    <select name="category" value={filters.category} onChange={updateFilter}>
                        <option value="">Semua KU</option>
                        {props.categories.map((category) => <option value={category} key={category}>{category}</option>)}
                    </select>
                </label>
                <label className="form-field"><span>Mata lomba</span>
                    <select name="race" value={filters.race} onChange={updateFilter}>
                        <option value="">Semua mata lomba</option>
                        {props.races.map((race) => <option value={race} key={race}>{race}</option>)}
                    </select>
                </label>
                <label className="form-field form-field-full"><span>Cari atlet atau klub</span>
                    <input
                        type="search"
                        name="search"
                        value={filters.search}
                        onChange={updateFilter}
                        placeholder="Nama atlet atau klub"
                    />
                </label>
            </div>
        </section>
    );
}

function ChampionEventCard({ event, champions }) {
    return (
        <section className="account-table-card champion-event-card" aria-labelledby={`champion-event-${event.id}`}>
            <div className="champion-event-heading">
                <div>
                    <span className="account-eyebrow">{event.year} · {event.scale}</span>
                    <h2 id={`champion-event-${event.id}`}>{event.name}</h2>
                    <p>{event.startDate} · {event.venue}</p>
                </div>
                <span className="guest-dashboard-count">{champions.length} juara</span>
            </div>
            <div className="event-roster-table-wrap">
                <table className="account-table champion-table">
                    <thead>
                        <tr>
                            <th scope="col">BIB</th>
                            <th scope="col">Juara</th>
                            <th scope="col">Atlet</th>
                            <th scope="col">Klub</th>
                            <th scope="col">KU</th>
                            <th scope="col">Mata lomba</th>
                            <th scope="col">Waktu / Skor</th>
                        </tr>
                    </thead>
                    <tbody>
                        {champions.map((champion, index) => (
                            <tr key={`${champion.category}-${champion.race}-${champion.rank}-${index}`}>
                                <td className="champion-bib-cell">{champion.bib || '—'}</td>
                                <td><span className="champion-badge">Juara {champion.rank}</span></td>
                                <th scope="row">{champion.name}</th>
                                <td>{champion.club}</td>
                                <td>{champion.category}</td>
                                <td>{champion.race}</td>
                                <td>{champion.result}</td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

function ChampionHistoryPage(props) {
    const [filters, setFilters] = useState(initialFilters);
    const visibleEvents = useMemo(() => props.events.map((event) => {
        const search = filters.search.trim().toLocaleLowerCase();
        const champions = event.champions.filter((champion) => (
            (!filters.category || champion.category === filters.category)
            && (!filters.race || champion.race === filters.race)
            && (!search || `${champion.name} ${champion.club}`.toLocaleLowerCase().includes(search))
        ));

        if ((filters.year && String(event.year) !== filters.year)
            || (filters.event && String(event.id) !== filters.event)
            || champions.length === 0) {
            return null;
        }

        return { ...event, visibleChampions: champions };
    }).filter(Boolean), [props.events, filters]);

    return (
        <div className="public-site">
            <PublicHeader props={props} minimal />
            <main className="profile-page champion-page">
                <header className="event-registration-heading">
                    <div>
                        <span className="account-eyebrow">ARSIP PRESTASI</span>
                        <h1>Histori juara</h1>
                        <p>Daftar atlet yang menjadi juara berdasarkan hasil babak penentu pada event yang sudah disetujui Admin.</p>
                    </div>
                    <a className="account-edit-link" href={props.routes.home}>Beranda</a>
                </header>

                <ChampionFilters props={props} filters={filters} setFilters={setFilters} />

                {visibleEvents.length > 0 ? visibleEvents.map((event) => (
                    <ChampionEventCard
                        event={event}
                        champions={event.visibleChampions}
                        key={event.id}
                    />
                )) : (
                    <div className="listing-empty-state champion-empty">
                        <span aria-hidden="true">🏆</span>
                        <h3>{props.events.length === 0 ? 'Belum ada histori juara' : 'Tidak ada hasil yang cocok'}</h3>
                        <p>{props.events.length === 0
                            ? 'Histori akan tampil setelah event disetujui dan hasil babak penentunya diisi panitia.'
                            : 'Coba ubah filter tahun, event, KU, mata lomba, atau kata pencarian.'}
                        </p>
                    </div>
                )}
            </main>
            <PublicFooter props={props} />
        </div>
    );
}

export default ChampionHistoryPage;

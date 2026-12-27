@extends('layouts.public')

@section('title', 'Histori Juara — Inlinesia')
@section('description', 'Arsip juara kejuaraan sepatu roda yang diumumkan dari hasil lomba di Inlinesia.')
@section('body-class', 'auth-page')

@section('content')
<main class="profile-page champion-page">
    <header class="event-registration-heading">
        <div>
            <span class="account-eyebrow">ARSIP PRESTASI</span>
            <h1>Histori juara</h1>
            <p>Daftar atlet yang menjadi juara berdasarkan hasil babak penentu pada event yang sudah disetujui Admin.</p>
        </div>
        <div class="public-directory-actions">
            <a class="account-edit-link" href="{{ route('react.champions.index') }}">Buka versi React</a>
            <a class="account-edit-link" href="{{ route('home') }}">Beranda</a>
        </div>
    </header>

    <section class="account-table-card champion-filters" aria-label="Filter histori juara">
        <div class="form-fields">
            <label class="form-field"><span>Tahun</span>
                <select data-champion-filter="year">
                    <option value="">Semua tahun</option>
                    @foreach ($years as $year)<option value="{{ $year }}">{{ $year }}</option>@endforeach
                </select>
            </label>
            <label class="form-field"><span>Event</span>
                <select data-champion-filter="event">
                    <option value="">Semua event</option>
                    @foreach ($eventOptions as $option)<option value="{{ $option['id'] }}">{{ $option['name'] }}</option>@endforeach
                </select>
            </label>
            <label class="form-field"><span>KU</span>
                <select data-champion-filter="category">
                    <option value="">Semua KU</option>
                    @foreach ($categories as $category)<option value="{{ $category }}">{{ $category }}</option>@endforeach
                </select>
            </label>
            <label class="form-field"><span>Mata lomba</span>
                <select data-champion-filter="race">
                    <option value="">Semua mata lomba</option>
                    @foreach ($races as $race)<option value="{{ $race }}">{{ $race }}</option>@endforeach
                </select>
            </label>
            <label class="form-field form-field-full"><span>Cari atlet atau klub</span>
                <input type="search" data-champion-filter="search" placeholder="Nama atlet atau klub">
            </label>
        </div>
    </section>

    @forelse ($championEvents as $item)
        <section class="account-table-card champion-event-card"
            data-year="{{ $item['year'] }}"
            data-event-id="{{ $item['event']->id }}"
            aria-labelledby="champion-event-{{ $item['event']->id }}">
            <div class="champion-event-heading">
                <div>
                    <span class="account-eyebrow">{{ $item['year'] }} · {{ $item['event']->scale }}</span>
                    <h2 id="champion-event-{{ $item['event']->id }}">{{ $item['event']->name }}</h2>
                    <p>{{ $item['event']->start_date->format('d/m/Y') }} · {{ $item['event']->venue }}</p>
                </div>
                <span class="guest-dashboard-count">{{ $item['champions']->count() }} juara</span>
            </div>
            <div class="event-roster-table-wrap">
                <table class="account-table champion-table">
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
                        @foreach ($item['champions'] as $champion)
                            <tr class="champion-row"
                                data-category="{{ $champion['category'] }}"
                                data-race="{{ $champion['race'] }}"
                                data-text="{{ strtolower($champion['name'].' '.$champion['club']) }}">
                                <td class="champion-bib-cell">{{ $champion['bib'] ?: '—' }}</td>
                                <td><span class="champion-badge">Juara {{ $champion['rank'] }}</span></td>
                                <th scope="row">{{ $champion['name'] }}</th>
                                <td>{{ $champion['club'] }}</td>
                                <td>{{ $champion['category'] }}</td>
                                <td>{{ $champion['race'] }}</td>
                                <td>{{ \App\Models\EventRaceEntry::formatTime($champion['time_ms']) ?: $champion['score'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <div class="listing-empty-state champion-empty">
            <span aria-hidden="true">🏆</span>
            <h3>Belum ada histori juara</h3>
            <p>Histori akan tampil setelah event disetujui dan hasil babak penentunya diisi panitia.</p>
        </div>
    @endforelse
</main>

<script>
    (function () {
        var filters = document.querySelectorAll('[data-champion-filter]');
        var cards = document.querySelectorAll('.champion-event-card');

        function apply() {
            var year = document.querySelector('[data-champion-filter="year"]')?.value || '';
            var eventId = document.querySelector('[data-champion-filter="event"]')?.value || '';
            var category = document.querySelector('[data-champion-filter="category"]')?.value || '';
            var race = document.querySelector('[data-champion-filter="race"]')?.value || '';
            var search = (document.querySelector('[data-champion-filter="search"]')?.value || '').trim().toLowerCase();

            cards.forEach(function (card) {
                var visibleRows = 0;
                card.querySelectorAll('.champion-row').forEach(function (row) {
                    var match = (!year || card.dataset.year === year)
                        && (!eventId || card.dataset.eventId === eventId)
                        && (!category || row.dataset.category === category)
                        && (!race || row.dataset.race === race)
                        && (!search || (row.dataset.text || '').includes(search));
                    row.hidden = !match;
                    if (match) visibleRows += 1;
                });
                card.hidden = visibleRows === 0;
            });
        }

        filters.forEach(function (filter) { filter.addEventListener('change', apply); filter.addEventListener('input', apply); });
        apply();
    })();
</script>
@endsection

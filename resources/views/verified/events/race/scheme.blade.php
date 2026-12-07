@extends($isAdmin ? 'layouts.admin' : 'layouts.public')

@section('title', 'Atur Grup & Babak — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Atur grup, babak, semifinal, final, dan juara untuk '.$event->name.'.')
@section('body-class', 'auth-page')

@push('styles')
<style>
    .tournament-bracket-wrapper {
        overflow-x: auto;
        padding: 1.5rem 0.5rem;
        background: #ffffff;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
    }

    .tournament-bracket {
        display: flex !important;
        flex-direction: row !important;
        flex-wrap: nowrap !important;
        align-items: stretch !important;
        min-width: max-content !important;
        gap: 24px !important;
    }

    .bracket-round {
        display: flex !important;
        flex-direction: column !important;
        width: 170px !important;
        flex-shrink: 0 !important;
    }

    .bracket-round-title {
        align-self: center;
        margin-bottom: 1rem;
        padding: 5px 12px;
        border: 1.5px solid #1e293b;
        border-radius: 5px;
        color: #0f172a;
        background: #f8fafc;
        font-size: 0.75rem;
        font-weight: 700;
        letter-spacing: 0.05em;
        text-align: center;
        text-transform: uppercase;
    }

    .bracket-round-title small {
        display: block;
        margin-top: 2px;
        color: #64748b;
        font-size: 0.62rem;
        font-weight: 600;
        letter-spacing: 0;
        text-transform: none;
    }

    .bracket-matches {
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        flex-grow: 1;
    }

    .bracket-match {
        display: flex;
        flex-direction: column;
        justify-content: space-around;
        position: relative;
        flex-grow: 1;
        padding: 6px 24px 6px 0;
    }

    .bracket-team {
        display: flex;
        align-items: center;
        height: 32px;
        padding: 0 10px;
        border: 1.5px solid #1e293b;
        background: #ffffff;
        font-size: 0.85rem;
        font-weight: 500;
        color: #0f172a;
        position: relative;
        z-index: 2;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Garis siku keluar dari kotak atas ke titik tengah */
    .bracket-match:not(.is-bye):not(.is-champion) .bracket-team.is-top::after {
        content: "";
        position: absolute;
        right: -13px;
        top: 50%;
        width: 12px;
        height: calc(50% + 12px);
        border-top: 1.5px solid #1e293b;
        border-right: 1.5px solid #1e293b;
    }

    /* Garis siku keluar dari kotak bawah ke titik tengah */
    .bracket-match:not(.is-bye):not(.is-champion) .bracket-team.is-bottom::after {
        content: "";
        position: absolute;
        right: -13px;
        bottom: 50%;
        width: 12px;
        height: calc(50% + 12px);
        border-bottom: 1.5px solid #1e293b;
        border-right: 1.5px solid #1e293b;
    }

    /* Garis horizontal penghubung dari titik tengah menuju kotak babak berikutnya */
    .bracket-match:not(.is-champion)::before {
        content: "";
        position: absolute;
        right: 0;
        top: 50%;
        width: 12px;
        border-top: 1.5px solid #1e293b;
    }

    /* Khusus slot BYE: garis lurus langsung ke babak 2 tanpa percabangan */
    .bracket-match.is-bye::before {
        width: 24px;
    }

    /* Kolom Juara di paling kanan */
    .bracket-champion-round .bracket-match {
        padding-right: 0;
    }

    /* Label grup di atas daftar nama peserta (tanpa kotak besar) */
    .bracket-race-group {
        font-size: 0.68rem;
        font-weight: 700;
        color: #475569;
        letter-spacing: 0.04em;
        text-transform: uppercase;
        margin-bottom: 4px;
        padding-left: 2px;
    }

    /* Daftar nama peserta: setiap nama dibawah yang lain (vertikal) */
    .bracket-race-names {
        display: flex;
        flex-direction: column;
        gap: 2px;
        padding-left: 2px;
    }

    /* Setiap nama dibungkus kotak (border) */
    .bracket-race-name {
        display: block;
        font-size: 0.76rem;
        color: #0f172a;
        background: #ffffff;
        border: 1.5px solid #1e293b;
        border-radius: 4px;
        padding: 2px 6px;
        margin: 0;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .bracket-match .bracket-team small {
        color: #64748b;
        font-size: 0.66rem;
    }

    .bracket-match.is-unused .bracket-team {
        border-style: dashed;
        color: #94a3b8;
        background: #f8fafc;
    }
</style>
@endpush

@section('content')
<main class="public-application-page event-race-page race-scheme-page">
    <section class="event-form-heading">
        <div>
            <div class="account-eyebrow">{{ $isAdmin ? 'PENGELOLAAN ADMIN' : 'PENGATURAN PENGELOLA' }}</div>
            <h1>Atur Grup &amp; Babak</h1>
            <p class="page-subtitle">
                {{ $category }} · {{ $genderLabel }} · {{ $race }} · {{ $event->name }}
            </p>
        </div>
        <div class="event-form-heading-links">
            <a class="form-back-link" href="{{ route('events.registrations.index', $event) }}">← Urutan perlombaan</a>
            <a class="form-back-link" href="{{ route('owner.events.race.day', ['event' => $event, 'kategori' => $category, 'mata_lomba' => $race]) }}">Hari lomba →</a>
        </div>
    </section>

    @if (session('status'))
        <div class="public-flash" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="form-errors" role="alert">
            <strong>Pengaturan grup dan babak belum tersimpan.</strong>
            <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="race-scheme-summary" aria-label="Ringkasan pengaturan grup dan babak">
        <span class="race-scheme-summary-item"><small>Peserta masuk</small><strong>{{ $entrantCount }}</strong></span>
        <span class="race-scheme-summary-item"><small>Peserta per babak</small><strong>{{ $scheme['per_heat'] }}</strong></span>
        <span class="race-scheme-summary-item"><small>Atlet per grup</small><strong>{{ $scheme['per_group'] }}</strong></span>
        <span class="race-scheme-summary-item"><small>Babak awal</small><strong>{{ $scheme['heat_count'] }}</strong></span>
        <span class="race-scheme-summary-item"><small>Grup</small><strong>{{ $scheme['group_count'] }}</strong></span>
        <span class="race-scheme-summary-item"><small>Lolos per babak</small><strong>{{ $setting->qualify_count }}</strong></span>
        <span class="race-scheme-summary-item"><small>Semifinal</small><strong>{{ $setting->hasSemiFinal() ? $setting->semi_finalists : 'Tidak dipakai' }}</strong></span>
        <span class="race-scheme-summary-item"><small>Final</small><strong>{{ $setting->hasFinal() ? $setting->finalists : 'Tidak dipakai' }}</strong></span>
        <span class="race-scheme-summary-item"><small>Juara</small><strong>{{ $setting->champion_count }}</strong></span>
    </section>

    <section class="race-scheme-board" aria-label="Bagan">
        <div class="race-scheme-board-heading">
            <div>
                <span class="account-eyebrow">bagan</span>
                <h2>Alur dari grup sampai juara</h2>
                <p>Skema ini mengikuti setting yang tersimpan dan jumlah peserta yang masuk pada baris ini.</p>
            </div>
            <span class="race-scheme-gender">{{ $genderLabel }}</span>
        </div>

        @php
            $perHeat = max(1, (int) $scheme['per_heat']);
            $championCount = max(1, (int) $setting->champion_count);
            $firstRoundBoxes = max(1, (int) ceil(max(1, (int) $entrantCount) / $perHeat));
            $semiBoxes = $setting->hasSemiFinal() ? max(1, (int) $setting->semi_finalists) : 1;
            $finalBoxes = $setting->hasFinal() ? max(1, (int) $setting->finalists) : 1;
            $nameChunks = array_chunk($participantNames, $perHeat);
            $rounds = [
                [
                    'key' => 'round-1',
                    'title' => 'Babak 1',
                    'meta' => 'Penyisihan · '.$entrantCount.' peserta · '.$firstRoundBoxes.' grup · '.$perHeat.' per grup',
                    'boxes' => $firstRoundBoxes,
                    'unused' => false,
                ],
                [
                    'key' => 'semi-final',
                    'title' => 'Semifinal',
                    'meta' => $setting->hasSemiFinal() ? $semiBoxes.' kotak semifinal' : 'Tidak dipakai',
                    'boxes' => $semiBoxes,
                    'unused' => ! $setting->hasSemiFinal(),
                ],
                [
                    'key' => 'final',
                    'title' => 'Final',
                    'meta' => $setting->hasFinal()
                        ? ($setting->hasSemiFinal() ? $finalBoxes.' kotak final' : $finalBoxes.' kotak · '.$setting->qualify_count.' lolos per grup')
                        : 'Tidak dipakai',
                    'boxes' => $finalBoxes,
                    'unused' => ! $setting->hasFinal(),
                ],
                [
                    'key' => 'champion',
                    'title' => 'Juara',
                    'meta' => $championCount.' juara teratas',
                    'boxes' => $championCount,
                    'unused' => false,
                ],
            ];
        @endphp

        <div class="tournament-bracket-wrapper">
            <div class="tournament-bracket" aria-label="Bagan pertandingan sistem gugur">
                @foreach ($rounds as $roundIndex => $round)
                    <div class="bracket-round {{ $round['key'] === 'champion' ? 'bracket-champion-round' : '' }}" data-round="{{ $roundIndex + 1 }}">
                        <div class="bracket-round-title">
                            {{ $round['title'] }}
                            <small>{{ $round['meta'] }}</small>
                        </div>
                        <div class="bracket-matches">
                            @for ($box = 1; $box <= $round['boxes']; $box++)
                                @if ($round['key'] === 'round-1')
                                    <div class="bracket-match">
                                        <div class="bracket-race-group">Grup {{ $box }}</div>
                                        <div class="bracket-race-names">
                                            @forelse ($nameChunks[$box - 1] ?? [] as $name)
                                                <span class="bracket-race-name" title="{{ $name }}">{{ $name }}</span>
                                            @empty
                                                <span class="bracket-race-name">Peserta {{ $box }}</span>
                                            @endforelse
                                        </div>
                                    </div>
                                @elseif ($round['key'] === 'champion')
                                    <div class="bracket-match is-champion">
                                        <div class="bracket-team"><span>Juara {{ $box }}</span></div>
                                    </div>
                                @else
                                    <div class="bracket-match {{ $round['unused'] ? 'is-unused' : '' }}">
                                        <div class="bracket-team">
                                            <span>{{ $round['title'] }} {{ $box }}</span>
                                            <small>{{ $round['unused'] ? 'Tidak dipakai' : ($round['key'] === 'semi-final' ? $setting->semi_finalists : $setting->finalists).' kursi' }}</small>
                                        </div>
                                    </div>
                                @endif
                            @endfor
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <form class="event-form race-scheme-form" method="POST" action="{{ route('owner.events.race.scheme.update', $event) }}">
        @csrf
        @method('PUT')
        <input type="hidden" name="category" value="{{ $category }}">
        <input type="hidden" name="race" value="{{ $race }}">
        <input type="hidden" name="gender" value="{{ $gender }}">

        <section class="form-section">
            <div class="form-section-heading">
                <span class="form-step">01</span>
                <div>
                    <h2>Setting grup dan babak</h2>
                    <p>
                        Pengaturan ini berlaku untuk KU <strong>{{ $category }}</strong> dan mata lomba
                        <strong>{{ $race }}</strong>. Putra dan putri memakai aturan yang sama, tetapi jumlah pesertanya dihitung terpisah.
                    </p>
                </div>
            </div>

            <div class="form-fields">
                <div class="form-field form-field-full">
                    <label>Gruping babak <span>*</span></label>
                    <div class="race-mode-options">
                        @foreach (\App\Models\EventCategoryRaceSetting::GROUPING_MODES as $mode => $modeLabel)
                            <label class="race-mode-option">
                                <input type="radio" name="grouping_mode" value="{{ $mode }}" @checked(old('grouping_mode', $setting->grouping_mode ?? 'manual') === $mode)>
                                <span>{{ $modeLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                    <small class="field-hint">Otomatis menghitung ukuran babak dan grup dari jumlah peserta yang masuk.</small>
                </div>

                <div class="form-field">
                    <label for="scheme-runners">Berapa orang dalam 1 babak <span>*</span></label>
                    <input id="scheme-runners" name="runners_per_heat" type="number" min="2" max="24" value="{{ old('runners_per_heat', $setting->runners_per_heat ?? 6) }}" required>
                    <small class="field-hint">Jumlah atlet yang start bersamaan dalam satu race.</small>
                </div>

                <div class="form-field">
                    <label for="scheme-group">Berapa atlet dalam 1 grup <span>*</span></label>
                    <input id="scheme-group" name="athletes_per_group" type="number" min="1" max="500" value="{{ old('athletes_per_group', $setting->athletes_per_group ?? 15) }}" required>
                    <small class="field-hint">Grup adalah blok yang disiapkan panitia sekaligus pada hari lomba.</small>
                </div>

                <div class="form-field">
                    <label for="scheme-qualify">Berapa orang yang lolos dari tiap babak <span>*</span></label>
                    <input id="scheme-qualify" name="qualify_count" type="number" min="1" max="24" value="{{ old('qualify_count', $setting->qualify_count ?? 3) }}" required>
                    <small class="field-hint">Pemenang tiap babak otomatis lolos ke tahap berikutnya.</small>
                </div>

                <div class="form-field">
                    <label for="scheme-scoring">Sistem penilaian <span>*</span></label>
                    <select id="scheme-scoring" name="scoring_system" required>
                        @foreach (\App\Models\EventCategoryRaceSetting::SCORING_SYSTEMS as $value => $label)
                            <option value="{{ $value }}" @selected(old('scoring_system', $setting->scoring_system) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="form-field">
                    <label for="scheme-stages">Format tahap <span>*</span></label>
                    <select id="scheme-stages" name="stages" required>
                        @foreach (\App\Models\EventCategoryRaceSetting::STAGES as $value => $label)
                            <option value="{{ $value }}" @selected(old('stages', $setting->stages) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small class="field-hint">{{ $setting->stageHint() }}</small>
                </div>

                <div class="form-field">
                    <label for="scheme-semi">Berapa orang di semifinal</label>
                    <input id="scheme-semi" name="semi_finalists" type="number" min="0" max="48" value="{{ old('semi_finalists', $setting->semi_finalists ?: 4) }}">
                    <small class="field-hint">Dipakai bila format tahap memuat semifinal.</small>
                </div>

                <div class="form-field">
                    <label for="scheme-finalists">Berapa orang di final <span>*</span></label>
                    <input id="scheme-finalists" name="finalists" type="number" min="2" max="48" value="{{ old('finalists', $setting->finalists ?? 8) }}" required>
                </div>

                <div class="form-field">
                    <label for="scheme-champion">Berapa juara yang diumumkan <span>*</span></label>
                    <input id="scheme-champion" name="champion_count" type="number" min="1" max="12" value="{{ old('champion_count', $setting->champion_count ?? 3) }}" required>
                    <small class="field-hint">Peringkat pertama sampai jumlah ini ditandai sebagai juara.</small>
                </div>

                <div class="form-field form-field-full">
                    <label for="scheme-opponent">Lawan dari mana <span>*</span></label>
                    <select id="scheme-opponent" name="opponent_scope" required>
                        @foreach (\App\Models\EventCategoryRaceSetting::OPPONENT_SCOPES as $value => $label)
                            <option value="{{ $value }}" @selected(old('opponent_scope', $setting->opponent_scope) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="event-form-actions">
                <p>Menyimpan setting baru akan menarik rilis susunan lama sampai panitia menyusun ulang.</p>
                <div>
                    <a class="form-cancel-button" href="{{ route('events.registrations.index', $event) }}">Batal</a>
                    <button class="button button-primary" type="submit">Simpan setting <span aria-hidden="true">→</span></button>
                </div>
            </div>
        </section>
    </form>
</main>
@endsection
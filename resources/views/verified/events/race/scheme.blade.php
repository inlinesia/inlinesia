@extends($isAdmin ? 'layouts.admin' : 'layouts.public')

@section('title', 'Atur Grup & Babak — '.$event->name)
@section('section', 'Kelola event')
@section('description', 'Atur grup, babak, semifinal, final, dan juara untuk '.$event->name.'.')
@section('body-class', 'auth-page')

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

    <section class="race-scheme-board" aria-label="Denah sistem gugur">
        <div class="race-scheme-board-heading">
            <div>
                <span class="account-eyebrow">DENAH SISTEM GUGUR</span>
                <h2>Alur dari grup sampai juara</h2>
                <p>Skema ini mengikuti setting yang tersimpan dan jumlah peserta yang masuk pada baris ini.</p>
            </div>
            <span class="race-scheme-gender">{{ $genderLabel }}</span>
        </div>

        @php
            $maxSeats = max(1, (int) collect($scheme['stages'])->max('seats'));
        @endphp

        <div class="race-scheme-chart" aria-label="Bagan perkembangan sistem gugur">
            @foreach ($scheme['stages'] as $stageIndex => $stage)
                @php
                    $stageSeats = (int) $stage['seats'];
                    $progress = (int) round(min(100, max(0, ($stageSeats / $maxSeats) * 100)));
                    $stageNumber = str_pad((string) ($stageIndex + 1), 2, '0', STR_PAD_LEFT);
                @endphp

                <article class="race-scheme-stage race-scheme-chart-stage is-{{ $stage['key'] }}">
                    <header class="race-scheme-stage-heading">
                        <span class="form-step">{{ $stageNumber }}</span>
                        <div>
                            <h3>{{ $stage['label'] }}</h3>
                            <small>{{ $stage['seats'] }} orang · {{ $stage['boxes'] }} blok</small>
                        </div>
                    </header>

                    <div class="race-scheme-progress" aria-hidden="true">
                        <span style="width: {{ $progress }}%"></span>
                    </div>

                    <div class="race-scheme-slots">
                        @if ($stage['boxes'] === 0)
                            <span class="race-scheme-slot is-empty">Belum ada peserta</span>
                        @else
                            @for ($slot = 1; $slot <= min($stage['boxes'], 8); $slot++)
                                <span class="race-scheme-slot">{{ $stage['prefix'] }} {{ $slot }}</span>
                            @endfor
                            @if ($stage['boxes'] > 8)
                                <span class="race-scheme-slot is-more">+{{ $stage['boxes'] - 8 }} lainnya</span>
                            @endif
                        @endif
                    </div>

                    <p>{{ $stage['detail'] }}</p>
                </article>

                @unless ($loop->last)
                    <div class="race-scheme-arrow" aria-hidden="true">→</div>
                @endunless
            @endforeach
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

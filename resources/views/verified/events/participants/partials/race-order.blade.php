{{-- Daftar urutan perlombaan: KU + gender + mata lomba. Pemilik/admin
     dapat menggeser urutan lalu menyimpannya; peran lain hanya membaca. --}}
<section class="event-category-assign race-order-card" aria-label="Urutan perlombaan">
    <div class="event-category-assign-copy">
        <span class="account-eyebrow">PEMBAGIAN KU</span>
        <h2>Urutan perlombaan</h2>
    </div>

    @if ($raceOrder === [])
        <p class="race-order-empty">Belum ada peserta lunas yang memiliki KU dan mata lomba.</p>
    @else
        @if ($canManage)
            <form method="POST" action="{{ route('events.registrations.race-order.update', $event) }}" class="race-order-form">
                @csrf
                @method('PUT')
        @endif

        <ol class="race-order-list" data-race-order-list data-sortable="{{ $canManage ? 'true' : 'false' }}">
            @foreach ($raceOrder as $item)
                <li
                    class="race-order-item"
                    draggable="{{ $canManage ? 'true' : 'false' }}"
                    data-race-order-item
                    data-race-order-key="{{ $item['key'] }}"
                    data-race-order-category="{{ $item['category'] }}"
                    data-race-order-gender="{{ $item['gender'] }}"
                    data-race-order-race="{{ $item['race'] }}"
                    data-race-order-count="{{ $item['count'] }}"
                >
                    <span class="race-order-position" data-race-order-position>{{ $loop->iteration }}.</span>

                    @if ($canManage)
                        <span class="race-order-handle" aria-hidden="true" title="Geser untuk mengubah urutan">⋮⋮</span>
                    @endif

                    <span class="race-order-copy">
                        <strong>{{ $item['category'] }}</strong>
                        <span>{{ $item['gender_label'] }}</span>
                        <span>{{ $item['race_label'] }}</span>
                    </span>

                    <span class="race-order-count">{{ $item['count'] }} peserta</span>

                    @if ($canManage)
                        @if ($item['race'] !== '')
                            <a
                                class="race-order-scheme-link"
                                draggable="false"
                                href="{{ route('owner.events.race.bracket', ['event' => $event, 'kategori' => $item['category'], 'mata_lomba' => $item['race'], 'gender' => $item['gender']]) }}"
                            >Bagan Turnamen</a>
                        @endif
                        <span class="race-order-controls">
                            <button type="button" data-race-order-move="up" aria-label="Naikkan {{ $item['category'] }} {{ $item['gender_label'] }} {{ $item['race_label'] }}">↑</button>
                            <button type="button" data-race-order-move="down" aria-label="Turunkan {{ $item['category'] }} {{ $item['gender_label'] }} {{ $item['race_label'] }}">↓</button>
                        </span>
                        <input type="hidden" name="order[{{ $loop->index }}][category]" value="{{ $item['category'] }}">
                        <input type="hidden" name="order[{{ $loop->index }}][gender]" value="{{ $item['gender'] }}">
                        <input type="hidden" name="order[{{ $loop->index }}][race]" value="{{ $item['race'] }}">
                    @elseif ($item['race'] !== '' && $event->releasedBracketFor($item['category'], [$item['race']]))
                        <a
                            class="race-order-scheme-link"
                            draggable="false"
                            href="{{ route('owner.events.race.bracket', ['event' => $event, 'kategori' => $item['category'], 'mata_lomba' => $item['race'], 'gender' => $item['gender']]) }}"
                        >Lihat Bagan Turnamen</a>
                    @elseif (! $canManage)
                        @php
                            $bracketDebug = [
                                'event_id' => $event->id,
                                'category' => $item['category'],
                                'race' => $item['race'],
                                'race_nonempty' => $item['race'] !== '',
                                'match' => $item['race'] !== '' && $event->releasedBracketFor($item['category'], [$item['race']]) !== null,
                                'released' => \App\Models\EventCategoryRaceSetting::query()
                                    ->where('event_id', $event->id)
                                    ->whereNotNull('bracket_released_at')
                                    ->get(['category', 'race', 'bracket_released_at'])
                                    ->toArray(),
                            ];
                        @endphp
                        <span class="race-order-debug" style="display:block;font-size:10px">{{ json_encode($bracketDebug) }}</span>
                    @endif
                </li>
            @endforeach
        </ol>

        @if ($canManage)
                <div class="race-order-actions">
                    <button class="submission-approve" type="submit">Simpan</button>
                    <small class="race-order-hint">Paling atas dilombakan lebih dulu.</small>
                </div>
            </form>
        @else
            <p class="race-order-readonly">
                <span class="event-registration-readonly-label">Read-only</span>
                Urutan ini disusun oleh panitia.
            </p>
        @endif
    @endif

    @if ($canManage && $paidWithoutCategory > 0)
        <p class="event-category-assign-warning" role="alert">
            {{ $paidWithoutCategory }} peserta sudah lunas tetapi belum memiliki KU, jadi belum masuk urutan.
        </p>
    @endif
</section>

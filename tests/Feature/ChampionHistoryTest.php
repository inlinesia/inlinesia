<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventCategoryRaceSetting;
use App\Models\EventRaceEntry;
use App\Models\EventRaceHeat;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\ChampionHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ChampionHistoryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::forget(ChampionHistory::CACHE_KEY);
    }

    public function test_invalid_cached_history_is_rebuilt_as_a_collection(): void
    {
        Cache::put(ChampionHistory::CACHE_KEY, new \stdClass, now()->addMinutes(10));

        $history = app(ChampionHistory::class)->all();

        $this->assertSame([], $history->all());
        $this->assertInstanceOf(Collection::class, Cache::get(ChampionHistory::CACHE_KEY));
    }

    public function test_halaman_juara_menampilkan_juara_dari_hasil_dan_menyembunyikan_data_sensitif(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner, 'Kejuaraan Juara', 'approved');
        $registration = $this->createRegistration($event, 'Atlet Juara', '0007', '1234567890123456');

        $setting = EventCategoryRaceSetting::create([
            'event_id' => $event->id,
            'category' => 'Junior Putra',
            'race' => 'Classic Slalom',
            'runners_per_heat' => 6,
            'scoring_system' => 'qualification',
            'qualify_count' => 2,
            'stages' => 'no_final',
            'champion_count' => 1,
            'opponent_scope' => 'mixed',
            'grouping_mode' => 'manual',
            'athletes_per_group' => 6,
        ]);
        $heat = EventRaceHeat::create([
            'event_id' => $event->id,
            'category' => $setting->category,
            'race' => $setting->race,
            'stage' => 'heat',
            'number' => 1,
            'label' => 'Heat 1',
            'status' => 'done',
        ]);
        EventRaceEntry::create([
            'event_race_heat_id' => $heat->id,
            'event_id' => $event->id,
            'event_registration_id' => $registration->id,
            'category' => $setting->category,
            'race' => $setting->race,
            'lane' => 1,
            'status' => EventRaceEntry::STATUS_FINISHED,
            'place' => 1,
            'time_ms' => 83450,
            'points' => 1,
        ]);

        $this->get(route('champions.index'))
            ->assertOk()
            ->assertSee('Histori juara')
            ->assertSee(route('react.champions.index'), false)
            ->assertSee('Kejuaraan Juara')
            ->assertSee('Atlet Juara')
            ->assertSee('Klub Juara')
            ->assertSee('0007')
            ->assertSee('Juara 1')
            ->assertDontSee('1234567890123456');

        $this->get(route('react.champions.index'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="champions"', false)
            ->assertViewHas('reactChampionsProps', function (array $props) use ($event): bool {
                $listedEvent = collect($props['events'])->firstWhere('id', $event->id);
                $champion = $listedEvent === null ? null : $listedEvent['champions'][0];

                return $champion !== null
                    && $champion['name'] === 'Atlet Juara'
                    && $champion['result'] === '1:23.450'
                    && ! array_key_exists('nik', $champion);
            });
    }

    public function test_event_tanpa_hasil_tidak_tampil_di_histori(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $this->createEvent($owner, 'Event Tanpa Hasil', 'approved');
        $this->createEvent($owner, 'Event Menunggu', 'pending');

        $this->get(route('champions.index'))
            ->assertOk()
            ->assertSee('Belum ada histori juara')
            ->assertDontSee('Event Tanpa Hasil')
            ->assertDontSee('Event Menunggu');

        $this->get(route('react.champions.index'))
            ->assertOk()
            ->assertSee('data-page="champions"', false)
            ->assertViewHas('reactChampionsProps', fn (array $props): bool => $props['events'] === []);
    }

    private function createEvent(User $owner, string $name, string $status): Event
    {
        $startDate = today()->subMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior Putra'],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => $status,
        ]);
    }

    private function createRegistration(Event $event, string $name, string $bib, string $nik): EventRegistration
    {
        return EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create(['role' => 'individual'])->id,
            'participant_name' => $name,
            'nik' => $nik,
            'nik_hash' => hash_hmac('sha256', $nik, (string) config('app.key')),
            'gender' => 'male',
            'date_of_birth' => '2014-01-01',
            'address' => 'Kediri',
            'guardian_name' => 'Wali Atlet',
            'whatsapp' => '081234567890',
            'birth_year' => 2014,
            'club_name' => 'Klub Juara',
            'category' => 'Junior Putra',
            'races' => ['Classic Slalom'],
            'status' => 'approved',
            'payment_status' => 'paid',
            'bib_number' => $bib,
            'bib_assigned_at' => now(),
        ]);
    }
}

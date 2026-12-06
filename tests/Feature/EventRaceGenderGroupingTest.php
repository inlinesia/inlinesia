<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RaceHeatBuilder;
use App\Services\RaceStandings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EventRaceGenderGroupingTest extends TestCase
{
    use RefreshDatabase;

    public function test_grup_dan_babak_dipisah_per_gender_pada_ku_bukan_campuran(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Junior', 'male');

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'athletes_per_group' => 4,
        ]);

        $this->makeEntrants($event, 4, 'male', 'Putra');
        $this->makeEntrants($event, 4, 'female', 'Putri');

        $this->buildHeats($event);

        $groups = EventRaceGroup::where('stage', 'heat')->get();
        $this->assertCount(2, $groups);
        $this->assertEqualsCanonicalizing(['male', 'female'], $groups->pluck('gender')->all());
        $this->assertSame([1, 1], $groups->pluck('number')->all());

        $heats = $event->raceHeats()->where('stage', 'heat')->with('entries')->get();
        $this->assertCount(4, $heats);

        foreach ($heats as $heat) {
            $this->assertSame(
                [$heat->gender],
                $heat->entries->pluck('gender')->unique()->values()->all(),
                'Babak '.$heat->number.' masih berisi gender lain.'
            );
        }

        $this->assertSame(8, $event->raceEntries()->count());
    }

    public function test_ku_campuran_tetap_boleh_mempertemukan_putra_dan_putri(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Campuran', 'mixed');

        $this->saveFormat($event, [
            'category' => 'Campuran',
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'athletes_per_group' => 8,
        ]);

        $this->makeEntrants($event, 2, 'male', 'Putra', 'Campuran');
        $this->makeEntrants($event, 2, 'female', 'Putri', 'Campuran');

        $this->buildHeats($event, 'Campuran');

        $heat = $event->raceHeats()->where('stage', 'heat')->sole();

        $this->assertSame('', $heat->gender);
        $this->assertEqualsCanonicalizing(['male', 'female'], $heat->entries->pluck('gender')->unique()->values()->all());
        $this->assertSame(4, $heat->entries->count());
        $this->assertSame('Grup 1', EventRaceGroup::where('stage', 'heat')->sole()->label());
    }

    public function test_final_dibuat_terpisah_untuk_putra_dan_putri(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Junior', 'male');

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'athletes_per_group' => 4,
            'stages' => 'direct_final',
            'finalists' => 2,
        ]);

        $this->makeEntrants($event, 4, 'male', 'Putra');
        $this->makeEntrants($event, 4, 'female', 'Putri');

        $this->buildHeats($event);
        $this->fillStage($event, 'heat');

        $result = app(RaceHeatBuilder::class)->advance(
            $event,
            $event->raceSettingFor('Junior', 'Classic Slalom'),
            'final'
        );

        $this->assertSame(4, $result['created']);

        $finalHeats = $event->raceHeats()->where('stage', 'final')->with('entries')->get();
        $this->assertCount(2, $finalHeats);
        $this->assertEqualsCanonicalizing(['male', 'female'], $finalHeats->pluck('gender')->all());

        foreach ($finalHeats as $heat) {
            $this->assertSame([$heat->gender], $heat->entries->pluck('gender')->unique()->values()->all());
            $this->assertSame(2, $heat->entries->count());
        }

        $finalGroups = EventRaceGroup::where('stage', 'final')->get();
        $this->assertCount(2, $finalGroups);
        $this->assertSame([1, 1], $finalGroups->pluck('number')->all());
        $this->assertSame(
            0,
            EventRaceGroup::where('stage', 'final')->where('gender', '')->count(),
            'Grup penanda final seharusnya sudah diganti grup peserta per gender.'
        );
    }

    public function test_tunda_atlet_tidak_berpindah_ke_babak_gender_lain(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Junior', 'male');

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'athletes_per_group' => 4,
        ]);

        $this->makeEntrants($event, 4, 'male', 'Putra');
        $this->makeEntrants($event, 4, 'female', 'Putri');

        $this->buildHeats($event);

        $femaleBefore = EventRaceEntry::where('gender', 'female')
            ->orderBy('id')
            ->get(['id', 'event_race_heat_id', 'lane'])
            ->toArray();

        $entry = EventRaceEntry::where('gender', 'male')->with('heat')->orderBy('id')->firstOrFail();

        $result = app(RaceHeatBuilder::class)->postpone($event, $entry);

        $this->assertTrue($result['moved']);
        $this->assertSame(EventRaceEntry::STATUS_POSTPONED, $entry->fresh()->status);
        $this->assertSame('male', $entry->fresh()->heat->gender);

        $femaleAfter = EventRaceEntry::where('gender', 'female')
            ->orderBy('id')
            ->get(['id', 'event_race_heat_id', 'lane'])
            ->toArray();

        $this->assertSame($femaleBefore, $femaleAfter);
    }

    public function test_peringkat_dihitung_ulang_di_dalam_gender_masing_masing(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Junior', 'male');

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'athletes_per_group' => 4,
            'stages' => 'no_final',
        ]);

        $this->makeEntrants($event, 2, 'male', 'Putra');
        $this->makeEntrants($event, 2, 'female', 'Putri');

        $this->buildHeats($event);
        $this->fillStage($event, 'heat');

        $rows = collect(app(RaceStandings::class)->forCategory(
            $event,
            $event->raceSettingFor('Junior', 'Classic Slalom')
        ));

        $male = $rows->where('gender', 'male')->values();
        $female = $rows->where('gender', 'female')->values();

        $this->assertSame([1, 2], $male->pluck('rank')->all());
        $this->assertSame([1, 2], $female->pluck('rank')->all());
        $this->assertSame('Putra', $male->first()['gender_label']);
        $this->assertSame('Putri', $female->first()['gender_label']);
    }

    public function test_halaman_atur_grup_menampilkan_peserta_dan_grup_per_gender(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'Junior', 'male');

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'athletes_per_group' => 4,
        ]);

        $this->makeEntrants($event, 4, 'male', 'Putra');
        $this->makeEntrants($event, 4, 'female', 'Putri');

        $this->buildHeats($event);

        $this->actingAs($owner)
            ->get(route('owner.events.race.format', $event))
            ->assertOk()
            ->assertSee('Putra 4')
            ->assertSee('Putri 4')
            ->assertSee('Grup 1 · Putra')
            ->assertSee('Grup 1 · Putri');
    }

    private function createEvent(User $owner, string $category, string $genderGroup): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan Gender '.$category,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Padepokan PSHT',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => [$category],
            'category_rules' => [[
                'name' => $category,
                'birth_date_from' => '2010-01-01',
                'birth_date_to' => '2020-12-31',
                'genders' => ['male', 'female'],
                'gender_group' => $genderGroup,
                'races' => ['Classic Slalom'],
            ]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function saveFormat(Event $event, array $overrides = []): void
    {
        $event->raceSettings()->create(array_merge([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'runners_per_heat' => 6,
            'athletes_per_group' => 15,
            'scoring_system' => 'qualification',
            'qualify_count' => 3,
            'stages' => 'direct_final',
            'semi_finalists' => 0,
            'finalists' => 8,
            'champion_count' => 3,
            'opponent_scope' => 'mixed',
            'grouping_mode' => 'manual',
        ], $overrides));
    }

    private function makeEntrants(Event $event, int $count, string $gender, string $prefix, string $category = 'Junior'): void
    {
        foreach (range(1, $count) as $index) {
            EventRegistration::create([
                'event_id' => $event->id,
                'user_id' => User::factory()->create(['role' => 'individual'])->id,
                'participant_name' => $prefix.' '.$index,
                'gender' => $gender,
                'birth_year' => 2012,
                'club_name' => 'Klub Inline Demo',
                'category' => $category,
                'races' => ['Classic Slalom'],
                'fee_total' => 150000,
                'status' => 'approved',
                'payment_status' => 'paid',
            ]);
        }
    }

    private function buildHeats(Event $event, string $category = 'Junior', string $race = 'Classic Slalom'): void
    {
        app(RaceHeatBuilder::class)->buildHeats($event, $event->raceSettingFor($category, $race));
    }

    private function fillStage(Event $event, string $stage): void
    {
        foreach ($event->raceHeats()->where('stage', $stage)->with('entries')->get() as $heat) {
            foreach ($heat->entries->sortBy('lane')->values() as $index => $entry) {
                $entry->update([
                    'status' => EventRaceEntry::STATUS_FINISHED,
                    'place' => $index + 1,
                    'points' => $index + 1,
                    'time_ms' => (20000 + ($index * 1000)),
                ]);
            }
        }
    }
}

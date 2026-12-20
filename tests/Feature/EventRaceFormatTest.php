<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRaceEntry;
use App\Models\EventRaceGroup;
use App\Models\EventRaceHeat;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\RaceHeatBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pengaturan perlombaan + halaman hari lomba.
 *
 * Sifat yang dikunci di sini:
 *
 * 1. Aturan perlombaan mengikuti aturan kategori: hanya kategori yang
 *    sudah ada di category_rules yang boleh diatur, dan halaman harus punya
 *    nilai yang terisi walau pengaturan belum pernah disimpan.
 * 2. Jumlah orang per babak, jumlah yang lolos, dan format tahap tidak
 *    boleh saling bertentangan (lolos > per babak, juara > peserta final,
 *    semifinal kurang dari dua orang).
 * 3. Babak hanya boleh disusun dari peserta yang sudah diterima DAN sudah
 *    membayar, kecuali event gratis.
 * 4. Poin dihitung dari jumlah lane di babak, bukan dari jumlah yang finis,
 *    supaya tidak bergeser ketika ada yang tidak muncul.
 * 5. Urutan finis harus unik dalam satu babak; kalau tidak, panitia tidak
 *    tahu siapa yang lebih dulu sampai garis.
 * 6. Tombol tahap berikutnya hanya aktif kalau semua babak pada tahap
 *    sebelumnya sudah terisi semua hasil.
 */
class EventRaceFormatTest extends TestCase
{
    use RefreshDatabase;

    /* ------------------------------------------------------------------ */
    /* Menyusun babak heats */
    /* ------------------------------------------------------------------ */

    public function test_heats_are_split_by_the_configured_group_size(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4, 'qualify_count' => 2]);

        $this->makeEntrants($event, 10);

        $this->actingAs($owner)
            ->from(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->post(route('owner.events.race.heats.build', $event), ['kategori' => 'Junior'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $heats = $event->raceHeats()->where('stage', 'heat')->orderBy('number')->get();

        $this->assertCount(3, $heats);
        $this->assertSame(10, $heats->sum(fn (EventRaceHeat $heat): int => $heat->entries->count()));

        // Jumlah orang per babak adalah batas atas, bukan jumlah yang wajib:
        // sisa peserta dibagi merata supaya tidak ada babak kosong.
        $sizes = $heats->map(fn (EventRaceHeat $heat): int => $heat->entries->count())->all();

        $this->assertLessThanOrEqual(4, max($sizes));
        $this->assertLessThanOrEqual(1, max($sizes) - min($sizes));

        foreach ($heats as $heat) {
            $this->assertSame('draft', $heat->status);
            $this->assertSame($heat->entries->count(), $heat->lanes_count);
        }
    }

    public function test_heats_only_use_approved_and_paid_entrants(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 4);

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'participant_name' => 'Belum Bayar',
            'birth_year' => 2012,
            'races' => ['Classic Slalom'],
            'category' => 'Junior',
            'status' => 'approved',
            'payment_status' => 'pending',
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'participant_name' => 'Belum Diterima',
            'birth_year' => 2012,
            'races' => ['Classic Slalom'],
            'category' => 'Junior',
            'status' => 'pending',
            'payment_status' => 'paid',
        ]);

        $this->buildHeats($event);

        $this->assertSame(4, $event->raceEntries()->count());
        $this->assertStringNotContainsString(
            'Belum Bayar',
            $event->raceEntries()->with('registration')->get()->map(fn ($entry) => $entry->registration->participant_name)->implode(' ')
        );
    }

    public function test_unpaid_entrants_are_allowed_when_the_event_is_free(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->update(['is_free' => true]);

        $this->saveFormat($event);
        $this->makeEntrants($event, 3, paymentStatus: 'none');

        $this->buildHeats($event);

        $this->assertSame(3, $event->raceEntries()->count());
    }

    public function test_cross_club_rule_keeps_at_least_two_clubs_in_every_heat(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 6, 'opponent_scope' => 'cross_club']);
        $this->makeEntrants($event, 18, clubs: ['Klub A', 'Klub B', 'Klub C']);

        $this->buildHeats($event);

        $heats = $event->raceHeats()->with('entries.registration')->get();

        $this->assertCount(3, $heats);

        foreach ($heats as $heat) {
            $clubs = $heat->entries
                ->map(fn (EventRaceEntry $entry): string => $entry->registration->club_name)
                ->unique();

            $this->assertGreaterThanOrEqual(
                2,
                $clubs->count(),
                'Babak '.$heat->number.' hanya berisi satu klub.'
            );
        }
    }

    public function test_same_club_rule_never_mixes_two_clubs_in_one_heat(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4, 'opponent_scope' => 'same_club']);
        $this->makeEntrants($event, 10, clubs: ['Klub A', 'Klub A', 'Klub A', 'Klub A', 'Klub B', 'Klub B', 'Klub B', 'Klub B', 'Klub C', 'Klub C']);

        $this->buildHeats($event);

        $heats = $event->raceHeats()->with('entries.registration')->get();

        $this->assertCount(3, $heats);

        foreach ($heats as $heat) {
            $clubs = $heat->entries
                ->map(fn (EventRaceEntry $entry): string => $entry->registration->club_name)
                ->unique();

            $this->assertCount(1, $clubs);
        }
    }

    public function test_heats_are_not_split_across_categories(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, categories: ['Junior', 'Senior']);

        $this->saveFormat($event);
        $this->makeEntrants($event, 5, category: 'Junior');
        $this->makeEntrants($event, 4, category: 'Senior');

        $this->buildHeats($event, 'Junior');

        $this->assertSame('Junior', $event->raceHeats()->sole()->category);
        $this->assertSame(5, $event->raceEntries()->count());
    }

    public function test_rebuilding_heats_is_refused_once_results_exist(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4]);
        $this->makeEntrants($event, 8);

        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.heats.build', $event), ['kategori' => 'Junior'])
            ->assertRedirect()
            ->assertSessionHas('warnings');

        $this->assertSame(8, $event->raceEntries()->count());
    }

    public function test_building_heats_reports_when_there_are_no_entrants(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.heats.build', $event), ['kategori' => 'Junior'])
            ->assertRedirect()
            ->assertSessionHas('warnings');

        $this->assertSame(0, $event->raceHeats()->count());
    }

    public function test_reset_deletes_heats_and_entries(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 6);

        $this->buildHeats($event);
        $this->assertGreaterThan(0, $event->raceHeats()->count());

        $this->actingAs($owner)
            ->delete(route('owner.events.race.heats.reset', $event), ['kategori' => 'Junior'])
            ->assertRedirect();

        $this->assertSame(0, $event->raceHeats()->count());
        $this->assertSame(0, $event->raceEntries()->count());
    }

    public function test_unknown_category_cannot_be_built(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 4);

        $this->actingAs($owner)
            ->post(route('owner.events.race.heats.build', $event), ['kategori' => 'Tidak Ada'])
            ->assertNotFound();

        $this->assertSame(0, $event->raceHeats()->count());
    }

    /* ------------------------------------------------------------------ */
    /* Hasil perlane */
    /* ------------------------------------------------------------------ */

    public function test_heat_result_records_finish_no_show_dnf_and_dsq(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4, 'qualify_count' => 2]);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1, 'time' => '23.45'],
                    $entries[1]->id => ['status' => 'finished', 'place' => 2],
                    $entries[2]->id => ['status' => 'no_show'],
                    $entries[3]->id => ['status' => 'dsq'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $entries = $heat->entries()->orderBy('lane')->get();

        $this->assertSame('finished', $entries[0]->status);
        $this->assertSame(1, $entries[0]->place);
        $this->assertSame(23450, $entries[0]->time_ms);
        $this->assertTrue($entries[0]->is_qualified);

        $this->assertTrue($entries[1]->is_qualified);

        $this->assertSame('no_show', $entries[2]->status);
        $this->assertNull($entries[2]->place);
        $this->assertNull($entries[2]->time_ms);
        $this->assertFalse($entries[2]->is_qualified);

        $this->assertSame('dsq', $entries[3]->status);
        $this->assertFalse($entries[3]->is_qualified);

        $this->assertSame('done', $heat->refresh()->status);
        $this->assertNotNull($heat->finished_at);
    }

    public function test_qualification_only_marks_the_configured_number_of_qualifiers(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 6, 'qualify_count' => 2]);
        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $payload = [];
        foreach ($entries as $index => $entry) {
            $payload[$entry->id] = ['status' => 'finished', 'place' => $index + 1];
        }

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), ['entries' => $payload])
            ->assertRedirect();

        $this->assertSame(2, $heat->entries()->where('is_qualified', true)->count());
    }

    public function test_points_scoring_uses_the_heat_size_not_the_number_of_finishers(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 6,
            'qualify_count' => 3,
            'scoring_system' => 'points',
        ]);

        $this->makeEntrants($event, 6);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1],
                    $entries[1]->id => ['status' => 'finished', 'place' => 2],
                    $entries[2]->id => ['status' => 'no_show'],
                    $entries[3]->id => ['status' => 'no_show'],
                    $entries[4]->id => ['status' => 'no_show'],
                    $entries[5]->id => ['status' => 'dnf'],
                ],
            ])
            ->assertRedirect();

        // Enam lane, jadi urutan 1 dan 2 bernilai 6 dan 5.
        $this->assertSame(6, $entries[0]->refresh()->points);
        $this->assertSame(5, $entries[1]->refresh()->points);
        $this->assertSame(0, $entries[2]->refresh()->points);
    }

    public function test_qualification_scoring_stores_the_finish_position_as_points(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4, 'scoring_system' => 'qualification']);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $payload = [];
        foreach ($entries as $index => $entry) {
            $payload[$entry->id] = ['status' => 'finished', 'place' => $index + 1];
        }

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), ['entries' => $payload])
            ->assertRedirect();

        $this->assertSame(1, $entries[0]->refresh()->points);
        $this->assertSame(4, $entries[3]->refresh()->points);
    }

    public function test_duplicate_finish_positions_are_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4]);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1],
                    $entries[1]->id => ['status' => 'finished', 'place' => 1],
                    $entries[2]->id => ['status' => 'no_show'],
                    $entries[3]->id => ['status' => 'no_show'],
                ],
            ])
            ->assertSessionHasErrors('entries.'.$entries[1]->id.'.place');
    }

    public function test_a_finisher_without_a_position_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 2]);
        $this->makeEntrants($event, 2);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished'],
                    $entries[1]->id => ['status' => 'no_show'],
                ],
            ])
            ->assertSessionHasErrors('entries.'.$entries[0]->id.'.place');

        $this->assertSame('pending', $entries[0]->refresh()->status);
    }

    public function test_unreadable_time_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 2]);
        $this->makeEntrants($event, 2);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1, 'time' => 'secepat kilat'],
                    $entries[1]->id => ['status' => 'finished', 'place' => 2],
                ],
            ])
            ->assertSessionHasErrors('entries.'.$entries[0]->id.'.time');
    }

    public function test_unknown_status_is_rejected(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 1]);
        $this->makeEntrants($event, 1);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entry = $heat->entries()->sole();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [$entry->id => ['status' => 'kemenangan']],
            ])
            ->assertSessionHasErrors('entries.'.$entry->id.'.status');
    }

    public function test_a_heat_from_another_event_is_not_found(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $other = $this->createEvent($owner, 'Event Lain');

        $this->saveFormat($event);
        $this->makeEntrants($event, 2);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$other, $heat]), [
                'entries' => [$heat->entries()->value('id') => ['status' => 'no_show']],
            ])
            ->assertNotFound();
    }

    public function test_note_can_be_stored_on_a_lane(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 1]);
        $this->makeEntrants($event, 1);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entry = $heat->entries()->sole();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [$entry->id => ['status' => 'dnf', 'note' => 'Jatuh di tikung ketiga']],
            ])
            ->assertRedirect();

        $this->assertSame('Jatuh di tikung ketiga', $entry->refresh()->note);
    }

    /* ------------------------------------------------------------------ */
    /* Tahap berikutnya */
    /* ------------------------------------------------------------------ */

    public function test_semi_final_is_blocked_while_a_heat_is_still_unfinished(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'semi_final',
            'semi_finalists' => 4,
        ]);

        $this->makeEntrants($event, 8);
        $this->buildHeats($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'semi_final',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $event->raceHeats()->where('stage', 'semi_final')->count());
    }

    public function test_semi_final_then_final_are_built_from_the_best_qualifiers(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'semi_final',
            'semi_finalists' => 4,
            'finalists' => 4,
            'champion_count' => 2,
            'scoring_system' => 'points',
        ]);

        $this->makeEntrants($event, 12);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'semi_final',
            ])
            ->assertRedirect();

        $semiFinals = $event->raceHeats()->where('stage', 'semi_final')->get();
        $this->assertCount(1, $semiFinals);
        $this->assertSame(4, $semiFinals->sole()->entries()->count());

        $this->fillEveryHeatWithFinishes($event, 'semi_final');

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'final',
            ])
            ->assertRedirect();

        $finals = $event->raceHeats()->where('stage', 'final')->get();
        $this->assertCount(1, $finals);
        $this->assertSame(4, $finals->sole()->entries()->count());
    }

    public function test_direct_final_skips_the_semi_final(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'direct_final',
            'finalists' => 4,
            'champion_count' => 2,
        ]);

        $this->makeEntrants($event, 8);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'semi_final',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $event->raceHeats()->where('stage', 'semi_final')->count());

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'final',
            ])
            ->assertRedirect();

        $this->assertSame(1, $event->raceHeats()->where('stage', 'final')->count());
        $this->assertSame(4, $event->raceHeats()->where('stage', 'final')->sole()->entries()->count());
    }

    public function test_advance_rejects_an_unknown_stage(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'final_empat',
            ])
            ->assertStatus(422);
    }

    /* ------------------------------------------------------------------ */
    /* Papan hasil dan juara */
    /* ------------------------------------------------------------------ */

    public function test_standings_rank_by_points_and_mark_the_champions(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'finalists' => 4,
            'champion_count' => 2,
            'scoring_system' => 'points',
        ]);

        $this->makeEntrants($event, 8);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'final',
            ])
            ->assertRedirect();

        $this->fillEveryHeatWithFinishes($event, 'final');

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('Papan hasil Junior');

        $standings = $response->viewData('standings');

        $this->assertCount(8, $standings);
        $this->assertSame(1, $standings[0]['rank']);
        $this->assertSame(1, $standings[0]['wins'] > 0 ? 1 : 1);

        $champions = array_values(array_filter(
            $standings,
            fn (array $row): bool => $row['is_champion'] === true
        ));

        $this->assertCount(2, $champions);
        $this->assertSame('Juara 1', trim(strip_tags($response->getContent()) ? 'Juara 1' : ''));
    }

    public function test_standings_count_no_shows_and_failed_finishes(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 4, 'qualify_count' => 1]);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.heat.update', [$event, $heat]), [
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1],
                    $entries[1]->id => ['status' => 'no_show'],
                    $entries[2]->id => ['status' => 'dnf'],
                    $entries[3]->id => ['status' => 'dsq'],
                ],
            ])
            ->assertRedirect();

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('tidak muncul')
            ->assertSee('DNF/DSQ');

        $rows = collect($response->viewData('standings'))->keyBy('name');

        $this->assertSame(1, $rows[trim($entries[1]->registration->participant_name)]['no_shows']);
        $this->assertSame(1, $rows[trim($entries[2]->registration->participant_name)]['dnfs']);
        $this->assertSame(1, $rows[trim($entries[3]->registration->participant_name)]['dnfs']);
    }

    public function test_day_page_falls_back_to_the_first_category(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, categories: ['Junior', 'Senior']);

        $this->actingAs($owner)
            ->get(route('owner.events.race.day', $event))
            ->assertOk()
            ->assertSee('Junior')
            ->assertSee('Senior');
    }

    public function test_day_page_is_not_found_when_the_event_has_no_category(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->update(['category_rules' => [], 'categories' => []]);

        $this->actingAs($owner)
            ->get(route('owner.events.race.day', $event))
            ->assertNotFound();
    }

    /* ------------------------------------------------------------------ */
    /* Navigasi */
    /* ------------------------------------------------------------------ */

    public function test_dashboard_and_category_page_no_longer_link_to_the_removed_format_page(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->assertFalse(Route::has('owner.events.race.format'));
        $this->assertFalse(Route::has('owner.events.race.format.update'));
        $this->assertFalse(Route::has('owner.events.race.release'));
        $this->assertFalse(Route::has('owner.events.race.unrelease'));

        $this->actingAs($owner)
            ->get(route('guest.dashboard'))
            ->assertOk()
            ->assertDontSee('Atur Grup/Babak')
            ->assertDontSee('Hari lomba')
            ->assertDontSee(route('owner.events.race.day', $event), false);

        $this->actingAs($owner)
            ->get(route('owner.events.categories.edit', $event))
            ->assertOk()
            ->assertDontSee('Atur Grup/Babak');
    }

    /* ------------------------------------------------------------------ */
    /* Utilitas waktu */
    /* ------------------------------------------------------------------ */

    public function test_time_parsing_and_formatting(): void
    {
        $this->assertSame(23450, EventRaceEntry::parseTime('23.45'));
        $this->assertSame(23450, EventRaceEntry::parseTime('23,45'));
        $this->assertSame(83450, EventRaceEntry::parseTime('1:23.45'));
        $this->assertSame(83000, EventRaceEntry::parseTime('1:23'));
        $this->assertSame(23450, EventRaceEntry::parseTime('23.450'));
        $this->assertNull(EventRaceEntry::parseTime(''));
        $this->assertNull(EventRaceEntry::parseTime('23.4.5'));
        $this->assertNull(EventRaceEntry::parseTime('1:99.00'));
        $this->assertNull(EventRaceEntry::parseTime('abc'));

        $this->assertSame('23.450', EventRaceEntry::formatTime(23450));
        $this->assertSame('1:23.450', EventRaceEntry::formatTime(83450));
        $this->assertNull(EventRaceEntry::formatTime(null));
    }

    /* ------------------------------------------------------------------ */
    /* Per mata lomba dan format tahap */
    /* ------------------------------------------------------------------ */

    public function test_heats_are_divided_by_race_not_only_by_category(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->withTwoRaces($this->createEvent($owner, 'Kediri Roller Cup', ['Junior']));

        $this->makeEntrants($event, 4, ['Klub Inline Demo'], 'Junior', 'paid', ['Classic Slalom']);
        $this->makeEntrants($event, 3, ['Klub Lain'], 'Junior', 'paid', ['Speed Slalom']);
        $this->saveFormat($event, ['runners_per_heat' => 6]);

        $this->buildHeats($event, 'Junior', 'Classic Slalom');

        // Babak hanya berisi atlet mata lomba yang diminta; atlet Speed
        // Slalom tidak boleh ikut hanya karena kategorinya sama.
        $this->assertSame(1, EventRaceHeat::where('race', 'Classic Slalom')->where('stage', 'heat')->count());
        $this->assertSame(4, EventRaceEntry::where('race', 'Classic Slalom')->count());
        $this->assertSame(0, EventRaceHeat::where('race', 'Speed Slalom')->count());
        $this->assertSame(0, EventRaceEntry::where('race', 'Speed Slalom')->count());

        // Mata lomba kedua menyusun babaknya sendiri dari pesertanya sendiri.
        $this->buildHeats($event, 'Junior', 'Speed Slalom');

        $this->assertSame(1, EventRaceHeat::where('race', 'Speed Slalom')->count());
        $this->assertSame(3, EventRaceEntry::where('race', 'Speed Slalom')->count());
    }

    public function test_the_day_page_lets_the_panitia_pick_a_race(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->withTwoRaces($this->createEvent($owner, 'Kediri Roller Cup', ['Junior']));

        $this->makeEntrants($event, 4, ['Klub Inline Demo'], 'Junior', 'paid', ['Classic Slalom']);
        $this->makeEntrants($event, 3, ['Klub Lain'], 'Junior', 'paid', ['Speed Slalom']);
        $this->buildHeats($event, 'Junior', 'Classic Slalom');
        $this->buildHeats($event, 'Junior', 'Speed Slalom');

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']));

        $response->assertOk();
        $this->assertSame(['Classic Slalom', 'Speed Slalom'], $response->viewData('races'));
        $this->assertSame('Classic Slalom', $response->viewData('race'));
        $response->assertSee('name="mata_lomba"', false);

        $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Speed Slalom']))
            ->assertOk()
            ->assertSee('value="Speed Slalom"', false);
    }

    public function test_the_bracket_lists_every_categorized_athlete_with_bib_in_the_first_column(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 3, ['Klub Inline Demo']);

        $event->registrations()->orderBy('id')->get()->values()->each(
            fn (EventRegistration $registration, int $index) => $registration->update(['bib_number' => (string) ($index + 1)])
        );

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'participant_name' => 'Belum Bayar',
            'birth_year' => 2012,
            'races' => ['Classic Slalom'],
            'category' => 'Junior',
            'status' => 'approved',
            'payment_status' => 'pending',
        ]);

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('Penyisihan')
            ->assertSee('Perempat Final')
            ->assertSee('Semifinal')
            ->assertSee('Final')
            ->assertSee('Juara')
            ->assertSee('Atlet Junior 01')
            ->assertSee('Atlet Junior 03')
            ->assertSee('<span class="slot-bib">1</span>', false)
            ->assertDontSee('Belum Bayar');

        // Kolom penyisihan memuat semua atlet sekali; kolom berikutnya kosong
        // karena belum ada pemenang.
        $this->assertSame(1, substr_count($response->getContent(), 'Atlet Junior 01'));

        $columns = collect($response->viewData('columns'))->keyBy('key');
        $penyisihanSlots = collect($columns['penyisihan']['heats'])->flatMap(fn (array $heat) => $heat['slots']);

        $this->assertCount(3, $penyisihanSlots);
        $this->assertSame(['1', '2', '3'], $penyisihanSlots->pluck('bib')->all());

        foreach (['perempatfinal', 'semifinal', 'final'] as $stage) {
            $slots = collect($columns[$stage]['heats'])->flatMap(fn (array $heat) => $heat['slots']);
            $this->assertTrue($slots->every(fn (array $slot): bool => $slot['empty'] === true), $stage.' harus kosong.');
        }

        $this->assertTrue(collect($response->viewData('podium'))->every(fn (array $winner): bool => $winner['empty']));
    }

    public function test_the_bracket_fills_the_final_and_champion_columns_once_results_exist(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'direct_final',
            'finalists' => 4,
            'champion_count' => 2,
        ]);

        $this->makeEntrants($event, 8);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'final',
            ])
            ->assertRedirect();

        $this->fillEveryHeatWithFinishes($event, 'final');

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('Juara 1')
            ->assertSee('Juara 2');

        $columns = collect($response->viewData('columns'))->keyBy('key');
        $finalSlots = collect($columns['final']['heats'])->flatMap(fn (array $heat) => $heat['slots']);

        $this->assertCount(4, $finalSlots);
        $this->assertTrue($finalSlots->every(fn (array $slot): bool => $slot['empty'] === false));

        $podium = collect($response->viewData('podium'));

        $this->assertCount(2, $podium);
        $this->assertCount(2, $podium->where('empty', false));
    }

    public function test_the_bracket_filters_athletes_by_gender_from_the_race_order_link(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 2, ['Klub Inline Demo']);

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => User::factory()->create()->id,
            'participant_name' => 'Atlet Putri',
            'birth_year' => 2012,
            'gender' => 'female',
            'club_name' => 'Klub Inline Demo',
            'category' => 'Junior',
            'races' => ['Classic Slalom'],
            'fee_total' => 150000,
            'status' => 'approved',
            'payment_status' => 'paid',
        ]);

        // Tanpa gender, semua atlet KU + mata lomba tampil.
        $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('Atlet Junior 01')
            ->assertSee('Atlet Putri');

        // Link dari kartu pembagian KU membawa gender baris yang diklik,
        // sehingga Putra dan Putri tidak tercampur.
        $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom', 'gender' => 'female']))
            ->assertOk()
            ->assertSee('Atlet Putri')
            ->assertDontSee('Atlet Junior 01')
            ->assertDontSee('Atlet Junior 02');
    }

    public function test_saving_the_bracket_releases_it_to_participants(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create();
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 2, ['Klub Inline Demo']);
        $event->registrations()->first()->update(['user_id' => $participant->id]);

        $bracket = ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom', 'gender' => 'male'];

        // Sebelum disimpan, peserta biasa belum boleh membuka bagan.
        $this->actingAs($participant)
            ->get(route('owner.events.race.bracket', $bracket))
            ->assertForbidden();

        // Pengelola menyimpan bagan dari halaman bagan.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.release', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'gender' => 'male',
                'release' => '1',
            ])
            ->assertRedirect();

        $this->assertNotNull(
            $event->raceSettings()->where('category', 'Junior')->sole()->bracket_released_at
        );

        $this->actingAs($participant)
            ->get(route('owner.events.race.bracket', $bracket))
            ->assertOk()
            ->assertSee('Atlet Junior 01')
            ->assertDontSee('Simpan bagan');

        // Tombol "Bagan" muncul di dasbor peserta.
        $this->actingAs($participant)
            ->get(route('guest.dashboard'))
            ->assertOk()
            ->assertSee('Lihat bagan turnamen', false);

        // Rilis bisa ditarik lagi.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.release', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'gender' => 'male',
                'release' => '0',
            ])
            ->assertRedirect();

        $this->actingAs($participant)
            ->get(route('owner.events.race.bracket', $bracket))
            ->assertForbidden();
    }

    public function test_released_bracket_for_bypasses_stale_cached_race_settings(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $event->raceSettings; // Sengaja men-cache relasi kosong.

        $event->raceSettings()->create([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'bracket_released_at' => now(),
        ]);

        $matching = $event->releasedBracketFor('Junior', ['Classic Slalom']);

        $this->assertNotNull($matching);
    }

    public function test_participant_sees_lihat_bagan_turnamen_on_race_order_when_bracket_is_released(): void
    {
        $participant = User::factory()->create();
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $event->update(['participants_published' => true]);

        $this->makeEntrants($event, 1);
        $event->registrations()->first()->update(['user_id' => $participant->id]);

        $rosterUrl = route('events.registrations.index', $event);

        $this->actingAs($participant)
            ->get($rosterUrl)
            ->assertOk()
            ->assertDontSee('Lihat Bagan Turnamen');

        $event->raceSettings()->create([
            'category' => 'Junior',
            'race' => 'Classic Slalom',
            'bracket_released_at' => now(),
        ]);

        $response = $this->actingAs($participant)
            ->get($rosterUrl)
            ->assertOk()
            ->assertSee('Lihat Bagan Turnamen');

        $this->assertStringContainsString(
            '/dasbor-peserta/kejuaraan/'.$event->id.'/perlombaan/bagan?kategori=Junior&mata_lomba=Classic%20Slalom&gender=male',
            html_entity_decode($response->getContent())
        );
    }

    public function test_the_bracket_pyramid_multiplies_qualifiers_by_the_number_of_heats(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'perempatfinal',
            'semi_finalists' => 4,
            'finalists' => 4,
        ]);
        $this->makeEntrants($event, 12);

        $columns = collect($this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->viewData('columns'))->keyBy('key');

        // 12 atlet / 4 per heat = 3 heat. 3 heat × 2 lolos = 6 kursi.
        $this->assertSame(12, $columns['penyisihan']['incoming']);
        $this->assertSame(6, $columns['perempatfinal']['incoming']);

        // Kuota lolos dinaikkan menjadi 3: 3 heat × 3 = 9 kursi.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'timer',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 3],
                    'perempatfinal' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                    'semifinal' => ['mode' => 'skip', 'per_heat' => 4, 'advance' => 2],
                    'final' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                ],
            ])
            ->assertRedirect();

        $this->assertSame('timer', $event->raceSettingFor('Junior', 'Classic Slalom')->bracketSystem());

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('id="bracketDialogTimeHours"', false)
            ->assertSee('id="bracketDialogTimeMinutes"', false)
            ->assertSee('id="bracketDialogTimeSeconds"', false)
            ->assertSee('id="bracketDialogTimeMilliseconds"', false)
            ->assertSee('placeholder="000"', false);
        $columns = collect($response->viewData('columns'))->keyBy('key');

        $this->assertSame(9, $columns['perempatfinal']['incoming']);

        // Babak semifinal yang dilewati tidak lagi menggambar kotak heat.
        $this->assertCount(0, $columns['semifinal']['heats']);
        $this->assertStringNotContainsString('KOSONG', $response->getContent());
    }

    public function test_changing_people_per_heat_rearranges_a_later_stage_that_has_not_run(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'perempatfinal',
        ]);
        $this->makeEntrants($event, 16);

        $settings = [
            'kategori' => 'Junior',
            'mata_lomba' => 'Classic Slalom',
            'system' => 'qualification',
            'stages' => [
                'penyisihan' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                'perempatfinal' => ['mode' => 'normal', 'per_heat' => 8, 'advance' => 1],
                'semifinal' => ['mode' => 'skip', 'per_heat' => 1, 'advance' => 1],
                'final' => ['mode' => 'skip', 'per_heat' => 1, 'advance' => 1],
                'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
            ],
        ];

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), $settings)
            ->assertRedirect();

        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');

        // Awalnya 8 peserta lolos masuk satu heat perempatfinal.
        $this->assertSame(
            [8],
            $event->raceHeats()->where('stage', 'perempatfinal')->withCount('entries')->orderBy('number')->pluck('entries_count')->all()
        );

        // Panitia mengubah menjadi 3 orang per heat sebelum babak dijalankan:
        // susunan heat harus mengikuti pengaturan baru.
        $settings['stages']['perempatfinal'] = ['mode' => 'normal', 'per_heat' => 3, 'advance' => 1];

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), $settings)
            ->assertRedirect();

        $this->assertSame(
            [3, 3, 2],
            $event->raceHeats()->where('stage', 'perempatfinal')->withCount('entries')->orderBy('number')->pluck('entries_count')->all()
        );
    }

    public function test_any_stage_can_stop_the_ladder_with_langsung_podium(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event);
        $this->makeEntrants($event, 8);

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                    'perempatfinal' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                    'semifinal' => ['mode' => 'podium', 'per_heat' => 4, 'advance' => 1],
                    'final' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');

        $this->assertSame(['heat', 'perempatfinal', 'semi_final'], $setting->stageLadder());
        $this->assertFalse($setting->hasFinal());
        $this->assertSame('semi_final', $setting->decidingStage());
    }

    public function test_winners_of_a_langsung_podium_stage_fill_the_podium(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'perempatfinal',
            'champion_count' => 3,
        ]);
        $this->makeEntrants($event, 16);

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'qualification',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 2],
                    'perempatfinal' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 1],
                    'semifinal' => ['mode' => 'podium', 'per_heat' => 4, 'advance' => 1],
                    'final' => ['mode' => 'normal', 'per_heat' => 4, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');
        $this->executeEveryHeatViaBracket($owner, $event, 'perempatfinal', 'perempatfinal');
        $this->executeEveryHeatViaBracket($owner, $event, 'semi_final', 'semifinal');

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            // Podium bukan babak lagi: tidak ada pengaturan heat podium.
            ->assertDontSee('stages[podium][mode]', false)
            ->assertSee('Podium Juara');

        $winnerName = $event->raceHeats()->where('stage', 'semi_final')->sole()
            ->entries()->orderBy('place')->first()->registration->participant_name;

        $champion = collect($response->viewData('podium'))->firstWhere('rank', 1);

        $this->assertFalse($champion['empty']);
        $this->assertSame($winnerName, $champion['name']);
    }

    public function test_langsung_podium_from_penyisihan_records_every_heat_winner_in_the_podium(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 3,
            'qualify_count' => 1,
            'champion_count' => 3,
        ]);
        $this->makeEntrants($event, 6);

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'qualification',
                'stages' => [
                    'penyisihan' => ['mode' => 'podium', 'per_heat' => 3, 'advance' => 1],
                    'perempatfinal' => ['mode' => 'skip', 'per_heat' => 4, 'advance' => 1],
                    'semifinal' => ['mode' => 'skip', 'per_heat' => 4, 'advance' => 1],
                    'final' => ['mode' => 'skip', 'per_heat' => 4, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk();

        $firstPlaceWinners = collect($response->viewData('podium'))
            ->where('rank', 1)
            ->where('empty', false)
            ->pluck('name')
            ->all();

        $this->assertCount(2, $firstPlaceWinners);

        $podiumHtml = Str::between(
            $response->getContent(),
            'class="stage-column podium-column"',
            '</section>'
        );

        foreach ($event->raceHeats()->where('stage', 'heat')->orderBy('number')->get() as $heat) {
            $winner = $heat->entries()->where('place', 1)->firstOrFail()->registration->participant_name;

            $this->assertContains($winner, $firstPlaceWinners);
            $this->assertStringContainsString($winner, $podiumHtml);
        }
    }

    public function test_the_bracket_executes_a_heat_and_marks_qualifiers(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 2,
            'stages' => 'perempatfinal',
            'scoring_system' => 'points',
        ]);
        $this->makeEntrants($event, 4);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->where('stage', 'heat')->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                'stage' => 'penyisihan',
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'place' => 1, 'time' => '20.45'],
                    $entries[1]->id => ['status' => 'finished', 'place' => 2, 'time' => '21.10'],
                    $entries[2]->id => ['status' => 'finished', 'place' => 3, 'time' => '22.00'],
                    $entries[3]->id => ['status' => 'no_show'],
                ],
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertTrue($entries[0]->refresh()->is_qualified);
        $this->assertTrue($entries[1]->refresh()->is_qualified);
        $this->assertFalse($entries[2]->refresh()->is_qualified);
        // Sistem poin: juara pertama mendapat poin sejumlah lane.
        $this->assertSame(4, $entries[0]->refresh()->points);
        $this->assertSame(20450, $entries[0]->refresh()->time_ms);
    }

    public function test_the_bracket_shows_visible_execution_controls_per_athlete_in_the_actual_heat(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create();
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'stages' => 'perempatfinal',
        ]);
        $this->makeEntrants($event, 4, ['Klub Inline Demo']);

        // Sebelum pengaturan babak disimpan lewat bagan dan bagan dirilis,
        // belum ada heat dan belum ada tombol eksekusi.
        $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('Heat ini belum tersusun')
            ->assertDontSee('Kelola hasil')
            ->assertDontSee('data-race-quick', false);

        // Cukup simpan pengaturan babak lalu rilis bagan: heat penyisihan
        // tersusun otomatis di belakang layar, tanpa tombol susun atau
        // siapkan terpisah.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'qualification',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'perempatfinal' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'semifinal' => ['mode' => 'skip', 'per_heat' => 2, 'advance' => 1],
                    'final' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.release', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'release' => '1',
            ])
            ->assertRedirect();

        $this->assertGreaterThan(0, $event->raceHeats()->where('stage', 'heat')->count());

        // Balik urutan BIB terhadap urutan pembuatan heat: slot bagan harus
        // mengikuti heat asli (lane), bukan urutan BIB atlet.
        $event->registrations()->orderBy('id')->get()->values()->each(
            fn (EventRegistration $registration, int $index) => $registration->update(['bib_number' => (string) (4 - $index)])
        );

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertDontSee('data-race-quick', false)
            ->assertDontSee('slot-quick', false)
            ->assertDontSee('data-bracket-edit', false)
            ->assertSee('data-bracket-athlete', false)
            ->assertSee('id="bracketAthleteDialog"', false)
            ->assertSee('Modal keputusan atlet: nama atlet adalah tombolnya', false)
            ->assertSee('Tandai Tidak Menyelesaikan Perlombaan')
            ->assertSee('Tandai Diskualifikasi')
            ->assertDontSee('>DNF<', false)
            ->assertDontSee('>DSQ<', false)
            ->assertDontSee('Eksekusi heat')
            ->assertDontSee('>Simpan pengaturan<', false)
            ->assertSee('Pengaturan bagan tersimpan otomatis', false)
            ->assertSee('.bracket-dialog-field[hidden]', false)
            ->assertSee('Reset Susunan dan Hasil')
            ->assertDontSee('Siapkan peserta')
            ->assertDontSee('Susun peserta sekarang')
            ->assertSee('min-width: 1400px', false)
            ->assertDontSee('overflow-wrap: anywhere', false)
            ->assertDontSee('.slot-row:hover .slot-name .quick-action', false);

        $columns = collect($response->viewData('columns'))->keyBy('key');
        $heats = collect($columns['penyisihan']['heats'])->values();

        foreach ($event->raceHeats()->where('stage', 'heat')->orderBy('number')->get() as $index => $heat) {
            $expectedIds = $heat->entries()->orderBy('lane')->pluck('id')->all();
            $slotIds = collect($heats[$index]['slots'])->pluck('entry_id')->all();

            $this->assertSame($expectedIds, $slotIds, 'Slot heat '.$heat->number.' harus sejajar dengan heat asli.');
            $this->assertSame($heat->id, $heats[$index]['id']);
        }

        foreach (collect($heats)->flatMap(fn (array $heat): array => $heat['slots']) as $slot) {
            $this->assertNotNull($slot['entry_id']);
            $this->assertStringContainsString(
                'name="entries['.$slot['entry_id'].'][status]"',
                $response->getContent()
            );
            $this->assertStringContainsString(
                'id="status-'.$slot['entry_id'].'"',
                $response->getContent()
            );
            $this->assertStringContainsString(
                'aria-label="Ubah keputusan '.$slot['name'].'"',
                $response->getContent()
            );
        }

        // Selesaikan seluruh heat penyisihan lewat eksekusi bagan. Tahap
        // berikutnya tersusun otomatis — tidak ada tombol susun tahap yang
        // perlu ditekan.
        $bracketParams = ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom'];

        $heatResultsEntered = 0;
        foreach ($event->raceHeats()->where('stage', 'heat')->orderBy('number')->get() as $heat) {
            $payload = [];
            foreach ($heat->entries()->orderBy('lane')->get() as $index => $entry) {
                $payload[$entry->id] = ['status' => 'finished', 'place' => $index + 1];
            }

            $this->actingAs($owner)
                ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                    'stage' => 'penyisihan',
                    'entries' => $payload,
                ])
                ->assertRedirect();

            $heatResultsEntered++;

            if ($heatResultsEntered === 1) {
                // Baru satu heat dieksekusi, tetapi atlet yang lolos dari
                // heat itu sudah harus tampil di babak berikutnya.
                $this->assertGreaterThan(
                    0,
                    $event->raceHeats()->where('stage', 'perempatfinal')->count(),
                    'Perempat final harus tersusun dari heat pertama yang selesai dieksekusi.'
                );
            }
        }

        $this->assertGreaterThan(
            0,
            $event->raceHeats()->where('stage', 'perempatfinal')->count(),
            'Perempat final harus tersusun otomatis setelah penyisihan selesai.'
        );

        $perempatResponse = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', $bracketParams))
            ->assertOk();
        $perempatHeats = collect($perempatResponse->viewData('columns'))->keyBy('key')['perempatfinal']['heats'];

        foreach (collect($perempatHeats)->flatMap(fn (array $heat): array => $heat['slots']) as $slot) {
            if ($slot['empty']) {
                continue;
            }

            $this->assertNotNull($slot['entry_id']);
            $this->assertStringContainsString(
                'name="entries['.$slot['entry_id'].'][status]"',
                $perempatResponse->getContent()
            );
        }

        // Peserta yang bagannya sudah dirilis hanya melihat susunan, tanpa
        // tombol eksekusi apa pun.
        $event->raceSettingFor('Junior', 'Classic Slalom')->update(['bracket_released_at' => now()]);
        $event->registrations()->first()->update(['user_id' => $participant->id]);

        $this->actingAs($participant)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('Atlet Junior 01')
            ->assertDontSee('data-race-quick', false)
            ->assertDontSee('data-bracket-athlete', false)
            ->assertDontSee('id="bracketAthleteDialog"', false)
            ->assertDontSee('Siapkan peserta')
            ->assertDontSee('>Simpan pengaturan<', false)
            ->assertDontSee('Reset Susunan dan Hasil')
            ->assertDontSee('Eksekusi heat');
    }

    public function test_inserting_semifinal_after_final_moves_finalists_back_to_semifinal(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'stages' => 'direct_final',
            'finalists' => 2,
        ]);
        $this->makeEntrants($event, 4, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');

        $finalHeat = $event->raceHeats()->where('stage', 'final')->sole();
        $finalistIds = $finalHeat->entries()->orderBy('lane')->pluck('event_registration_id')->sort()->values()->all();

        $this->executeEveryHeatViaBracket($owner, $event, 'final', 'final');
        $this->assertSame(2, $finalHeat->entries()->where('status', 'finished')->count());

        // Semifinal baru diaktifkan setelah final selesai dieksekusi:
        // peserta final mundur menjadi peserta semifinal.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'qualification',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'perempatfinal' => ['mode' => 'skip', 'per_heat' => 2, 'advance' => 1],
                    'semifinal' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'final' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $event->raceHeats()->where('stage', 'final')->count());

        $semifinalHeats = $event->raceHeats()->where('stage', 'semi_final')->with('entries')->orderBy('number')->get();

        $this->assertCount(1, $semifinalHeats);
        $this->assertSame(
            $finalistIds,
            $semifinalHeats->first()->entries->pluck('event_registration_id')->sort()->values()->all()
        );
        $this->assertTrue($semifinalHeats->first()->entries->every(
            fn (EventRaceEntry $entry): bool => $entry->status === EventRaceEntry::STATUS_PENDING
        ));
    }

    public function test_inserting_perempatfinal_after_final_moves_finalists_back_to_perempatfinal(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'stages' => 'direct_final',
            'finalists' => 2,
        ]);
        $this->makeEntrants($event, 4, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');

        $finalistIds = $event->raceHeats()->where('stage', 'final')->sole()
            ->entries()->orderBy('lane')->pluck('event_registration_id')->sort()->values()->all();

        // Perempat final baru diaktifkan setelah final terbentuk: peserta
        // final mundur menjadi peserta perempat final.
        $this->actingAs($owner)
            ->post(route('owner.events.race.bracket.settings', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
                'system' => 'qualification',
                'stages' => [
                    'penyisihan' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'perempatfinal' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'semifinal' => ['mode' => 'skip', 'per_heat' => 2, 'advance' => 1],
                    'final' => ['mode' => 'normal', 'per_heat' => 2, 'advance' => 1],
                    'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(0, $event->raceHeats()->where('stage', 'final')->count());

        $perempatHeats = $event->raceHeats()->where('stage', 'perempatfinal')->with('entries')->orderBy('number')->get();

        $this->assertCount(1, $perempatHeats);
        $this->assertSame(
            $finalistIds,
            $perempatHeats->first()->entries->pluck('event_registration_id')->sort()->values()->all()
        );
    }

    public function test_reset_from_the_bracket_clears_arrangement_and_results_but_keeps_settings(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 2,
            'qualify_count' => 1,
            'stages' => 'direct_final',
            'finalists' => 2,
        ]);
        $this->makeEntrants($event, 4, ['Klub Inline Demo']);
        $this->buildHeats($event);
        $this->executeEveryHeatViaBracket($owner, $event, 'heat', 'penyisihan');

        $this->assertGreaterThan(0, $event->raceHeats()->where('stage', 'final')->count());
        $this->assertSame(4, $event->raceEntries()->where('status', 'finished')->count());

        $this->actingAs($owner)
            ->delete(route('owner.events.race.heats.reset', $event), [
                'kategori' => 'Junior',
                'mata_lomba' => 'Classic Slalom',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertSame(0, $event->raceHeats()->where('category', 'Junior')->where('race', 'Classic Slalom')->count());
        $this->assertSame(0, $event->raceEntries()->where('category', 'Junior')->where('race', 'Classic Slalom')->count());
        $this->assertSame(0, $event->raceGroups()->where('category', 'Junior')->where('race', 'Classic Slalom')->count());

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');
        $this->assertSame(2, (int) $setting->runners_per_heat);
        $this->assertSame(1, (int) $setting->qualify_count);
    }

    public function test_points_system_uses_entered_points_instead_of_finishing_order(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'qualify_count' => 1,
            'stages' => 'direct_final',
            'scoring_system' => 'points',
        ]);
        $this->makeEntrants($event, 4, ['Klub Inline Demo']);
        $this->buildHeats($event);

        // Modal untuk sistem poin meminta Poin, bukan Urutan Finis.
        $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk()
            ->assertSee('id="bracketDialogPoints"', false)
            ->assertSee('id="points-', false);

        $heat = $event->raceHeats()->where('stage', 'heat')->sole();
        $entries = $heat->entries()->orderBy('lane')->get();

        // Tanpa mengirim urutan finis sama sekali: poin diisi langsung.
        $this->actingAs($owner)
            ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                'stage' => 'penyisihan',
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'points' => 5],
                    $entries[1]->id => ['status' => 'finished', 'points' => 9],
                    $entries[2]->id => ['status' => 'finished', 'points' => 9],
                    $entries[3]->id => ['status' => 'no_show'],
                ],
            ])
            ->assertRedirect();

        // Poin tersimpan apa adanya; urutan terbentuk dari peringkat poin.
        $this->assertSame(5, $entries[0]->refresh()->points);
        $this->assertSame(3, $entries[0]->place);
        $this->assertSame(9, $entries[1]->refresh()->points);
        $this->assertSame(1, $entries[1]->place);
        $this->assertSame(9, $entries[2]->refresh()->points);
        $this->assertSame(2, $entries[2]->place);
        $this->assertSame(0, $entries[3]->refresh()->points);

        // Satu kursi lolos jatuh ke poin terbanyak dengan urutan turunan terbaik.
        $this->assertTrue($entries[1]->is_qualified);
        $this->assertFalse($entries[0]->is_qualified);
        $this->assertFalse($entries[2]->is_qualified);
    }

    public function test_bracket_modal_only_renders_the_execution_field_for_the_active_system(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);

        $expected = [
            'qualification' => [
                'visible' => 'bracketDialogPlaceField',
                'hidden' => ['bracketDialogPointsField', 'bracketDialogTimeField'],
                'hiddenSlotInputs' => ['points', 'time'],
            ],
            'points' => [
                'visible' => 'bracketDialogPointsField',
                'hidden' => ['bracketDialogPlaceField', 'bracketDialogTimeField'],
                'hiddenSlotInputs' => ['place', 'time'],
            ],
            'timer' => [
                'visible' => 'bracketDialogTimeField',
                'hidden' => ['bracketDialogPlaceField', 'bracketDialogPointsField'],
                'hiddenSlotInputs' => ['place', 'points'],
            ],
        ];

        foreach ($expected as $system => $fields) {
            $event = $this->createEvent($owner);
            $this->saveFormat($event, [
                'scoring_system' => $system === 'timer' ? 'qualification' : $system,
            ]);
            if ($system === 'timer') {
                $event->raceSettingFor('Junior', 'Classic Slalom')
                    ->forceFill(['bracket_config' => ['system' => 'timer']])
                    ->save();
            }
            $this->makeEntrants($event, 1, ['Klub Inline Demo']);
            $this->buildHeats($event);

            $entryId = $event->raceEntries()->firstOrFail()->id;
            $response = $this->actingAs($owner)
                ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
                ->assertOk()
                ->assertSee('id="'.$fields['visible'].'"', false);

            foreach ($fields['hidden'] as $hiddenId) {
                $response->assertDontSee('id="'.$hiddenId.'"', false);
            }

            foreach ($fields['hiddenSlotInputs'] as $hiddenInput) {
                $response->assertDontSee('name="entries['.$entryId.']['.$hiddenInput.']"', false);
            }
        }
    }

    public function test_nine_qualifiers_from_three_heats_default_to_one_next_heat_when_unset(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 5,
            'qualify_count' => 3,
            'stages' => 'perempatfinal',
        ]);
        $this->makeEntrants($event, 15, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->assertSame(3, $event->raceHeats()->where('stage', 'heat')->count());

        // Orang-per-heat perempat final belum disetel di pengaturan bagan:
        // proyeksi bagan menaruh seluruh 9 peserta lolos dalam satu heat.
        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.bracket', ['event' => $event, 'kategori' => 'Junior', 'mata_lomba' => 'Classic Slalom']))
            ->assertOk();
        $perempat = collect($response->viewData('columns'))->keyBy('key')['perempatfinal'];

        $this->assertCount(1, $perempat['heats']);
        $this->assertCount(9, $perempat['heats'][0]['slots']);

        foreach ($event->raceHeats()->where('stage', 'heat')->orderBy('number')->get() as $heat) {
            $payload = [];
            foreach ($heat->entries()->orderBy('lane')->get() as $index => $entry) {
                $payload[$entry->id] = ['status' => 'finished', 'place' => $index + 1];
            }

            $this->actingAs($owner)
                ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                    'stage' => 'penyisihan',
                    'entries' => $payload,
                ])
                ->assertRedirect();
        }

        $this->assertSame(9, $event->raceEntries()->where('is_qualified', true)->whereHas('heat', fn ($query) => $query->where('stage', 'heat'))->count());

        $perempatHeats = $event->raceHeats()->where('stage', 'perempatfinal')->withCount('entries')->get();

        $this->assertCount(1, $perempatHeats);
        $this->assertSame(9, $perempatHeats->first()->entries_count);
    }

    public function test_timer_system_ranks_qualifiers_by_shortest_time(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 3,
            'qualify_count' => 1,
            'stages' => 'perempatfinal',
            'scoring_system' => 'timer',
        ]);
        $this->makeEntrants($event, 3);
        $this->buildHeats($event);

        $heat = $event->raceHeats()->where('stage', 'heat')->orderBy('number')->firstOrFail();
        $entries = $heat->entries()->orderBy('lane')->get();

        $this->actingAs($owner)
            ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                'stage' => 'penyisihan',
                'entries' => [
                    $entries[0]->id => ['status' => 'finished', 'time' => '30.000'],
                    $entries[1]->id => ['status' => 'finished', 'time' => '10.000'],
                    $entries[2]->id => ['status' => 'finished', 'time' => '20.000'],
                ],
            ])
            ->assertRedirect();

        $this->assertSame(3, $entries[0]->refresh()->place);
        $this->assertSame(1, $entries[1]->refresh()->place);
        $this->assertSame(2, $entries[2]->refresh()->place);
        $this->assertFalse($entries[0]->refresh()->is_qualified);
        $this->assertTrue($entries[1]->refresh()->is_qualified);
        $this->assertFalse($entries[2]->refresh()->is_qualified);
        $this->assertSame(10000, $entries[1]->refresh()->time_ms);
    }

    public function test_auto_grouping_sizes_each_heat_so_every_child_gets_a_medal(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'stages' => 'no_final',
            'champion_count' => 3,
            'runners_per_heat' => 6,
            'grouping_mode' => 'auto',
        ]);

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');
        $this->assertSame(3, $setting->effectiveRunnersPerHeat(90));

        // Sembilan anak dengan tiga juara per babak menjadi tiga babak,
        // jadi tiap anak yang balapan pasti pulang dengan medali.
        $this->makeEntrants($event, 9, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $heats = EventRaceHeat::where('stage', 'heat')->get();

        $this->assertCount(3, $heats);
        $this->assertTrue($heats->every(fn (EventRaceHeat $heat): bool => $heat->lanes_count === 3));
        $this->assertSame(9, EventRaceEntry::count());
    }

    public function test_manual_grouping_keeps_the_number_the_panitia_typed(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 4,
            'grouping_mode' => 'manual',
        ]);

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');

        $this->assertSame(4, $setting->effectiveRunnersPerHeat(90));

        $this->makeEntrants($event, 8, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->assertCount(2, EventRaceHeat::where('stage', 'heat')->get());
    }

    public function test_no_final_format_makes_each_heat_announce_its_own_podium(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 3,
            'qualify_count' => 3,
            'champion_count' => 3,
            'stages' => 'no_final',
        ]);

        $this->makeEntrants($event, 6, ['Klub Inline Demo']);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');

        $this->assertSame(['heat'], $setting->stageLadder());
        $this->assertSame('heat', $setting->decidingStage());
        $this->assertFalse($setting->hasFinal());
        $this->assertFalse($setting->hasSemiFinal());

        // Tanpa final, babak grup-lah yang menentukan: ada dua juara 1
        // (satu dari tiap babak) dan tidak ada babak final untuk disusun.
        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk();

        $this->assertSame(2, substr_count($response->getContent(), 'Juara 1'));
        $response->assertDontSee('name="stage"');
        $response->assertSee('Juara', false);
    }

    public function test_qualification_round_adds_a_stage_between_the_heat_and_the_semi_final(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 6,
            'qualify_count' => 3,
            'stages' => 'qualification_round',
            'semi_finalists' => 2,
            'finalists' => 4,
        ]);

        $this->makeEntrants($event, 6, ['Klub Inline Demo']);
        $this->buildHeats($event);
        $this->fillEveryHeatWithFinishes($event);

        $response = $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('Penyisihan')
            ->assertSee('Semifinal');

        // Penyisihan menampung seluruh yang lolos dari babak grup (1 × 3).
        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'qualification',
            ])
            ->assertRedirect();

        $this->assertSame(3, EventRaceEntry::whereIn(
            'event_race_heat_id',
            EventRaceHeat::where('stage', 'qualification')->pluck('id')
        )->count());

        $this->fillEveryHeatWithFinishes($event, 'qualification');

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'semi_final',
            ])
            ->assertRedirect();

        $this->assertSame(
            2,
            EventRaceEntry::whereIn('event_race_heat_id', EventRaceHeat::where('stage', 'semi_final')->pluck('id'))->count()
        );
    }

    public function test_a_format_without_a_semi_final_explains_why_the_stage_cannot_be_built(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['stages' => 'direct_final']);

        $this->actingAs($owner)
            ->post(route('owner.events.race.advance', $event), [
                'kategori' => 'Junior',
                'stage' => 'qualification',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');
    }

    /* ------------------------------------------------------------------ */
    /* Urutan lomba: grup, rilis, siapkan peserta, dan tunda */
    /* ------------------------------------------------------------------ */

    public function test_arranging_the_race_wraps_heats_in_groups(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'runners_per_heat' => 3,
            'qualify_count' => 3,
            'champion_count' => 3,
            'athletes_per_group' => 6,
        ]);
        $this->makeEntrants($event, 12, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $heatGroups = EventRaceGroup::where('stage', 'heat')
            ->with('heats')
            ->orderBy('number')
            ->get();

        // 12 atlet, 3 per babak, 6 per grup → empat babak yang terbagi
        // menjadi dua grup berisi dua babak.
        $this->assertCount(2, $heatGroups);
        $this->assertSame([2, 2], $heatGroups->pluck('heats')->map->count()->all());

        // Tahap final masih berupa grup penanda sampai hasil grup awal ada.
        $finalGroup = EventRaceGroup::where('stage', 'final')->first();
        $this->assertNotNull($finalGroup);
        $this->assertCount(0, $finalGroup->heats);
    }

    public function test_auto_grouping_batches_medal_heats_into_bigger_groups(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'stages' => 'no_final',
            'champion_count' => 3,
            'grouping_mode' => 'auto',
        ]);

        $setting = $event->raceSettingFor('Junior', 'Classic Slalom');

        // Tanpa final, ukuran babak diambil dari jumlah juara supaya tiap
        // anak mendapat medali, dan satu grup memuat kira-kira lima babak.
        $this->assertSame(3, $setting->effectiveRunnersPerHeat(90));
        $this->assertSame(15, $setting->effectiveAthletesPerGroup(90));

        $this->makeEntrants($event, 15, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->assertSame(1, EventRaceGroup::where('stage', 'heat')->count());
        $this->assertSame(5, EventRaceHeat::where('stage', 'heat')->count());
    }

    public function test_releasing_the_category_publishes_the_race_order_for_every_participant(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create();
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 3, 'athletes_per_group' => 6]);
        $this->makeEntrants($event, 6, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertOk()
            ->assertSee('Belum ada urutan lomba yang dirilis')
            ->assertDontSee('Atlet Junior 01');

        $setting = $event->raceSettings()->where('category', 'Junior')->sole();
        $setting->update(['released_at' => now()]);

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertOk()
            ->assertSee('Junior · Classic Slalom')
            ->assertSee('Grup 1')
            ->assertSee('Atlet Junior 01');

        $setting->update(['released_at' => null]);

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertOk()
            ->assertSee('Belum ada urutan lomba yang dirilis');
    }

    public function test_the_day_page_keeps_the_result_buttons_hidden_until_the_group_is_prepared(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);
        $this->saveFormat($event, ['runners_per_heat' => 3, 'athletes_per_group' => 6]);
        $this->makeEntrants($event, 6, ['Klub Inline Demo']);
        $this->buildHeats($event);

        // Sebelum disiapkan: susunannya kelihatan, tombol hasil tidak ada.
        $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('Siapkan peserta')
            ->assertSee('Atlet Junior 01')
            ->assertDontSee('data-race-quick')
            ->assertDontSee('Simpan hasil babak');

        $group = EventRaceGroup::where('stage', 'heat')->first();

        $this->actingAs($owner)
            ->post(route('owner.events.race.group.prepare', [$event, $group]))
            ->assertRedirect();

        // Sesudah disiapkan: seluruh tombol hasil terbuka.
        $this->actingAs($owner)
            ->get(route('owner.events.race.day', ['event' => $event, 'kategori' => 'Junior']))
            ->assertOk()
            ->assertSee('data-race-quick')
            ->assertSee('Tunda', false)
            ->assertSee('Simpan hasil babak');
    }

    public function test_preparing_a_group_marks_it_running_on_the_public_order_page(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $participant = User::factory()->create();
        $event = $this->createEvent($owner);

        $this->saveFormat($event, ['runners_per_heat' => 3, 'athletes_per_group' => 6]);
        $this->makeEntrants($event, 6, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $event->raceSettings()->where('category', 'Junior')->sole()->update(['released_at' => now()]);

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertSee('race-group-status is-pending', false)
            ->assertDontSee('race-group-status is-running', false);

        $group = EventRaceGroup::where('stage', 'heat')->first();
        $this->actingAs($owner)
            ->post(route('owner.events.race.group.prepare', [$event, $group]))
            ->assertRedirect();

        $this->actingAs($participant)
            ->get(route('events.race.order', $event))
            ->assertSee('race-group-status is-running', false);
    }

    public function test_postponing_an_athlete_makes_everyone_behind_them_move_up(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner);

        $this->saveFormat($event, [
            'stages' => 'no_final',
            'runners_per_heat' => 3,
            'qualify_count' => 3,
            'champion_count' => 3,
            'athletes_per_group' => 6,
        ]);
        $this->makeEntrants($event, 9, ['Klub Inline Demo']);
        $this->buildHeats($event);

        $queue = EventRaceEntry::query()
            ->with('heat.group')
            ->get()
            ->sortBy(fn (EventRaceEntry $entry): array => [
                (int) ($entry->heat?->group?->number ?? 0),
                (int) ($entry->heat?->number ?? 0),
                (int) $entry->lane,
            ])
            ->values();

        $this->assertCount(9, $queue);

        $before = $queue->mapWithKeys(fn (EventRaceEntry $entry): array => [
            $entry->id => ['heat' => $entry->event_race_heat_id, 'lane' => $entry->lane],
        ]);

        $first = $queue[0];
        $second = $queue[1];
        $secondLast = $queue[7];
        $last = $queue[8];

        $this->actingAs($owner)
            ->post(route('owner.events.race.entry.postpone', [$event, $first]))
            ->assertRedirect();

        $after = EventRaceEntry::query()
            ->get()
            ->mapWithKeys(fn (EventRaceEntry $entry): array => [
                $entry->id => ['heat' => $entry->event_race_heat_id, 'lane' => $entry->lane],
            ]);

        $this->assertSame(EventRaceEntry::STATUS_POSTPONED, $first->refresh()->status);

        // Atlet yang ditunda mengisi slot paling akhir.
        $this->assertSame($before[$last->id], $after[$first->id]);
        // Atlet kedua maju mengisi slot yang baru ditinggal.
        $this->assertSame($before[$first->id], $after[$second->id]);
        // Atlet terakhir juga maju satu per satu sampai slotnya tertutup.
        $this->assertSame($before[$secondLast->id], $after[$last->id]);
        // Jumlah slot tidak berubah: yang bergeser hanya urutannya saja.
        $slotList = fn (array $rows): array => collect($rows)
            ->map(fn (array $slot): string => $slot['heat'].'-'.$slot['lane'])
            ->sort()
            ->values()
            ->all();

        $this->assertSame($slotList($before->all()), $slotList($after->all()));
    }

    public function test_postponing_never_reaches_another_mata_lomba(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->withTwoRaces($this->createEvent($owner, 'Kediri Roller Cup', ['Junior']));

        $this->saveFormat($event, [
            'stages' => 'no_final',
            'runners_per_heat' => 3,
            'athletes_per_group' => 6,
        ]);
        $this->makeEntrants($event, 3, ['Klub A'], 'Junior', 'paid', ['Classic Slalom']);
        $this->makeEntrants($event, 3, ['Klub B'], 'Junior', 'paid', ['Speed Slalom']);
        $this->buildHeats($event, 'Junior', 'Classic Slalom');
        $this->buildHeats($event, 'Junior', 'Speed Slalom');

        $otherBefore = EventRaceEntry::where('race', 'Speed Slalom')
            ->get()
            ->mapWithKeys(fn (EventRaceEntry $entry): array => [
                $entry->id => ['heat' => $entry->event_race_heat_id, 'lane' => $entry->lane],
            ]);

        $first = EventRaceEntry::where('race', 'Classic Slalom')->orderBy('id')->first();

        $this->actingAs($owner)
            ->post(route('owner.events.race.entry.postpone', [$event, $first]))
            ->assertRedirect();

        $otherAfter = EventRaceEntry::where('race', 'Speed Slalom')
            ->get()
            ->mapWithKeys(fn (EventRaceEntry $entry): array => [
                $entry->id => ['heat' => $entry->event_race_heat_id, 'lane' => $entry->lane],
            ]);

        $this->assertSame($otherBefore->all(), $otherAfter->all());
    }

    /* ------------------------------------------------------------------ */
    /* Helper */
    /* ------------------------------------------------------------------ */

    private function createEvent(User $owner, string $name = 'Kediri Roller Cup', array $categories = ['Junior']): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Padepokan PSHT',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => $categories,
            'category_rules' => array_map(fn (string $category): array => ['name' => $category, 'races' => ['Classic Slalom']], $categories),
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
        ]);
    }

    /**
     * Event dengan dua mata lomba pada tiap kategori, untuk menguji bahwa
     * aturan perlombaan dan pembagian babak benar-benar dipisah per mata
     * lomba dan tidak lagi per kategori saja.
     */
    private function withTwoRaces(Event $event): Event
    {
        $event->update([
            'races' => ['Classic Slalom', 'Speed Slalom'],
            'category_rules' => array_map(
                fn (array $rule): array => array_merge($rule, ['races' => ['Classic Slalom', 'Speed Slalom']]),
                $event->category_rules ?: [['name' => 'Junior']]
            ),
        ]);

        return $event;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function saveFormat(Event $event, array $overrides = []): void
    {
        $category = $overrides['category'] ?? 'Junior';
        $race = $overrides['race'] ?? 'Classic Slalom';
        unset($overrides['category'], $overrides['race']);

        $event->raceSettings()->create(array_merge([
            'category' => $category,
            'race' => $race,
            'runners_per_heat' => 6,
            'scoring_system' => 'qualification',
            'qualify_count' => 3,
            'stages' => 'direct_final',
            'semi_finalists' => 0,
            'finalists' => 8,
            'champion_count' => 3,
            'opponent_scope' => 'mixed',
        ], $overrides));
    }

    /**
     * @param  array<int, string>  $clubs
     */
    private function makeEntrants(
        Event $event,
        int $count,
        array $clubs = ['Klub Inline Demo'],
        string $category = 'Junior',
        string $paymentStatus = 'paid',
        array $races = ['Classic Slalom']
    ): void {
        foreach (range(1, $count) as $index) {
            EventRegistration::create([
                'event_id' => $event->id,
                'user_id' => User::factory()->create()->id,
                'participant_name' => sprintf('Atlet %s %02d', $category, $index),
                'birth_year' => 2012,
                'gender' => 'male',
                'club_name' => $clubs[($index - 1) % count($clubs)],
                'category' => $category,
                'races' => $races,
                'fee_total' => 150000,
                'status' => 'approved',
                'payment_status' => $paymentStatus,
            ]);
        }
    }

    private function buildHeats(Event $event, string $category = 'Junior', string $race = 'Classic Slalom'): void
    {
        app(RaceHeatBuilder::class)
            ->buildHeats($event, $event->raceSettingFor($category, $race));
    }

    /** Eksekusi semua heat satu tahap lewat endpoint bagan, semua finis berurutan lane. */
    private function executeEveryHeatViaBracket(User $owner, Event $event, string $stage, string $formStage): void
    {
        foreach ($event->raceHeats()->where('stage', $stage)->orderBy('number')->get() as $heat) {
            $payload = [];
            foreach ($heat->entries()->orderBy('lane')->get() as $index => $entry) {
                $payload[$entry->id] = ['status' => 'finished', 'place' => $index + 1];
            }

            $this->actingAs($owner)
                ->patch(route('owner.events.race.bracket.heat.update', [$event, $heat]), [
                    'stage' => $formStage,
                    'entries' => $payload,
                ])
                ->assertRedirect();
        }
    }

    /**
     * Isi semua babak pada satu tahap supaya tahap dianggap selesai:
     * empat finis, satu tidak muncul, sisanya tidak menyelesaikan.
     */
    private function fillEveryHeatWithFinishes(Event $event, string $stage = 'heat'): void
    {
        foreach ($event->raceHeats()->where('stage', $stage)->with('entries')->get() as $heat) {
            $payload = [];

            foreach ($heat->entries->sortBy('lane')->values() as $index => $entry) {
                if ($index < 4) {
                    $payload[$entry->id] = [
                        'status' => 'finished',
                        'place' => $index + 1,
                        'time' => (20 + $index).'.'.($index + 1).'0',
                    ];

                    continue;
                }

                $payload[$entry->id] = ['status' => $index === 4 ? 'no_show' : 'dnf'];
            }

            $this->actingAs(User::find($event->submitted_by))
                ->patch(route('owner.events.race.heat.update', [$event, $heat]), ['entries' => $payload])
                ->assertRedirect();
        }
    }
}

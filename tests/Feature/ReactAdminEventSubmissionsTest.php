<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactAdminEventSubmissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_event_submissions_requires_admin_and_exposes_pending_events(): void
    {
        $this->get(route('admin.react.event-submissions.index'))->assertRedirect(route('login'));

        $manager = User::factory()->create(['role' => 'club_manager']);
        $this->actingAs($manager)->get(route('admin.react.event-submissions.index'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $startDate = today()->addMonth();
        $event = Event::create([
            'submitted_by' => $manager->id,
            'name' => 'Pengajuan React Cup',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kota Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'regulations' => 'Peraturan standar.',
            'officials' => 'Juri.',
            'venue_conditions' => 'Lintasan siap.',
            'awards' => 'Medali.',
            'registration_info' => 'Daftar lewat web.',
            'fees' => 'Biaya dibayar.',
            'force_majeure' => 'Mengikuti panitia.',
            'categories' => ['Dewasa'],
            'category_rules' => [['name' => 'Dewasa Putra', 'genders' => ['male'], 'races' => ['Classic Slalom']]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'pending',
            'registration_open' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.react.event-submissions.index'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="admin-event-submissions"', false)
            ->assertViewHas('reactAdminEventSubmissionsProps', function (array $props) use ($event): bool {
                $row = $props['events'][0] ?? null;

                return $row !== null
                    && $row['id'] === $event->id
                    && $row['name'] === 'Pengajuan React Cup'
                    && $row['approveUrl'] === route('admin.event-submissions.approve', $event)
                    && $row['rejectUrl'] === route('admin.event-submissions.reject', $event);
            });
    }
}

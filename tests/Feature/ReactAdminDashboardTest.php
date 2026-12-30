<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_admin_dashboard_requires_admin_role_and_renders_summary(): void
    {
        $this->get(route('admin.react.dashboard'))->assertRedirect(route('login'));

        $nonAdmin = User::factory()->create(['role' => 'club_manager']);
        $this->actingAs($nonAdmin)->get(route('admin.react.dashboard'))->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $startDate = today()->addMonth();
        $event = Event::create([
            'submitted_by' => $admin->id,
            'name' => 'Kediri Roller Cup',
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
            'status' => 'approved',
            'registration_open' => true,
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $admin->id,
            'participant_name' => 'Atlet Satu',
            'nik' => '3515014402100001',
            'nik_hash' => hash_hmac('sha256', '3515014402100001', (string) config('app.key')),
            'gender' => 'male',
            'date_of_birth' => '2012-03-04',
            'birth_year' => 2012,
            'address' => 'Kediri',
            'guardian_name' => 'Wali',
            'whatsapp' => '081234567890',
            'club_name' => 'Klub Inline Demo',
            'races' => ['Classic Slalom'],
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.react.dashboard'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="admin-dashboard"', false)
            ->assertViewHas('reactAdminDashboardProps', function (array $props) use ($event): bool {
                $row = $props['events'][0] ?? null;

                return $props['activeEventCount'] === 1
                    && $props['athleteCount'] === 1
                    && $props['clubCount'] === 1
                    && $row !== null
                    && $row['id'] === $event->id
                    && $row['name'] === 'Kediri Roller Cup'
                    && $row['registrationsCount'] === 1
                    && $props['routes']['eventSubmissions'] === route('admin.event-submissions.index');
            });
    }
}

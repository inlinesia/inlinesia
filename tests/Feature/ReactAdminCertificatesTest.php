<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactAdminCertificatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_certificates_page_requires_admin_and_exposes_print_data(): void
    {
        $this->get(route('admin.react.certificates.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'club_manager']))
            ->get(route('admin.react.certificates.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $startDate = today()->addMonth();
        $event = Event::create([
            'submitted_by' => $admin->id,
            'name' => 'Sertifikat React Cup',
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
            'participant_name' => 'Atlet Sertifikat',
            'nik' => '3515014402100001',
            'nik_hash' => hash_hmac('sha256', '3515014402100001', (string) config('app.key')),
            'gender' => 'male',
            'date_of_birth' => '2012-03-04',
            'birth_year' => 2012,
            'address' => 'Kediri',
            'guardian_name' => 'Wali',
            'whatsapp' => '081234567890',
            'races' => ['Classic Slalom'],
            'category' => 'Dewasa Putra',
            'status' => 'approved',
            'payment_status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.react.certificates.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('data-page="admin-certificates"', false)
            ->assertViewHas('reactAdminCertificatesProps', function (array $props) use ($event): bool {
                return $props['selectedEventId'] === $event->id
                    && count($props['registrations']) === 1
                    && $props['registrations'][0]['participantName'] === 'Atlet Sertifikat'
                    && $props['certificateThemes'][0]['value'] === 'klasik'
                    && $props['routes']['print'] === route('admin.certificates.print.process');
            });
    }
}

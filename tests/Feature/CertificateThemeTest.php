<?php

namespace Tests\Feature;

use App\Enums\CertificateTheme;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CertificateThemeTest extends TestCase
{
    use RefreshDatabase;

    public function test_pemilihan_tema_tampil_di_halaman_pilih_peserta(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Tema');

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('Tema sertifikat')
            ->assertSee('Klasik')
            ->assertSee('Emas')
            ->assertSee('Modern')
            ->assertSee('certificate-theme-preview certificate-theme-preview--klasik', false)
            ->assertSee('certificate-theme-preview certificate-theme-preview--emas', false)
            ->assertSee('certificate-theme-preview certificate-theme-preview--modern', false);
    }

    public function test_tema_yang_dipilih_diterapkan_ke_setiap_lembar_sertifikat(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Emas');
        $registration = $this->createRegistration($event, 'Atlet Emas', 'approved');

        $response = $this->actingAs($admin)
            ->get(route('admin.certificates.print', [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'tema' => CertificateTheme::Gold->value,
            ]))
            ->assertOk()
            ->assertSee('certificate certificate--emas', false);

        $this->assertSame(1, substr_count($response->getContent(), 'certificate certificate--emas'));
    }

    public function test_tema_default_adalah_klasik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Default');
        $registration = $this->createRegistration($event, 'Atlet Default', 'approved');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
            ]))
            ->assertOk()
            ->assertSee('certificate certificate--klasik', false);
    }

    public function test_tema_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Invalid');
        $registration = $this->createRegistration($event, 'Atlet Invalid', 'approved');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'tema' => 'tidak-ada',
            ]))
            ->assertSessionHasErrors('tema');
    }

    private function createEvent(User $owner, string $name): Event
    {
        return Event::create([
            'submitted_by' => $owner->id,
            'name' => $name,
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-02',
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior Putra'],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
        ]);
    }

    private function createRegistration(Event $event, string $name, string $status): EventRegistration
    {
        $nik = '1234567890123456';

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
            'club_name' => 'Klub Kediri',
            'category' => 'Junior Putra',
            'races' => ['Classic Slalom'],
            'status' => $status,
            'payment_status' => 'paid',
        ]);
    }
}

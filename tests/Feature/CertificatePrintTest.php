<?php

namespace Tests\Feature;

use App\Models\CertificateBackground;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificatePrintTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.certificates.index'))->assertRedirect(route('login'));
        $this->get(route('admin.certificates.print'))->assertRedirect(route('login'));
        $this->post(route('admin.certificates.print.process'))->assertRedirect(route('login'));
    }

    public function test_non_admin_user_is_forbidden(): void
    {
        $user = User::factory()->create(['role' => 'individual']);

        $this->actingAs($user)->get(route('admin.certificates.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.certificates.print'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.certificates.print.process'))->assertForbidden();
    }

    public function test_admin_sees_only_approved_participants_and_not_sensitive_identity(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Inline');

        $this->createRegistration($event, 'Atlet Diterima', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $this->createRegistration($event, 'Atlet Menunggu', 'pending', 'paid', 'Junior Putra', '1234567890123457');
        $this->createRegistration($event, 'Atlet Ditolak', 'rejected', 'paid', 'Junior Putra', '1234567890123458');

        $response = $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => $event->id]))
            ->assertOk();

        $response->assertSee('Kejuaraan Inline');
        $response->assertSee('Atlet Diterima');
        $response->assertDontSee('Atlet Menunggu');
        $response->assertDontSee('Atlet Ditolak');
        // NIK sensitif tidak boleh bocor ke halaman.
        $response->assertDontSee('1234567890123456');
    }

    public function test_filter_kategori_limits_shown_participants(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Filter');

        $this->createRegistration($event, 'Atlet Junior', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $this->createRegistration($event, 'Atlet Senior', 'approved', 'paid', 'Senior Putra', '1234567890123457');

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => $event->id, 'kategori' => 'Junior Putra']))
            ->assertOk()
            ->assertSee('Atlet Junior')
            ->assertDontSee('Atlet Senior');
    }

    public function test_filter_hanya_lunas_hides_unpaid_participants(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Bayar');

        $this->createRegistration($event, 'Atlet Lunas', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $this->createRegistration($event, 'Atlet Belum Bayar', 'approved', 'unpaid', 'Junior Putra', '1234567890123457');

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => $event->id, 'hanya_lunas' => 1]))
            ->assertOk()
            ->assertSee('Atlet Lunas')
            ->assertDontSee('Atlet Belum Bayar');
    }

    public function test_invalid_event_id_is_rejected(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => 999999]))
            ->assertSessionHasErrors('event_id');
    }

    public function test_print_renders_one_certificate_per_selected_participant(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Cetak');

        $a = $this->createRegistration($event, 'Atlet Satu', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $b = $this->createRegistration($event, 'Atlet Dua', 'approved', 'paid', 'Senior Putra', '1234567890123457');

        $response = $this->actingAs($admin)
            ->get(route('admin.certificates.print', [
                'event_id' => $event->id,
                'peserta' => [$a->id, $b->id],
                'judul' => 'PIAGAM PENGHARGAAN',
                'penandatangan_nama' => 'Ketua Pelaksana',
                'penandatangan_jabatan' => 'Panitia',
                'nomor_mulai' => 1,
            ]))
            ->assertOk();

        $html = $response->getContent();

        $response->assertSee('PIAGAM PENGHARGAAN');
        $response->assertSee('Atlet Satu');
        $response->assertSee('Atlet Dua');
        $response->assertSee('Kejuaraan Cetak');
        $response->assertSee('Ketua Pelaksana');
        $response->assertSee('Panitia');
        // Satu sertifikat per halaman kertas, semuanya memakai tema yang dipilih.
        $this->assertSame(2, substr_count($html, 'class="certificate certificate--'));
        // Nomor sertifikat berurutan dari nomor mulai.
        $this->assertStringContainsString('No. 001', $html);
        $this->assertStringContainsString('No. 002', $html);
        // NIK sensitif tidak ikut tercetak.
        $this->assertStringNotContainsString('1234567890123456', $html);
    }

    public function test_print_uses_uploaded_pngs_and_independent_typography_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Kustom');
        $registration = $this->createRegistration($event, 'Atlet Kustom', 'approved', 'paid', 'Junior Putra', '1234567890123456');

        $response = $this->actingAs($admin)
            ->post(route('admin.certificates.print.process'), [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'font_judul' => 'arial',
                'ukuran_judul' => 30,
                'font_nama' => 'times',
                'ukuran_nama' => 28,
                'font_isi' => 'verdana',
                'ukuran_isi' => 14,
                'tanda_tangan' => UploadedFile::fake()->image('tanda-tangan.png'),
                'stempel' => UploadedFile::fake()->image('stempel.png'),
            ])
            ->assertOk();

        $html = $response->getContent();

        $response->assertSee('certificate-font--arial', false)
            ->assertSee('font-size: 30pt', false)
            ->assertSee('certificate-font--times', false)
            ->assertSee('font-size: 28pt', false)
            ->assertSee('certificate-font--verdana', false)
            ->assertSee('font-size: 14pt', false);

        $this->assertSame(2, substr_count($html, 'data:image/png;base64,'));
    }

    public function test_print_uses_selected_canva_background_and_its_orientation(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Desain');
        $registration = $this->createRegistration($event, 'Atlet Desain', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $background = CertificateBackground::factory()->create([
            'name' => 'Piagam Tegak',
            'image_path' => 'certificate-backgrounds/piagam-tegak.png',
            'orientation' => 'portrait',
        ]);
        Storage::disk('public')->put($background->image_path, 'image contents');

        $response = $this->actingAs($admin)
            ->post(route('admin.certificates.print.process'), [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'background_id' => $background->id,
                'kertas' => 'a4-landscape',
            ])
            ->assertOk()
            ->assertSee('certificate certificate--with-background', false)
            ->assertSee('certificate-background-image', false)
            ->assertSee('A4 portrait; margin: 0', false);

        $response->assertSee('Atlet Desain');
        $response->assertSee('Kejuaraan Desain');
        $response->assertSee('certificate-backgrounds/piagam-tegak.png');
        $response->assertSee('kertas-a4-portrait', false);
    }

    public function test_print_rejects_non_png_uploads(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan File');
        $registration = $this->createRegistration($event, 'Atlet File', 'approved', 'paid', 'Junior Putra', '1234567890123456');

        $this->actingAs($admin)
            ->post(route('admin.certificates.print.process'), [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'tanda_tangan' => UploadedFile::fake()->image('tanda-tangan.jpg'),
            ])
            ->assertSessionHasErrors('tanda_tangan');
    }

    public function test_print_rejects_invalid_typography_settings(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Font');
        $registration = $this->createRegistration($event, 'Atlet Font', 'approved', 'paid', 'Junior Putra', '1234567890123456');

        $this->actingAs($admin)
            ->post(route('admin.certificates.print.process'), [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'font_judul' => 'unknown-font',
                'ukuran_isi' => 49,
            ])
            ->assertSessionHasErrors(['font_judul', 'ukuran_isi']);
    }

    public function test_print_defaults_to_sertifikat_partisipasi_title(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Kejuaraan Default');
        $registration = $this->createRegistration($event, 'Atlet Default', 'approved', 'paid', 'Junior Putra', '1234567890123456');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['event_id' => $event->id, 'peserta' => [$registration->id]]))
            ->assertOk()
            ->assertSee('SERTIFIKAT PARTISIPASI');
    }

    public function test_print_excludes_registrations_from_other_events(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Event Utama');
        $otherEvent = $this->createEvent($admin, 'Event Lain');

        $mine = $this->createRegistration($event, 'Peserta Event Utama', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $foreign = $this->createRegistration($otherEvent, 'Peserta Event Lain', 'approved', 'paid', 'Junior Putra', '1234567890123457');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['event_id' => $event->id, 'peserta' => [$mine->id, $foreign->id]]))
            ->assertOk()
            ->assertSee('Peserta Event Utama')
            ->assertDontSee('Peserta Event Lain');
    }

    public function test_print_excludes_non_approved_registrations(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Event Filter');
        $approved = $this->createRegistration($event, 'Peserta Disetujui', 'approved', 'paid', 'Junior Putra', '1234567890123456');
        $pending = $this->createRegistration($event, 'Peserta Menunggu', 'pending', 'paid', 'Junior Putra', '1234567890123457');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['event_id' => $event->id, 'peserta' => [$approved->id, $pending->id]]))
            ->assertOk()
            ->assertSee('Peserta Disetujui')
            ->assertDontSee('Peserta Menunggu');
    }

    public function test_print_requires_at_least_one_participant(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Event Kosong');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['event_id' => $event->id]))
            ->assertSessionHasErrors('peserta');
    }

    public function test_print_requires_valid_event(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['peserta' => [1]]))
            ->assertSessionHasErrors('event_id');

        $this->actingAs($admin)
            ->get(route('admin.certificates.print', ['event_id' => 999999, 'peserta' => [1]]))
            ->assertSessionHasErrors('event_id');
    }

    public function test_print_escapes_participant_name_and_custom_title(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $event = $this->createEvent($admin, 'Event Escape');
        $registration = $this->createRegistration($event, "O'Reilly <script>alert('xss')</script>", 'approved', 'paid', 'Junior Putra', '1234567890123456');

        $html = $this->actingAs($admin)
            ->get(route('admin.certificates.print', [
                'event_id' => $event->id,
                'peserta' => [$registration->id],
                'judul' => '<script>alert(1)</script>',
            ]))
            ->assertOk()
            ->getContent();

        $this->assertStringNotContainsString("<script>alert('xss')</script>", $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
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

    private function createRegistration(
        Event $event,
        string $name,
        string $status,
        string $paymentStatus,
        string $category,
        string $nik,
    ): EventRegistration {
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
            'category' => $category,
            'races' => ['Classic Slalom'],
            'status' => $status,
            'payment_status' => $paymentStatus,
        ]);
    }
}

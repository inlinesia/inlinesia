<?php

namespace Tests\Feature\Admin;

use App\Models\CertificateBackground;
use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CertificateBackgroundControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_uploads_a_certificate_background_for_reuse(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->post(route('admin.certificates.backgrounds.store'), [
            'name' => 'Piagam Biru',
            'orientation' => 'landscape',
            'image' => UploadedFile::fake()->image('piagam.png', 1200, 849),
        ]);

        $background = CertificateBackground::query()->firstOrFail();

        $response->assertRedirect(route('admin.certificates.index'))
            ->assertSessionHas('status', 'Desain latar sertifikat berhasil disimpan.');
        $this->assertDatabaseHas('certificate_backgrounds', [
            'id' => $background->id,
            'name' => 'Piagam Biru',
            'orientation' => 'landscape',
        ]);
        Storage::disk('public')->assertExists($background->image_path);
    }

    public function test_admin_cannot_upload_an_unsupported_background_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->post(route('admin.certificates.backgrounds.store'), [
                'name' => 'File Tidak Didukung',
                'orientation' => 'landscape',
                'image' => UploadedFile::fake()->createWithContent('background.svg', '<svg></svg>'),
            ])
            ->assertSessionHasErrors('image');

        $this->assertDatabaseCount('certificate_backgrounds', 0);
        $this->assertSame([], Storage::disk('public')->allFiles('certificate-backgrounds'));
    }

    public function test_admin_deletes_a_background_and_its_stored_file(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $path = 'certificate-backgrounds/piagam.png';
        Storage::disk('public')->put($path, 'image contents');
        $background = CertificateBackground::factory()->create(['image_path' => $path]);

        $this->actingAs($admin)
            ->delete(route('admin.certificates.backgrounds.destroy', $background))
            ->assertRedirect(route('admin.certificates.index'))
            ->assertSessionHas('status', 'Desain latar sertifikat berhasil dihapus.');

        $this->assertDatabaseMissing('certificate_backgrounds', ['id' => $background->id]);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_non_admin_cannot_manage_certificate_backgrounds(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'individual']);
        $background = CertificateBackground::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.certificates.backgrounds.store'), [])
            ->assertForbidden();

        $this->actingAs($user)
            ->delete(route('admin.certificates.backgrounds.destroy', $background))
            ->assertForbidden();

        $this->assertDatabaseHas('certificate_backgrounds', ['id' => $background->id]);
    }

    public function test_certificate_page_displays_saved_backgrounds_for_selection(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $event = Event::create([
            'submitted_by' => $admin->id,
            'name' => 'Event Desain',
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
        $background = CertificateBackground::factory()->create([
            'name' => 'Piagam Tegak',
            'image_path' => 'certificate-backgrounds/piagam-tegak.png',
            'orientation' => 'portrait',
        ]);
        Storage::disk('public')->put($background->image_path, 'image contents');

        $this->actingAs($admin)
            ->get(route('admin.certificates.index', ['event_id' => $event->id]))
            ->assertOk()
            ->assertSee('Desain sertifikat dari Canva')
            ->assertSee('Piagam Tegak')
            ->assertSee('data-background-orientation="portrait"', false);
    }
}

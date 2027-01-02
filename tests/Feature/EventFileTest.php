<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventFile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventFileTest extends TestCase
{
    use RefreshDatabase;

    public function test_anyone_can_view_and_download_files_for_an_approved_event(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'approved');
        $path = 'event-files/'.$event->id.'/thb.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4');
        $file = $event->eventFiles()->create([
            'uploaded_by' => $owner->id,
            'title' => 'THB',
            'original_name' => 'handbook.pdf',
            'path' => $path,
        ]);

        $this->get(route('react.events.files.index', $event))
            ->assertOk()
            ->assertSee('data-page="event-files"', false)
            ->assertViewHas('reactEventFilesProps', function (array $props): bool {
                return count($props['files']) === 1
                    && $props['files'][0]['title'] === 'THB';
            });

        $this->get(route('events.files.download', [$event, $file]))
            ->assertDownload('thb.pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_event_owner_can_upload_a_pdf_and_the_file_is_stored_privately(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'pending');

        $this->actingAs($owner)
            ->post(route('owner.events.files.store', $event), [
                'title' => 'THB',
                'file' => UploadedFile::fake()->create('handbook.pdf', 20, 'application/pdf'),
            ])
            ->assertRedirect(route('react.events.files.index', $event))
            ->assertSessionHas('status', 'Berkas berhasil diunggah.');

        $file = EventFile::query()->where('event_id', $event->id)->firstOrFail();

        $this->assertSame('THB', $file->title);
        $this->assertSame('handbook.pdf', $file->original_name);
        $this->assertSame($owner->id, $file->uploaded_by);
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_non_owner_cannot_upload_a_file_to_an_event(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $otherUser = User::factory()->create(['role' => 'individual']);
        $event = $this->createEvent($owner, 'approved');

        $this->actingAs($otherUser)
            ->post(route('owner.events.files.store', $event), [
                'title' => 'THB',
                'file' => UploadedFile::fake()->create('handbook.pdf', 20, 'application/pdf'),
            ])
            ->assertForbidden();

        $this->assertDatabaseCount('event_files', 0);
        self::assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_admin_can_upload_a_file_to_another_owners_event(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'pending');

        $this->actingAs($admin)
            ->post(route('owner.events.files.store', $event), [
                'title' => 'Banner',
                'file' => UploadedFile::fake()->image('banner.png'),
            ])
            ->assertRedirect(route('react.events.files.index', $event));

        $file = EventFile::query()->where('event_id', $event->id)->firstOrFail();
        Storage::disk('local')->assertExists($file->path);
    }

    public function test_event_owner_can_upload_an_excel_workbook(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'approved');

        $this->actingAs($owner)
            ->post(route('owner.events.files.store', $event), [
                'title' => 'Jadwal',
                'file' => UploadedFile::fake()->create(
                    'jadwal.xlsx',
                    20,
                    'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                ),
            ])
            ->assertRedirect(route('react.events.files.index', $event));

        $this->assertDatabaseHas('event_files', [
            'event_id' => $event->id,
            'title' => 'Jadwal',
            'original_name' => 'jadwal.xlsx',
        ]);
    }

    public function test_upload_rejects_unsupported_and_over_limit_files(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'approved');

        $this->actingAs($owner)
            ->from(route('react.events.files.index', $event))
            ->post(route('owner.events.files.store', $event), [
                'title' => 'Script',
                'file' => UploadedFile::fake()->create('script.html', 10, 'text/html'),
            ])
            ->assertRedirect(route('react.events.files.index', $event))
            ->assertSessionHasErrors('file');

        $this->from(route('react.events.files.index', $event))
            ->post(route('owner.events.files.store', $event), [
                'title' => 'Berkas besar',
                'file' => UploadedFile::fake()->create('large.pdf', 51201, 'application/pdf'),
            ])
            ->assertRedirect(route('react.events.files.index', $event))
            ->assertSessionHasErrors('file');

        $this->assertDatabaseCount('event_files', 0);
        self::assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_unapproved_event_files_are_hidden_from_the_public(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'pending');
        $file = $event->eventFiles()->create([
            'uploaded_by' => $owner->id,
            'title' => 'THB',
            'original_name' => 'handbook.pdf',
            'path' => 'event-files/'.$event->id.'/handbook.pdf',
        ]);
        Storage::disk('local')->put($file->path, '%PDF-1.4');

        $this->get(route('react.events.files.index', $event))
            ->assertNotFound();

        $this->get(route('events.files.download', [$event, $file]))
            ->assertNotFound();

        $this->actingAs($owner)
            ->get(route('react.events.files.index', $event))
            ->assertOk();
    }

    public function test_file_cannot_be_downloaded_through_another_event_route(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'organizer']);
        $event = $this->createEvent($owner, 'approved');
        $otherEvent = $this->createEvent($owner, 'approved', ['name' => 'Other Event']);
        $file = $event->eventFiles()->create([
            'uploaded_by' => $owner->id,
            'title' => 'THB',
            'original_name' => 'handbook.pdf',
            'path' => 'event-files/'.$event->id.'/handbook.pdf',
        ]);
        Storage::disk('local')->put($file->path, '%PDF-1.4');

        $this->get(route('events.files.download', [$otherEvent, $file]))
            ->assertNotFound();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEvent(User $owner, string $status, array $overrides = []): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kediri Roller Cup',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [],
            'races' => ['Classic Slalom'],
            'schedule' => ['Hari pertama'],
            'status' => $status,
            ...$overrides,
        ]);
    }
}

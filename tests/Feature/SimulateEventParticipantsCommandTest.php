<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SimulateEventParticipantsCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_300_random_login_ready_paid_participants_across_all_categories(): void
    {
        $event = $this->createEvent();

        $this->artisan('events:simulate-participants', [
            'event' => $event->id,
            '--count' => 300,
        ])->assertExitCode(0);

        $registrations = EventRegistration::query()->where('event_id', $event->id)->get();

        $this->assertCount(300, $registrations);

        // Semua disetujui + terbayar lunas + diberi BIB (siap hari lomba).
        $this->assertTrue($registrations->every(fn (EventRegistration $r): bool => $r->status === 'approved'));
        $this->assertTrue($registrations->every(fn (EventRegistration $r): bool => $r->payment_status === 'paid'));
        $this->assertTrue($registrations->every(fn (EventRegistration $r): bool => $r->bib_number !== null));
        $this->assertTrue($registrations->every(fn (EventRegistration $r): bool => $r->amountDue() === 0));
        $this->assertSame(300, $registrations->pluck('bib_number')->unique()->count());

        // Acak pada semua kategori event; hanya kategori event yang dipakai.
        $categories = $registrations->pluck('category')->unique()->values();
        $this->assertSame(
            collect($event->categories)->sort()->values()->all(),
            $categories->sort()->values()->all(),
        );

        // Nama acak + akun login unik @inlinesia.com + password standar 12345678.
        $users = User::query()->whereIn('id', $registrations->pluck('user_id'))->get();
        $this->assertCount(300, $users);
        $this->assertSame(300, $users->pluck('email')->unique()->count());
        $this->assertTrue($users->every(fn (User $u): bool => str_ends_with($u->email, '@inlinesia.com')));
        $this->assertTrue($users->every(fn (User $u): bool => $u->role === 'individual'));
        $this->assertTrue($users->every(fn (User $u): bool => $u->email_verified_at !== null));
        $this->assertTrue($users->every(fn (User $u): bool => Hash::check('12345678', $u->password)));
        // Nama peserta random, tidak identik semua.
        $this->assertGreaterThan(1, $registrations->pluck('participant_name')->unique()->count());

        // Bisa dipakai login.
        $first = $users->first();
        $this->post(route('login.store'), [
            'email' => $first->email,
            'password' => '12345678',
        ])->assertRedirect();
        $this->assertAuthenticatedAs($first);
    }

    public function test_respects_custom_count_and_password_and_email_domain(): void
    {
        $event = $this->createEvent();

        $this->artisan('events:simulate-participants', [
            'event' => $event->name,
            '--count' => 5,
            '--password' => 'rahasia123',
            '--email-domain' => 'contoh.test',
        ])->assertExitCode(0);

        $this->assertSame(5, EventRegistration::query()->where('event_id', $event->id)->count());

        $users = User::query()->where('email', 'like', '%@contoh.test')->get();
        $this->assertCount(5, $users);
        $this->assertTrue($users->every(fn (User $u): bool => Hash::check('rahasia123', $u->password)));
    }

    public function test_unknown_event_fails_without_creating_anything(): void
    {
        $this->artisan('events:simulate-participants', ['event' => 'Tidak Ada Event Ini'])
            ->assertExitCode(1);

        $this->assertSame(0, EventRegistration::query()->count());
        $this->assertSame(0, User::query()->where('email', 'like', '%@inlinesia.com')->count());
    }

    private function createEvent(): Event
    {
        $owner = User::factory()->create(['role' => 'admin']);

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Event Simulasi',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-24',
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior Putra', 'Junior Putri'],
            'category_rules' => [
                ['name' => 'Junior Putra', 'genders' => ['male'], 'gender_group' => 'male', 'races' => ['Classic Slalom', 'Speed Slalom']],
                ['name' => 'Junior Putri', 'genders' => ['female'], 'gender_group' => 'female', 'races' => ['Classic Slalom', 'Speed Slalom']],
            ],
            'races' => ['Classic Slalom', 'Speed Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
            'registration_open' => true,
        ]);
    }
}

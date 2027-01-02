<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactProfilePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_profile_requires_login_and_renders_account_data(): void
    {
        $this->get(route('react.profile.show'))->assertRedirect(route('login'));

        $user = User::factory()->create([
            'name' => 'Pengguna Profil',
            'email' => 'profil-react@example.test',
            'phone' => '081234567890',
            'organization' => 'Klub Profil',
            'role' => 'club_manager',
        ]);

        $this->actingAs($user)
            ->get(route('profile.show'))
            ->assertOk()
            ->assertSee(route('react.profile.show'), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($user)
            ->get(route('react.profile.show'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="profile"', false)
            ->assertViewHas('reactProfileProps', function (array $props): bool {
                return $props['account']['name'] === 'Pengguna Profil'
                    && $props['account']['email'] === 'profil-react@example.test'
                    && $props['account']['roleLabel'] === 'Pengelola klub'
                    && $props['account']['initial'] === 'P'
                    && $props['routes']['update'] === route('react.profile.update')
                    && $props['oldInput']['phone'] === '081234567890';
            });
    }

    public function test_react_profile_update_saves_and_returns_to_react_page(): void
    {
        $user = User::factory()->create(['role' => 'individual']);

        $this->actingAs($user)
            ->put(route('react.profile.update'), [
                'name' => 'Nama Baru React',
                'phone' => '081299998888',
                'organization' => 'Komunitas Baru',
                'address' => 'Kediri',
            ])
            ->assertRedirect(route('react.profile.show'))
            ->assertSessionHas('status', 'Profil berhasil diperbarui.');

        $this->assertSame('Nama Baru React', $user->fresh()->name);
        $this->assertSame('081299998888', $user->fresh()->phone);
    }

    public function test_react_profile_update_validation_errors_return_to_react_page(): void
    {
        $user = User::factory()->create(['role' => 'individual', 'name' => 'Nama Awal']);

        $this->actingAs($user)
            ->from(route('react.profile.show'))
            ->followingRedirects()
            ->put(route('react.profile.update'), ['name' => ''])
            ->assertOk()
            ->assertSee('data-page="profile"', false)
            ->assertViewHas('reactProfileProps', function (array $props): bool {
                return count($props['errors']['name'] ?? []) > 0;
            });
    }

    public function test_profiles_suggest_registered_clubs_with_role_labels_and_free_text(): void
    {
        $manager = User::factory()->create(['role' => 'club_manager']);
        $managedClub = Club::query()->create([
            'name' => 'Klub Pengelola',
            'owner_user_id' => $manager->id,
        ]);
        $otherClub = Club::query()->create(['name' => 'Klub Anggota']);

        $this->actingAs($manager)
            ->get(route('react.profile.show'))
            ->assertViewHas('reactProfileProps', function (array $props) use ($managedClub, $otherClub): bool {
                $options = collect($props['clubOptions'])->keyBy('name');

                return $options[$managedClub->name]['roleLabel'] === 'Pengelola klub'
                    && $options[$otherClub->name]['roleLabel'] === 'Anggota klub';
            });

        $this->actingAs($manager)
            ->get(route('profile.show'))
            ->assertSee('list="organization-options"', false)
            ->assertSee('value="Klub Pengelola" label="Klub Pengelola — Pengelola klub"', false)
            ->assertSee('Pilih klub yang sudah terdaftar atau ketik nama baru.');
    }

    public function test_government_profile_marks_club_suggestions_with_its_role(): void
    {
        $government = User::factory()->create(['role' => 'government']);
        Club::query()->create(['name' => 'Klub Contoh']);

        $this->actingAs($government)
            ->get(route('react.profile.show'))
            ->assertViewHas('reactProfileProps', function (array $props): bool {
                return $props['clubOptions'][0]['roleLabel'] === 'Pemerintah';
            });
    }

    public function test_profile_update_creates_a_new_club_owned_by_a_club_manager(): void
    {
        $manager = User::factory()->create(['role' => 'club_manager']);

        $this->actingAs($manager)
            ->put(route('react.profile.update'), [
                'name' => $manager->name,
                'organization' => 'Klub Baru React',
            ])
            ->assertRedirect(route('react.profile.show'));

        $club = Club::query()->where('name', 'Klub Baru React')->firstOrFail();

        $this->assertModelExists($club);
        $this->assertSame($manager->id, $club->owner_user_id);
        $this->assertSame('Klub Baru React', $manager->fresh()->organization);
    }

    public function test_profile_update_creates_a_new_unowned_club_for_a_government_account(): void
    {
        $government = User::factory()->create(['role' => 'government']);

        $this->actingAs($government)
            ->put(route('profile.update'), [
                'name' => $government->name,
                'organization' => 'Dinas Pemuda Kota',
            ])
            ->assertRedirect(route('profile.show'));

        $club = Club::query()->where('name', 'Dinas Pemuda Kota')->firstOrFail();

        $this->assertModelExists($club);
        $this->assertNull($club->owner_user_id);
        $this->assertSame('Dinas Pemuda Kota', $government->fresh()->organization);
    }

    public function test_club_manager_reuses_and_claims_an_unowned_club_name(): void
    {
        $manager = User::factory()->create(['role' => 'club_manager']);
        $club = Club::query()->create(['name' => 'Klub Bersama']);

        $this->actingAs($manager)
            ->put(route('profile.update'), [
                'name' => $manager->name,
                'organization' => '  klub   bersama  ',
            ])
            ->assertRedirect(route('profile.show'));

        $this->assertDatabaseCount('clubs', 1);
        $this->assertSame($manager->id, $club->fresh()->owner_user_id);
        $this->assertSame('Klub Bersama', $manager->fresh()->organization);
    }
}

<?php

namespace Tests\Feature;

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
}

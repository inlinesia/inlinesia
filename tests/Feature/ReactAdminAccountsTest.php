<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactAdminAccountsTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_admin_accounts_require_admin_role_and_expose_accounts(): void
    {
        $this->get(route('admin.react.accounts.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'club_manager']))
            ->get(route('admin.react.accounts.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $account = User::factory()->create([
            'role' => 'club_manager',
            'name' => 'Pengelola React',
            'email' => 'pengelola@example.test',
            'email_verified_at' => null,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.react.accounts.index'))
            ->assertOk()
            ->assertSee('data-page="admin-accounts"', false)
            ->assertViewHas('reactAdminAccountsProps', function (array $props) use ($account): bool {
                $row = collect($props['accounts'])->firstWhere('id', $account->id);

                return $row !== null
                    && $row['name'] === 'Pengelola React'
                    && $row['email'] === 'pengelola@example.test'
                    && $row['verified'] === false
                    && $row['updateUrl'] === route('admin.accounts.update', $account)
                    && $row['verifyUrl'] === route('admin.accounts.verification.verify', $account);
            });
    }

    public function test_react_admin_account_form_supports_create_and_edit(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $account = User::factory()->create(['role' => 'individual', 'name' => 'Atlet Form']);

        $this->actingAs($admin)
            ->get(route('admin.react.accounts.create'))
            ->assertOk()
            ->assertSee('data-page="admin-account-form"', false)
            ->assertViewHas('reactAdminAccountFormProps', function (array $props): bool {
                return $props['isEditing'] === false
                    && $props['routes']['store'] === route('admin.accounts.store');
            });

        $this->actingAs($admin)
            ->get(route('admin.react.accounts.edit', $account))
            ->assertOk()
            ->assertSee('data-page="admin-account-form"', false)
            ->assertViewHas('reactAdminAccountFormProps', function (array $props) use ($account): bool {
                return $props['isEditing'] === true
                    && $props['account']['id'] === $account->id
                    && $props['account']['updateUrl'] === route('admin.accounts.update', $account);
            });
    }
}

<?php

namespace Tests\Feature;

use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactAdminPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_react_sponsors_page_requires_admin_and_lists_sponsors(): void
    {
        $this->get(route('admin.react.sponsors.index'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'club_manager']))
            ->get(route('admin.react.sponsors.index'))
            ->assertForbidden();

        $admin = User::factory()->create(['role' => 'admin']);
        $sponsor = Sponsor::create([
            'type' => Sponsor::TYPE_WEB,
            'package' => Sponsor::PACKAGE_WEB_MAIN,
            'brand_name' => 'Sponsor React',
            'website_url' => 'https://example.test',
            'contact_name' => 'Kontak',
            'phone' => '081234567890',
            'email' => 'sponsor@example.test',
            'status' => Sponsor::STATUS_PENDING,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.react.sponsors.index'))
            ->assertOk()
            ->assertSee('data-page="admin-sponsors"', false)
            ->assertViewHas('reactAdminSponsorsProps', function (array $props) use ($sponsor): bool {
                $row = $props['sponsors'][0] ?? null;

                return $row !== null
                    && $row['id'] === $sponsor->id
                    && $row['brandName'] === 'Sponsor React'
                    && $row['approveUrl'] === route('admin.sponsors.approve', $sponsor)
                    && $row['rejectUrl'] === route('admin.sponsors.reject', $sponsor);
            });
    }

    public function test_react_theme_page_requires_admin_and_exposes_themes(): void
    {
        $this->get(route('admin.react.settings.theme.edit'))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create(['role' => 'club_manager']))
            ->get(route('admin.react.settings.theme.edit'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.react.settings.theme.edit'))
            ->assertOk()
            ->assertSee('data-page="admin-theme"', false)
            ->assertViewHas('reactAdminThemeProps', function (array $props): bool {
                return $props['updateUrl'] === route('admin.settings.theme.update')
                    && count($props['themes']) === 5
                    && $props['currentTheme'] === 'ceria';
            });
    }
}

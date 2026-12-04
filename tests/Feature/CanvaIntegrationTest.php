<?php

namespace Tests\Feature;

use App\Models\CanvaConnection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CanvaIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_open_canva_integration_routes(): void
    {
        $this->get(route('admin.certificates.canva.connect'))
            ->assertRedirect(route('login'));
    }

    public function test_non_admin_cannot_open_canva_integration_routes(): void
    {
        $user = User::factory()->create(['role' => 'individual']);

        $this->actingAs($user)
            ->get(route('admin.certificates.canva.connect'))
            ->assertForbidden();
    }

    public function test_certificate_page_explains_missing_canva_configuration(): void
    {
        config([
            'services.canva.client_id' => null,
            'services.canva.client_secret' => null,
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.certificates.index'))
            ->assertOk()
            ->assertSee('Integrasi belum dikonfigurasi')
            ->assertSee('CANVA_CLIENT_ID')
            ->assertDontSee('Hubungkan Canva');
    }

    public function test_admin_starts_canva_oauth_with_state_and_pkce(): void
    {
        config([
            'services.canva.client_id' => 'canva-client-id',
            'services.canva.client_secret' => 'canva-client-secret',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)
            ->get(route('admin.certificates.canva.connect'))
            ->assertRedirect();

        $url = $response->headers->get('Location');

        $this->assertIsString($url);
        $this->assertStringContainsString('https://www.canva.com/api/oauth/authorize?', $url);
        $this->assertStringContainsString('code_challenge_method=S256', $url);
        $this->assertStringContainsString('state=', $url);
        $this->assertStringNotContainsString('code_verifier=', $url);
        $response->assertSessionHas('canva.oauth_state')
            ->assertSessionHas('canva.oauth_verifier');
    }

    public function test_callback_exchanges_code_and_encrypts_shared_tokens(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.canva.com/rest/v1/oauth/token' => Http::response([
                'access_token' => 'plain-access-token',
                'refresh_token' => 'plain-refresh-token',
                'expires_in' => 14400,
            ]),
        ]);

        config([
            'services.canva.client_id' => 'canva-client-id',
            'services.canva.client_secret' => 'canva-client-secret',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.certificates.canva.connect'));
        $state = session('canva.oauth_state');

        $this->get(route('admin.certificates.canva.callback', [
            'code' => 'authorization-code',
            'state' => $state,
        ]))
            ->assertRedirect(route('admin.certificates.index'))
            ->assertSessionHas('status', 'Akun Canva berhasil dihubungkan.');

        $connection = CanvaConnection::shared();

        $this->assertNotNull($connection);
        $this->assertSame('plain-access-token', $connection->access_token);
        $this->assertSame('plain-refresh-token', $connection->refresh_token);
        $this->assertSame($admin->id, $connection->connected_by_user_id);
        $this->assertNotSame('plain-access-token', DB::table('canva_connections')->value('access_token'));
        $this->assertNotSame('plain-refresh-token', DB::table('canva_connections')->value('refresh_token'));

        Http::assertSent(fn ($request): bool => $request->url() === config('services.canva.token_url')
            && $request['grant_type'] === 'authorization_code'
            && $request['code'] === 'authorization-code'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('canva-client-id:canva-client-secret')));
    }

    public function test_callback_rejects_an_invalid_state_without_calling_canva(): void
    {
        Http::preventStrayRequests();
        config([
            'services.canva.client_id' => 'canva-client-id',
            'services.canva.client_secret' => 'canva-client-secret',
        ]);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.certificates.canva.connect'));

        $this->get(route('admin.certificates.canva.callback', [
            'code' => 'authorization-code',
            'state' => 'incorrect-state',
        ]))->assertForbidden();
    }

    public function test_admin_can_choose_a_canva_brand_template_with_autofill_fields(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.canva.com/rest/v1/brand-templates/brand-template-id/dataset' => Http::response([
                'dataset' => [
                    'NAMA_PESERTA' => ['type' => 'text'],
                    'NAMA_EVENT' => ['type' => 'text'],
                ],
            ]),
            'api.canva.com/rest/v1/brand-templates*' => Http::response([
                'items' => [
                    [
                        'id' => 'brand-template-id',
                        'title' => 'Sertifikat Kejuaraan',
                        'thumbnail' => ['url' => 'https://template.canva.com/preview.png'],
                    ],
                ],
            ]),
        ]);
        $admin = User::factory()->create(['role' => 'admin']);
        $connection = CanvaConnection::query()->create([
            'connection_key' => 'shared',
            'access_token' => 'access-token',
            'refresh_token' => 'refresh-token',
            'token_expires_at' => now()->addHour(),
        ]);

        $this->actingAs($admin)
            ->get(route('admin.certificates.canva.templates'))
            ->assertOk()
            ->assertSee('Sertifikat Kejuaraan')
            ->assertSee('Pilih template');

        $this->post(route('admin.certificates.canva.template'), [
            'template_id' => 'brand-template-id',
        ])
            ->assertRedirect(route('admin.certificates.index'))
            ->assertSessionHas('status', 'Template Canva berhasil dipilih.');

        $connection->refresh();
        $this->assertSame('brand-template-id', $connection->brand_template_id);
        $this->assertSame('Sertifikat Kejuaraan', $connection->brand_template_name);
        $this->assertSame(['NAMA_PESERTA', 'NAMA_EVENT'], array_keys($connection->brand_template_dataset));
    }
}

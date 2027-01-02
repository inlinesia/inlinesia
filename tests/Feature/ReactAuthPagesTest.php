<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class ReactAuthPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_open_react_login_and_register_pages(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('react.login'), false)
            ->assertSeeText('Buka versi React');

        $this->get(route('react.login'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="login"', false)
            ->assertViewHas('reactLoginProps', function (array $props): bool {
                return $props['routes']['store'] === route('react.login.store')
                    && $props['routes']['register'] === route('react.register')
                    && $props['errors'] === []
                    && $props['user'] === null;
            });

        $this->get(route('register'))
            ->assertOk()
            ->assertSee(route('react.register'), false)
            ->assertSeeText('Buka versi React');

        $this->get(route('react.register'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="register"', false)
            ->assertViewHas('reactRegisterProps', function (array $props): bool {
                $roles = collect($props['roles'])->pluck('value')->all();

                return $props['routes']['store'] === route('react.register.store')
                    && $props['routes']['login'] === route('react.login')
                    && $roles === ['club_manager', 'individual', 'government']
                    && $props['oldInput']['role'] === 'individual';
            });
    }

    public function test_react_login_authenticates_and_redirects(): void
    {
        $user = User::factory()->create([
            'email' => 'react-login@example.test',
            'password' => Hash::make('SandiAman123!'),
            'role' => 'individual',
        ]);

        $this->post(route('react.login.store'), [
            'email' => 'react-login@example.test',
            'password' => 'SandiAman123!',
        ])->assertRedirect(route('profile.show'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_react_login_failure_returns_errors_to_the_react_page(): void
    {
        $this->from(route('react.login'))
            ->followingRedirects()
            ->post(route('react.login.store'), [
                'email' => 'tidakada@example.test',
                'password' => 'salah',
            ])
            ->assertOk()
            ->assertSee('data-page="login"', false)
            ->assertViewHas('reactLoginProps', function (array $props): bool {
                return $props['oldInput']['email'] === 'tidakada@example.test'
                    && in_array('Email atau kata sandi tidak sesuai.', $props['validationErrors'], true);
            });
    }

    public function test_react_register_creates_an_unverified_account_and_redirects_to_react_verification(): void
    {
        $this->post(route('react.register.store'), [
            'name' => 'Pengguna React Baru',
            'email' => 'react-baru@example.test',
            'phone' => '081234567890',
            'organization' => 'Klub React',
            'role' => 'club_manager',
            'password' => 'SandiAman123!',
            'password_confirmation' => 'SandiAman123!',
        ])->assertRedirect(route('react.verification.notice'));

        $user = User::query()->where('email', 'react-baru@example.test')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('club_manager', $user->role);
    }

    public function test_react_register_rejects_admin_role_and_returns_errors(): void
    {
        $this->from(route('react.register'))
            ->followingRedirects()
            ->post(route('react.register.store'), [
                'name' => 'Admin Palsu',
                'email' => 'admin-palsu@example.test',
                'role' => 'admin',
                'password' => 'SandiAman123!',
                'password_confirmation' => 'SandiAman123!',
            ])
            ->assertOk()
            ->assertSee('data-page="register"', false)
            ->assertViewHas('reactRegisterProps', function (array $props): bool {
                return $props['oldInput']['name'] === 'Admin Palsu'
                    && count($props['errors']['role'] ?? []) > 0;
            });

        $this->assertDatabaseCount('users', 0);
    }

    public function test_react_verification_notice_requires_auth_and_renders(): void
    {
        $this->get(route('react.verification.notice'))->assertRedirect(route('login'));

        $user = User::factory()->unverified()->create(['email' => 'belum-verif@example.test']);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee(route('react.verification.notice'), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($user)
            ->get(route('react.verification.notice'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="verify-email"', false)
            ->assertViewHas('reactVerifyEmailProps', function (array $props): bool {
                return $props['email'] === 'belum-verif@example.test'
                    && $props['routes']['resend'] === route('verification.send');
            });

        $verified = User::factory()->create();

        $this->flushSession();

        $this->actingAs($verified)
            ->get(route('react.verification.notice'))
            ->assertRedirect(route('profile.show'));
    }

    public function test_react_verification_resend_uses_the_same_endpoint(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('react.verification.notice'))
            ->followingRedirects()
            ->post(route('verification.send'))
            ->assertOk()
            ->assertSee('data-page="verify-email"', false)
            ->assertSee('Tautan verifikasi email telah dikirim ulang.');
    }

    public function test_react_verification_resend_reports_warning_when_email_delivery_fails(): void
    {
        $user = User::factory()->unverified()->create();
        Exceptions::fake();
        Notification::shouldReceive('send')
            ->once()
            ->andThrow(new TransportException('Mail transport unavailable'));

        $this->actingAs($user)
            ->from(route('react.verification.notice'))
            ->followingRedirects()
            ->post(route('verification.send'))
            ->assertOk()
            ->assertSeeText('Email verifikasi belum dapat dikirim saat ini. Akun Anda tetap tersimpan; coba lagi beberapa saat lagi atau hubungi kontak inlinesia.')
            ->assertViewHas('reactVerifyEmailProps', function (array $props): bool {
                return $props['warningMessage'] === 'Email verifikasi belum dapat dikirim saat ini. Akun Anda tetap tersimpan; coba lagi beberapa saat lagi atau hubungi kontak inlinesia.';
            });

        Exceptions::assertReported(TransportException::class);
    }
}

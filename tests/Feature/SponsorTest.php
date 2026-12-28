<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Sponsor;
use App\Models\User;
use App\Notifications\NewSponsorRequestNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SponsorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Notification::fake();
    }

    public function test_form_sponsor_website_dan_event_dapat_dibuka(): void
    {
        $this->get(route('sponsor.web.form'))
            ->assertOk()
            ->assertSee('name="brand_name"', false)
            ->assertSee('name="package"', false)
            ->assertSee('name="logo"', false)
            ->assertSee(route('react.sponsor.web'), false);

        $this->get(route('react.sponsor.web'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="sponsor-web"', false)
            ->assertViewHas('reactSponsorWebProps', function (array $props): bool {
                return $props['routes']['store'] === route('react.sponsor.web.store')
                    && $props['packages'][Sponsor::PACKAGE_WEB_BANNER]['price'] === 250000
                    && $props['packages'][Sponsor::PACKAGE_WEB_MAIN]['price'] === 1000000
                    && $props['user'] === null;
            });

        $this->get(route('sponsor.event.form'))
            ->assertOk()
            ->assertSee('name="event_id"', false)
            ->assertSee('name="website_url"', false)
            ->assertSee('name="agreement"', false)
            ->assertDontSee('Event #0');

        $this->get(route('react.sponsor.event'))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="sponsor-event"', false)
            ->assertViewHas('reactSponsorEventProps', function (array $props): bool {
                return $props['routes']['store'] === route('react.sponsor.event.store')
                    && $props['packages'][Sponsor::PACKAGE_EVENT_LOGO]['price'] === 150000
                    && $props['packages'][Sponsor::PACKAGE_EVENT_MAIN]['price'] === 300000
                    && $props['user'] === null;
            });
    }

    public function test_pengajuan_sponsor_website_dari_blade_dan_react_tersimpan_dan_menghitung_tarif(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $submissions = [
            [
                'storeRoute' => 'sponsor.web.store',
                'redirectRoute' => 'sponsor.web.form',
                'brandName' => 'Toko Skates',
            ],
            [
                'storeRoute' => 'react.sponsor.web.store',
                'redirectRoute' => 'react.sponsor.web',
                'brandName' => 'Toko Skates React',
            ],
        ];

        foreach ($submissions as $submission) {
            $this->post(route($submission['storeRoute']), [
                'brand_name' => $submission['brandName'],
                'contact_name' => 'Budi',
                'phone' => '081222333444',
                'email' => 'budi@example.com',
                'package' => Sponsor::PACKAGE_WEB_BANNER,
                'start_date' => today()->format('Y-m-d'),
                'end_date' => today()->addMonth()->format('Y-m-d'),
                'website_url' => 'https://tokoskates.example.com',
                'logo' => UploadedFile::fake()->image('logo.png'),
                'message' => 'Diskon sepatu roda.',
                'agreement' => '1',
            ])->assertRedirect(route($submission['redirectRoute']));

            $sponsor = Sponsor::query()->where('brand_name', $submission['brandName'])->firstOrFail();
            $this->assertSame(Sponsor::TYPE_WEB, $sponsor->type);
            $this->assertSame(Sponsor::STATUS_PENDING, $sponsor->status);
            $this->assertSame(500000, $sponsor->amount);
            Storage::disk('public')->assertExists($sponsor->logo_path);
        }

        Notification::assertSentTo($admin, NewSponsorRequestNotification::class);
    }

    public function test_form_sponsor_react_mengembalikan_input_lama_dan_error_validasi(): void
    {
        $this->followingRedirects()
            ->from(route('react.sponsor.web'))
            ->post(route('react.sponsor.web.store'), [
                'brand_name' => 'Brand sementara',
                'package' => 'invalid',
            ])
            ->assertOk()
            ->assertViewHas('reactSponsorWebProps', function (array $props): bool {
                $this->assertSame('Brand sementara', $props['oldInput']['brand_name']);
                $this->assertArrayHasKey('package', $props['errors']);
                $this->assertNotEmpty($props['validationErrors']);

                return true;
            });
    }

    public function test_pengajuan_sponsor_event_dari_react_tersimpan_dan_mengembalikan_input_lama(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->post(route('react.sponsor.event.store'), [
            'event_id' => $event->id,
            'brand_name' => 'Helm Keren React',
            'contact_name' => 'Sari',
            'phone' => '081111222333',
            'email' => 'sari@example.com',
            'package' => Sponsor::PACKAGE_EVENT_MAIN,
            'website_url' => 'https://helmkeren.example.com',
            'logo' => UploadedFile::fake()->image('helm.png'),
            'message' => 'Perlengkapan balap.',
            'agreement' => '1',
        ])->assertRedirect(route('react.sponsor.event', ['event' => $event->id]));

        $sponsor = Sponsor::query()->where('brand_name', 'Helm Keren React')->firstOrFail();
        $this->assertSame(Sponsor::TYPE_EVENT, $sponsor->type);
        $this->assertSame($event->id, $sponsor->event_id);
        $this->assertSame(Sponsor::STATUS_PENDING, $sponsor->status);
        $this->assertSame(300000, $sponsor->amount);
        Storage::disk('public')->assertExists($sponsor->logo_path);

        Notification::assertSentTo($admin, NewSponsorRequestNotification::class);
        Notification::assertSentTo($owner, NewSponsorRequestNotification::class);
    }

    public function test_form_sponsor_event_react_mengembalikan_input_lama_dan_error_validasi(): void
    {
        $this->followingRedirects()
            ->from(route('react.sponsor.event'))
            ->post(route('react.sponsor.event.store'), [
                'brand_name' => 'Brand sementara',
                'package' => 'invalid',
            ])
            ->assertOk()
            ->assertViewHas('reactSponsorEventProps', function (array $props): bool {
                $this->assertSame('Brand sementara', $props['oldInput']['brand_name']);
                $this->assertArrayHasKey('package', $props['errors']);
                $this->assertNotEmpty($props['validationErrors']);

                return true;
            });
    }

    public function test_pengajuan_sponsor_event_menotifikasi_admin_dan_pemilik(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->post(route('sponsor.event.store'), [
            'event_id' => $event->id,
            'brand_name' => 'Helm Keren',
            'contact_name' => 'Sari',
            'phone' => '081111222333',
            'email' => 'sari@example.com',
            'package' => Sponsor::PACKAGE_EVENT_MAIN,
            'website_url' => 'https://helmkeren.example.com',
            'logo' => UploadedFile::fake()->image('helm.png'),
            'message' => 'Perlengkapan balap.',
            'agreement' => '1',
        ])->assertRedirect(route('sponsor.event.form', ['event' => $event->id]));

        $sponsor = Sponsor::query()->firstOrFail();
        $this->assertSame(Sponsor::TYPE_EVENT, $sponsor->type);
        $this->assertSame($event->id, $sponsor->event_id);
        $this->assertSame(300000, $sponsor->amount);
        Notification::assertSentTo($admin, NewSponsorRequestNotification::class);
        Notification::assertSentTo($owner, NewSponsorRequestNotification::class);
    }

    public function test_admin_dapat_menyetujui_dan_menolak_sponsor(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $sponsor = Sponsor::query()->create($this->sponsorAttributes());

        $this->actingAs($admin)
            ->post(route('admin.sponsors.approve', $sponsor))
            ->assertRedirect(route('admin.sponsors.index'));

        $this->assertSame(Sponsor::STATUS_APPROVED, $sponsor->fresh()->status);

        $this->post(route('admin.sponsors.reject', $sponsor))
            ->assertRedirect(route('admin.sponsors.index'));

        $this->assertSame(Sponsor::STATUS_REJECTED, $sponsor->fresh()->status);
    }

    public function test_sponsor_aktif_tampil_di_beranda_listing_dan_pendaftaran(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        Sponsor::query()->create($this->sponsorAttributes([
            'type' => Sponsor::TYPE_WEB,
            'package' => Sponsor::PACKAGE_WEB_BANNER,
            'status' => Sponsor::STATUS_APPROVED,
            'message' => 'Banner sponsor website',
        ]));
        Sponsor::query()->create($this->sponsorAttributes([
            'event_id' => $event->id,
            'status' => Sponsor::STATUS_APPROVED,
            'message' => 'Sponsor event aktif',
        ]));

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Banner sponsor website')
            ->assertSee('Didukung oleh Toko Skates');

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Banner sponsor website')
            ->assertSee('Didukung oleh Toko Skates');

        $this->actingAs($owner)
            ->get(route('events.registration.create', $event))
            ->assertOk()
            ->assertSee('Sponsor event aktif');
    }

    private function createEvent(User $owner): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan Sponsor',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => ['Junior' => []],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'registration_open' => true,
            'status' => 'approved',
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function sponsorAttributes(array $overrides = []): array
    {
        return array_merge([
            'type' => Sponsor::TYPE_EVENT,
            'package' => Sponsor::PACKAGE_EVENT_LOGO,
            'brand_name' => 'Toko Skates',
            'contact_name' => 'Budi',
            'phone' => '081222333444',
            'website_url' => 'https://tokoskates.example.com',
            'logo_path' => 'sponsors/logo.png',
            'message' => 'Sponsor event aktif',
            'status' => Sponsor::STATUS_PENDING,
            'amount' => 150000,
        ], $overrides);
    }
}

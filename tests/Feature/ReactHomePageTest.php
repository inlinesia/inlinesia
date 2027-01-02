<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactHomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_homepage_links_to_its_react_counterpart(): void
    {
        $this->get(route('home'))
            ->assertSeeText('Halaman baru')
            ->assertSee(route('react.home'), false);
    }

    public function test_react_homepage_receives_only_approved_upcoming_events(): void
    {
        $owner = User::factory()->create(['role' => 'organizer']);
        $publicEvent = Event::query()->create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan React Inlinesia',
            'start_date' => today()->addDays(30)->format('Y-m-d'),
            'end_date' => today()->addDays(31)->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [['name' => 'Junior']],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
            'registration_open' => true,
            'google_maps_link' => 'https://maps.app.goo.gl/KediriVenue',
        ]);
        Event::query()->create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan React Belum Disetujui',
            'start_date' => today()->addDays(35)->format('Y-m-d'),
            'end_date' => today()->addDays(36)->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [['name' => 'Junior']],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'pending',
            'registration_open' => true,
        ]);
        Event::query()->create([
            'submitted_by' => $owner->id,
            'name' => 'Kejuaraan React Sudah Lewat',
            'start_date' => today()->subDays(3)->format('Y-m-d'),
            'end_date' => today()->subDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kediri',
            'scale' => 'Kota',
            'categories' => ['Junior'],
            'category_rules' => [['name' => 'Junior']],
            'races' => ['Classic Slalom'],
            'schedule' => ['Final'],
            'status' => 'approved',
            'registration_open' => true,
        ]);

        $this->get(route('react.home'))
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="home"', false)
            ->assertSee('window.inlinesiaReactPageProps', false)
            ->assertSeeText('Kejuaraan React Inlinesia')
            ->assertSeeText('Masuk untuk mendaftar')
            ->assertDontSeeText('Kejuaraan React Belum Disetujui')
            ->assertDontSeeText('Kejuaraan React Sudah Lewat')
            ->assertViewHas('reactHomeProps', function (array $props) use ($publicEvent): bool {
                $listedEvent = collect($props['events'])->firstWhere('name', $publicEvent->name);

                return $listedEvent !== null
                    && $listedEvent['googleMapsLink'] === 'https://maps.app.goo.gl/KediriVenue';
            });
    }
}

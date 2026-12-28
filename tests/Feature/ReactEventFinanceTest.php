<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventFinanceTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReactEventFinanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_open_the_react_finance_page(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);
        EventFinanceTransaction::query()->create([
            'event_id' => $event->id,
            'type' => 'income',
            'category' => 'sponsor',
            'description' => 'Sponsor utama',
            'amount' => 2500000,
            'occurred_on' => today()->toDateString(),
            'created_by' => $owner->id,
        ]);

        $this->actingAs($owner)
            ->get(route('owner.events.finance.index', $event))
            ->assertOk()
            ->assertSee(route('react.owner.events.finance.index', $event), false)
            ->assertSeeText('Buka versi React');

        $this->actingAs($owner)
            ->get(route('react.owner.events.finance.index', $event))
            ->assertOk()
            ->assertSee('id="react-app"', false)
            ->assertSee('data-page="event-finance"', false)
            ->assertViewHas('reactEventFinanceProps', function (array $props) use ($event): bool {
                return $props['event']['id'] === $event->id
                    && $props['isAdmin'] === false
                    && $props['summary']['otherIncome'] === 2500000
                    && $props['summary']['sponsorIncome'] === 2500000
                    && $props['summary']['balance'] === 2500000
                    && $props['summary']['otherIncomeLabel'] === 'Rp 2.500.000'
                    && $props['routes']['store'] === route('owner.events.finance.store', $event)
                    && $props['routes']['bladeIndex'] === route('owner.events.finance.index', $event)
                    && count($props['chart']) === 6
                    && $props['transactions'][0]['description'] === 'Sponsor utama'
                    && $props['transactions'][0]['amountLabel'] === 'Rp 2.500.000'
                    && $props['transactions'][0]['updateUrl'] === route('owner.events.finance.update', [$event, EventFinanceTransaction::query()->firstOrFail()])
                    && array_key_exists('sponsor', $props['categories']['income'])
                    && array_key_exists('venue', $props['categories']['expense']);
            });
    }

    public function test_react_finance_page_is_forbidden_for_strangers_and_advert_only_events(): void
    {
        $owner = User::factory()->create(['role' => 'club_manager']);
        $stranger = User::factory()->create(['role' => 'club_manager']);
        $event = $this->createEvent($owner);

        $this->actingAs($stranger)
            ->get(route('react.owner.events.finance.index', $event))
            ->assertForbidden();

        $advert = $this->createEvent($owner, ['event_tier' => Event::TIER_ADVERTISEMENT]);

        $this->actingAs($owner)
            ->get(route('react.owner.events.finance.index', $advert))
            ->assertForbidden();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createEvent(User $owner, array $overrides = []): Event
    {
        $startDate = today()->addMonth();

        return Event::create([
            'submitted_by' => $owner->id,
            'name' => 'Kediri Roller Cup',
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $startDate->copy()->addDay()->format('Y-m-d'),
            'venue' => 'GOR Jayabaya',
            'venue_address' => 'Kota Kediri',
            'organizer_whatsapp' => '081222333444',
            'scale' => 'Kota',
            'regulations' => 'Peraturan standar.',
            'officials' => 'Juri.',
            'venue_conditions' => 'Lintasan siap.',
            'awards' => 'Medali.',
            'registration_info' => 'Daftar lewat web.',
            'fees' => 'Biaya dibayar.',
            'force_majeure' => 'Mengikuti panitia.',
            'categories' => ['Dewasa'],
            'category_rules' => [['name' => 'Dewasa Putra', 'genders' => ['male'], 'races' => ['Classic Slalom'], 'package_fee' => 150000]],
            'races' => ['Classic Slalom'],
            'schedule' => ['Hari pertama — pembukaan'],
            'status' => 'approved',
            'registration_open' => true,
            ...$overrides,
        ]);
    }
}

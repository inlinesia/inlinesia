<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRaceEntry;
use App\Models\Sponsor;
use App\Services\ChampionHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ChampionController extends Controller
{
    public function index(ChampionHistory $history): View
    {
        return view('publik.juara.index', $this->pageData($history->all()));
    }

    public function react(Request $request, ChampionHistory $history): View
    {
        $pageData = $this->pageData($history->all());
        $user = $request->user();
        $mainWebSponsors = Sponsor::query()
            ->web()->approved()->active()
            ->where('package', Sponsor::PACKAGE_WEB_MAIN)
            ->get();

        $pageData['reactChampionsProps'] = [
            'events' => collect($pageData['championEvents'])->map(fn (array $item): array => [
                'id' => $item['event']->id,
                'name' => $item['event']->name,
                'year' => $item['year'],
                'scale' => $item['event']->scale,
                'startDate' => $item['event']->start_date->format('d/m/Y'),
                'venue' => $item['event']->venue,
                'champions' => $item['champions']->map(fn (array $champion): array => [
                    'category' => $champion['category'],
                    'race' => $champion['race'],
                    'rank' => $champion['rank'],
                    'bib' => $champion['bib'],
                    'name' => $champion['name'],
                    'club' => $champion['club'],
                    'result' => EventRaceEntry::formatTime($champion['time_ms']) ?: $champion['score'],
                ])->values()->all(),
            ])->values()->all(),
            'years' => $pageData['years'],
            'eventOptions' => $pageData['eventOptions'],
            'categories' => $pageData['categories'],
            'races' => $pageData['races'],
            'mainWebSponsors' => $mainWebSponsors->map(fn (Sponsor $sponsor): array => [
                'id' => $sponsor->id,
                'name' => $sponsor->brand_name,
                'imageUrl' => Storage::url($sponsor->logo_path),
                'websiteUrl' => $sponsor->website_url,
            ])->values()->all(),
            'user' => $user === null ? null : [
                'name' => $user->name,
                'role' => $user->role,
                'isAdmin' => $user->isAdmin(),
                'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                'canManageEvents' => $user->hasVerifiedEmail() || $user->isAdmin(),
            ],
            'csrfToken' => csrf_token(),
            'logoUrl' => asset('images/inlinesia%20logo.png'),
            'routes' => [
                'home' => route('home'),
                'login' => route('login'),
                'register' => route('register'),
                'profile' => route('profile.show'),
                'dashboard' => route('guest.dashboard'),
                'eventApplication' => route('event-applications.create'),
                'logout' => route('logout'),
                'verification' => route('verification.notice'),
                'champions' => route('champions.index'),
                'license' => route('license'),
            ],
        ];

        return view('react.champions', $pageData);
    }

    /**
     * @param  Collection<int, array{event: Event, year: int, champions: Collection<int, array<string, mixed>>}>  $events
     * @return array<string, mixed>
     */
    private function pageData(Collection $events): array
    {
        return [
            'championEvents' => $events,
            'years' => $events->pluck('year')->unique()->sortDesc()->values()->all(),
            'eventOptions' => $events->map(fn (array $item): array => [
                'id' => $item['event']->id,
                'name' => $item['event']->name,
            ])->values()->all(),
            'categories' => $events
                ->flatMap(fn (array $item) => $item['champions']->pluck('category'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
            'races' => $events
                ->flatMap(fn (array $item) => $item['champions']->pluck('race'))
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all(),
        ];
    }
}

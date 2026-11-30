<?php

namespace App\Http\Controllers;

use App\Services\ChampionHistory;
use Illuminate\View\View;

class ChampionController extends Controller
{
    public function index(ChampionHistory $history): View
    {
        $events = $history->all();

        return view('publik.juara.index', [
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
        ]);
    }
}

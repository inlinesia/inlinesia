<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventFloorPlanController extends Controller
{
    public function reactIndex(Request $request, Event $event): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $isAdmin = $user->role === 'admin';
        $isOwner = $event->submitted_by === $user->id;
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan editor denah.');
        abort_unless($isAdmin || $event->status === 'approved', 403);

        return view('react.event-floor-plan', [
            'reactEventFloorPlanProps' => [
                'canEdit' => $isAdmin || ($isOwner && $event->status === 'approved'),
                'event' => [
                    'name' => $event->name,
                    'venue' => $event->venue,
                    'venueAddress' => $event->venue_address,
                ],
                'user' => [
                    'name' => $user->name,
                    'role' => $user->role,
                    'isAdmin' => $isAdmin,
                    'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                    'canManageEvents' => true,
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
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                ],
            ],
        ]);
    }
}

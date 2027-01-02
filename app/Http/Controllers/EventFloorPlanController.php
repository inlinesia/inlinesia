<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EventFloorPlanController extends Controller
{
    public function reactIndex(Request $request, Event $event): View
    {
        $user = $request->user();
        abort_unless($user !== null, 401);

        $isAdmin = $user->isAdmin();
        $isOwner = $event->submitted_by === $user->id;
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan editor denah.');
        abort_unless($isAdmin || $event->status === 'approved', 403);

        return $this->floorPlanView(
            $event,
            $user,
            $isAdmin || ($isOwner && $event->status === 'approved'),
            route('guest.dashboard'),
            'Kembali ke dasbor',
        );
    }

    public function publicIndex(Request $request, Event $event): View
    {
        $user = $request->user();
        $canEdit = $user !== null
            && ($user->isAdmin() || ($user->hasVerifiedEmail() && $event->isOwnedBy($user)));

        abort_unless($event->status === 'approved' && ! $event->isAdvertisementOnly(), 404);
        abort_unless($event->floor_plan !== null || $canEdit, 404);

        return $this->floorPlanView(
            $event,
            $user,
            $canEdit,
            route('events.index'),
            'Kembali ke daftar kejuaraan',
        );
    }

    public function update(Request $request, Event $event): JsonResponse
    {
        $user = $request->user();
        abort_unless($user !== null, 401);
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan denah.');
        abort_unless($user->isAdmin() || ($event->isOwnedBy($user) && $event->status === 'approved'), 403);

        $validated = $request->validate([
            'floor_plan' => ['required', 'array:lines,objects,notes,scale'],
            'floor_plan.lines' => ['required', 'array', 'max:1000'],
            'floor_plan.lines.*' => ['required', 'array:a,b'],
            'floor_plan.lines.*.a' => ['required', 'array:x,y'],
            'floor_plan.lines.*.a.x' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.lines.*.a.y' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.lines.*.b' => ['required', 'array:x,y'],
            'floor_plan.lines.*.b.x' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.lines.*.b.y' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.objects' => ['required', 'array', 'max:500'],
            'floor_plan.objects.*' => ['required', 'array:type,label,x,y,w,h,rotation'],
            'floor_plan.objects.*.type' => [
                'required',
                'string',
                Rule::in(['column', 'table', 'chair', 'bed', 'sofa', 'cabinet', 'window', 'door', 'rect', 'circle']),
            ],
            'floor_plan.objects.*.label' => ['required', 'string', 'max:80'],
            'floor_plan.objects.*.x' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.objects.*.y' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.objects.*.w' => ['required', 'numeric', 'gt:0', 'lte:100000'],
            'floor_plan.objects.*.h' => ['required', 'numeric', 'gt:0', 'lte:100000'],
            'floor_plan.objects.*.rotation' => ['required', 'numeric', 'between:0,359'],
            'floor_plan.notes' => ['required', 'array', 'max:500'],
            'floor_plan.notes.*' => ['required', 'array:text,x,y,size,color,rotation'],
            'floor_plan.notes.*.text' => ['required', 'string', 'max:250'],
            'floor_plan.notes.*.x' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.notes.*.y' => ['required', 'numeric', 'between:-100000,100000'],
            'floor_plan.notes.*.size' => ['required', 'numeric', 'between:1,300'],
            'floor_plan.notes.*.color' => ['required', 'string', 'regex:/\A#[0-9a-fA-F]{6}\z/'],
            'floor_plan.notes.*.rotation' => ['required', 'numeric', 'between:0,359'],
            'floor_plan.scale' => ['required', 'numeric', 'in:0.1,0.2,0.3,0.4,0.5,0.6,0.7,0.8,0.9,1'],
        ]);

        $wasSaved = $event->floor_plan !== null;
        $event->forceFill(['floor_plan' => $validated['floor_plan']])->save();

        return response()->json([
            'message' => $wasSaved ? 'Denah berhasil diperbarui.' : 'Denah berhasil disimpan.',
        ]);
    }

    private function floorPlanView(
        Event $event,
        ?User $user,
        bool $canEdit,
        string $backUrl,
        string $backLabel,
    ): View {
        $isAdmin = $user?->isAdmin() ?? false;

        return view('react.event-floor-plan', [
            'reactEventFloorPlanProps' => [
                'canEdit' => $canEdit,
                'hasSavedFloorPlan' => $event->floor_plan !== null,
                'floorPlan' => $event->floor_plan ?? [
                    'lines' => [],
                    'objects' => [],
                    'notes' => [],
                    'scale' => 0.1,
                ],
                'event' => [
                    'name' => $event->name,
                    'venue' => $event->venue,
                    'venueAddress' => $event->venue_address,
                ],
                'user' => $user === null ? null : [
                    'name' => $user->name,
                    'role' => $user->role,
                    'isAdmin' => $isAdmin,
                    'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                    'canManageEvents' => $isAdmin || $user->hasVerifiedEmail(),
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
                    'back' => $backUrl,
                    'backLabel' => $backLabel,
                    'publicFloorPlan' => route('react.events.floor-plan.show', $event),
                    'saveFloorPlan' => route('owner.events.floor-plan.update', $event),
                ],
            ],
        ]);
    }
}

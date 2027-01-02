<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Sponsor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventListingController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('publik.lomba.index', $this->listingData($request));
    }

    public function react(Request $request): View
    {
        $listingData = $this->listingData($request);
        $mainWebSponsors = Sponsor::query()
            ->web()->approved()->active()
            ->where('package', Sponsor::PACKAGE_WEB_MAIN)
            ->get();

        $listingData['reactEventsProps'] = $this->reactEventsProps($request, $listingData, $mainWebSponsors);

        return view('react.events', $listingData);
    }

    /**
     * @return array{
     *     events: LengthAwarePaginator,
     *     isVerified: bool,
     *     isAdmin: bool,
     *     webSponsors: Collection<int, Sponsor>,
     *     eventSponsors: Collection<int, Sponsor>
     * }
     */
    private function listingData(Request $request): array
    {
        $user = $request->user();
        $events = Event::query()
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', today());

        return [
            'events' => $events->orderBy('start_date')->orderByDesc('id')->paginate(15)->withQueryString(),
            'isVerified' => $user?->hasVerifiedEmail() ?? false,
            'isAdmin' => $user?->isAdmin() ?? false,
            'webSponsors' => Sponsor::query()
                ->web()->approved()->active()
                ->where('package', Sponsor::PACKAGE_WEB_BANNER)
                ->get(),
            'eventSponsors' => Sponsor::query()
                ->forEvent()->approved()->active()->get()->keyBy('event_id'),
        ];
    }

    /**
     * @param  array{
     *     events: LengthAwarePaginator,
     *     isVerified: bool,
     *     isAdmin: bool,
     *     webSponsors: Collection<int, Sponsor>,
     *     eventSponsors: Collection<int, Sponsor>
     * }  $listingData
     * @param  Collection<int, Sponsor>  $mainWebSponsors
     * @return array<string, mixed>
     */
    private function reactEventsProps(Request $request, array $listingData, Collection $mainWebSponsors): array
    {
        $user = $request->user();
        $isVerified = $listingData['isVerified'];
        $isAdmin = $listingData['isAdmin'];
        $canManageEvents = $isVerified || $isAdmin;
        $events = $listingData['events'];

        return [
            'events' => $events->getCollection()->values()->map(function (Event $event, int $index) use ($user, $isAdmin, $canManageEvents, $listingData): array {
                $registrationIsClosed = $event->registrationClosed();
                $registrationIsOpen = $event->registration_open
                    && ! empty($event->category_rules)
                    && ! $registrationIsClosed;

                if ($registrationIsClosed) {
                    $registrationStatus = 'Pendaftaran ditutup';
                } elseif (empty($event->category_rules)) {
                    $registrationStatus = 'KU disiapkan';
                } elseif (! $event->registration_open) {
                    $registrationStatus = 'Pendaftaran segera dibuka';
                } else {
                    $registrationStatus = 'Pendaftaran dibuka';
                }

                if ($event->isAdvertisementOnly()) {
                    $whatsappUrl = $event->organizerWhatsappLink();
                    $registrationAction = [
                        'label' => $whatsappUrl ? 'Hubungi pengelola' : 'Informasi event iklan',
                        'url' => $whatsappUrl,
                        'external' => $whatsappUrl !== null,
                    ];
                } elseif ($registrationIsOpen && $canManageEvents) {
                    $registrationAction = [
                        'label' => 'Daftar lomba',
                        'url' => route('react.events.registration.create', $event),
                        'external' => false,
                    ];
                } elseif ($registrationIsOpen && $user !== null) {
                    $registrationAction = [
                        'label' => 'Verifikasi email untuk mendaftar',
                        'url' => route('verification.notice'),
                        'external' => false,
                    ];
                } elseif ($registrationIsOpen) {
                    $registrationAction = [
                        'label' => 'Masuk untuk mendaftar',
                        'url' => route('login'),
                        'external' => false,
                    ];
                } else {
                    $registrationAction = [
                        'label' => empty($event->category_rules)
                            ? 'KU disiapkan pengelola'
                            : ($registrationIsClosed ? 'Pendaftaran ditutup' : 'Pendaftaran segera dibuka'),
                        'url' => null,
                        'external' => false,
                    ];
                }

                $rosterAction = null;
                if ($canManageEvents && ($event->isParticipantListReleased() || $isAdmin || $event->isOwnedBy($user))) {
                    $rosterAction = [
                        'label' => $isAdmin || $event->isOwnedBy($user) ? 'Lihat semua atlet' : 'Lihat peserta',
                        'url' => route('events.registrations.index', $event),
                    ];
                }

                $canEditFloorPlan = ! $event->isAdvertisementOnly()
                    && ($isAdmin || ($event->isOwnedBy($user) && ($user?->hasVerifiedEmail() ?? false)));

                return [
                    'id' => $event->id,
                    'number' => str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'name' => $event->name,
                    'month' => strtoupper($event->start_date->translatedFormat('M')),
                    'day' => $event->start_date->format('d'),
                    'year' => $event->start_date->format('Y'),
                    'scale' => $event->scale,
                    'registrationStatus' => $registrationStatus,
                    'registrationIsOpen' => $registrationIsOpen,
                    'registrationAction' => $registrationAction,
                    'rosterAction' => $rosterAction,
                    'eventSponsor' => $listingData['eventSponsors']->get($event->id)?->brand_name,
                    'shortDescription' => $event->short_description,
                    'venueAddress' => $event->venue_address,
                    'venue' => $event->venue,
                    'googleMapsLink' => $event->google_maps_link,
                    'raceCount' => count($event->races ?? []),
                    'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                    'organizerWhatsapp' => $event->organizer_whatsapp,
                    'whatsappGroupLink' => $event->whatsapp_group_link,
                    'sponsorUrl' => route('sponsor.event.form', ['event' => $event->id]),
                    'filesUrl' => route('react.events.files.index', $event),
                    'floorPlanUrl' => ! $event->isAdvertisementOnly()
                        && ($event->floor_plan !== null || $canEditFloorPlan)
                        ? route('react.events.floor-plan.show', $event)
                        : null,
                    'canEditFloorPlan' => $canEditFloorPlan,
                ];
            })->all(),
            'pagination' => [
                'total' => $events->total(),
                'currentPage' => $events->currentPage(),
                'lastPage' => $events->lastPage(),
                'previousUrl' => $events->currentPage() > 1
                    ? route('react.events.index', array_merge($request->query(), ['page' => $events->currentPage() - 1]))
                    : null,
                'nextUrl' => $events->hasMorePages()
                    ? route('react.events.index', array_merge($request->query(), ['page' => $events->currentPage() + 1]))
                    : null,
            ],
            'webSponsors' => $listingData['webSponsors']->map(fn (Sponsor $sponsor): array => [
                'id' => $sponsor->id,
                'name' => $sponsor->brand_name,
                'imageUrl' => Storage::url($sponsor->logo_path),
                'websiteUrl' => $sponsor->website_url,
                'message' => $sponsor->message ?: $sponsor->brand_name,
            ])->values()->all(),
            'mainWebSponsors' => $mainWebSponsors->map(fn (Sponsor $sponsor): array => [
                'id' => $sponsor->id,
                'name' => $sponsor->brand_name,
                'imageUrl' => Storage::url($sponsor->logo_path),
                'websiteUrl' => $sponsor->website_url,
            ])->values()->all(),
            'user' => $user === null ? null : [
                'name' => $user->name,
                'role' => $user->role,
                'isAdmin' => $isAdmin,
                'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                'canManageEvents' => $canManageEvents,
            ],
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
            'csrfToken' => csrf_token(),
            'logoUrl' => asset('images/inlinesia%20logo.png'),
            'isVerified' => $isVerified,
            'isAdmin' => $isAdmin,
            'isAuthenticated' => $user !== null,
            'statusMessage' => session('status'),
            'warningMessage' => session('warning'),
        ];
    }
}

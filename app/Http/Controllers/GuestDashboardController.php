<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Sponsor;
use App\Models\User;
use App\Notifications\EventDecisionNotification;
use App\Services\CategoryFeeCalculator;
use App\Services\ResolveEventRegistrationCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class GuestDashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';

        $registrations = EventRegistration::query()
            ->with(['event.raceSettings', 'financialEntries'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        return view('verified.dashboard', [
            'user' => $user,
            'isAdmin' => $isAdmin,
            'events' => Event::query()
                ->where('status', 'approved')
                ->whereDate('end_date', '>=', today())
                ->orderBy('start_date')
                ->get(),
            'registrations' => $registrations,
            'paidEventIds' => $registrations
                ->where('payment_status', 'paid')
                ->where('cancellation_status', '!=', 'approved')
                ->pluck('event_id')
                ->unique()
                ->values()
                ->all(),
            'ownedEvents' => Event::query()
                ->with('submitter:id,name,email,role')
                ->withCount(['registrations' => fn ($query) => $query
                    ->whereNull('cancellation_status')
                    ->orWhere('cancellation_status', '!=', 'approved')])
                ->when(! $isAdmin, fn ($query) => $query->where('submitted_by', $user->id))
                ->orderBy('start_date')
                ->get(),
            'transferableEventOwners' => $isAdmin
                ? User::query()
                    ->where('id', '!=', $user->id)
                    ->where(function ($query): void {
                        $query->whereNotNull('email_verified_at')
                            ->orWhere('role', 'admin');
                    })
                    ->orderBy('name')
                    ->get(['id', 'name', 'email', 'role'])
                : collect(),
            'submissions' => Event::query()
                ->when(! $isAdmin, fn ($query) => $query->where('submitted_by', $user->id))
                ->where('status', '!=', 'approved')
                ->latest()
                ->get(),
            'decisionNotifications' => $request->user()->notifications()
                ->where('type', EventDecisionNotification::class)
                ->latest()
                ->limit(10)
                ->get(),
            'cancellationRequests' => $this->pendingCancellations($request),
            'eventSponsors' => Sponsor::query()
                ->forEvent()->approved()->active()->get()->keyBy('event_id'),
            'runningWaves' => $this->runningWaveInfo($registrations),
        ]);
    }

    /**
     * Dasbor versi React menampilkan data yang sama dengan versi Blade, tetapi
     * aksi yang rumit (modal ubah peserta, pembatalan, toggle pendaftaran, dsb.)
     * tetap dijalankan lewat halaman/alur Laravel yang sudah ada.
     */
    public function react(Request $request): View
    {
        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $errors = session('errors')?->getBag('default');

        $registrations = EventRegistration::query()
            ->with(['event.raceSettings', 'financialEntries'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();
        $events = Event::query()
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', today())
            ->orderBy('start_date')
            ->get();
        $oldOwnerId = old('owner_id', '');
        $paidEventIds = $registrations
            ->where('payment_status', 'paid')
            ->where('cancellation_status', '!=', 'approved')
            ->pluck('event_id')
            ->unique()
            ->values()
            ->all();
        $ownedEvents = Event::query()
            ->with('submitter:id,name,email,role')
            ->withCount(['registrations' => fn ($query) => $query
                ->whereNull('cancellation_status')
                ->orWhere('cancellation_status', '!=', 'approved')])
            ->when(! $isAdmin, fn ($query) => $query->where('submitted_by', $user->id))
            ->orderBy('start_date')
            ->get();
        $transferableEventOwners = $isAdmin
            ? User::query()
                ->where('id', '!=', $user->id)
                ->where(function ($query): void {
                    $query->whereNotNull('email_verified_at')
                        ->orWhere('role', 'admin');
                })
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role'])
            : collect();
        $submissions = Event::query()
            ->when(! $isAdmin, fn ($query) => $query->where('submitted_by', $user->id))
            ->where('status', '!=', 'approved')
            ->latest()
            ->get();
        $decisionNotifications = $user->notifications()
            ->where('type', EventDecisionNotification::class)
            ->latest()
            ->limit(10)
            ->get();
        $eventSponsors = Sponsor::query()
            ->forEvent()->approved()->active()->get()->keyBy('event_id');
        $runningWaves = $this->runningWaveInfo($registrations);

        $tambahPesertaEvent = $registrations->first()?->event ?? $events->first();
        $bisaTambahPeserta = $tambahPesertaEvent
            && ! $tambahPesertaEvent->isAdvertisementOnly()
            && $tambahPesertaEvent->status === 'approved'
            && $tambahPesertaEvent->registration_open
            && (! $tambahPesertaEvent->registration_deadline || $tambahPesertaEvent->registration_deadline->endOfDay()->isFuture());
        $releasedRosterRegistration = $registrations->first(fn ($registration) => $registration->payment_status === 'paid'
            && $registration->event->isParticipantListReleased());

        return view('react.guest-dashboard', [
            'reactGuestDashboardProps' => [
                'isAdmin' => $isAdmin,
                'account' => [
                    'name' => $user->name,
                ],
                'oldInput' => [
                    'owner_id' => is_scalar($oldOwnerId) ? (string) $oldOwnerId : '',
                ],
                'errors' => $errors?->getMessages() ?? [],
                'csrfToken' => csrf_token(),
                'transferableEventOwners' => $transferableEventOwners->map(fn (User $transferableOwner): array => [
                    'id' => $transferableOwner->id,
                    'name' => $transferableOwner->name,
                    'roleLabel' => $transferableOwner->roleLabel(),
                    'email' => $transferableOwner->email,
                ])->values()->all(),
                'cancellationRequests' => $this->pendingCancellations($request)->map(fn (array $request): array => [
                    'participantName' => $request['registration']->participant_name,
                    'eventName' => $request['event']->name,
                    'reason' => $request['reason'] !== '' ? $request['reason'] : 'Tidak diisi.',
                    'requestedAt' => $request['registration']->cancellation_requested_at?->format('d/m/Y H:i'),
                    'reviewUrl' => route('events.registrations.cancellations.review', [$request['event'], $request['registration']]),
                    'contactUrl' => route('events.registrations.cancellations.contact', [$request['event'], $request['registration']]),
                ])->values()->all(),
                'decisionNotifications' => $decisionNotifications->map(fn ($notification): array => [
                    'id' => $notification->id,
                    'eventName' => $notification->data['event_name'] ?? 'Pengajuan event',
                    'message' => $notification->data['message'] ?? 'Ada pembaruan pada pengajuan event Anda.',
                    'createdAt' => $notification->created_at?->format('d/m/Y H:i'),
                ])->values()->all(),
                'submissions' => $submissions->map(fn (Event $submission): array => [
                    'id' => $submission->id,
                    'name' => $submission->name,
                    'status' => $submission->status,
                    'statusLabel' => match ($submission->status) {
                        'pending' => 'Menunggu persetujuan Admin',
                        'approved' => 'Disetujui · tampil di daftar lomba',
                        'rejected' => 'Belum disetujui',
                        default => 'Draf',
                    },
                    'decisionNote' => $submission->decision_note,
                    'editUrl' => route('event-applications.edit', $submission),
                ])->values()->all(),
                'ownedEvents' => $ownedEvents->map(function (Event $ownedEvent) use ($isAdmin, $user, $eventSponsors): array {
                    $sponsor = $eventSponsors->get($ownedEvent->id);
                    $canTransferOwnership = $isAdmin
                        && ($ownedEvent->submitted_by === null || $ownedEvent->submitter?->role === 'admin');

                    return [
                        'id' => $ownedEvent->id,
                        'name' => $ownedEvent->name,
                        'month' => strtoupper($ownedEvent->start_date->translatedFormat('M')),
                        'day' => $ownedEvent->start_date->format('d'),
                        'year' => $ownedEvent->start_date->format('Y'),
                        'isAdvertisementOnly' => $ownedEvent->isAdvertisementOnly(),
                        'registrationsCount' => $ownedEvent->registrations_count,
                        'sponsorName' => $sponsor?->brand_name,
                        'shortDescription' => $ownedEvent->short_description,
                        'venue' => $ownedEvent->venue,
                        'venueAddress' => $ownedEvent->venue_address,
                        'googleMapsLink' => $ownedEvent->google_maps_link,
                        'organizerWhatsapp' => $ownedEvent->organizer_whatsapp ?: 'Belum diisi',
                        'hasPaymentAccount' => $ownedEvent->hasPaymentAccount(),
                        'paymentAccountNumber' => $ownedEvent->payment_account_number,
                        'paymentBankName' => $ownedEvent->payment_bank_name,
                        'statusLabel' => ucfirst($ownedEvent->status),
                        'categoryCount' => count($ownedEvent->category_rules ?? []),
                        'raceCount' => count($ownedEvent->races ?? []),
                        'submitterName' => $ownedEvent->submitter?->name ?? 'Admin Inlinesia',
                        'canViewRoster' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || ($ownedEvent->status === 'approved' && ($ownedEvent->submitted_by === $user->id || $ownedEvent->isParticipantListReleased()))),
                        'rosterUrl' => route('events.registrations.index', $ownedEvent),
                        'rosterLabel' => $isAdmin || $ownedEvent->submitted_by === $user->id ? 'Lihat semua atlet' : 'Lihat peserta · read-only',
                        'canToggleRegistration' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || ($ownedEvent->status === 'approved' && $ownedEvent->submitted_by === $user->id)),
                        'registrationOpen' => (bool) $ownedEvent->registration_open,
                        'toggleUrl' => route('event-applications.toggle-registration', $ownedEvent),
                        'editUrl' => route('event-applications.edit', $ownedEvent),
                        'sponsorUrl' => $ownedEvent->isAdvertisementOnly() ? null : route('sponsor.event.form', ['event' => $ownedEvent->id]),
                        'deleteUrl' => route('event-applications.destroy', $ownedEvent),
                        'categoriesUrl' => route('owner.events.categories.edit', $ownedEvent),
                        'canManageCategories' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || ($ownedEvent->submitted_by === $user->id && $ownedEvent->status === 'approved')),
                        'raceOrderUrl' => $ownedEvent->hasReleasedRaceOrder() ? route('events.race.order', $ownedEvent) : null,
                        'financeUrl' => $ownedEvent->isAdvertisementOnly() ? null : route('owner.events.finance.index', $ownedEvent),
                        'canManageFinance' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || ($ownedEvent->submitted_by === $user->id && $ownedEvent->status === 'approved')),
                        'floorPlanUrl' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || $ownedEvent->status === 'approved')
                            ? route('react.owner.events.floor-plan.index', $ownedEvent)
                            : null,
                        'canEditFloorPlan' => ! $ownedEvent->isAdvertisementOnly()
                            && ($isAdmin || ($ownedEvent->submitted_by === $user->id && $ownedEvent->status === 'approved')),
                        'filesUrl' => route('react.events.files.index', $ownedEvent),
                        'canTransferOwnership' => $canTransferOwnership,
                        'transferUrl' => $canTransferOwnership
                            ? route('admin.events.ownership.react-update', $ownedEvent)
                            : null,
                    ];
                })->values()->all(),
                'registrations' => $registrations->map(function (EventRegistration $registration) use ($runningWaves): array {
                    $wave = $runningWaves[$registration->id] ?? null;

                    return [
                        'id' => $registration->id,
                        'eventId' => $registration->event_id,
                        'eventName' => $registration->event->name,
                        'bibNumber' => $registration->bib_number ?: null,
                        'nickname' => $registration->nickname ?: null,
                        'participantName' => $registration->participant_name,
                        'identity' => $registration->maskedIdentity(),
                        'genderLabel' => match ($registration->gender) {
                            'male' => 'Putra',
                            'female' => 'Putri',
                            default => ucfirst((string) $registration->gender) ?: '—',
                        },
                        'dateOfBirth' => $registration->date_of_birth?->format('d-m-Y'),
                        'category' => $registration->category ?: 'Belum ditetapkan',
                        'races' => array_values($registration->races ?? []),
                        'feeTotal' => $registration->fee_total !== null
                            ? CategoryFeeCalculator::rupiah($registration->fee_total)
                            : (($wave['price'] ?? 0) > 0 ? CategoryFeeCalculator::rupiah($wave['price']) : '—'),
                        'isPaid' => $registration->payment_status === 'paid',
                        'cancellationStatus' => $registration->cancellation_status,
                        'participantChangeStatus' => $registration->participant_change_status,
                        'bracketUrl' => ($bracketSetting = $registration->event->releasedBracketFor((string) $registration->category, $registration->races ?? []))
                            ? route('owner.events.race.bracket', ['event' => $registration->event, 'kategori' => $bracketSetting->category, 'mata_lomba' => $bracketSetting->race, 'gender' => $registration->gender])
                            : null,
                        'whatsappUrl' => $registration->payment_status !== 'paid'
                            && ! in_array($registration->cancellation_status, ['pending', 'approved'], true)
                            && $registration->event->organizer_whatsapp
                            ? route('events.registration.whatsapp', [$registration->event, $registration])
                            : null,
                        'whatsappLabel' => $registration->event->is_free ? 'Konfirmasi gratis via WhatsApp' : 'Kirim bukti via WhatsApp',
                    ];
                })->values()->all(),
                'events' => $events->map(function (Event $event) use ($isAdmin, $user, $eventSponsors, $paidEventIds): array {
                    $sponsor = $eventSponsors->get($event->id);
                    $registrationDeadlinePassed = $event->registration_deadline
                        && $event->registration_deadline->endOfDay()->isPast();

                    $action = null;
                    if ($event->isAdvertisementOnly()) {
                        $action = $event->organizerWhatsappLink()
                            ? ['type' => 'link', 'label' => 'Hubungi pengelola', 'url' => $event->organizerWhatsappLink(), 'external' => true]
                            : ['type' => 'closed', 'label' => 'Informasi event iklan'];
                    } elseif (empty($event->category_rules)) {
                        $action = ['type' => 'closed', 'label' => 'KU belum disiapkan'];
                    } elseif ($registrationDeadlinePassed) {
                        $action = ['type' => 'closed', 'label' => 'Pendaftaran ditutup'];
                    } elseif ($event->registration_open) {
                        $action = ['type' => 'link', 'label' => 'Daftar lomba', 'url' => route('events.registration.create', $event), 'external' => false];
                    } else {
                        $action = ['type' => 'closed', 'label' => 'Pendaftaran segera dibuka'];
                    }

                    return [
                        'id' => $event->id,
                        'name' => $event->name,
                        'month' => strtoupper($event->start_date->translatedFormat('M')),
                        'day' => $event->start_date->format('d'),
                        'year' => $event->start_date->format('Y'),
                        'isAdvertisementOnly' => $event->isAdvertisementOnly(),
                        'scale' => $event->scale,
                        'raceCount' => count($event->races ?? []),
                        'sponsorName' => $sponsor?->brand_name,
                        'shortDescription' => $event->short_description,
                        'venue' => $event->venue,
                        'venueAddress' => $event->venue_address,
                        'googleMapsLink' => $event->google_maps_link,
                        'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                        'registrationDeadline' => $event->registration_deadline?->format('d/m/Y'),
                        'action' => $action,
                        'whatsappGroupLink' => $event->whatsapp_group_link,
                        'rosterUrl' => $event->isParticipantListReleased() ? route('events.registrations.index', $event) : null,
                        'rosterLabel' => $isAdmin || $event->isOwnedBy($user) || in_array($event->id, $paidEventIds, true) ? 'Lihat semua peserta' : 'Lihat peserta',
                        'sponsorUrl' => route('sponsor.event.form', ['event' => $event->id]),
                        'floorPlanUrl' => $event->isAdvertisementOnly()
                            ? null
                            : route('react.owner.events.floor-plan.index', $event),
                        'canEditFloorPlan' => $isAdmin || $event->isOwnedBy($user),
                        'filesUrl' => route('react.events.files.index', $event),
                    ];
                })->values()->all(),
                'registrationView' => [
                    'available' => $bisaTambahPeserta,
                    'eventUrl' => $bisaTambahPeserta ? route('events.registration.create', $tambahPesertaEvent) : null,
                    'rosterUrl' => $releasedRosterRegistration ? route('events.registrations.index', $releasedRosterRegistration->event) : null,
                ],
                'errors' => $errors?->getMessages() ?? [],
                'validationErrors' => $errors?->all() ?? [],
                'statusMessage' => session('status'),
                'mainWebSponsors' => Sponsor::query()
                    ->web()->approved()->active()
                    ->where('package', Sponsor::PACKAGE_WEB_MAIN)
                    ->get()
                    ->map(fn (Sponsor $sponsor): array => [
                        'id' => $sponsor->id,
                        'name' => $sponsor->brand_name,
                        'imageUrl' => Storage::url($sponsor->logo_path),
                        'websiteUrl' => $sponsor->website_url,
                    ])->values()->all(),
                'user' => [
                    'name' => $user->name,
                    'role' => $user->role,
                    'isAdmin' => $isAdmin,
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
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'events' => route('events.index'),
                ],
            ],
        ]);
    }

    /**
     * Permintaan pembatalan yang masih menunggu keputusan pemilik event.
     * Admin melihat semuanya; pengelola hanya event miliknya.
     *
     * @return Collection<int, array{registration: EventRegistration, event: Event, reason: string}>
     */
    private function pendingCancellations(Request $request): Collection
    {
        $user = $request->user();

        return EventRegistration::query()
            ->with(['event', 'user'])
            ->where('cancellation_status', 'pending')
            ->whereHas('event', fn ($query) => $query->when(
                $user->role !== 'admin',
                fn ($eventQuery) => $eventQuery->where('submitted_by', $user->id),
            ))
            ->latest('cancellation_requested_at')
            ->limit(20)
            ->get()
            ->map(fn (EventRegistration $registration): array => [
                'registration' => $registration,
                'event' => $registration->event,
                'reason' => (string) $registration->cancellation_reason,
            ]);
    }

    /**
     * Gelombang tarif yang sedang berjalan untuk tiap pendaftaran milik peserta.
     *
     * Aturannya diambil dari kategori yang sudah ditetapkan. Kalau kategori belum
     * ditetapkan, dipakai kategori pertama yang sesuai tahun lahir dan gender
     * atlet supaya peserta tetap melihat harga yang sedang berlaku.
     *
     * @param  Collection<int, EventRegistration>  $registrations
     * @return array<int, array{category: string, label: ?string, range: ?string, price: int}>
     */
    private function runningWaveInfo($registrations): array
    {
        $calculator = app(CategoryFeeCalculator::class);
        $resolver = app(ResolveEventRegistrationCategory::class);
        $today = now();
        $info = [];

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if (! $event) {
                continue;
            }

            $rule = $calculator->ruleByName($event, $registration->category);

            if (! $rule && $registration->date_of_birth && $registration->gender) {
                $rule = $resolver->eligibleCategories(
                    $event,
                    $registration->date_of_birth->format('Y-m-d'),
                    $registration->gender,
                )->first();
            }

            if (! $rule) {
                continue;
            }

            $pricing = $calculator->pricing($rule, $today);
            $wave = $pricing['pricing_wave'] ?? null;

            $info[$registration->id] = [
                'category' => (string) ($rule['name'] ?? ''),
                'label' => $wave ? ($wave['label'] ?: null) : null,
                'range' => $wave ? $calculator->waveRangeLabel($wave) : null,
                'price' => (int) $pricing['package_fee'],
            ];
        }

        return $info;
    }
}

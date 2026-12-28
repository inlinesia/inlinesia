<?php

namespace App\Http\Controllers;

use App\Http\Requests\SponsorEventRequest;
use App\Http\Requests\SponsorWebRequest;
use App\Models\Event;
use App\Models\Sponsor;
use App\Models\User;
use App\Notifications\NewSponsorRequestNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class SponsorController extends Controller
{
    public function webForm(): View
    {
        return view('publik.sponsor.web');
    }

    public function reactWebForm(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');
        $sponsorPackages = [
            Sponsor::PACKAGE_WEB_BANNER => [
                'label' => 'Banner website',
                'price' => Sponsor::PRICES[Sponsor::PACKAGE_WEB_BANNER],
                'priceLabel' => 'Rp 250.000/bulan',
                'benefit' => 'Banner tampil di beranda dan halaman Jelajahi kejuaraan.',
            ],
            Sponsor::PACKAGE_WEB_MAIN => [
                'label' => 'Sponsor utama website',
                'price' => Sponsor::PRICES[Sponsor::PACKAGE_WEB_MAIN],
                'priceLabel' => 'Rp 1.000.000/bulan',
                'benefit' => 'Logo utama tampil menonjol di header dan footer Inlinesia.',
            ],
        ];

        return view('react.sponsor-web', [
            'reactSponsorWebProps' => [
                'packages' => $sponsorPackages,
                'oldInput' => [
                    'package' => old('package', Sponsor::PACKAGE_WEB_BANNER),
                    'brand_name' => old('brand_name', ''),
                    'contact_name' => old('contact_name', ''),
                    'phone' => old('phone', ''),
                    'email' => old('email', ''),
                    'start_date' => old('start_date', ''),
                    'end_date' => old('end_date', ''),
                    'website_url' => old('website_url', ''),
                    'message' => old('message', ''),
                    'agreement' => old('agreement', ''),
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
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'store' => route('react.sponsor.web.store'),
                ],
            ],
        ]);
    }

    public function webStore(SponsorWebRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $sponsor = new Sponsor([
            'type' => Sponsor::TYPE_WEB,
            'package' => $validated['package'],
            'brand_name' => $validated['brand_name'],
            'contact_name' => $validated['contact_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'website_url' => $validated['website_url'],
            'message' => $validated['message'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'status' => Sponsor::STATUS_PENDING,
        ]);
        $sponsor->logo_path = $request->file('logo')->store('sponsors', 'public');
        $sponsor->amount = $this->webAmount($sponsor);
        $sponsor->save();

        $this->notifyReviewers($sponsor);

        $redirectRoute = $request->routeIs('react.sponsor.web.store')
            ? 'react.sponsor.web'
            : 'sponsor.web.form';

        return redirect()->route($redirectRoute)
            ->with('status', 'Pengajuan sponsor website diterima. Admin akan meninjau dan menghubungi Anda lewat WhatsApp.');
    }

    public function eventForm(): View
    {
        $requestedEventId = request()->has('event') ? (int) request()->query('event') : null;
        $events = Event::query()
            ->where('status', 'approved')
            ->orderBy('start_date')
            ->get(['id', 'name']);

        return view('publik.sponsor.event', [
            'events' => $events,
            'selectedEventId' => $requestedEventId,
        ]);
    }

    public function reactEventForm(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');
        $requestedEventId = $request->has('event') ? (int) $request->query('event') : null;
        $events = Event::query()
            ->where('status', 'approved')
            ->orderBy('start_date')
            ->get(['id', 'name']);
        $sponsorPackages = [
            Sponsor::PACKAGE_EVENT_LOGO => [
                'label' => 'Logo event',
                'price' => Sponsor::PRICES[Sponsor::PACKAGE_EVENT_LOGO],
                'priceLabel' => 'Rp 150.000/event',
                'benefit' => 'Logo tampil sebagai badge "Didukung oleh" pada kartu event.',
            ],
            Sponsor::PACKAGE_EVENT_MAIN => [
                'label' => 'Sponsor utama event',
                'price' => Sponsor::PRICES[Sponsor::PACKAGE_EVENT_MAIN],
                'priceLabel' => 'Rp 300.000/event',
                'benefit' => 'Banner tampil pada halaman pendaftaran event dan materi peserta.',
            ],
        ];

        return view('react.sponsor-event', [
            'reactSponsorEventProps' => [
                'packages' => $sponsorPackages,
                'events' => $events->map(fn (Event $event): array => [
                    'id' => $event->id,
                    'name' => $event->name,
                ])->values()->all(),
                'oldInput' => [
                    'event_id' => old('event_id', $requestedEventId ?? ''),
                    'package' => old('package', Sponsor::PACKAGE_EVENT_LOGO),
                    'brand_name' => old('brand_name', ''),
                    'contact_name' => old('contact_name', ''),
                    'phone' => old('phone', ''),
                    'email' => old('email', ''),
                    'website_url' => old('website_url', ''),
                    'message' => old('message', ''),
                    'agreement' => old('agreement', ''),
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
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'store' => route('react.sponsor.event.store'),
                ],
            ],
        ]);
    }

    public function eventStore(SponsorEventRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $event = Event::query()->findOrFail($validated['event_id']);
        abort_unless($event->status === 'approved', 409, 'Event ini belum tersedia untuk sponsor.');

        $sponsor = new Sponsor([
            'type' => Sponsor::TYPE_EVENT,
            'package' => $validated['package'],
            'event_id' => $event->id,
            'brand_name' => $validated['brand_name'],
            'contact_name' => $validated['contact_name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'website_url' => $validated['website_url'],
            'message' => $validated['message'] ?? null,
            'status' => Sponsor::STATUS_PENDING,
        ]);
        $sponsor->logo_path = $request->file('logo')->store('sponsors', 'public');
        $sponsor->amount = Sponsor::PRICES[$sponsor->package];
        $sponsor->save();

        $this->notifyReviewers($sponsor);

        $redirectRoute = $request->routeIs('react.sponsor.event.store')
            ? 'react.sponsor.event'
            : 'sponsor.event.form';

        return redirect()->route($redirectRoute, ['event' => $event->id])
            ->with('status', 'Pengajuan sponsor event diterima. Panitia akan meninjau dan menghubungi Anda.');
    }

    private function webAmount(Sponsor $sponsor): int
    {
        $months = max(1, (int) $sponsor->start_date->diffInMonths($sponsor->end_date) + 1);

        return (Sponsor::PRICES[$sponsor->package] ?? 0) * $months;
    }

    private function notifyReviewers(Sponsor $sponsor): void
    {
        /** @var Collection<int, User> $recipients */
        $recipients = User::query()->where('role', 'admin')->get();

        if ($sponsor->type === Sponsor::TYPE_EVENT && $sponsor->event?->submitted_by !== null) {
            $owner = User::query()->find($sponsor->event->submitted_by);
            if ($owner !== null) {
                $recipients = $recipients->push($owner)->unique('id');
            }
        }

        foreach ($recipients as $recipient) {
            try {
                $recipient->notify(new NewSponsorRequestNotification($sponsor));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}

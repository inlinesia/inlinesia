<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Sponsor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class HomePageController extends Controller
{
    public function show(): View
    {
        return view('publik.beranda', $this->homePageData());
    }

    public function react(): View
    {
        $homePageData = $this->homePageData();
        $homePageData['mainWebSponsors'] = Sponsor::query()
            ->web()->approved()->active()
            ->where('package', Sponsor::PACKAGE_WEB_MAIN)
            ->get();
        $homePageData['reactHomeProps'] = $this->reactHomeProps($homePageData);

        return view('react.home', $homePageData);
    }

    /**
     * @return array{
     *     events: Collection<int, Event>,
     *     webSponsors: Collection<int, Sponsor>,
     *     eventSponsors: Collection<int, Sponsor>
     * }
     */
    private function homePageData(): array
    {
        return [
            'events' => Event::query()
                ->where('status', 'approved')
                ->whereDate('end_date', '>=', today())
                ->orderBy('start_date')
                ->get(),
            'webSponsors' => Sponsor::query()
                ->web()->approved()->active()
                ->where('package', Sponsor::PACKAGE_WEB_BANNER)
                ->get(),
            'eventSponsors' => Sponsor::query()
                ->forEvent()->approved()->active()
                ->get()
                ->keyBy('event_id'),
        ];
    }

    /**
     * @param  array{
     *     events: Collection<int, Event>,
     *     webSponsors: Collection<int, Sponsor>,
     *     eventSponsors: Collection<int, Sponsor>,
     *     mainWebSponsors: Collection<int, Sponsor>
     * }  $homePageData
     * @return array<string, mixed>
     */
    private function reactHomeProps(array $homePageData): array
    {
        $user = auth()->user();
        $isAdmin = $user?->role === 'admin';
        $canManageEvents = $user !== null && ($isAdmin || $user->hasVerifiedEmail());

        $events = $homePageData['events']->map(function (Event $event) use ($canManageEvents, $homePageData): array {
            $registrationIsOpen = $event->registration_open
                && ! empty($event->category_rules)
                && ! $event->registrationClosed();

            if ($event->registrationClosed()) {
                $registrationStatus = 'Pendaftaran ditutup';
            } elseif (empty($event->category_rules)) {
                $registrationStatus = 'KU disiapkan';
            } elseif (! $event->registration_open) {
                $registrationStatus = 'Pendaftaran segera dibuka';
            } else {
                $registrationStatus = 'Pendaftaran dibuka';
            }

            if ($event->isAdvertisementOnly()) {
                $registrationAction = $event->organizerWhatsappLink()
                    ? ['label' => 'Hubungi pengelola', 'url' => $event->organizerWhatsappLink(), 'external' => true]
                    : ['label' => 'Informasi event iklan', 'url' => null, 'external' => false];
            } elseif ($registrationIsOpen && $canManageEvents) {
                $registrationAction = [
                    'label' => 'Daftar lomba',
                    'url' => route('events.registration.create', $event),
                    'external' => false,
                ];
            } elseif ($registrationIsOpen && auth()->check()) {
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
                        : ($event->registrationClosed() ? 'Pendaftaran ditutup' : 'Pendaftaran segera dibuka'),
                    'url' => null,
                    'external' => false,
                ];
            }

            return [
                'name' => $event->name,
                'month' => strtoupper($event->start_date->translatedFormat('M')),
                'day' => $event->start_date->format('d'),
                'year' => $event->start_date->format('Y'),
                'startDate' => $event->start_date->format('d/m/Y'),
                'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                'scale' => $event->scale,
                'venue' => $event->venue,
                'venueAddress' => $event->venue_address,
                'googleMapsLink' => $event->google_maps_link,
                'shortDescription' => $event->short_description,
                'raceCount' => count($event->races ?? []),
                'registrationStatus' => $registrationStatus,
                'registrationIsOpen' => $registrationIsOpen,
                'isAdvertisementOnly' => $event->isAdvertisementOnly(),
                'registrationAction' => $registrationAction,
                'eventSponsor' => $homePageData['eventSponsors']->get($event->id)?->brand_name,
                'whatsappGroupLink' => $event->whatsapp_group_link,
            ];
        })->values()->all();

        $contactEmail = config('contact.email');
        $contactWhatsapp = config('contact.whatsapp');
        $contactPhone = config('contact.phone');
        $contactWhatsappDigits = $this->digitsOnly($contactWhatsapp);
        $contactPhoneDigits = $this->digitsOnly($contactPhone);
        $contactSubject = (string) config('contact.default_subject', '');
        $contactInstagram = config('contact.instagram');

        return [
            'events' => $events,
            'webSponsors' => $homePageData['webSponsors']->map(fn (Sponsor $sponsor): array => [
                'id' => $sponsor->id,
                'name' => $sponsor->brand_name,
                'imageUrl' => Storage::url($sponsor->logo_path),
                'websiteUrl' => $sponsor->website_url,
                'message' => $sponsor->message ?: $sponsor->brand_name,
            ])->values()->all(),
            'mainWebSponsors' => $homePageData['mainWebSponsors']->map(fn (Sponsor $sponsor): array => [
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
            'roleOptions' => collect(config('user-roles'))
                ->except('admin')
                ->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])
                ->values()
                ->all(),
            'oldInput' => [
                'name' => old('name', ''),
                'email' => old('email', ''),
                'phone' => old('phone', ''),
                'role' => old('role', ''),
            ],
            'activeAuthTab' => old('_form') === 'register' ? 'register' : 'login',
            'validationErrors' => session('errors')?->getBag('default')->all() ?? [],
            'csrfToken' => csrf_token(),
            'statusMessage' => session('status'),
            'warningMessage' => session('warning'),
            'logoUrl' => asset('images/inlinesia%20logo.png'),
            'routes' => [
                'home' => route('home'),
                'events' => route('events.index'),
                'directory' => route('directory.index'),
                'champions' => route('champions.index'),
                'license' => route('license'),
                'sponsorWebForm' => route('sponsor.web.form'),
                'sponsorEventForm' => route('sponsor.event.form'),
                'login' => route('login'),
                'loginStore' => route('login.store'),
                'register' => route('register'),
                'registerStore' => route('register.store'),
                'profile' => route('profile.show'),
                'dashboard' => route('guest.dashboard'),
                'eventApplication' => route('event-applications.create'),
                'verification' => route('verification.notice'),
                'logout' => route('logout'),
            ],
            'contact' => [
                'email' => $contactEmail,
                'emailUrl' => $contactEmail ? 'mailto:'.$contactEmail : null,
                'emailMessageUrl' => $contactEmail
                    ? 'mailto:'.$contactEmail.'?subject='.urlencode($contactSubject)
                    : null,
                'whatsapp' => $contactWhatsapp,
                'whatsappUrl' => $contactWhatsappDigits ? 'https://wa.me/'.$contactWhatsappDigits : null,
                'whatsappMessageUrl' => $contactWhatsappDigits
                    ? 'https://wa.me/'.$contactWhatsappDigits.'?text='.urlencode($contactSubject)
                    : null,
                'phone' => $contactPhone,
                'phoneUrl' => $contactPhoneDigits ? 'tel:'.$contactPhoneDigits : null,
                'address' => config('contact.address'),
                'mapsUrl' => config('contact.maps_url'),
                'instagram' => $contactInstagram,
                'instagramUrl' => $contactInstagram
                    ? 'https://instagram.com/'.ltrim($contactInstagram, '@')
                    : null,
                'hours' => config('contact.hours'),
            ],
        ];
    }

    private function digitsOnly(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', $value ?? '') ?? '';

        return $digits !== '' ? $digits : null;
    }
}

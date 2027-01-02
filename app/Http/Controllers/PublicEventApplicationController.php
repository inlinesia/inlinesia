<?php

namespace App\Http\Controllers;

use App\Http\Requests\EventDetailsRequest;
use App\Models\Event;
use App\Models\Sponsor;
use App\Models\User;
use App\Notifications\EventSubmittedNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Throwable;

class PublicEventApplicationController extends Controller
{
    /**
     * Satu halaman untuk pengajuan event baru sekaligus penyuntingan event yang
     * sudah ada. Tanpa $event, form menampilkan mode pengajuan; dengan $event,
     * form menampilkan mode penyuntingan. Yang membedakan keduanya hanya aturan
     * peran: admin boleh menyunting event siapa pun, akun lain hanya miliknya.
     */
    public function form(Request $request, ?Event $event = null): View
    {
        if ($event !== null) {
            $this->authorizeOwnership($request, $event);
        }

        return view('verified.events.pengajuan.form', [
            'event' => $event,
            'isAdmin' => $request->user()->role === 'admin',
            // Form panjang dan fokus: sidebar admin disembunyikan agar isinya
            // mulai dari tepi kiri layar, sama seperti halaman pengaturan kategori.
            'hideSidebar' => true,
        ]);
    }

    /**
     * Form pengajuan & penyuntingan event versi React. Kontrak validasi,
     * otorisasi, dan penyimpanan memakai store()/update() yang sama dengan
     * versi Blade.
     */
    public function reactForm(Request $request, ?Event $event = null): View
    {
        if ($event !== null) {
            $this->authorizeOwnership($request, $event);
        }

        $user = $request->user();
        $isAdmin = $user->role === 'admin';
        $isEditing = $event !== null;
        $presets = config('event-field-presets');
        $errors = session('errors')?->getBag('default');
        $value = fn (string $key, mixed $default = '') => old($key, $event?->{$key} ?? $default) ?? '';
        $dateValue = fn (string $key) => old($key, $event?->{$key}?->format('Y-m-d') ?? '') ?? '';
        $lines = fn (string $key) => old($key, $isEditing ? implode("\n", $event->{$key} ?? []) : '');

        return view('react.event-application', [
            'reactEventApplicationProps' => [
                'isEditing' => $isEditing,
                'isAdmin' => $isAdmin,
                'event' => $event === null ? null : [
                    'id' => $event->id,
                    'name' => $event->name,
                    'status' => $event->status,
                    'statusLabel' => match ($event->status) {
                        'approved' => 'Disetujui dan tayang publik',
                        'pending' => 'Menunggu persetujuan Admin',
                        'rejected' => 'Belum disetujui',
                        default => 'Draf',
                    },
                ],
                'tiers' => [
                    'advertisement' => [
                        'value' => Event::TIER_ADVERTISEMENT,
                        'label' => 'Gratis — Iklan event',
                        'description' => 'Event hanya tampil di halaman Jelajahi kejuaraan sebagai informasi. Tidak bisa membuka pendaftaran atlet, mengatur KU, perlombaan, peserta, atau keuangan.',
                    ],
                    'full' => [
                        'value' => Event::TIER_FULL,
                        'label' => 'Berbayar — Kelola penuh (Rp 149.000/event)',
                        'description' => 'Semua fitur pengelolaan aktif setelah event disetujui Admin.',
                    ],
                ],
                'presets' => $presets,
                'oldInput' => [
                    'event_tier' => old('event_tier', $event?->event_tier ?? Event::TIER_FULL),
                    'name' => $value('name'),
                    'start_date' => $dateValue('start_date'),
                    'end_date' => $dateValue('end_date'),
                    'scale' => $value('scale'),
                    'registration_deadline' => $dateValue('registration_deadline'),
                    'venue' => $value('venue'),
                    'venue_address' => $value('venue_address'),
                    'google_maps_link' => $value('google_maps_link'),
                    'short_description' => $value('short_description'),
                    'organizer_whatsapp' => $value('organizer_whatsapp'),
                    'whatsapp_group_link' => $value('whatsapp_group_link'),
                    'cancellation_allowed' => old('cancellation_allowed', $isEditing && ! $event->cancellation_allowed ? '0' : '1'),
                    'cancellation_min_days' => $value('cancellation_min_days'),
                    'cancellation_deadline' => $dateValue('cancellation_deadline'),
                    'regulations' => $value('regulations'),
                    'officials' => $value('officials'),
                    'venue_conditions' => $value('venue_conditions'),
                    'categories' => $lines('categories'),
                    'races' => $lines('races'),
                    'registration_info' => $value('registration_info'),
                    'fees' => $value('fees'),
                    'is_free' => old('is_free', $isEditing && $event->is_free ? '1' : '0'),
                    'payment_bank_name' => $value('payment_bank_name'),
                    'payment_account_number' => $value('payment_account_number'),
                    'payment_account_holder' => $value('payment_account_holder'),
                    'awards' => $value('awards'),
                    'force_majeure' => $value('force_majeure'),
                    'schedule' => $lines('schedule'),
                ],
                'errors' => $errors?->getMessages() ?? [],
                'validationErrors' => $errors?->all() ?? [],
                'needsEmailVerification' => ! $isEditing && ! $isAdmin && ! $user->hasVerifiedEmail(),
                'today' => today()->format('Y-m-d'),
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
                    'eventApplication' => route('react.event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'events' => route('react.events.index'),
                    'store' => route('react.event-applications.store'),
                    'update' => $event === null ? null : route('react.event-applications.update', $event),
                    'verificationResend' => route('verification.send'),
                    'back' => $isEditing ? route('guest.dashboard') : route('react.events.index'),
                    'bladeForm' => $isEditing ? route('event-applications.edit', $event) : route('event-applications.create'),
                ],
            ],
        ]);
    }

    public function store(EventDetailsRequest $request): RedirectResponse
    {
        $attributes = $request->eventAttributes();

        $duplicate = Event::query()
            ->where('submitted_by', $request->user()->id)
            ->whereRaw('LOWER(name) = ?', [mb_strtolower($attributes['name'])])
            ->whereRaw('LOWER(venue) = ?', [mb_strtolower($attributes['venue'])])
            ->whereDate('start_date', $attributes['start_date'])
            ->whereDate('end_date', $attributes['end_date'])
            ->whereIn('status', ['pending', 'approved'])
            ->exists();

        if ($duplicate) {
            return redirect()->route('guest.dashboard')
                ->with('warning', 'Pengajuan dengan nama, tanggal, dan venue yang sama sudah tercatat. Tidak ada kejuaraan duplikat yang dibuat.');
        }

        $event = DB::transaction(fn () => Event::create([
            ...$attributes,
            'submitted_by' => $request->user()->id,
            'status' => 'pending',
        ]));

        $this->notifyAdmins($event, $request->user()->id);

        return redirect()->route('guest.dashboard')
            ->with('status', 'Pengajuan event berhasil dikirim dan menunggu persetujuan Admin.');
    }

    public function update(EventDetailsRequest $request, Event $event): RedirectResponse
    {
        $this->authorizeOwnership($request, $event);

        $attributes = $request->eventAttributes();
        if ($event->status === 'rejected' && $request->user()->role !== 'admin') {
            $attributes += [
                'status' => 'pending',
                'decision_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ];
        }

        $event->update($attributes);

        if (! $event->wasChanged()) {
            return redirect()->route('guest.dashboard')
                ->with('status', 'Tidak ada perubahan yang perlu disimpan.');
        }

        if ($request->user()->role !== 'admin' && $event->status !== 'approved') {
            $this->notifyAdmins($event);
        }

        $message = $request->user()->role === 'admin' || $event->status === 'approved'
            ? "Perubahan pada event “{$event->name}” berhasil disimpan."
            : "Perubahan pada pengajuan “{$event->name}” tersimpan dan dikirimkan ke Admin untuk ditinjau.";

        return redirect()->route('guest.dashboard')->with('status', $message);
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeOwnership($request, $event);

        $eventName = $event->name;
        $event->delete();

        return redirect()->route('guest.dashboard')
            ->with('status', "Event “{$eventName}” dan seluruh data terkait berhasil dihapus.");
    }

    /**
     * Membuka atau menutup pendaftaran untuk seluruh event sekaligus.
     *
     * Penutupan di tingkat event berbeda dari penutupan satu kategori. Event
     * yang ditutup tidak bisa didaftarkan sama sekali, sedangkan kategori
     * yang hanya penuh tetap membolehkan pendaftar mengirim biodata supaya
     * data mereka tersimpan dan bisa dipakai pada event berikutnya.
     */
    public function toggleRegistration(Request $request, Event $event): RedirectResponse
    {
        $this->authorizeOwnership($request, $event);
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan pendaftaran atlet.');

        $open = $request->boolean('registration_open');
        $event->update(['registration_open' => $open]);

        return redirect()->route('guest.dashboard')->with('status', $open
            ? "Pendaftaran “{$event->name}” sudah dibuka kembali."
            : "Pendaftaran “{$event->name}” sudah ditutup.");
    }

    /**
     * Admins may manage all events; other accounts are limited to their submissions.
     */
    private function authorizeOwnership(Request $request, Event $event): void
    {
        abort_unless(
            $request->user()->role === 'admin' || $event->submitted_by === $request->user()->id,
            403,
            'Anda tidak memiliki akses untuk mengubah event ini.',
        );
    }

    /**
     * Kirim notifikasi pengajuan ke admin. Kegagalan email (misalnya SMTP 535)
     * hanya dicatat, tidak boleh menggagalkan penyimpanan event.
     */
    private function notifyAdmins(Event $event, ?int $excludeUserId = null): void
    {
        User::query()
            ->where('role', 'admin')
            ->when($excludeUserId !== null, fn ($query) => $query->where('id', '!=', $excludeUserId))
            ->each(function (User $admin) use ($event): void {
                try {
                    $admin->notify(new EventSubmittedNotification($event));
                } catch (Throwable $exception) {
                    report($exception);
                }
            });
    }
}

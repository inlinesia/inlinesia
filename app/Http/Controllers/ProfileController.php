<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Sponsor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        return view('auth.profile', [
            'user' => $request->user(),
            'roles' => config('user-roles'),
            'submissions' => Event::query()->where('submitted_by', $request->user()->id)->latest()->get(),
            'notifications' => $request->user()->unreadNotifications()->latest()->limit(10)->get(),
        ]);
    }

    public function reactShow(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');
        $submissions = Event::query()->where('submitted_by', $user->id)->latest()->get();
        $notifications = $user->unreadNotifications()->latest()->limit(10)->get();

        return view('react.profile', [
            'reactProfileProps' => [
                'account' => [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->role,
                    'roleLabel' => $user->roleLabel(),
                    'isPrimaryAdmin' => (bool) $user->is_primary_admin,
                    'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                    'phone' => $user->phone,
                    'organization' => $user->organization,
                    'address' => $user->address,
                    'initial' => Str::upper(Str::substr($user->name, 0, 1)),
                ],
                'oldInput' => [
                    'name' => old('name', $user->name),
                    'phone' => old('phone', $user->phone ?? ''),
                    'organization' => old('organization', $user->organization ?? ''),
                    'address' => old('address', $user->address ?? ''),
                ],
                'errors' => $errors?->getMessages() ?? [],
                'validationErrors' => $errors?->all() ?? [],
                'statusMessage' => session('status'),
                'submissions' => $submissions->map(fn (Event $submission): array => [
                    'id' => $submission->id,
                    'name' => $submission->name,
                    'status' => $submission->status,
                    'statusLabel' => match ($submission->status) {
                        'pending' => 'Menunggu persetujuan',
                        'approved' => 'Disetujui · tampil di daftar lomba',
                        'rejected' => 'Belum disetujui',
                        default => 'Draf',
                    },
                    'decisionNote' => $submission->decision_note,
                ])->values()->all(),
                'notifications' => $notifications->map(fn ($notification): string => $notification->data['message'] ?? 'Ada pembaruan pada akun Anda.')->values()->all(),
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
                    'isAdmin' => $user->isAdmin(),
                    'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                    'canManageEvents' => $user->hasVerifiedEmail() || $user->isAdmin(),
                ],
                'csrfToken' => csrf_token(),
                'logoUrl' => asset('images/inlinesia%20logo.png'),
                'routes' => [
                    'home' => route('home'),
                    'login' => route('react.login'),
                    'register' => route('react.register'),
                    'profile' => route('react.profile.show'),
                    'dashboard' => route('guest.dashboard'),
                    'eventApplication' => route('event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'verification' => route('react.verification.notice'),
                    'adminDashboard' => route('admin.dashboard'),
                    'update' => route('react.profile.update'),
                ],
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:180'],
            'address' => ['nullable', 'string', 'max:500'],
            'current_password' => ['nullable', 'required_with:password', 'current_password'],
            'password' => ['nullable', 'required_with:current_password', 'confirmed', Password::defaults()],
        ]);

        $attributes = collect($validated)->except('current_password');
        if (! $request->filled('password')) {
            $attributes->forget('password');
        }

        $request->user()->update($attributes->all());

        $redirectRoute = $request->routeIs('react.profile.update') ? 'react.profile.show' : 'profile.show';

        return redirect()->route($redirectRoute)->with('status', 'Profil berhasil diperbarui.');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function reactCreate(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');

        return view('react.login', [
            'reactLoginProps' => [
                'oldInput' => [
                    'email' => old('email', ''),
                    'remember' => old('remember', ''),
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
                    'login' => route('react.login'),
                    'register' => route('react.register'),
                    'profile' => route('profile.show'),
                    'dashboard' => route('guest.dashboard'),
                    'eventApplication' => route('event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'events' => route('react.events.index'),
                    'store' => route('react.login.store'),
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak sesuai.',
            ]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route(
            $request->user()->role === 'admin' ? 'admin.dashboard' : 'profile.show',
        ));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('status', 'Anda berhasil keluar.');
    }
}

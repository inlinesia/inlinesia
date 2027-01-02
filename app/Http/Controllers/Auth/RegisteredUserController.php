<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class RegisteredUserController extends Controller
{
    private const VERIFICATION_DELIVERY_WARNING = 'Akun berhasil dibuat, tetapi email verifikasi belum dapat dikirim. Jangan mendaftar ulang; coba kirim ulang tautan beberapa saat lagi.';

    public function create(): View
    {
        return view('auth.register', [
            'roles' => collect(config('user-roles'))->except('admin'),
        ]);
    }

    public function reactCreate(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');
        $roleLabels = collect(config('user-roles'))->except('admin');

        return view('react.register', [
            'reactRegisterProps' => [
                'roles' => $roleLabels->map(fn (string $label, string $value): array => [
                    'value' => $value,
                    'label' => $label,
                    'description' => match ($value) {
                        'club_manager' => 'Mengelola pendaftaran atas nama klub.',
                        'government' => 'Mewakili instansi pemerintah.',
                        default => 'Mengikuti kegiatan sebagai peserta atau pengguna.',
                    },
                ])->values()->all(),
                'oldInput' => [
                    'name' => old('name', ''),
                    'email' => old('email', ''),
                    'phone' => old('phone', ''),
                    'organization' => old('organization', ''),
                    'role' => old('role', 'individual'),
                ],
                'errors' => $errors?->getMessages() ?? [],
                'validationErrors' => $errors?->all() ?? [],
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
                    'store' => route('react.register.store'),
                ],
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:40'],
            'organization' => ['nullable', 'string', 'max:180'],
            'role' => ['required', 'in:club_manager,individual,government'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user = User::create([
            ...$validated,
            'password' => Hash::make($validated['password']),
        ]);

        $verificationEmailFailed = false;

        try {
            event(new Registered($user));
        } catch (TransportExceptionInterface $exception) {
            report($exception);
            $verificationEmailFailed = true;
        }

        Auth::login($user);
        $request->session()->regenerate();

        $redirect = redirect()->route($request->routeIs('react.register.store') ? 'react.verification.notice' : 'verification.notice');

        if ($verificationEmailFailed) {
            return $redirect->with('warning', self::VERIFICATION_DELIVERY_WARNING);
        }

        return $redirect->with('status', 'Akun berhasil dibuat. Verifikasi email Anda sebelum mengajukan atau mendaftar event.');
    }
}

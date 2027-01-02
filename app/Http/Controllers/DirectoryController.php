<?php

namespace App\Http\Controllers;

use App\Models\Athlete;
use App\Models\Club;
use App\Models\Sponsor;
use App\Models\User;
use App\Services\RegistrationIdentity;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Direktori klub dan atlet.
 *
 * Daftar klub terbuka untuk siapa saja, karena memang dipakai untuk mencari
 * klub yang mau diikuti. Daftar peserta berbeda: nama, tahun lahir, dan NIK
 * adalah data pribadi, jadi hanya pemilik klubnya, pemilik akunnya, dan admin
 * Inlinesia yang boleh melihatnya. NIK tetap disamarkan bahkan untuk mereka
 * yang boleh melihat daftarnya, kecuali pemiliknya sendiri.
 */
class DirectoryController extends Controller
{
    public function index(Request $request): View
    {
        $directoryData = $this->directoryData($request);

        return view('publik.direktori.index', $directoryData);
    }

    public function react(Request $request): View
    {
        $directoryData = $this->directoryData($request);
        $mainWebSponsors = Sponsor::query()
            ->web()->approved()->active()
            ->where('package', Sponsor::PACKAGE_WEB_MAIN)
            ->get();

        $directoryData['reactDirectoryProps'] = $this->reactDirectoryProps($request, $directoryData, $mainWebSponsors);

        return view('react.directory', $directoryData);
    }

    /**
     * @return array<string, mixed>
     */
    private function directoryData(Request $request): array
    {
        $term = trim((string) $request->query('q', ''));
        $user = $request->user();
        $canSeeAthletes = $this->canSeeAthletes($user);

        $clubs = Club::query()
            ->withCount('athletes')
            ->when($term !== '', fn ($query) => $query->where('name', 'like', '%'.$term.'%'))
            ->orderBy('name')
            ->limit(100)
            ->get();

        $athletes = $canSeeAthletes
            ? Athlete::query()
                ->with('club')
                ->when($term !== '', fn ($query) => $query->search($term))
                // Admin melihat seluruh direktori; yang lain hanya atlet miliknya
                // sendiri atau atlet yang terdaftar pada klub yang dikelolanya.
                ->when(! $user?->isAdmin(), fn ($query) => $query->where(function ($inner) use ($user): void {
                    $inner->where('owner_user_id', $user?->id)
                        ->orWhereHas('club', fn ($club) => $club->where('owner_user_id', $user?->id));
                }))
                ->orderBy('name')
                ->limit(100)
                ->get()
            : collect();

        if ($canSeeAthletes) {
            $missingClubIds = $athletes
                ->pluck('club_id')
                ->filter()
                ->diff($clubs->modelKeys());

            if ($missingClubIds->isNotEmpty()) {
                $clubs = $clubs
                    ->concat(Club::query()
                        ->withCount('athletes')
                        ->whereKey($missingClubIds->all())
                        ->orderBy('name')
                        ->get())
                    ->sortBy('name')
                    ->values();
            }
        }

        $athletesByClub = $athletes->whereNotNull('club_id')->groupBy('club_id');
        $unassignedAthletes = $athletes->whereNull('club_id');

        return [
            'clubs' => $clubs,
            'athletesByClub' => $athletesByClub,
            'unassignedAthletes' => $unassignedAthletes,
            'term' => $term,
            'viewer' => $user,
            'canSeeAthletes' => $canSeeAthletes,
        ];
    }

    /**
     * @param  array<string, mixed>  $directoryData
     * @param  Collection<int, Sponsor>  $mainWebSponsors
     * @return array<string, mixed>
     */
    private function reactDirectoryProps(Request $request, array $directoryData, Collection $mainWebSponsors): array
    {
        $user = $request->user();
        $clubs = $directoryData['clubs'];
        $athletesByClub = $directoryData['athletesByClub'];
        $unassignedAthletes = $directoryData['unassignedAthletes'];
        $canSeeAthletes = $directoryData['canSeeAthletes'];

        return [
            'clubs' => $clubs->map(function (Club $club) use ($athletesByClub, $canSeeAthletes, $user): array {
                $athletes = $canSeeAthletes && $athletesByClub->has($club->id)
                    ? $athletesByClub->get($club->id)->map(fn (Athlete $athlete): array => [
                        'name' => $athlete->name,
                        'birthYear' => $athlete->date_of_birth?->format('Y'),
                        'gender' => $athlete->gender === 'male' ? 'Putra' : ($athlete->gender === 'female' ? 'Putri' : null),
                        'nik' => $athlete->canViewNik($user) ? $athlete->nik : $athlete->maskedNik(),
                    ])->values()->all()
                    : [];

                $whatsappUrl = $club->contact_phone
                    ? 'https://wa.me/'.preg_replace('/^0/', '62', preg_replace('/\D+/', '', $club->contact_phone))
                    : null;

                return [
                    'id' => $club->id,
                    'name' => $club->name,
                    'city' => $club->city,
                    'logoUrl' => $club->logo_path ? Storage::url($club->logo_path) : null,
                    'athleteCount' => $club->athletes_count,
                    'description' => $club->description,
                    'contactName' => $club->contact_name,
                    'contactPhone' => $club->contact_phone,
                    'whatsappUrl' => $whatsappUrl,
                    'contactEmail' => $club->contact_email,
                    'canManage' => $club->isManagedBy($user),
                    'editUrl' => $club->isManagedBy($user) ? route('react.directory.clubs.edit', $club) : null,
                    'athletes' => $athletes,
                ];
            })->values()->all(),
            'unassignedAthletes' => $canSeeAthletes
                ? $unassignedAthletes->map(fn (Athlete $athlete): array => [
                    'name' => $athlete->name,
                    'birthYear' => $athlete->date_of_birth?->format('Y'),
                    'gender' => $athlete->gender === 'male' ? 'Putra' : ($athlete->gender === 'female' ? 'Putri' : null),
                    'nik' => $athlete->canViewNik($user) ? $athlete->nik : $athlete->maskedNik(),
                ])->values()->all()
                : [],
            'term' => $directoryData['term'],
            'canSeeAthletes' => $canSeeAthletes,
            'statusMessage' => session('status'),
            'mainWebSponsors' => $mainWebSponsors->map(fn (Sponsor $sponsor): array => [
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
            'routes' => [
                'home' => route('home'),
                'directory' => route('directory.index'),
                'directoryCreateClub' => route('react.directory.clubs.create'),
                'directoryCreateAthlete' => route('react.directory.athletes.create'),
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
            'isAuthenticated' => $user !== null,
        ];
    }

    /**
     * Daftar peserta dibuka untuk admin, pemilik klub, dan pemilik akun atlet.
     *
     * Tamu serta akun yang tidak memiliki klub maupun atlet tidak melihat
     * daftarnya sama sekali, bukan sekadar disembunyikan lewat CSS.
     */
    private function canSeeAthletes(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return Club::query()->where('owner_user_id', $user->id)->exists()
            || Athlete::query()->where('owner_user_id', $user->id)->exists();
    }

    public function createClub(Request $request): View
    {
        return view('publik.direktori.klub', ['viewer' => $request->user()]);
    }

    public function reactCreateClub(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');

        return view('react.directory-club', [
            'reactDirectoryClubProps' => [
                'oldInput' => [
                    'name' => old('name', ''),
                    'city' => old('city', ''),
                    'contact_name' => old('contact_name', $user?->name ?? ''),
                    'contact_phone' => old('contact_phone', $user?->phone ?? ''),
                    'contact_email' => old('contact_email', $user?->email ?? ''),
                    'description' => old('description', ''),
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
                    'login' => route('login'),
                    'register' => route('register'),
                    'profile' => route('profile.show'),
                    'dashboard' => route('guest.dashboard'),
                    'eventApplication' => route('event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'directory' => route('react.directory.index'),
                    'store' => route('react.directory.clubs.store'),
                ],
            ],
        ]);
    }

    public function storeClub(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->clubValidationRules(requireContact: true));

        // Klub yang sama tidak boleh didaftarkan dua kali. Perbandingan dibuat
        // longgar pada huruf besar/kecil, spasi di pinggir, dan spasi ganda
        // supaya "Skate House" dan "skate  house" dianggap klub yang sama.
        $duplicate = Club::findByName($validated['name']) !== null;

        if ($duplicate) {
            throw ValidationException::withMessages([
                'name' => 'Klub dengan nama tersebut sudah ada di direktori.',
            ]);
        }

        Club::query()->create([
            ...$validated,
            'name' => Club::normalizeName($validated['name']),
            'owner_user_id' => $request->user()?->id,
        ]);

        $redirectRoute = $request->routeIs('react.directory.clubs.store')
            ? 'react.directory.index'
            : 'directory.index';

        return redirect()->route($redirectRoute)
            ->with('status', 'Klub berhasil didaftarkan dan sudah bisa ditemukan di direktori.');
    }

    /**
     * Mengubah data klub yang dikuasai pemiliknya sendiri.
     *
     * Kontak hanya boleh diisi oleh pemiliknya, karena halaman ini dipublikasikan
     * untuk umum dan nomor yang tertulis di sini akan dilihat siapa pun.
     */
    public function editClub(Request $request, Club $club): View
    {
        abort_unless($club->isManagedBy($request->user()), 403, 'Hanya pemilik klub yang boleh mengubah data ini.');

        return view('publik.direktori.klub-edit', [
            'club' => $club,
            'viewer' => $request->user(),
        ]);
    }

    public function updateClub(Request $request, Club $club): RedirectResponse
    {
        abort_unless($club->isManagedBy($request->user()), 403, 'Hanya pemilik klub yang boleh mengubah data ini.');

        $validated = $request->validate([
            ...$this->clubValidationRules(requireContact: false),
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $attributes = [
            'name' => Club::normalizeName($validated['name']),
            'city' => $validated['city'] ?? null,
            'contact_name' => $validated['contact_name'] ?? null,
            'contact_phone' => $validated['contact_phone'] ?? null,
            'contact_email' => $validated['contact_email'] ?? null,
            'description' => $validated['description'] ?? null,
        ];
        $newLogoPath = null;
        $oldLogoPath = $club->logo_path;

        if ($request->hasFile('logo')) {
            $newLogoPath = $request->file('logo')->store('club-logos', 'public');

            if (! is_string($newLogoPath)) {
                throw new \RuntimeException('Logo klub gagal disimpan.');
            }

            $attributes['logo_path'] = $newLogoPath;
        }

        $club->update($attributes);

        if ($newLogoPath !== null && $oldLogoPath !== null) {
            $disk = Storage::disk('public');

            if ($disk->exists($oldLogoPath) && ! $disk->delete($oldLogoPath)) {
                report(new \RuntimeException('Logo klub lama gagal dihapus setelah penggantian.'));
            }
        }

        $redirectRoute = $request->routeIs('react.directory.clubs.update')
            ? 'react.directory.index'
            : 'directory.index';

        return redirect()->route($redirectRoute)
            ->with('status', "Data klub {$club->name} berhasil diperbarui.");
    }

    public function reactEditClub(Request $request, Club $club): View
    {
        abort_unless($club->isManagedBy($request->user()), 403, 'Hanya pemilik klub yang boleh mengubah data ini.');

        $user = $request->user();
        $errors = session('errors')?->getBag('default');

        return view('react.directory-club-edit', [
            'reactDirectoryClubEditProps' => [
                'club' => [
                    'id' => $club->id,
                    'name' => $club->name,
                    'logoUrl' => $club->logo_path ? Storage::url($club->logo_path) : null,
                ],
                'oldInput' => [
                    'name' => old('name', $club->name),
                    'city' => old('city', $club->city ?? ''),
                    'contact_name' => old('contact_name', $club->contact_name ?? ''),
                    'contact_phone' => old('contact_phone', $club->contact_phone ?? ''),
                    'contact_email' => old('contact_email', $club->contact_email ?? ''),
                    'description' => old('description', $club->description ?? ''),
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
                    'login' => route('login'),
                    'register' => route('register'),
                    'profile' => route('profile.show'),
                    'dashboard' => route('guest.dashboard'),
                    'eventApplication' => route('event-applications.create'),
                    'logout' => route('logout'),
                    'champions' => route('champions.index'),
                    'license' => route('license'),
                    'directory' => route('react.directory.index'),
                    'update' => route('react.directory.clubs.update', $club),
                ],
            ],
        ]);
    }

    /**
     * Aturan isian klub.
     *
     * Saat pertama mendaftar, kontak wajib karena tujuannya memang agar klub
     * bisa dihubungi. Saat mengubah, kontak dibuat opsional karena pemilik
     * boleh memilih tidak mempublikasikan nomornya sama sekali.
     *
     * @return array<string, array<int, mixed>>
     */
    private function clubValidationRules(bool $requireContact): array
    {
        $contact = $requireContact ? 'required' : 'nullable';

        return [
            'name' => ['required', 'string', 'max:180'],
            'city' => ['nullable', 'string', 'max:120'],
            'contact_name' => [$contact, 'string', 'max:120'],
            'contact_phone' => [$contact, 'string', 'max:40'],
            'contact_email' => ['nullable', 'email', 'max:180'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function createAthlete(Request $request): View
    {
        return view('publik.direktori.atlet', [
            'viewer' => $request->user(),
            'clubs' => Club::query()->orderBy('name')->get(),
        ]);
    }

    public function reactCreateAthlete(Request $request): View
    {
        $user = $request->user();
        $errors = session('errors')?->getBag('default');
        $isForeign = old('passport_number') !== null || old('nationality') !== null;

        return view('react.directory-athlete', [
            'reactDirectoryAthleteProps' => [
                'clubs' => Club::query()->orderBy('name')->get()
                    ->map(fn (Club $club): array => ['id' => $club->id, 'name' => $club->name])
                    ->values()->all(),
                'oldInput' => [
                    'is_foreign_national' => $isForeign ? '1' : '0',
                    'nik' => old('nik', ''),
                    'passport_number' => old('passport_number', ''),
                    'nationality' => old('nationality', ''),
                    'name' => old('name', $user?->name ?? ''),
                    'gender' => old('gender', ''),
                    'date_of_birth' => old('date_of_birth', ''),
                    'address' => old('address', ''),
                    'phone' => old('phone', $user?->phone ?? ''),
                    'guardian_name' => old('guardian_name', ''),
                    'club_id' => (string) old('club_id', ''),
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
                'today' => today()->format('Y-m-d'),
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
                    'directory' => route('react.directory.index'),
                    'store' => route('react.directory.athletes.store'),
                    'nikLookup' => route('nik.lookup'),
                ],
            ],
        ]);
    }

    public function storeAthlete(Request $request): RedirectResponse
    {
        $identity = app(RegistrationIdentity::class);

        $validated = $request->validate([
            ...$identity->fieldRules(),
            'name' => ['required', 'string', 'max:120'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'address' => ['nullable', 'string', 'max:1000'],
            'phone' => ['required', 'string', 'max:40'],
            'guardian_name' => ['nullable', 'string', 'max:120'],
            'club_id' => ['nullable', 'integer', Rule::exists('clubs', 'id')],
        ], [
            'phone.required' => 'Nomor WhatsApp wajib diisi supaya pengelola bisa menghubungi.',
        ]);

        $identity->assertComplete($validated);

        // Direktori hanya punya satu kolom untuk dokumen identitas, jadi NIK
        // dan nomor paspor disimpan pada tempat yang sama. Pembedanya ada di
        // hash-nya, yang tetap memakai nilai asli masing-masing dokumen.
        $normalized = $identity->normalize($validated);
        $document = $normalized['nik'] ?? $normalized['passport_number'];

        // Satu akun tidak boleh punya dua catatan atlet dengan identitas yang
        // sama, karena identitas itulah yang dipakai mengenali orang saat
        // pendaftaran lain.
        $alreadyRecorded = Athlete::query()
            ->where('owner_user_id', $request->user()->id)
            ->where('nik_hash', $normalized['nik_hash'] ?? $normalized['passport_hash'])
            ->exists();

        if ($alreadyRecorded) {
            throw ValidationException::withMessages([
                'nik' => 'Atlet dengan identitas tersebut sudah tercatat pada akun Anda.',
            ]);
        }

        Athlete::query()->create([
            'name' => $validated['name'],
            'gender' => $validated['gender'],
            'date_of_birth' => $validated['date_of_birth'],
            'address' => $validated['address'] ?? null,
            'phone' => $validated['phone'],
            'guardian_name' => $validated['guardian_name'] ?? null,
            'club_id' => $validated['club_id'] ?? null,
            'nik' => $document,
            'nik_hash' => $normalized['nik_hash'] ?? $normalized['passport_hash'],
            'owner_user_id' => $request->user()->id,
        ]);

        $redirectRoute = $request->routeIs('react.directory.athletes.store')
            ? 'react.directory.index'
            : 'directory.index';

        return redirect()->route($redirectRoute)
            ->with('status', 'Atlet berhasil didaftarkan. Biodata ini bisa dipakai lagi saat mendaftar lomba lain.');
    }
}

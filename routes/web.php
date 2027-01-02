<?php

use App\Http\Controllers\Admin\CanvaCertificateController;
use App\Http\Controllers\Admin\CertificateBackgroundController;
use App\Http\Controllers\Admin\CertificateController;
use App\Http\Controllers\Admin\DataManagementController;
use App\Http\Controllers\Admin\EventOwnershipController;
use App\Http\Controllers\Admin\EventSubmissionController;
use App\Http\Controllers\Admin\SponsorController as AdminSponsorController;
use App\Http\Controllers\Admin\ThemeSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ChampionController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\EventCategoryController;
use App\Http\Controllers\EventFileController;
use App\Http\Controllers\EventFinanceController;
use App\Http\Controllers\EventFloorPlanController;
use App\Http\Controllers\EventListingController;
use App\Http\Controllers\EventRaceBracketController;
use App\Http\Controllers\EventRaceDayController;
use App\Http\Controllers\EventRaceOrderController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\EventRegistrationManagementController;
use App\Http\Controllers\GuestDashboardController;
use App\Http\Controllers\HomePageController;
use App\Http\Controllers\NikLookupController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicEventApplicationController;
use App\Http\Controllers\SponsorController;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

Route::get('/', [HomePageController::class, 'show'])->name('home');
Route::get('/react/beranda', [HomePageController::class, 'react'])->name('react.home');
Route::get('/react/kejuaraan', [EventListingController::class, 'react'])->name('react.events.index');
Route::get('/react/kejuaraan/{event}/berkas', [EventFileController::class, 'index'])
    ->name('react.events.files.index');
Route::get('/react/kejuaraan/{event}/denah', [EventFloorPlanController::class, 'publicIndex'])
    ->name('react.events.floor-plan.show');
Route::get('/kejuaraan/{event}/berkas/{eventFile}/unduh', [EventFileController::class, 'download'])
    ->scopeBindings()
    ->name('events.files.download');
Route::get('/react/direktori', [DirectoryController::class, 'react'])->name('react.directory.index');
Route::get('/react/direktori/daftar-klub', [DirectoryController::class, 'reactCreateClub'])->name('react.directory.clubs.create');
Route::post('/react/direktori/daftar-klub', [DirectoryController::class, 'storeClub'])
    ->middleware('throttle:6,1')
    ->name('react.directory.clubs.store');
Route::get('/react/juara', [ChampionController::class, 'react'])->name('react.champions.index');
Route::get('/react/sponsor/web', [SponsorController::class, 'reactWebForm'])->name('react.sponsor.web');
Route::post('/react/sponsor/web', [SponsorController::class, 'webStore'])->name('react.sponsor.web.store');
Route::get('/react/sponsor/event', [SponsorController::class, 'reactEventForm'])->name('react.sponsor.event');
Route::post('/react/sponsor/event', [SponsorController::class, 'eventStore'])->name('react.sponsor.event.store');
Route::get('/react/lisensi', function (Request $request): View {
    $user = $request->user();

    return view('react.license', [
        'reactLicenseProps' => [
            'mainWebSponsors' => [],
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
                'sponsorWeb' => route('react.sponsor.web'),
                'sponsorEvent' => route('sponsor.event.form'),
            ],
        ],
    ]);
})->name('react.license');

Route::view('/lisensi', 'publik.lisensi')->name('license');
Route::get('/juara', [ChampionController::class, 'index'])->name('champions.index');

Route::get('/sponsor/web', [SponsorController::class, 'webForm'])->name('sponsor.web.form');
Route::post('/sponsor/web', [SponsorController::class, 'webStore'])->name('sponsor.web.store');
Route::get('/sponsor/event', [SponsorController::class, 'eventForm'])->name('sponsor.event.form');
Route::post('/sponsor/event', [SponsorController::class, 'eventStore'])->name('sponsor.event.store');

Route::get('/lomba', EventListingController::class)->name('events.index');

// Direktori klub dan atlet terbuka untuk umum, karena justru dipakai orang
// yang belum punya akun untuk mencari klub atau mendaftarkan klubnya sendiri.
Route::get('/direktori', [DirectoryController::class, 'index'])->name('directory.index');
Route::get('/direktori/daftar-klub', [DirectoryController::class, 'createClub'])->name('directory.clubs.create');
Route::post('/direktori/daftar-klub', [DirectoryController::class, 'storeClub'])
    ->middleware('throttle:6,1')
    ->name('directory.clubs.store');

Route::middleware('guest')->group(function () {
    Route::get('/daftar', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/daftar', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1')->name('register.store');
    Route::get('/masuk', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/masuk', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
    Route::get('/react/daftar', [RegisteredUserController::class, 'reactCreate'])->name('react.register');
    Route::post('/react/daftar', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1')->name('react.register.store');
    Route::get('/react/masuk', [AuthenticatedSessionController::class, 'reactCreate'])->name('react.login');
    Route::post('/react/masuk', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('react.login.store');
});

Route::post('/keluar', [AuthenticatedSessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/nik/baca', NikLookupController::class)->middleware('throttle:30,1')->name('nik.lookup');
    Route::get('/email/verify', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/react/email/verify', [EmailVerificationController::class, 'reactNotice'])->name('react.verification.notice');
    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/profil', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/react/profil', [ProfileController::class, 'reactShow'])->name('react.profile.show');
    Route::put('/react/profil', [ProfileController::class, 'update'])->name('react.profile.update');
});

Route::middleware(['auth', 'event-access'])->group(function () {
    Route::get('/dasbor-peserta', GuestDashboardController::class)->name('guest.dashboard');
    Route::get('/react/dasbor-peserta', [GuestDashboardController::class, 'react'])->name('react.guest.dashboard');
    Route::get('/kejuaraan/{event}/atlet', [EventRegistrationManagementController::class, 'index'])
        ->name('events.registrations.index');
    Route::get('/react/kejuaraan/{event}/atlet', [EventRegistrationManagementController::class, 'reactIndex'])
        ->name('react.events.registrations.index');
    Route::get('/kejuaraan/{event}/atlet/simpan', [EventRegistrationManagementController::class, 'export'])
        ->name('events.registrations.export');
    Route::patch('/kejuaraan/{event}/atlet/publikasi', [EventRegistrationManagementController::class, 'publish'])
        ->name('events.registrations.publish');
    Route::put('/kejuaraan/{event}/atlet/urutan-lomba', [EventRegistrationManagementController::class, 'saveRaceOrder'])
        ->name('events.registrations.race-order.update');
    Route::post('/kejuaraan/{event}/atlet/{registration}/perubahan/keputusan', [EventRegistrationManagementController::class, 'reviewParticipantChange'])
        ->scopeBindings()
        ->name('events.registrations.changes.review');
    Route::post('/kejuaraan/{event}/atlet/{registration}/pembatalan/keputusan', [EventRegistrationManagementController::class, 'reviewCancellation'])
        ->scopeBindings()
        ->name('events.registrations.cancellations.review');
    Route::get('/kejuaraan/{event}/atlet/{registration}/pembatalan/hubungi', [EventRegistrationManagementController::class, 'contactCancellationRequester'])
        ->scopeBindings()
        ->name('events.registrations.cancellations.contact');
    Route::get('/dasbor-peserta/kejuaraan/{event}/kategori', [EventCategoryController::class, 'edit'])->name('owner.events.categories.edit');
    Route::put('/dasbor-peserta/kejuaraan/{event}/kategori', [EventCategoryController::class, 'update'])->name('owner.events.categories.update');
    Route::get('/react/dasbor-peserta/kejuaraan/{event}/kategori', [EventCategoryController::class, 'reactEdit'])->name('react.owner.events.categories.edit');
    Route::get('/react/dasbor-peserta/kejuaraan/{event}/denah', [EventFloorPlanController::class, 'reactIndex'])
        ->name('react.owner.events.floor-plan.index');
    Route::put('/dasbor-peserta/kejuaraan/{event}/denah', [EventFloorPlanController::class, 'update'])
        ->middleware('throttle:30,1')
        ->name('owner.events.floor-plan.update');
    Route::post('/dasbor-peserta/kejuaraan/{event}/berkas', [EventFileController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('owner.events.files.store');
    Route::get('/dasbor-peserta/kejuaraan/{event}/keuangan', [EventFinanceController::class, 'index'])->name('owner.events.finance.index');
    Route::get('/react/dasbor-peserta/kejuaraan/{event}/keuangan', [EventFinanceController::class, 'reactIndex'])->name('react.owner.events.finance.index');
    Route::post('/dasbor-peserta/kejuaraan/{event}/keuangan', [EventFinanceController::class, 'store'])->name('owner.events.finance.store');
    // Sengaja tanpa ->scopeBindings(): implicit binding akan mencari relasi
    // "transactions()" pada Event, sedangkan relasinya bernama
    // financeTransactions(). Kecocokan event_id dicek di controller.
    Route::patch('/dasbor-peserta/kejuaraan/{event}/keuangan/{transaction}', [EventFinanceController::class, 'update'])
        ->name('owner.events.finance.update');
    Route::delete('/dasbor-peserta/kejuaraan/{event}/keuangan/{transaction}', [EventFinanceController::class, 'destroy'])
        ->name('owner.events.finance.destroy');
    Route::get('/dasbor-peserta/kejuaraan/{event}/perlombaan/hari', [EventRaceDayController::class, 'show'])
        ->name('owner.events.race.day');
    Route::get('/react/dasbor-peserta/kejuaraan/{event}/perlombaan/hari', [EventRaceDayController::class, 'reactShow'])
        ->name('react.owner.events.race.day');
    Route::get('/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan', [EventRaceBracketController::class, 'show'])
        ->name('owner.events.race.bracket');
    Route::get('/react/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan', [EventRaceBracketController::class, 'reactShow'])
        ->name('react.owner.events.race.bracket');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan', [EventRaceBracketController::class, 'release'])
        ->name('owner.events.race.bracket.release');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan/pengaturan', [EventRaceBracketController::class, 'saveSettings'])
        ->name('owner.events.race.bracket.settings');
    Route::patch('/dasbor-peserta/kejuaraan/{event}/perlombaan/bagan/heat/{heat}', [EventRaceBracketController::class, 'executeHeat'])
        ->name('owner.events.race.bracket.heat.update');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/babak', [EventRaceDayController::class, 'buildHeats'])
        ->name('owner.events.race.heats.build');
    Route::delete('/dasbor-peserta/kejuaraan/{event}/perlombaan/babak', [EventRaceDayController::class, 'resetHeats'])
        ->name('owner.events.race.heats.reset');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/grup/{group}/siapkan', [EventRaceDayController::class, 'prepareGroup'])
        ->name('owner.events.race.group.prepare');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/tunda/{entry}', [EventRaceDayController::class, 'postpone'])
        ->name('owner.events.race.entry.postpone');
    Route::patch('/dasbor-peserta/kejuaraan/{event}/perlombaan/hasil/{heat}', [EventRaceDayController::class, 'updateHeat'])
        ->name('owner.events.race.heat.update');
    Route::post('/dasbor-peserta/kejuaraan/{event}/perlombaan/tahap', [EventRaceDayController::class, 'advance'])
        ->name('owner.events.race.advance');
    Route::get('/kejuaraan/{event}/urutan-lomba', [EventRaceOrderController::class, 'show'])
        ->name('events.race.order');
    Route::get('/react/kejuaraan/{event}/urutan-lomba', [EventRaceOrderController::class, 'reactShow'])
        ->name('react.events.race.order');
    Route::put('/kejuaraan/{event}/atlet/{registration}', [EventRegistrationManagementController::class, 'update'])
        ->scopeBindings()
        ->name('events.registrations.update');
    Route::post('/kejuaraan/{event}/atlet/{registration}/konfirmasi-pembayaran', [EventRegistrationManagementController::class, 'confirmPayment'])
        ->scopeBindings()
        ->name('events.registrations.payment.confirm');
    Route::get('/kejuaraan/{event}/atlet/{registration}/bukti', [EventRegistrationManagementController::class, 'proof'])
        ->scopeBindings()
        ->name('events.registrations.proof');
    Route::get('/direktori/daftar-atlet', [DirectoryController::class, 'createAthlete'])->name('directory.athletes.create');
    Route::post('/direktori/daftar-atlet', [DirectoryController::class, 'storeAthlete'])
        ->middleware('throttle:6,1')
        ->name('directory.athletes.store');
    Route::get('/react/direktori/daftar-atlet', [DirectoryController::class, 'reactCreateAthlete'])->name('react.directory.athletes.create');
    Route::post('/react/direktori/daftar-atlet', [DirectoryController::class, 'storeAthlete'])
        ->middleware('throttle:6,1')
        ->name('react.directory.athletes.store');
    Route::get('/direktori/klub/{club}/ubah', [DirectoryController::class, 'editClub'])->name('directory.clubs.edit');
    Route::patch('/direktori/klub/{club}', [DirectoryController::class, 'updateClub'])->name('directory.clubs.update');
    Route::get('/react/direktori/klub/{club}/ubah', [DirectoryController::class, 'reactEditClub'])->name('react.directory.clubs.edit');
    Route::patch('/react/direktori/klub/{club}', [DirectoryController::class, 'updateClub'])->name('react.directory.clubs.update');
    Route::get('/ajukan-event', [PublicEventApplicationController::class, 'form'])->name('event-applications.create');
    Route::post('/ajukan-event', [PublicEventApplicationController::class, 'store'])
        ->middleware('throttle:4,1')
        ->name('event-applications.store');
    Route::get('/react/ajukan-event', [PublicEventApplicationController::class, 'reactForm'])->name('react.event-applications.create');
    Route::post('/react/ajukan-event', [PublicEventApplicationController::class, 'store'])
        ->middleware('throttle:4,1')
        ->name('react.event-applications.store');
    Route::get('/react/ajukan-event/{event}', [PublicEventApplicationController::class, 'reactForm'])->name('react.event-applications.edit');
    Route::put('/react/ajukan-event/{event}', [PublicEventApplicationController::class, 'update'])
        ->middleware('throttle:4,1')
        ->name('react.event-applications.update');
    Route::get('/ajukan-event/{event}', [PublicEventApplicationController::class, 'form'])
        ->name('event-applications.edit');
    Route::put('/ajukan-event/{event}', [PublicEventApplicationController::class, 'update'])
        ->middleware('throttle:4,1')
        ->name('event-applications.update');
    Route::delete('/ajukan-event/{event}', [PublicEventApplicationController::class, 'destroy'])
        ->name('event-applications.destroy');
    Route::patch('/ajukan-event/{event}/pendaftaran', [PublicEventApplicationController::class, 'toggleRegistration'])
        ->name('event-applications.toggle-registration');
    Route::get('/lomba/{event}/daftar', [EventRegistrationController::class, 'create'])->name('events.registration.create');
    Route::post('/lomba/{event}/daftar', [EventRegistrationController::class, 'store'])
        ->middleware('throttle:8,1')
        ->name('events.registration.store');
    Route::get('/react/lomba/{event}/daftar', [EventRegistrationController::class, 'reactCreate'])->name('react.events.registration.create');
    Route::post('/react/lomba/{event}/daftar', [EventRegistrationController::class, 'store'])
        ->middleware('throttle:8,1')
        ->name('react.events.registration.store');
    Route::put('/lomba/{event}/atlet/{registration}', [EventRegistrationController::class, 'updateOwn'])
        ->scopeBindings()
        ->name('events.registration.update-own');
    Route::patch('/lomba/{event}/atlet/{registration}/mata-lomba', [EventRegistrationController::class, 'updateRaces'])
        ->scopeBindings()
        ->name('events.registration.races.update');
    Route::delete('/lomba/{event}/atlet/{registration}', [EventRegistrationController::class, 'destroyOwn'])
        ->scopeBindings()
        ->name('events.registration.destroy-own');
    Route::post('/lomba/{event}/atlet/{registration}/bukti', [EventRegistrationController::class, 'uploadProof'])
        ->scopeBindings()
        ->middleware('throttle:8,1')
        ->name('events.registration.proof.store');
    Route::post('/lomba/{event}/atlet/{registration}/konfirmasi-whatsapp', [EventRegistrationController::class, 'confirmViaWhatsapp'])
        ->scopeBindings()
        ->middleware('throttle:8,1')
        ->name('events.registration.whatsapp');
    Route::post('/lomba/{event}/atlet/{registration}/pembatalan-whatsapp', [EventRegistrationController::class, 'cancelViaWhatsapp'])
        ->scopeBindings()
        ->middleware('throttle:8,1')
        ->name('events.registration.cancellation.whatsapp');

    // API endpoint untuk resolusi kategori otomatis
    Route::post('/lomba/{event}/resolve-category', [EventRegistrationController::class, 'resolveCategory'])
        ->name('events.registration.resolve-category');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin'])->group(function () {
    $dashboardData = function (): array {
        $activeEvents = Event::query()
            ->where('status', 'approved')
            ->whereDate('end_date', '>=', today());
        $events = (clone $activeEvents)
            ->withCount('registrations')
            ->orderBy('start_date')
            ->get();
        $eventIds = (clone $activeEvents)->select('id')->pluck('id');

        return [
            'events' => $events,
            'activeEventCount' => (clone $activeEvents)->count(),
            'athleteCount' => EventRegistration::query()->whereIn('event_id', $eventIds)->count(),
            'clubCount' => EventRegistration::query()->whereIn('event_id', $eventIds)->whereNotNull('club_name')->distinct()->count('club_name'),
            'pendingApplicationCount' => Event::query()->where('status', 'pending')->whereNotNull('submitted_by')->count(),
        ];
    };

    Route::get('/', fn () => view('admin.dashboard', $dashboardData()))->name('dashboard');
    Route::get('/react', function () use ($dashboardData) {
        $data = $dashboardData();

        return view('react.admin-dashboard', [
            'reactAdminDashboardProps' => [
                'dateLabel' => now()->translatedFormat('l, d F Y'),
                'activeEventCount' => $data['activeEventCount'],
                'athleteCount' => $data['athleteCount'],
                'clubCount' => $data['clubCount'],
                'pendingApplicationCount' => $data['pendingApplicationCount'],
                'events' => $data['events']->map(fn (Event $event): array => [
                    'id' => $event->id,
                    'day' => $event->start_date->format('d'),
                    'month' => strtoupper($event->start_date->translatedFormat('M')),
                    'name' => $event->name,
                    'venue' => $event->venue,
                    'venueAddress' => $event->venue_address,
                    'raceCount' => count($event->races ?? []),
                    'registrationsCount' => $event->registrations_count,
                    'registrationClosed' => $event->registration_deadline && $event->registration_deadline->endOfDay()->isPast(),
                ])->values()->all(),
                'routes' => [
                    'guestDashboard' => route('guest.dashboard'),
                    'events' => route('events.index'),
                    'eventSubmissions' => route('admin.event-submissions.index'),
                    'license' => route('license'),
                ],
            ],
        ]);
    })->name('react.dashboard');
    Route::patch('/kejuaraan/{event}/pemilik', [EventOwnershipController::class, 'update'])
        ->name('events.ownership.update');
    Route::patch('/kejuaraan/{event}/pemilik/react', [EventOwnershipController::class, 'update'])
        ->name('events.ownership.react-update');
    Route::get('/pengajuan-event', [EventSubmissionController::class, 'index'])->name('event-submissions.index');
    Route::get('/pengajuan-event/react', [EventSubmissionController::class, 'reactIndex'])->name('react.event-submissions.index');
    Route::patch('/pengajuan-event/{event}/setujui', [EventSubmissionController::class, 'approve'])->name('event-submissions.approve');
    Route::patch('/pengajuan-event/{event}/tolak', [EventSubmissionController::class, 'reject'])->name('event-submissions.reject');
    Route::get('/sponsor', [AdminSponsorController::class, 'index'])->name('sponsors.index');
    Route::get('/sponsor/react', [AdminSponsorController::class, 'reactIndex'])->name('react.sponsors.index');
    Route::post('/sponsor/{sponsor}/setujui', [AdminSponsorController::class, 'approve'])->name('sponsors.approve');
    Route::post('/sponsor/{sponsor}/tolak', [AdminSponsorController::class, 'reject'])->name('sponsors.reject');
    Route::get('/akun', [UserController::class, 'index'])->name('accounts.index');
    Route::get('/akun/react', [UserController::class, 'reactIndex'])->name('react.accounts.index');
    Route::get('/akun/buat', [UserController::class, 'form'])->name('accounts.create');
    Route::get('/akun/buat/react', fn () => app(UserController::class)->reactForm())->name('react.accounts.create');
    Route::post('/akun', [UserController::class, 'store'])->name('accounts.store');
    Route::get('/akun/{user}/edit', [UserController::class, 'form'])->name('accounts.edit');
    Route::get('/akun/{user}/edit/react', fn (User $user) => app(UserController::class)->reactForm($user))->name('react.accounts.edit');
    Route::put('/akun/{user}', [UserController::class, 'update'])->name('accounts.update');
    Route::post('/akun/{user}/kirim-verifikasi', [UserController::class, 'resendVerification'])
        ->middleware('throttle:6,1')
        ->name('accounts.verification.resend');
    Route::post('/akun/{user}/verifikasi-manual', [UserController::class, 'verifyEmail'])
        ->name('accounts.verification.verify');
    Route::get('/pengaturan/tema', [ThemeSettingController::class, 'edit'])->name('settings.theme.edit');
    Route::get('/pengaturan/tema/react', [ThemeSettingController::class, 'reactEdit'])->name('react.settings.theme.edit');
    Route::patch('/pengaturan/tema', [ThemeSettingController::class, 'update'])->name('settings.theme.update');
    Route::get('/data/backup', [DataManagementController::class, 'backup'])->name('data.backup');
    Route::post('/data/backup', [DataManagementController::class, 'createBackup'])->name('data.backup.create');
    Route::post('/data/restore', [DataManagementController::class, 'restore'])->name('data.restore');
    Route::post('/data/backup/hapus', [DataManagementController::class, 'destroyBackup'])->name('data.backup.destroy');
    Route::get('/data/hapus', [DataManagementController::class, 'delete'])->name('data.delete');
    Route::post('/data/hapus/konfirmasi', [DataManagementController::class, 'reviewDeletion'])->name('data.delete.review');
    Route::post('/data/hapus', [DataManagementController::class, 'destroySelected'])->name('data.delete.destroy');
    // Cetak sertifikat/piagam (khusus admin; tidak mengubah data, hanya membaca pendaftaran).
    Route::get('/sertifikat', [CertificateController::class, 'index'])->name('certificates.index');
    Route::get('/sertifikat/react', [CertificateController::class, 'reactIndex'])->name('react.certificates.index');
    Route::get('/sertifikat/cetak', [CertificateController::class, 'print'])->name('certificates.print');
    Route::post('/sertifikat/cetak', [CertificateController::class, 'print'])->name('certificates.print.process');
    Route::post('/sertifikat/latar', [CertificateBackgroundController::class, 'store'])->name('certificates.backgrounds.store');
    Route::delete('/sertifikat/latar/{certificateBackground}', [CertificateBackgroundController::class, 'destroy'])
        ->name('certificates.backgrounds.destroy');
    Route::get('/sertifikat/canva/connect', [CanvaCertificateController::class, 'connect'])->name('certificates.canva.connect');
    Route::get('/sertifikat/canva/callback', [CanvaCertificateController::class, 'callback'])->name('certificates.canva.callback');
    Route::get('/sertifikat/canva/templates', [CanvaCertificateController::class, 'templates'])->name('certificates.canva.templates');
    Route::post('/sertifikat/canva/template', [CanvaCertificateController::class, 'selectTemplate'])->name('certificates.canva.template');
});

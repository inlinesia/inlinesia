<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateEventRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationFinancialEntry;
use App\Models\Sponsor;
use App\Models\User;
use App\Notifications\CancellationRequestedNotification;
use App\Services\AssignBibNumber;
use App\Services\CategoryFeeCalculator;
use App\Services\RaceDaySchedule;
use App\Services\ReconcileRegistrationFee;
use App\Services\RegistrationIdentity;
use App\Services\ResolveEventRegistrationCategory;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventRegistrationManagementController extends Controller
{
    /**
     * Kolom daftar peserta yang boleh dipakai untuk sortir. Nilai array adalah
     * nama kolom di database, jadi tidak ada nilai dari pengguna yang masuk
     * langsung ke orderBy().
     */
    private const ROSTER_SORTABLE_COLUMNS = [
        'nomor' => 'id',
        'bib' => 'bib_number',
        'nama' => 'participant_name',
        'panggilan' => 'nickname',
        'email' => 'email',
        'identitas' => 'nik',
        'lahir' => 'date_of_birth',
        'gender' => 'gender',
        'domisili' => 'address',
        'kontak' => 'whatsapp',
        'wali' => 'guardian_name',
        'klub' => 'club_name',
        'kategori' => 'category',
        'mata-lomba' => 'races',
        'tahun' => 'birth_year',
        'pembayaran' => 'payment_status',
        'status' => 'status',
        'biaya' => 'fee_total',
    ];

    /**
     * Kolom yang boleh diurutkan peserta pada roster publik. Kolom pribadi
     * seperti email, NIK, alamat, dan wali tidak boleh dipakai untuk menebak
     * urutan data yang tidak ditampilkan.
     */
    private const PUBLIC_ROSTER_SORTABLE_COLUMNS = [
        'bib',
        'nama',
        'gender',
        'kategori',
        'mata-lomba',
        'klub',
    ];

    /**
     * Baris per halaman daftar peserta.
     *
     * Dibatasi 50 supaya satu halaman muat di kertas A4 ketika dicetak,
     * tanpa memotong satu peserta di tengah halaman.
     */
    private const ROSTER_PER_PAGE = 50;

    public function index(Request $request, Event $event, RaceDaySchedule $raceDaySchedule): View
    {
        $canManage = $this->canManage($request, $event);

        if (! $canManage && ! $event->isParticipantListReleased()) {
            return view('verified.events.participants.notice', ['event' => $event]);
        }

        return view('verified.events.participants.index', $this->rosterData($request, $event, $raceDaySchedule, $canManage));
    }

    /**
     * Daftar peserta versi React: data dan filter sama dengan versi Blade,
     * sedangkan aksi kelola (ubah data, konfirmasi pembayaran, review
     * perubahan/pembatalan, cetak/PDF) tetap lewat halaman/alur Laravel.
     */
    public function reactIndex(Request $request, Event $event, RaceDaySchedule $raceDaySchedule): View
    {
        $canManage = $this->canManage($request, $event);

        if (! $canManage && ! $event->isParticipantListReleased()) {
            return view('react.participants-notice', [
                'reactParticipantsNoticeProps' => [
                    'event' => [
                        'id' => $event->id,
                        'name' => $event->name,
                    ],
                    'routes' => [
                        'dashboard' => route('guest.dashboard'),
                        'events' => route('events.index'),
                        'back' => $canManage ? route('guest.dashboard') : route('events.index'),
                    ],
                ],
            ]);
        }

        $data = $this->rosterData($request, $event, $raceDaySchedule, $canManage);
        $registrations = $data['registrations'];
        $isFree = (bool) $event->is_free;

        return view('react.participants', [
            'reactParticipantsProps' => [
                'event' => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                    'venue' => $event->venue,
                    'isFree' => $isFree,
                ],
                'canManage' => $canManage,
                'groupByCategory' => (bool) $data['groupByCategory'],
                'raceColumns' => $data['raceColumns'],
                'filters' => $data['filters'],
                'filterOptions' => $data['filterOptions'],
                'sort' => $data['sort'],
                'rosterQuery' => $data['rosterQuery'],
                'total' => $registrations->total(),
                'pagination' => [
                    'currentPage' => $registrations->currentPage(),
                    'lastPage' => $registrations->lastPage(),
                    'previousUrl' => $registrations->previousPageUrl(),
                    'nextUrl' => $registrations->nextPageUrl(),
                ],
                'registrations' => collect($registrations->items())->map(function (EventRegistration $registration) use ($event, $canManage, $isFree): array {
                    $profileChanges = $canManage && $registration->participant_change_status === 'pending'
                        ? $registration->participant_change_request
                        : null;

                    return [
                        'id' => $registration->id,
                        'number' => $registration->id,
                        'bib' => $registration->bib_number ?: null,
                        'participantName' => $registration->participant_name,
                        'nickname' => $registration->nickname ?: null,
                        'email' => $canManage ? $registration->user?->email : null,
                        'isForeignNational' => $canManage ? $registration->isForeignNational() : false,
                        'identity' => $canManage ? $registration->maskedIdentity() : null,
                        'nationality' => $canManage ? $registration->nationality : null,
                        'dateOfBirth' => $canManage ? ($registration->date_of_birth?->format('d/m/Y') ?: null) : null,
                        'genderLabel' => $registration->gender === 'male' ? 'Laki-laki' : ($registration->gender === 'female' ? 'Perempuan' : '—'),
                        'address' => $canManage ? ($registration->address ?: null) : null,
                        'whatsapp' => $canManage ? $registration->whatsapp : null,
                        'whatsappUrl' => $canManage && $registration->whatsapp
                            ? 'https://wa.me/'.preg_replace('/\D+/', '', preg_replace('/^0/', '62', $registration->whatsapp))
                            : null,
                        'guardianName' => $canManage ? ($registration->guardian_name ?: null) : null,
                        'clubName' => $registration->club_name ?: 'Mandiri',
                        'category' => $registration->category ?: null,
                        'races' => array_values($registration->races ?? []),
                        'birthYear' => $canManage ? $registration->birth_year : null,
                        'paymentStatus' => $canManage ? $registration->payment_status : null,
                        'paymentLabel' => $canManage ? match ($registration->payment_status) {
                            'pending' => 'Menunggu konfirmasi',
                            'paid' => $isFree ? 'Dikonfirmasi' : 'Terbayar',
                            default => 'Belum bayar',
                        } : null,
                        'paymentChannel' => $canManage && $registration->payment_channel ? ucfirst($registration->payment_channel) : null,
                        'proofUrl' => $canManage && $registration->payment_proof_path
                            ? route('events.registrations.proof', [$event, $registration])
                            : null,
                        'status' => $canManage ? $registration->status : null,
                        'statusLabel' => $canManage ? match ($registration->status) {
                            'pending' => 'Menunggu',
                            'approved' => 'Diterima',
                            'rejected' => 'Perlu ditinjau',
                            default => ucfirst((string) $registration->status),
                        } : null,
                        'feeTotal' => $canManage && $registration->fee_total !== null ? $registration->fee_total : null,
                        'feeLabel' => $canManage && $registration->fee_total !== null
                            ? CategoryFeeCalculator::rupiah($registration->fee_total)
                            : ($canManage ? ($registration->category ? 'Belum ada harga' : 'Menunggu KU') : null),
                        'feeExtraTotal' => $canManage && ($registration->fee_breakdown['extra_race_total'] ?? 0) > 0
                            ? CategoryFeeCalculator::rupiah($registration->fee_breakdown['extra_race_total']) : null,
                        'feeOutsideTotal' => $canManage && ($registration->fee_breakdown['outside_race_total'] ?? 0) > 0
                            ? CategoryFeeCalculator::rupiah($registration->fee_breakdown['outside_race_total']) : null,
                        'feeDiscountTotal' => $canManage && ($registration->fee_breakdown['discount_total'] ?? 0) > 0
                            ? CategoryFeeCalculator::rupiah($registration->fee_breakdown['discount_total']) : null,
                        'amountPaid' => $canManage ? $registration->amountPaid() : 0,
                        'amountDue' => $canManage ? $registration->amountDue() : 0,
                        'participantChangeStatus' => $canManage ? $registration->participant_change_status : null,
                        'profileChanges' => $profileChanges === null ? null : [
                            'participantName' => $profileChanges['participant_name'] ?? '—',
                            'gender' => ($profileChanges['gender'] ?? '') === 'male' ? 'Laki-laki' : 'Perempuan',
                            'dateOfBirth' => $profileChanges['date_of_birth'] ?? '—',
                            'races' => implode(', ', $profileChanges['races'] ?? []),
                        ],
                        'cancellationStatus' => $canManage ? $registration->cancellation_status : null,
                        'refundAmount' => $canManage ? $registration->refund_amount : 0,
                        'refundLabel' => $canManage && $registration->refund_amount > 0
                            ? CategoryFeeCalculator::rupiah($registration->refund_amount) : null,
                        'changeReviewUrl' => $canManage ? route('events.registrations.changes.review', [$event, $registration]) : null,
                        'cancellationReviewUrl' => $canManage ? route('events.registrations.cancellations.review', [$event, $registration]) : null,
                        'paymentConfirmUrl' => $canManage ? route('events.registrations.payment.confirm', [$event, $registration]) : null,
                        'paymentPricingChoice' => $canManage ? ($data['pricingChoices'][$registration->id] ?? null) : null,
                        'editUrl' => $canManage ? route('events.registrations.index', $event).'#peserta-'.$registration->id : null,
                        'updateUrl' => $canManage ? route('events.registrations.update', [$event, $registration]) : null,
                        'edit' => $canManage ? [
                            'isForeignNational' => $registration->isForeignNational(),
                            'nik' => $registration->nik,
                            'passportNumber' => $registration->passport_number,
                            'nationality' => $registration->nationality,
                            'participantName' => $registration->participant_name,
                            'nickname' => $registration->nickname,
                            'gender' => (string) $registration->gender,
                            'dateOfBirth' => $registration->date_of_birth?->format('Y-m-d') ?? '',
                            'guardianName' => $registration->guardian_name,
                            'whatsapp' => $registration->whatsapp,
                            'clubName' => $registration->club_name,
                            'address' => $registration->address,
                            'races' => array_values($registration->races ?? []),
                            'status' => (string) $registration->status,
                        ] : null,
                    ];
                })->values()->all(),
                'publication' => $canManage && $event->status === 'approved' ? [
                    'url' => route('events.registrations.publish', $event),
                    'released' => $event->isParticipantListReleased(),
                    'registrationClosed' => $event->registrationClosed(),
                    'label' => $event->isParticipantListReleased() ? 'Tarik rilis daftar' : 'Rilis daftar peserta',
                ] : null,
                'exportUrl' => route('events.registrations.export', $event),
                'races' => array_values($event->races ?? []),
                'raceOrderUrl' => $canManage ? route('events.registrations.race-order.update', $event) : null,
                'raceOrder' => $canManage ? collect($data['raceOrder'])->map(fn (array $item): array => [
                    'key' => $item['key'],
                    'category' => $item['category'],
                    'gender' => $item['gender'],
                    'genderLabel' => $item['gender_label'],
                    'race' => $item['race'],
                    'raceLabel' => $item['race_label'],
                    'count' => $item['count'],
                    'bracketUrl' => $item['race'] !== ''
                        ? route('owner.events.race.bracket', [
                            'event' => $event,
                            'kategori' => $item['category'],
                            'mata_lomba' => $item['race'],
                            'gender' => $item['gender'],
                        ])
                        : null,
                ])->values()->all() : [],
                'paidWithoutCategory' => $canManage ? (int) $data['paidWithoutCategory'] : 0,
                'editBaseUrl' => route('events.registrations.index', $event),
                'statusMessage' => session('status'),
                'validationErrors' => session('errors')?->getBag('default')->all() ?? [],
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
                    'name' => $request->user()->name,
                    'role' => $request->user()->role,
                    'isAdmin' => $request->user()->isAdmin(),
                    'hasVerifiedEmail' => $request->user()->hasVerifiedEmail(),
                    'canManageEvents' => true,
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
                    'reactIndex' => route('react.events.registrations.index', $event),
                    'bladeIndex' => route('events.registrations.index', $event),
                ],
            ],
        ]);
    }

    /**
     * Data daftar peserta yang dipakai bersama oleh tampilan Blade dan React.
     *
     * @return array<string, mixed>
     */
    private function rosterData(Request $request, Event $event, RaceDaySchedule $raceDaySchedule, bool $canManage): array
    {

        $paidWithoutCategory = 0;
        $filterOptions = [];
        $raceColumns = $this->rosterRaceColumns($event);
        $raceOrder = $raceDaySchedule->entries($event);
        $rosterQuery = collect($request->query())->except(['page', 'event'])->all();

        if ($canManage) {
            $filters = $this->rosterFilters($request);
            $sort = $this->rosterSort($request, array_keys(self::ROSTER_SORTABLE_COLUMNS), $raceColumns);
            $groupByCategory = $request->boolean('group', '1');

            $registrationsQuery = $event->registrations()
                ->with(['user:id,name,email', 'financialEntries'])
                ->when($filters['q'] !== '', function ($query) use ($filters): void {
                    $term = '%'.$filters['q'].'%';
                    $query->where(function ($inner) use ($term): void {
                        $inner->where('participant_name', 'like', $term)
                            ->orWhere('nickname', 'like', $term)
                            ->orWhere('club_name', 'like', $term)
                            ->orWhere('whatsapp', 'like', $term)
                            ->orWhereHas('user', function ($user) use ($term): void {
                                $user->where('name', 'like', $term)
                                    ->orWhere('email', 'like', $term);
                            });
                    });
                })
                ->when($filters['category'] !== '', fn ($query) => $filters['category'] === '__none__'
                    ? $query->whereNull('category')
                    : $query->where('category', $filters['category']))
                ->when($filters['race'] !== '', fn ($query) => $query->where('races', 'like', '%"'.$filters['race'].'"%'))
                ->when($filters['birth_year'] !== '', fn ($query) => $query->where('birth_year', (int) $filters['birth_year']))
                ->when($filters['gender'] !== '', fn ($query) => $query->where('gender', $filters['gender']))
                ->when($filters['payment'] !== '', fn ($query) => $query->where('payment_status', $filters['payment']))
                ->when($filters['status'] !== '', fn ($query) => $query->where('status', $filters['status']));

            // Pengelompokan menuntut urutan kategori, jadi urut kategori
            // ditulis lebih dulu dan pilihan sort hanya berlaku di dalam
            // masing-masing kategori.
            if ($groupByCategory) {
                $registrationsQuery
                    ->orderByRaw('category IS NULL')
                    ->orderBy('category');
            }

            $this->applyRosterSort($registrationsQuery, $sort);

            $registrations = $registrationsQuery
                ->orderBy('id')
                ->paginate(self::ROSTER_PER_PAGE)
                ->withQueryString();

            $paidWithoutCategory = $event->registrations()
                ->where('payment_status', 'paid')
                ->whereNull('category')
                ->count();

            $filterOptions = [
                'categories' => $event->registrations()
                    ->whereNotNull('category')
                    ->distinct()
                    ->orderBy('category')
                    ->pluck('category')
                    ->all(),
                'races' => $event->races ?? [],
                'birth_years' => $event->registrations()
                    ->whereNotNull('birth_year')
                    ->distinct()
                    ->orderByDesc('birth_year')
                    ->pluck('birth_year')
                    ->all(),
                'payments' => ['unpaid' => 'Belum bayar', 'pending' => 'Menunggu konfirmasi', 'paid' => 'Terbayar'],
                'statuses' => ['pending' => 'Menunggu', 'approved' => 'Diterima', 'rejected' => 'Perlu ditinjau'],
                'genders' => ['male' => 'Laki-laki', 'female' => 'Perempuan'],
            ];
        } else {
            // Peserta biasa tetap boleh menyaring daftar yang sudah dirilis,
            // tetapi hanya pada kolom yang memang ditampilkan: kategori, mata
            // lomba, dan gender. Kolom pembayaran dan status tidak dipakai
            // untuk menyaring karena tidak ditampilkan kepada mereka.
            $filters = [
                'q' => trim((string) $request->query('q', '')),
                'category' => (string) $request->query('category', ''),
                'race' => (string) $request->query('race', ''),
                'gender' => (string) $request->query('gender', ''),
                'birth_year' => '',
                'payment' => '',
                'status' => '',
            ];
            $sort = $this->rosterSort($request, self::PUBLIC_ROSTER_SORTABLE_COLUMNS, $raceColumns);
            $groupByCategory = true;

            // Pencarian dibatasi pada nama dan klub supaya data pribadi
            // tidak bisa ditebak lewat kotak cari.
            $registrationsQuery = $event->registrations()
                ->where('payment_status', 'paid')
                ->where(function ($query): void {
                    $query->whereNull('cancellation_status')
                        ->orWhere('cancellation_status', '!=', 'approved');
                })
                ->when($filters['q'] !== '', function ($query) use ($filters): void {
                    $term = '%'.$filters['q'].'%';
                    $query->where(function ($inner) use ($term): void {
                        $inner->where('participant_name', 'like', $term)
                            ->orWhere('club_name', 'like', $term);
                    });
                })
                ->when($filters['category'] !== '', fn ($query) => $filters['category'] === '__none__'
                    ? $query->whereNull('category')
                    : $query->where('category', $filters['category']))
                ->when($filters['race'] !== '', fn ($query) => $query->where('races', 'like', '%"'.$filters['race'].'"%'))
                ->when($filters['gender'] !== '', fn ($query) => $query->where('gender', $filters['gender']))
                // fee_total tidak ikut dipilih: biaya bukan konsumsi peserta.
                ->select(['id', 'event_id', 'participant_name', 'club_name', 'category', 'races', 'gender', 'bib_number'])
                ->orderByRaw('category IS NULL')
                ->orderBy('category');

            $this->applyRosterSort($registrationsQuery, $sort);

            $registrations = $registrationsQuery
                ->orderBy('id')
                ->paginate(self::ROSTER_PER_PAGE)
                ->withQueryString();

            $filterOptions = [
                'categories' => $event->registrations()
                    ->whereNotNull('category')
                    ->distinct()
                    ->orderBy('category')
                    ->pluck('category')
                    ->all(),
                'races' => $event->races ?? [],
                'genders' => ['male' => 'Laki-laki', 'female' => 'Perempuan'],
            ];
        }

        return [
            'event' => $event,
            'registrations' => $registrations,
            'canManage' => $canManage,
            'raceOrder' => $raceOrder,
            'paidWithoutCategory' => $paidWithoutCategory,
            'filters' => $filters,
            'filterOptions' => $filterOptions,
            'sort' => $sort,
            'groupByCategory' => $groupByCategory,
            'raceColumns' => $raceColumns,
            'rosterQuery' => $rosterQuery,
            'pricingChoices' => $this->paymentPricingChoices($event, $registrations),
        ];
    }

    /**
     * Seluruh daftar peserta untuk disimpan sebagai PDF lewat dialog cetak
     * browser.
     *
     * Berbeda dengan daftar di layar, halaman ini tidak dipaginasi: semua
     * peserta ikut terbuka. Halaman ini juga tidak terikat ukuran A4 — lebar
     * kertasnya dihitung sendiri dari lebar tabel di sisi klien, sehingga
     * kolom apa pun tidak pernah terpotong. Karena itu tombol "Export PDF"
     * mengarah ke sini, sementara tombol "Cetak A4" tetap memakai daftar
     * biasa yang sudah dirapatkan ke kolom inti.
     */
    public function export(Request $request, Event $event): View
    {
        $canManage = $this->canManage($request, $event);

        if (! $canManage && ! $event->isParticipantListReleased()) {
            return view('verified.events.participants.notice', ['event' => $event]);
        }

        $selectedColumns = collect($request->query('columns', []))
            ->filter(fn ($column): bool => is_string($column) && preg_match('/^[a-z0-9-]+$/', $column) === 1)
            ->unique()
            ->values()
            ->all();
        $printNow = $request->boolean('print');

        $registrations = $event->registrations()
            ->with(['user:id,name,email'])
            // Peserta biasa hanya melihat daftar yang sudah dirilis dan sudah
            // dibayar; pengelola melihat semuanya.
            ->unless($canManage, function ($query): void {
                $query->where('payment_status', 'paid')
                    ->where(function ($inner): void {
                        $inner->whereNull('cancellation_status')
                            ->orWhere('cancellation_status', '!=', 'approved');
                    });
            })
            ->orderByRaw('category IS NULL')
            ->orderBy('category')
            ->orderBy('participant_name')
            ->get();

        return view('verified.events.participants.export', [
            'event' => $event,
            'registrations' => $registrations,
            'canManage' => $canManage,
            'selectedColumns' => $selectedColumns,
            'printNow' => $printNow,
            'categories' => $registrations
                ->map(fn (EventRegistration $registration) => (string) $registration->category)
                ->unique()
                ->values()
                ->all(),
        ]);
    }

    /**
     * Kandidat harga untuk setiap peserta yang menunggu konfirmasi.
     *
     * Pengelola memilih sendiri harga mana yang dipakai ketika mengonfirmasi
     * lewat WhatsApp, jadi pilihan priced perlu menampilkan nominalnya supaya
     * tidak perlu menghitung ulang di kepala.
     *
     * @param  LengthAwarePaginator<int, EventRegistration>  $registrations
     * @return array<int, array{registration: int, locked: ?int, current: ?int, expires_on: ?string}>
     */
    private function paymentPricingChoices(Event $event, $registrations): array
    {
        $calculator = app(CategoryFeeCalculator::class);
        $choices = [];

        foreach ($registrations as $registration) {
            if ($registration->payment_status !== 'pending' || ! $registration->category) {
                continue;
            }

            $locked = $calculator->breakdownForPayment($event, $registration, null, 'registration');
            $current = $calculator->breakdownForPayment($event, $registration, null, 'current');

            $choices[$registration->id] = [
                'registration' => $registration->id,
                'locked' => $locked === [] ? null : $locked['total'],
                'current' => $current === [] ? null : $current['total'],
                'expires_on' => $locked['pricing_lock_expires_on'] ?? null,
            ];
        }

        return $choices;
    }

    /**
     * @return array{q: string, category: string, race: string, birth_year: string, gender: string, payment: string, status: string}
     */
    private function rosterFilters(Request $request): array
    {
        return [
            'q' => trim((string) $request->query('q', '')),
            'category' => (string) $request->query('category', ''),
            'race' => (string) $request->query('race', ''),
            'birth_year' => (string) $request->query('birth_year', ''),
            'gender' => (string) $request->query('gender', ''),
            'payment' => (string) $request->query('payment', ''),
            'status' => (string) $request->query('status', ''),
        ];
    }

    /**
     * @param  list<string>  $allowedKeys
     * @param  list<string>  $raceColumns
     * @return array{key: string, column: string, race: ?string, direction: string}
     */
    private function rosterSort(Request $request, array $allowedKeys, array $raceColumns): array
    {
        $key = (string) $request->query('sort', 'nama');
        $race = null;

        if (str_starts_with($key, 'race:')) {
            $race = substr($key, 5);

            if (! in_array($race, $raceColumns, true)) {
                $key = 'nama';
                $race = null;
            }
        } elseif (! array_key_exists($key, self::ROSTER_SORTABLE_COLUMNS) || ! in_array($key, $allowedKeys, true)) {
            $key = 'nama';
        }

        return [
            'key' => $key,
            'column' => $race === null ? self::ROSTER_SORTABLE_COLUMNS[$key] : 'races',
            'race' => $race,
            'direction' => strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc',
        ];
    }

    /**
     * Semua mata lomba yang perlu tampil sebagai kolom centang. Urutan event
     * dipertahankan, lalu ditambah mata lomba lain yang sudah dipilih atlet.
     *
     * @return list<string>
     */
    private function rosterRaceColumns(Event $event): array
    {
        $registrationRaces = $event->registrations()
            ->pluck('races')
            ->flatMap(function ($races): array {
                if (is_string($races)) {
                    $races = json_decode($races, true);
                }

                return is_array($races) ? $races : [];
            });

        return collect($event->races ?? [])
            ->merge($registrationRaces)
            ->filter(fn ($race): bool => is_string($race) && trim($race) !== '')
            ->map(fn (string $race): string => trim($race))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array{key: string, column: string, race: ?string, direction: string}  $sort
     */
    private function applyRosterSort(Builder|Relation $query, array $sort): void
    {
        if ($sort['race'] !== null) {
            $query->orderByRaw(
                'races LIKE ? '.$sort['direction'],
                ['%"'.$sort['race'].'"%'],
            );

            return;
        }

        if ($sort['key'] === 'email') {
            $query->orderBy(
                User::query()
                    ->select('email')
                    ->whereColumn('users.id', 'event_registrations.user_id'),
                $sort['direction'],
            );

            return;
        }

        $query->orderBy($sort['column'], $sort['direction']);
    }

    /**
     * Bagi kategori seluruh peserta yang pembayarannya sudah terkonfirmasi.
     *
     * Dipakai pengelola sebelum melepas daftar peserta ke publik, supaya
     * tidak ada peserta yang tayang tanpa kategori.
     */
    /**
     * Simpan urutan blok KU + gender + mata lomba sebagai jadwal hari lomba.
     * Blok paling atas dilombakan lebih dulu.
     */
    public function saveRaceOrder(Request $request, Event $event, RaceDaySchedule $raceDaySchedule): RedirectResponse
    {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($event->status === 'approved', 409, 'Urutan perlombaan hanya dapat disimpan untuk event yang disetujui.');

        $validated = $request->validate([
            'order' => ['required', 'array', 'min:1'],
            'order.*.category' => ['required', 'string', 'max:120'],
            'order.*.gender' => ['present', 'nullable', 'string', Rule::in(['male', 'female', ''])],
            'order.*.race' => ['present', 'nullable', 'string', 'max:120'],
        ]);

        $entries = collect($raceDaySchedule->entries($event))->keyBy('key');
        $seen = [];
        $order = [];

        foreach (array_values($validated['order']) as $item) {
            $gender = (string) ($item['gender'] ?? '');
            $race = (string) ($item['race'] ?? '');
            $key = RaceDaySchedule::key($item['category'], $gender, $race);

            if (! $entries->has($key)) {
                throw ValidationException::withMessages([
                    'order' => 'Daftar urutan berisi blok yang tidak lagi tersedia. Muat ulang halaman lalu coba lagi.',
                ]);
            }

            if (isset($seen[$key])) {
                throw ValidationException::withMessages([
                    'order' => 'Ada blok yang muncul lebih dari sekali di daftar urutan.',
                ]);
            }

            $seen[$key] = true;
            $order[] = [
                'category' => $item['category'],
                'gender' => $gender,
                'race' => $race,
            ];
        }

        // Peserta yang baru masuk setelah halaman dibuka tetap ikut tersimpan
        // di bagian akhir, bukan hilang dari jadwal.
        foreach ($entries as $key => $entry) {
            if (! isset($seen[$key])) {
                $order[] = [
                    'category' => $entry['category'],
                    'gender' => $entry['gender'],
                    'race' => $entry['race'],
                ];
            }
        }

        $raceDaySchedule->save($event, $order);

        return redirect()
            ->route('events.registrations.index', $event)
            ->with('status', 'Urutan perlombaan tersimpan.');
    }

    public function publish(Request $request, Event $event): RedirectResponse
    {
        abort_unless($this->canPublish($request, $event), 403);
        abort_unless($event->status === 'approved', 409, 'Daftar peserta hanya dapat dirilis setelah event disetujui.');

        $validated = $request->validate([
            'participants_published' => ['required', 'boolean'],
        ]);

        $released = (bool) $validated['participants_published'];
        $event->releaseParticipantList($released);

        return redirect()->route('events.registrations.index', $event)
            ->with('status', $released
                ? 'Daftar peserta berhasil dirilis untuk akun terverifikasi.'
                : 'Daftar peserta tidak lagi dapat dilihat oleh akun lain.');
    }

    public function update(
        UpdateEventRegistrationRequest $request,
        Event $event,
        EventRegistration $registration,
        ResolveEventRegistrationCategory $categoryResolver,
        CategoryFeeCalculator $feeCalculator,
        ReconcileRegistrationFee $feeReconciler,
    ): RedirectResponse {
        $validated = $request->validated();
        $category = null;
        if ($registration->payment_status === 'paid') {
            $eligibleCategories = $categoryResolver->eligibleCategories(
                $event,
                $validated['date_of_birth'],
                $validated['gender'],
            );
            $category = $categoryResolver->matchingCategory(
                $event,
                $validated['date_of_birth'],
                $validated['gender'],
                $validated['races'],
            );

            if (! $category) {
                $field = $eligibleCategories->isEmpty() ? 'date_of_birth' : 'races';
                $message = $eligibleCategories->isEmpty()
                    ? 'Tanggal lahir dan gender atlet tidak memenuhi aturan kategori kejuaraan.'
                    : 'Mata lomba yang dipilih tidak tersedia untuk kategori atlet berdasarkan tanggal lahir dan gender.';

                throw ValidationException::withMessages([$field => $message]);
            }
        }

        $identityService = app(RegistrationIdentity::class);
        $identity = $identityService->normalize($validated);
        $identityService->ensureNotDuplicate($event, $registration->user_id, $identity, $registration->id);

        DB::transaction(function () use ($registration, $validated, $identity, $category, $event, $feeCalculator, $request, $feeReconciler): void {
            $registration = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();
            $wasPaid = $registration->payment_status === 'paid';
            if ($wasPaid) {
                $feeReconciler->preserveHistoricalPayment($registration);
            }

            $registration->update([
                ...$validated,
                ...$identity,
                'birth_year' => (int) substr($validated['date_of_birth'], 0, 4),
                'category' => $category['name'] ?? null,
                'races' => array_values($validated['races']),
            ]);
            $feeCalculator->sync($event, $registration);

            if ($wasPaid) {
                $feeReconciler->reconcile($event, $registration, $request->user()->id);
            } else {
                $registration->save();
            }
        });

        return redirect()
            ->route('events.registrations.index', $event)
            ->with('status', "Data atlet {$registration->participant_name} berhasil diperbarui.");
    }

    public function confirmPayment(
        Request $request,
        Event $event,
        EventRegistration $registration,
        ResolveEventRegistrationCategory $categoryResolver,
        CategoryFeeCalculator $feeCalculator,
        ReconcileRegistrationFee $feeReconciler,
    ): RedirectResponse {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($event->status === 'approved', 409, 'Pembayaran hanya dapat dikonfirmasi untuk event yang disetujui.');
        abort_if(in_array($registration->cancellation_status, ['pending', 'approved'], true), 409, 'Pendaftaran yang sedang atau sudah dibatalkan tidak dapat dikonfirmasi.');

        DB::transaction(function () use ($event, $registration, $categoryResolver, $feeCalculator, $request): void {
            $registration = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_if(in_array($registration->cancellation_status, ['pending', 'approved'], true), 409, 'Pendaftaran yang sedang atau sudah dibatalkan tidak dapat dikonfirmasi.');

            abort_unless($registration->payment_status === 'pending', 409, 'Pendaftaran ini belum menunggu konfirmasi pembayaran.');

            $validated = $request->validate([
                'pricing_basis' => ['sometimes', 'required', Rule::in(['auto', 'registration', 'current', 'manual'])],
                'manual_fee' => ['nullable', 'required_if:pricing_basis,manual', 'integer', 'min:0'],
                'paid_amount' => ['sometimes', 'nullable', 'integer', 'min:0'],
            ]);

            if ($event->is_free) {
                abort_unless($registration->payment_channel === 'whatsapp', 409, 'Konfirmasi pendaftaran gratis harus dimulai melalui WhatsApp.');
            } else {
                abort_unless(
                    $registration->payment_proof_path || $registration->payment_channel === 'whatsapp',
                    409,
                    'Peserta belum mengirim bukti atau konfirmasi pembayaran.',
                );
            }

            if (! $registration->date_of_birth || ! $registration->gender || empty($registration->races)) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Data tanggal lahir, gender, dan mata lomba peserta harus lengkap sebelum konfirmasi.',
                ]);
            }

            $match = $categoryResolver->bestMatch(
                $event,
                $registration->date_of_birth->format('Y-m-d'),
                $registration->gender,
                $registration->races,
            );

            if (! $match) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Data peserta tidak sesuai dengan kategori dan mata lomba event. Periksa data peserta sebelum konfirmasi.',
                ]);
            }

            $category = $match['rule'];

            $registration->update([
                'category' => $category['name'],
            ]);

            // Pengelola memilih harga mana yang dipakai. Default-nya otomatis:
            // harga daftar selama masih berlaku, lalu tarif periode berjalan
            // bila sudah lewat. Pengelola bisa memaksa harga daftar untuk
            // peserta yang telat sebagai kebijakan baik, atau sebaliknya
            // memaksa harga periode berjalan untuk menagih kekurangan.
            $basis = $validated['pricing_basis'] ?? 'auto';
            $breakdown = $feeCalculator->breakdownForPayment($event, $registration, null, $basis);

            if ($basis === 'manual') {
                $breakdown = $breakdown !== []
                    ? [...$breakdown, 'total' => (int) $validated['manual_fee'], 'pricing_basis' => 'manual']
                    : [];
            } elseif ($breakdown !== []) {
                $breakdown['pricing_basis'] = $basis;
            }

            if ($breakdown !== []) {
                $registration->fee_total = $breakdown['total'];
                $registration->fee_breakdown = $breakdown;
                $registration->save();
            }

            $amountDue = $registration->amountDue();
            // Pengelola mencatat jumlah yang benar-benar diterima. Kalau masih
            // kurang, pendaftaran tetap menunggu pelunasan.
            $paidAmount = $amountDue;
            $requestedAmount = $validated['paid_amount'] ?? null;

            if ($requestedAmount !== null && $requestedAmount !== '') {
                $paidAmount = min((int) $requestedAmount, $amountDue);
            }

            if ($paidAmount > 0) {
                EventRegistrationFinancialEntry::create([
                    'event_id' => $event->id,
                    'event_registration_id' => $registration->id,
                    'type' => 'payment',
                    'amount' => $paidAmount,
                    'description' => $registration->confirmed_paid_at
                        ? 'Pelunasan selisih biaya pendaftaran'
                        : 'Pembayaran pendaftaran',
                    'occurred_at' => now(),
                    'recorded_by' => $request->user()->id,
                ]);
            }

            $remaining = $registration->amountDue();
            $registration->payment_status = $remaining > 0 ? 'pending' : 'paid';
            $registration->confirmed_paid_at ??= now();
            $registration->save();

            if ($remaining === 0) {
                app(AssignBibNumber::class)->assign($registration);
            }
        });

        $remaining = $registration->fresh()->amountDue();

        return redirect()
            ->route('events.registrations.index', $event)
            ->with(
                'status',
                $remaining > 0
                    ? "Pembayaran {$registration->participant_name} dicatat, masih kurang ".CategoryFeeCalculator::rupiah($remaining).'.'
                    : "Pembayaran {$registration->participant_name} berhasil dikonfirmasi.",
            );
    }

    public function reviewParticipantChange(
        Request $request,
        Event $event,
        EventRegistration $registration,
        ResolveEventRegistrationCategory $categoryResolver,
        CategoryFeeCalculator $feeCalculator,
        ReconcileRegistrationFee $feeReconciler,
    ): RedirectResponse {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($registration->event_id === $event->id, 404);

        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
        ]);

        DB::transaction(function () use ($request, $event, $registration, $validated, $categoryResolver, $feeCalculator, $feeReconciler): void {
            $registration = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless(
                $registration->participant_change_status === 'pending'
                    && is_array($registration->participant_change_request),
                409,
                'Tidak ada permintaan perubahan yang menunggu keputusan.',
            );

            if ($validated['decision'] === 'reject') {
                $registration->update([
                    'participant_change_request' => null,
                    'participant_change_status' => 'rejected',
                    'participant_change_requested_at' => null,
                ]);

                return;
            }

            $changes = Validator::make($registration->participant_change_request, [
                ...app(RegistrationIdentity::class)->fieldRules(),
                'participant_name' => ['required', 'string', 'max:120'],
                'nickname' => ['nullable', 'string', 'max:80'],
                'gender' => ['required', 'in:male,female'],
                'date_of_birth' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
                'address' => ['required', 'string', 'max:1000'],
                'guardian_name' => ['required', 'string', 'max:120'],
                'whatsapp' => ['required', 'string', 'max:40'],
                'club_name' => ['nullable', 'string', 'max:180'],
                'races' => ['required', 'array', 'min:1', 'distinct'],
                'races.*' => ['required', 'string', Rule::in($event->races)],
            ])->validate();
            app(RegistrationIdentity::class)->assertComplete($changes);

            $match = $categoryResolver->bestMatch(
                $event,
                $changes['date_of_birth'],
                $changes['gender'],
                $changes['races'],
            );
            if (! $match) {
                throw ValidationException::withMessages([
                    'participant_change_request' => 'Perubahan tidak lagi sesuai dengan kategori event yang tersedia.',
                ]);
            }

            if (count($match['in_category_races']) < $feeCalculator->requiredRaces($match['rule'])) {
                throw ValidationException::withMessages([
                    'participant_change_request' => 'Perubahan tidak memenuhi jumlah mata lomba wajib pada kategori terbaru.',
                ]);
            }

            $identityService = app(RegistrationIdentity::class);

            try {
                $identityService->ensureNotDuplicate($event, $registration->user_id, $identityService->normalize($changes), $registration->id);
            } catch (ValidationException $exception) {
                throw ValidationException::withMessages([
                    'participant_change_request' => 'Identitas pada permintaan ini sudah digunakan oleh atlet lain di event.',
                ]);
            }

            $feeReconciler->preserveHistoricalPayment($registration);
            $registration->update([
                ...$changes,
                ...$identityService->normalize($changes),
                'birth_year' => (int) substr($changes['date_of_birth'], 0, 4),
                'category' => $match['rule']['name'],
                'races' => array_values($changes['races']),
                'participant_change_request' => null,
                'participant_change_status' => 'approved',
                'participant_change_requested_at' => null,
            ]);
            $feeCalculator->sync($event, $registration);
            $feeReconciler->reconcile($event, $registration, $request->user()->id);
        });

        $decision = $validated['decision'] === 'approve' ? 'disetujui' : 'ditolak';

        return redirect()->route('events.registrations.index', $event)
            ->with('status', "Permintaan perubahan data peserta {$decision}.");
    }

    public function reviewCancellation(
        Request $request,
        Event $event,
        EventRegistration $registration,
        ReconcileRegistrationFee $feeReconciler,
    ): RedirectResponse {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($registration->event_id === $event->id, 404);

        $availableRefund = $registration->amountPaid();
        $validated = $request->validate([
            'decision' => ['required', 'in:approve,reject'],
            'refund_amount' => [
                'required_if:decision,approve',
                'nullable',
                'integer',
                'min:0',
                'max:'.$availableRefund,
            ],
        ]);

        DB::transaction(function () use ($request, $event, $registration, $validated, $feeReconciler): void {
            $registration = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($registration->cancellation_status === 'pending', 409, 'Tidak ada permintaan pembatalan yang menunggu keputusan.');

            $isApproved = $validated['decision'] === 'approve';
            $refundAmount = $isApproved ? (int) $validated['refund_amount'] : 0;
            abort_if($refundAmount > $registration->amountPaid(), 422, 'Nominal refund melebihi pembayaran bersih peserta.');

            $feeReconciler->preserveHistoricalPayment($registration);
            $registration->update([
                'cancellation_status' => $isApproved ? 'approved' : 'rejected',
                'cancellation_decided_at' => now(),
                'refund_amount' => (int) $registration->refund_amount + $refundAmount,
                'refunded_at' => $refundAmount > 0 ? now() : $registration->refunded_at,
            ]);

            // Tandai notifikasi pembatalan yang terkait sudah dibaca oleh
            // pemilik/admin setelah keputusan diambil.
            $request->user()->notifications()
                ->where('type', CancellationRequestedNotification::class)
                ->where('data->registration_id', $registration->id)
                ->update(['read_at' => now()]);

            if ($refundAmount > 0) {
                EventRegistrationFinancialEntry::create([
                    'event_id' => $event->id,
                    'event_registration_id' => $registration->id,
                    'type' => 'refund',
                    'amount' => $refundAmount,
                    'description' => 'Pengembalian dana pembatalan pendaftaran',
                    'occurred_at' => now(),
                    'recorded_by' => $request->user()->id,
                ]);
            }
        });

        $message = $validated['decision'] === 'approve'
            ? 'Pembatalan disetujui dan refund dicatat.'
            : 'Permintaan pembatalan ditolak.';

        return redirect()->route('events.registrations.index', $event)->with('status', $message);
    }

    /**
     * Buka WhatsApp pengaju pembatalan (peserta/official) dari panel notifikasi
     * pemilik event, dengan pesan yang sudah menyebut atlet dan event.
     */
    public function contactCancellationRequester(Request $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        abort_unless($this->canManage($request, $event), 403);
        abort_unless($registration->event_id === $event->id, 404);
        abort_unless($registration->cancellation_status === 'pending', 409, 'Tidak ada permintaan pembatalan yang menunggu keputusan.');

        $phone = preg_replace('/\D+/', '', (string) ($registration->user?->phone ?: $registration->whatsapp)) ?? '';
        if (str_starts_with($phone, '0')) {
            $phone = '62'.substr($phone, 1);
        } elseif (str_starts_with($phone, '8')) {
            $phone = '62'.$phone;
        }

        if ($phone === '' || strlen($phone) < 8 || strlen($phone) > 15) {
            return redirect()->route('guest.dashboard')
                ->with('warning', 'Nomor WhatsApp pengaju pembatalan belum tersedia.');
        }

        $message = "Halo, kami menerima pengajuan pembatalan untuk atlet {$registration->participant_name} pada event {$event->name}. Mohon diskusi lebih lanjut untuk konfirmasi.";

        return redirect()->away('https://wa.me/'.$phone.'?text='.rawurlencode($message));
    }

    public function proof(Request $request, Event $event, EventRegistration $registration): StreamedResponse
    {
        abort_unless(
            $request->user()->id === $registration->user_id || $this->canManage($request, $event),
            403,
        );

        abort_unless($registration->payment_proof_path, 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($registration->payment_proof_path), 404);

        return $disk->download($registration->payment_proof_path, 'bukti-pembayaran');
    }

    /**
     * Admin selalu boleh membuka pengaturan peserta; pengelola lain hanya
     * untuk event miliknya sendiri.
     */
    private function canManage(Request $request, Event $event): bool
    {
        abort_if($event->isAdvertisementOnly(), 403, 'Paket iklan tidak menyediakan pengelolaan peserta.');

        return $event->isManagedBy($request->user());
    }

    /**
     * Peran yang diizinkan merilis daftar peserta: akun pemilik event dan
     * admin Inlinesia. Akun lain hanya bisa melihat daftar yang sudah dirilis.
     */
    private function canPublish(Request $request, Event $event): bool
    {
        return $event->isManagedBy($request->user());
    }
}

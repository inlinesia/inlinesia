<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CertificateTheme;
use App\Http\Controllers\Controller;
use App\Models\CanvaConnection;
use App\Models\CertificateBackground;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Halaman khusus admin untuk mencetak sertifikat partisipasi / piagam penghargaan.
 *
 * Data sertifikat dibuat dari pendaftaran yang disetujui. Latar desain disimpan
 * terpisah sebagai aset agar admin dapat memakainya kembali pada cetakan lain.
 */
class CertificateController extends Controller
{
    /**
     * @var array<string, array{label: string}>
     */
    private const CERTIFICATE_FONTS = [
        'georgia' => ['label' => 'Georgia'],
        'arial' => ['label' => 'Arial'],
        'times' => ['label' => 'Times New Roman'],
        'verdana' => ['label' => 'Verdana'],
    ];

    /**
     * Kolom pendaftaran yang dipakai di sertifikat. NIK/paspor sengaja TIDAK
     * diambil karena tidak pernah dicetak (data sensitif).
     *
     * @var list<string>
     */
    private const PARTICIPANT_COLUMNS = [
        'id',
        'event_id',
        'participant_name',
        'category',
        'club_name',
        'bib_number',
        'payment_status',
        'status',
    ];

    /**
     * Langkah 1: pilih event, filter kategori/status bayar, lalu pilih peserta.
     *
     * Fungsi: menampilkan daftar event + daftar peserta yang layak (pendaftaran
     * disetujui) untuk dicentang, lalu mengirim ke halaman cetak. Bagian yang
     * perlu diperbaiki ada di resources/views/admin/certificates/index.blade.php.
     */
    public function index(Request $request): View
    {
        return view('admin.certificates.index', $this->certificateIndexData($request));
    }

    public function reactIndex(Request $request): View
    {
        $data = $this->certificateIndexData($request);

        return view('react.admin-certificates', [
            'reactAdminCertificatesProps' => [
                'events' => $data['events']->map(fn (Event $event): array => [
                    'id' => $event->id,
                    'name' => $event->name,
                    'startDate' => $event->start_date->format('d/m/Y'),
                    'endDate' => $event->end_date->format('d/m/Y'),
                    'venue' => $event->venue,
                ])->values()->all(),
                'selectedEventId' => $data['event']?->id,
                'categories' => $data['categories']->values()->all(),
                'selectedCategory' => $data['kategori'],
                'hanyaLunas' => $data['hanyaLunas'],
                'registrations' => $data['registrations']->map(fn (EventRegistration $registration): array => [
                    'id' => $registration->id,
                    'participantName' => $registration->participant_name,
                    'category' => $registration->category,
                    'clubName' => $registration->club_name,
                    'bib' => $registration->bib_number,
                    'paymentStatus' => $registration->payment_status,
                ])->values()->all(),
                'certificateThemes' => collect(CertificateTheme::defaults())->map(fn (CertificateTheme $theme): array => [
                    'value' => $theme->value,
                    'label' => $theme->label(),
                    'description' => $theme->description(),
                ])->values()->all(),
                'certificateBackgrounds' => $data['certificateBackgrounds']->values()->all(),
                'certificateFonts' => collect(self::CERTIFICATE_FONTS)->map(fn (array $font, string $value): array => [
                    'value' => $value,
                    'label' => $font['label'],
                ])->values()->all(),
                'canvaConnection' => $data['canvaConnection'],
                'canvaConfigured' => $data['canvaConfigured'],
                'canvaCallbackUrl' => $data['canvaCallbackUrl'],
                'csrfToken' => csrf_token(),
                'routes' => [
                    'dashboard' => route('admin.dashboard'),
                    'index' => route('admin.certificates.index'),
                    'canvaConnect' => route('admin.certificates.canva.connect'),
                    'canvaTemplates' => route('admin.certificates.canva.templates'),
                    'backgroundsStore' => route('admin.certificates.backgrounds.store'),
                    'backgroundsDestroy' => route('admin.certificates.backgrounds.destroy', '__ID__'),
                    'print' => route('admin.certificates.print.process'),
                ],
            ],
        ]);
    }

    /** @return array<string, mixed> */
    private function certificateIndexData(Request $request): array
    {
        $validated = $request->validate([
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
            'kategori' => ['nullable', 'string', 'max:255'],
            'hanya_lunas' => ['nullable', 'boolean'],
        ]);

        $events = Event::query()
            ->orderByDesc('start_date')
            ->orderBy('name')
            ->get(['id', 'name', 'start_date', 'end_date', 'venue']);

        $event = isset($validated['event_id'])
            ? $events->firstWhere('id', (int) $validated['event_id'])
            : null;

        $kategori = $validated['kategori'] ?? null;
        $hanyaLunas = $request->boolean('hanya_lunas');

        $categories = collect();
        $registrations = collect();

        if ($event !== null) {
            // Peserta yang layak dicetak sertifikat: pendaftaran disetujui admin.
            $eligible = EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('status', 'approved');

            $categories = (clone $eligible)
                ->whereNotNull('category')
                ->where('category', '!=', '')
                ->distinct()
                ->orderBy('category')
                ->pluck('category');

            $registrations = (clone $eligible)
                ->when($kategori !== null && $kategori !== '', fn ($query) => $query->where('category', $kategori))
                ->when($hanyaLunas, fn ($query) => $query->where('payment_status', 'paid'))
                ->orderBy('category')
                ->orderBy('participant_name')
                ->get(self::PARTICIPANT_COLUMNS);
        }

        return [
            'events' => $events,
            'event' => $event,
            'categories' => $categories,
            'registrations' => $registrations,
            'kategori' => $kategori,
            'hanyaLunas' => $hanyaLunas,
            'certificateThemes' => CertificateTheme::defaults(),
            'certificateBackgrounds' => CertificateBackground::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get()
                ->map(static fn (CertificateBackground $background): array => [
                    'id' => $background->id,
                    'name' => $background->name,
                    'orientation' => $background->orientation,
                    'image_url' => Storage::disk('public')->url($background->image_path),
                ]),
            'certificateFonts' => array_map(
                static fn (array $font): string => $font['label'],
                self::CERTIFICATE_FONTS,
            ),
            'canvaConnection' => CanvaConnection::shared(),
            'canvaConfigured' => filled(config('services.canva.client_id'))
                && filled(config('services.canva.client_secret')),
            'canvaCallbackUrl' => route('admin.certificates.canva.callback'),
        ];
    }

    /**
     * Langkah 2: satu sertifikat per halaman, siap cetak / simpan PDF.
     *
     * Fungsi: memvalidasi input, memuat ulang peserta terpilih (dibatasi ke
     * event ini + pendaftaran disetujui agar id event lain tidak bisa disuntik),
     * dan menampilkan halaman cetak. Bagian yang perlu diperbaiki ada di
     * resources/views/admin/certificates/print.blade.php.
     */
    public function print(Request $request): View
    {
        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'peserta' => ['required', 'array', 'min:1'],
            'peserta.*' => ['integer'],
            'judul' => ['nullable', 'string', 'max:255'],
            'kertas' => ['nullable', 'in:a4,a4-landscape'],
            'background_id' => ['nullable', 'integer', 'exists:certificate_backgrounds,id'],
            'penandatangan_nama' => ['nullable', 'string', 'max:255'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:255'],
            'nomor_mulai' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'tema' => ['nullable', 'string', Rule::enum(CertificateTheme::class)],
            'font_judul' => ['nullable', 'string', Rule::in(array_keys(self::CERTIFICATE_FONTS))],
            'ukuran_judul' => ['nullable', 'integer', 'min:8', 'max:48'],
            'font_nama' => ['nullable', 'string', Rule::in(array_keys(self::CERTIFICATE_FONTS))],
            'ukuran_nama' => ['nullable', 'integer', 'min:8', 'max:48'],
            'font_isi' => ['nullable', 'string', Rule::in(array_keys(self::CERTIFICATE_FONTS))],
            'ukuran_isi' => ['nullable', 'integer', 'min:8', 'max:48'],
            'tanda_tangan' => ['nullable', 'image', 'mimes:png', 'extensions:png', 'max:2048'],
            'stempel' => ['nullable', 'image', 'mimes:png', 'extensions:png', 'max:2048'],
        ]);

        $event = Event::query()->findOrFail((int) $validated['event_id']);
        $background = isset($validated['background_id'])
            ? CertificateBackground::query()->findOrFail((int) $validated['background_id'])
            : null;

        if ($background !== null && ! Storage::disk('public')->exists($background->image_path)) {
            throw ValidationException::withMessages([
                'background_id' => 'File desain latar tidak ditemukan. Hapus desain tersebut lalu unggah kembali.',
            ]);
        }

        $registrations = EventRegistration::query()
            ->where('event_id', $event->id)
            ->where('status', 'approved')
            ->whereIn('id', $validated['peserta'])
            ->orderBy('category')
            ->orderBy('participant_name')
            ->get(self::PARTICIPANT_COLUMNS);

        return view('admin.certificates.print', [
            'event' => $event,
            'registrations' => $registrations,
            'judul' => filled($validated['judul'] ?? null) ? $validated['judul'] : 'SERTIFIKAT PARTISIPASI',
            'kertas' => $background?->orientation === 'portrait'
                ? 'a4'
                : ($background !== null ? 'a4-landscape' : ($validated['kertas'] ?? 'a4-landscape')),
            'certificateBackground' => $background,
            'certificateBackgroundUrl' => $background !== null
                ? Storage::disk('public')->url($background->image_path)
                : null,
            'penandatanganNama' => $validated['penandatangan_nama'] ?? null,
            'penandatanganJabatan' => $validated['penandatangan_jabatan'] ?? null,
            'nomorMulai' => $validated['nomor_mulai'] ?? 1,
            'certificateTheme' => CertificateTheme::from($validated['tema'] ?? CertificateTheme::Classic->value),
            'certificateTypography' => [
                'title' => [
                    'font' => $validated['font_judul'] ?? 'georgia',
                    'size' => (int) ($validated['ukuran_judul'] ?? 26),
                ],
                'name' => [
                    'font' => $validated['font_nama'] ?? 'georgia',
                    'size' => (int) ($validated['ukuran_nama'] ?? 24),
                ],
                'body' => [
                    'font' => $validated['font_isi'] ?? 'georgia',
                    'size' => (int) ($validated['ukuran_isi'] ?? 12),
                ],
            ],
            'signatureImage' => isset($validated['tanda_tangan'])
                ? 'data:image/png;base64,'.base64_encode($validated['tanda_tangan']->getContent())
                : null,
            'stampImage' => isset($validated['stempel'])
                ? 'data:image/png;base64,'.base64_encode($validated['stempel']->getContent())
                : null,
        ]);
    }
}

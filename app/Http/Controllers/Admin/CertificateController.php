<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CertificateTheme;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman khusus admin untuk mencetak sertifikat partisipasi / piagam penghargaan.
 *
 * Sertifikat tidak disimpan ke database; halaman ini hanya membaca data
 * pendaftaran (event_registrations) dan menampilkan satu sertifikat per
 * halaman siap cetak lewat window.print() (tombol `data-print-page` di app.js).
 * Tidak ada perubahan data, jadi tidak ada migration/ADR skema.
 */
class CertificateController extends Controller
{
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

        return view('admin.certificates.index', [
            'events' => $events,
            'event' => $event,
            'categories' => $categories,
            'registrations' => $registrations,
            'kategori' => $kategori,
            'hanyaLunas' => $hanyaLunas,
            'certificateThemes' => CertificateTheme::defaults(),
        ]);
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
            'penandatangan_nama' => ['nullable', 'string', 'max:255'],
            'penandatangan_jabatan' => ['nullable', 'string', 'max:255'],
            'nomor_mulai' => ['nullable', 'integer', 'min:0', 'max:999999'],
            'tema' => ['nullable', 'string', Rule::enum(CertificateTheme::class)],
        ]);

        $event = Event::query()->findOrFail((int) $validated['event_id']);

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
            'kertas' => $validated['kertas'] ?? 'a4-landscape',
            'penandatanganNama' => $validated['penandatangan_nama'] ?? null,
            'penandatanganJabatan' => $validated['penandatangan_jabatan'] ?? null,
            'nomorMulai' => $validated['nomor_mulai'] ?? 1,
            'certificateTheme' => CertificateTheme::from($validated['tema'] ?? CertificateTheme::Classic->value),
        ]);
    }
}

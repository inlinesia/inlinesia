<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CertificateBackground;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class CertificateBackgroundController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'orientation' => ['required', 'in:landscape,portrait'],
            'image' => ['required', 'image', 'mimes:png,jpg,jpeg', 'extensions:png,jpg,jpeg', 'max:10240'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        /** @var UploadedFile $image */
        $image = $validated['image'];
        $imagePath = $image->store('certificate-backgrounds', 'public');

        if (! is_string($imagePath)) {
            throw new RuntimeException('Desain latar sertifikat tidak dapat disimpan.');
        }

        CertificateBackground::query()->create([
            'name' => $validated['name'],
            'image_path' => $imagePath,
            'orientation' => $validated['orientation'],
        ]);

        return redirect()
            ->route('admin.certificates.index', array_filter([
                'event_id' => $validated['event_id'] ?? null,
            ]))
            ->with('status', 'Desain latar sertifikat berhasil disimpan.');
    }

    public function destroy(Request $request, CertificateBackground $certificateBackground): RedirectResponse
    {
        $validated = $request->validate([
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $disk = Storage::disk('public');

        if ($disk->exists($certificateBackground->image_path)
            && ! $disk->delete($certificateBackground->image_path)
        ) {
            return redirect()
                ->route('admin.certificates.index', array_filter([
                    'event_id' => $validated['event_id'] ?? null,
                ]))
                ->withErrors(['background' => 'File desain latar tidak dapat dihapus.']);
        }

        if (! $certificateBackground->delete()) {
            return redirect()
                ->route('admin.certificates.index', array_filter([
                    'event_id' => $validated['event_id'] ?? null,
                ]))
                ->withErrors(['background' => 'Data desain latar tidak dapat dihapus.']);
        }

        return redirect()
            ->route('admin.certificates.index', array_filter([
                'event_id' => $validated['event_id'] ?? null,
            ]))
            ->with('status', 'Desain latar sertifikat berhasil dihapus.');
    }
}

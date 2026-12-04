<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CanvaConnection;
use App\Services\CanvaApiClient;
use App\Services\CanvaApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CanvaCertificateController extends Controller
{
    public function connect(Request $request, CanvaApiClient $canva): RedirectResponse
    {
        if (! $this->isConfigured()) {
            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Canva belum dikonfigurasi. Admin server perlu mengisi CANVA_CLIENT_ID dan CANVA_CLIENT_SECRET.']);
        }

        $state = Str::random(64);
        $verifier = Str::random(64);
        $request->session()->put([
            'canva.oauth_state' => $state,
            'canva.oauth_verifier' => $verifier,
        ]);

        return redirect()->away($canva->authorizationUrl(
            $state,
            $verifier,
            route('admin.certificates.canva.callback'),
        ));
    }

    public function callback(Request $request, CanvaApiClient $canva): RedirectResponse
    {
        if ($request->filled('error')) {
            $request->session()->forget(['canva.oauth_state', 'canva.oauth_verifier']);

            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Canva membatalkan proses koneksi akun.']);
        }

        $validated = $request->validate([
            'code' => ['required', 'string'],
            'state' => ['required', 'string'],
        ]);

        $expectedState = $request->session()->pull('canva.oauth_state');
        $verifier = $request->session()->pull('canva.oauth_verifier');

        abort_unless(
            is_string($expectedState)
                && is_string($verifier)
                && hash_equals($expectedState, $validated['state']),
            403,
        );

        try {
            $tokens = $canva->exchangeAuthorizationCode(
                $validated['code'],
                $verifier,
                route('admin.certificates.canva.callback'),
            );
        } catch (CanvaApiException $exception) {
            Log::warning('Canva OAuth token exchange failed.', ['status' => $exception->getCode()]);

            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Canva tidak dapat menyelesaikan koneksi. Periksa konfigurasi aplikasi dan coba lagi.']);
        }

        CanvaConnection::query()->updateOrCreate(
            ['connection_key' => 'shared'],
            [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'token_expires_at' => now()->addSeconds($tokens['expires_in']),
                'connected_by_user_id' => $request->user()->id,
            ],
        );

        return redirect()
            ->route('admin.certificates.index')
            ->with('status', 'Akun Canva berhasil dihubungkan.');
    }

    public function templates(CanvaApiClient $canva): View|RedirectResponse
    {
        $connection = CanvaConnection::shared();

        if ($connection === null) {
            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Hubungkan akun Canva terlebih dahulu.']);
        }

        try {
            $templates = $canva->brandTemplates($connection);
        } catch (CanvaApiException $exception) {
            Log::warning('Canva brand template lookup failed.', ['status' => $exception->getCode()]);

            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Daftar template Canva gagal dimuat. Pastikan akun memiliki akses Canva Pro dan izin template.']);
        }

        return view('admin.certificates.canva-templates', [
            'templates' => $templates,
            'connection' => $connection,
        ]);
    }

    public function selectTemplate(Request $request, CanvaApiClient $canva): RedirectResponse
    {
        $validated = $request->validate([
            'template_id' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{1,50}$/'],
        ]);

        $connection = CanvaConnection::shared();

        if ($connection === null) {
            return redirect()
                ->route('admin.certificates.index')
                ->withErrors(['canva' => 'Hubungkan akun Canva terlebih dahulu.']);
        }

        try {
            $templates = $canva->brandTemplates($connection);
            $template = collect($templates)->firstWhere('id', $validated['template_id']);

            if ($template === null) {
                throw ValidationException::withMessages([
                    'template_id' => 'Template tidak tersedia pada akun Canva yang terhubung.',
                ]);
            }

            $dataset = $canva->brandTemplateDataset($connection, $validated['template_id']);
        } catch (CanvaApiException $exception) {
            Log::warning('Canva brand template selection failed.', ['status' => $exception->getCode()]);

            return redirect()
                ->route('admin.certificates.canva.templates')
                ->withErrors(['canva' => 'Detail template tidak dapat dimuat. Periksa akses dan data field template di Canva.']);
        }

        if ($dataset === []) {
            throw ValidationException::withMessages([
                'template_id' => 'Template Canva ini belum memiliki data field untuk Autofill.',
            ]);
        }

        $connection->forceFill([
            'brand_template_id' => $validated['template_id'],
            'brand_template_name' => $template['title'],
            'brand_template_dataset' => $dataset,
        ])->save();

        return redirect()
            ->route('admin.certificates.index')
            ->with('status', 'Template Canva berhasil dipilih.');
    }

    private function isConfigured(): bool
    {
        return filled(config('services.canva.client_id'))
            && filled(config('services.canva.client_secret'));
    }
}

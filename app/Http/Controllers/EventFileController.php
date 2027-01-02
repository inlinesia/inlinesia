<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventFileController extends Controller
{
    public function index(Request $request, Event $event): View
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $isOwner = $user !== null && $event->submitted_by === $user->id;
        abort_unless($event->status === 'approved' || $isAdmin || $isOwner, 404);

        $errors = session('errors')?->getBag('default');

        return view('react.event-files', [
            'reactEventFilesProps' => [
                'event' => [
                    'name' => $event->name,
                    'venue' => $event->venue,
                    'dateRange' => $event->start_date->format('d/m/Y').'–'.$event->end_date->format('d/m/Y'),
                ],
                'files' => $event->eventFiles()
                    ->with('uploader:id,name')
                    ->latest()
                    ->get()
                    ->map(fn (EventFile $file): array => [
                        'id' => $file->id,
                        'title' => $file->title,
                        'originalName' => $file->original_name,
                        'uploadedBy' => $file->uploader?->name ?? 'Pengelola event',
                        'uploadedAt' => $file->created_at->format('d/m/Y H:i'),
                        'downloadUrl' => route('events.files.download', [$event, $file]),
                    ])
                    ->all(),
                'canUpload' => $user !== null && ($isAdmin || ($isOwner && $user->hasVerifiedEmail())),
                'storeUrl' => route('owner.events.files.store', $event),
                'oldTitle' => old('title', ''),
                'validationErrors' => $errors?->all() ?? [],
                'statusMessage' => session('status'),
                'user' => $user === null ? null : [
                    'name' => $user->name,
                    'role' => $user->role,
                    'isAdmin' => $isAdmin,
                    'hasVerifiedEmail' => $user->hasVerifiedEmail(),
                    'canManageEvents' => $isAdmin || $user->hasVerifiedEmail(),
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
                    'events' => route('events.index'),
                ],
            ],
        ]);
    }

    public function store(Request $request, Event $event): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && ($user->isAdmin() || $event->submitted_by === $user->id), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,xls,xlsx,png,jpg,jpeg,webp',
                'extensions:pdf,xls,xlsx,png,jpg,jpeg,webp',
                'max:51200',
            ],
        ]);

        $uploadedFile = $validated['file'];
        $path = $uploadedFile->store('event-files/'.$event->id, 'local');
        if ($path === false) {
            throw new RuntimeException('Berkas event gagal disimpan.');
        }

        $originalName = basename(str_replace('\\', '/', $uploadedFile->getClientOriginalName()));
        $extension = strtolower($uploadedFile->getClientOriginalExtension());
        $baseName = Str::limit(pathinfo($originalName, PATHINFO_FILENAME), 220, '');

        $event->eventFiles()->create([
            'uploaded_by' => $user->id,
            'title' => $validated['title'],
            'original_name' => ($baseName !== '' ? $baseName : 'berkas').'.'.$extension,
            'path' => $path,
        ]);

        return redirect()
            ->route('react.events.files.index', $event)
            ->with('status', 'Berkas berhasil diunggah.');
    }

    public function download(Request $request, Event $event, EventFile $eventFile): StreamedResponse
    {
        $user = $request->user();
        $isEventManager = $user !== null
            && ($user->isAdmin() || $event->submitted_by === $user->id);
        abort_unless($event->status === 'approved' || $isEventManager, 404);
        abort_unless($eventFile->event_id === $event->id, 404);
        abort_unless(Storage::disk('local')->exists($eventFile->path), 404);

        $extension = strtolower(pathinfo($eventFile->original_name, PATHINFO_EXTENSION));
        $downloadName = Str::slug($eventFile->title) ?: 'event-file-'.$eventFile->id;

        return Storage::disk('local')->download(
            $eventFile->path,
            $downloadName.'.'.$extension,
            [
                'Content-Type' => 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}

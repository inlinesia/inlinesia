<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Notifications\EventDecisionNotification;
use App\Notifications\EventSubmittedNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class EventSubmissionController extends Controller
{
    public function index(): View
    {
        $admin = request()->user();
        $admin->unreadNotifications()
            ->where('type', EventSubmittedNotification::class)
            ->get()
            ->each
            ->markAsRead();

        return view('admin.event-submissions.index', [
            'events' => $this->pendingSubmissions(),
        ]);
    }

    public function reactIndex(): View
    {
        $admin = request()->user();
        $admin->unreadNotifications()
            ->where('type', EventSubmittedNotification::class)
            ->get()
            ->each
            ->markAsRead();

        $events = $this->pendingSubmissions();

        return view('react.admin-event-submissions', [
            'reactAdminEventSubmissionsProps' => [
                'csrfToken' => csrf_token(),
                'events' => collect($events->items())->map(fn (Event $event): array => [
                    'id' => $event->id,
                    'submittedAt' => $event->created_at->format('d/m/Y H:i'),
                    'name' => $event->name,
                    'submitterName' => $event->submitter->name,
                    'submitterEmail' => $event->submitter->email,
                    'submitterPhone' => $event->submitter->phone,
                    'dateRange' => $event->start_date->format('d/m/Y').'—'.$event->end_date->format('d/m/Y'),
                    'scale' => $event->scale,
                    'venue' => $event->venue,
                    'venueAddress' => $event->venue_address,
                    'registrationDeadline' => $event->registration_deadline?->format('d/m/Y') ?? 'Belum ditentukan',
                    'regulations' => $event->regulations,
                    'officials' => $event->officials,
                    'venueConditions' => $event->venue_conditions,
                    'categories' => implode(', ', $event->categories ?? []),
                    'races' => implode(', ', $event->races ?? []),
                    'registrationInfo' => $event->registration_info,
                    'fees' => $event->fees,
                    'awards' => $event->awards,
                    'forceMajeure' => $event->force_majeure,
                    'schedule' => array_values($event->schedule ?? []),
                    'approveUrl' => route('admin.event-submissions.approve', $event),
                    'rejectUrl' => route('admin.event-submissions.reject', $event),
                ])->values()->all(),
                'pagination' => [
                    'currentPage' => $events->currentPage(),
                    'lastPage' => $events->lastPage(),
                    'previousUrl' => $events->previousPageUrl(),
                    'nextUrl' => $events->nextPageUrl(),
                ],
                'routes' => [
                    'dashboard' => route('admin.dashboard'),
                ],
            ],
        ]);
    }

    /** @return LengthAwarePaginator<int, Event> */
    private function pendingSubmissions(): LengthAwarePaginator
    {
        return Event::query()
            ->with('submitter')
            ->where('status', 'pending')
            ->whereNotNull('submitted_by')
            ->latest()
            ->paginate(10);
    }

    public function approve(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->status === 'pending' && $event->submitted_by !== null, 404);

        $query = Event::query()
            ->whereKey($event->id)
            ->where('status', 'pending')
            ->whereNotNull('submitted_by');

        $updated = $query->update([
            'status' => 'approved',
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
            'decision_note' => null,
            'updated_at' => now(),
        ]);

        abort_unless($updated === 1, 409, 'Pengajuan sudah diproses admin lain.');

        $event = $event->refresh();
        $submitter = $event->submitter;

        if ($submitter !== null) {
            try {
                $submitter->notify(new EventDecisionNotification($event));
            } catch (Throwable $exception) {
                // Email tidak boleh menjatuhkan permintaan approve — status
                // sudah diubah, error hanya dicatat.
                report($exception);
            }
        }

        return redirect()->route('admin.event-submissions.index')
            ->with('status', "Event “{$event->name}” disetujui dan ditampilkan pada daftar lomba.");
    }

    public function reject(Request $request, Event $event): RedirectResponse
    {
        abort_unless($event->status === 'pending' && $event->submitted_by !== null, 404);

        $validated = $request->validate([
            'decision_note' => ['required', 'string', 'max:2000'],
        ]);

        $updated = Event::query()
            ->whereKey($event->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'decision_note' => $validated['decision_note'],
                'updated_at' => now(),
            ]);

        abort_unless($updated === 1, 409, 'Pengajuan sudah ditinjau admin lain.');
        $event = $event->refresh();
        $submitter = $event->submitter;

        if ($submitter !== null) {
            try {
                $submitter->notify(new EventDecisionNotification($event));
            } catch (Throwable $exception) {
                // Email tidak boleh menjatuhkan permintaan reject — status
                // sudah diubah, error hanya dicatat.
                report($exception);
            }
        }

        return redirect()->route('admin.event-submissions.index')
            ->with('status', "Pengajuan “{$event->name}” ditolak. Pengaju akan menerima catatan Admin.");
    }
}

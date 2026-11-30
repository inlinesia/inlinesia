<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRaceEntry;
use App\Models\EventRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssignBibNumber
{
    /**
     * Beri BIB 4 digit berikutnya saat pendaftaran disetujui.
     * Nomor yang sudah dipakai tidak pernah diulang otomatis.
     */
    public function assign(EventRegistration $registration): ?string
    {
        return DB::transaction(function () use ($registration): ?string {
            $fresh = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($fresh->bib_number !== null) {
                return $fresh->bib_number;
            }

            $used = EventRegistration::query()
                ->where('event_id', $fresh->event_id)
                ->whereNotNull('bib_number')
                ->pluck('bib_number')
                ->all();

            for ($number = 1; $number <= 9999; $number++) {
                $candidate = str_pad((string) $number, 4, '0', STR_PAD_LEFT);
                if (in_array($candidate, $used, true)) {
                    continue;
                }

                $fresh->update([
                    'bib_number' => $candidate,
                    'bib_assigned_at' => now(),
                ]);

                return $candidate;
            }

            return null;
        });
    }

    /**
     * Ubah BIB satu atlet secara manual dengan validasi unik per event.
     */
    public function updateManual(EventRegistration $registration, string $bibNumber): void
    {
        $bibNumber = strtoupper(trim($bibNumber));

        if (! preg_match('/^\d{4}$/', $bibNumber)) {
            throw ValidationException::withMessages([
                'bib_number' => 'Nomor BIB harus terdiri dari 4 digit angka.',
            ]);
        }

        $this->assertNotLocked($registration);

        $duplicate = EventRegistration::query()
            ->where('event_id', $registration->event_id)
            ->where('bib_number', $bibNumber)
            ->whereKeyNot($registration->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'bib_number' => "Nomor BIB {$bibNumber} sudah dipakai atlet lain pada event ini.",
            ]);
        }

        $registration->update([
            'bib_number' => $bibNumber,
            'bib_assigned_at' => $registration->bib_assigned_at ?? now(),
        ]);
    }

    /**
     * Susun ulang seluruh BIB event secara berurutan dari 0001.
     * Hanya atlet yang sudah disetujui (paid) yang diberi nomor.
     *
     * @return int Jumlah atlet yang diberi BIB
     */
    public function regenerate(Event $event): int
    {
        return DB::transaction(function () use ($event): int {
            $registrations = EventRegistration::query()
                ->where('event_id', $event->id)
                ->where('payment_status', 'paid')
                ->orderBy('bib_number')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($registrations->contains(fn (EventRegistration $registration): bool => $this->hasResults($registration))) {
                throw ValidationException::withMessages([
                    'bib_number' => 'BIB tidak dapat disusun ulang karena sebagian atlet sudah memiliki hasil lomba.',
                ]);
            }

            foreach ($registrations as $index => $registration) {
                $registration->update([
                    'bib_number' => str_pad((string) ($index + 1), 4, '0', STR_PAD_LEFT),
                    'bib_assigned_at' => now(),
                ]);
            }

            return $registrations->count();
        });
    }

    private function assertNotLocked(EventRegistration $registration): void
    {
        if ($this->hasResults($registration)) {
            throw ValidationException::withMessages([
                'bib_number' => 'BIB terkunci karena atlet sudah memiliki hasil lomba.',
            ]);
        }
    }

    private function hasResults(EventRegistration $registration): bool
    {
        return EventRaceEntry::query()
            ->where('event_registration_id', $registration->id)
            ->whereNotIn('status', [
                EventRaceEntry::STATUS_PENDING,
                EventRaceEntry::STATUS_POSTPONED,
            ])
            ->exists();
    }
}

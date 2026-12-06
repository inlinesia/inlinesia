<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventRegistration;
use Illuminate\Support\Facades\DB;

class AssignBibNumber
{
    /**
     * Beri BIB 4 digit berikutnya saat pembayaran peserta lunas.
     * Nomor yang sudah diberikan tidak pernah diubah lagi.
     */
    public function assign(EventRegistration $registration): ?string
    {
        return DB::transaction(function () use ($registration): ?string {
            // Kunci event supaya dua pelunasan yang hampir bersamaan tidak
            // mendapat nomor yang sama dan urutannya tetap mengikuti pelunasan.
            Event::query()
                ->whereKey($registration->event_id)
                ->lockForUpdate()
                ->first();

            $fresh = EventRegistration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($fresh->bib_number !== null) {
                return $fresh->bib_number;
            }

            $lastNumber = EventRegistration::query()
                ->where('event_id', $fresh->event_id)
                ->whereNotNull('bib_number')
                ->pluck('bib_number')
                ->map(fn (string $bibNumber): int => (int) $bibNumber)
                ->max() ?? 0;

            for ($number = $lastNumber + 1; $number <= 9999; $number++) {
                $candidate = str_pad((string) $number, 4, '0', STR_PAD_LEFT);

                $fresh->update([
                    'bib_number' => $candidate,
                    'bib_assigned_at' => now(),
                ]);

                return $candidate;
            }

            return null;
        });
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu blok atlet dalam satu tahap, misalnya "Grup 1 dari kategori pemula
 * putri skate cross: 15 atlet yang dibagi menjadi lima babak".
 *
 * Grup adalah satuan yang disiapkan panitia pada hari lomba. Selama grup
 * belum disiapkan, tombol hasil (Menang / Tidak muncul / DNF / DSQ / Ulangi /
 * Tunda) belum tampil, dan peserta hanya melihat susunan lawannya.
 */
class EventRaceGroup extends Model
{
    public const PENDING = 'pending';

    public const RUNNING = 'running';

    public const DONE = 'done';

    public const STATUSES = [
        self::PENDING => 'Menunggu',
        self::RUNNING => 'Sedang berlangsung',
        self::DONE => 'Selesai',
    ];

    public const GENDERS = [
        'male' => 'Putra',
        'female' => 'Putri',
        'unknown' => 'Tanpa gender',
    ];

    protected $fillable = [
        'event_id',
        'category',
        'race',
        'gender',
        'stage',
        'number',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'started_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function heats(): HasMany
    {
        return $this->hasMany(EventRaceHeat::class);
    }

    /** Grup baru disiapkan panitia, belum pernah dijalankan. */
    public function isPrepared(): bool
    {
        return $this->started_at !== null;
    }

    /**
     * Status tampilan: menunggu sampai panitia menekan "Siapkan peserta",
     * berlangsung selama masih ada atlet yang belum menghasilkan keputusan,
     * dan selesai setelah seluruh lane berstatus akhir.
     *
     * Atlet berstatus ditunda dihitung belum selesai karena mereka memang
     * masih harus balapan di urutan paling akhir.
     */
    public function status(): string
    {
        if (! $this->isPrepared() || $this->heats->isEmpty()) {
            return self::PENDING;
        }

        $allDecided = $this->heats->every(
            fn (EventRaceHeat $heat): bool => $heat->entries->every(
                fn (EventRaceEntry $entry): bool => ! $entry->isAwaitingRace()
            )
        );

        return $allDecided ? self::DONE : self::RUNNING;
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status()] ?? ucfirst((string) $this->status());
    }

    /**
     * Label yang dipakai di halaman urutan lomba dan hari lomba.
     * Gender ikut ditulis supaya "Grup 1" putra dan "Grup 1" putri tidak
     * tertukar saat keduanya disusun pada KU dan mata lomba yang sama.
     */
    public function label(): string
    {
        $label = 'Grup '.$this->number;

        return (string) $this->gender === ''
            ? $label
            : $label.' · '.$this->genderLabel();
    }

    public function stageLabel(): string
    {
        return EventRaceHeat::STAGES[$this->stage] ?? ucfirst((string) $this->stage);
    }

    public function genderLabel(): string
    {
        return self::genderLabelFor($this->gender);
    }

    /**
     * Nama gender untuk tampilan. Nilai kosong berarti KU campuran.
     */
    public static function genderLabelFor(?string $gender): string
    {
        $gender = (string) $gender;

        return $gender === '' ? 'Campuran' : (self::GENDERS[$gender] ?? ucfirst($gender));
    }

    /**
     * Urutan tampil: campuran lebih dulu, lalu putra, putri, tanpa gender.
     */
    public function genderSortOrder(): int
    {
        return self::genderOrderFor($this->gender);
    }

    public static function genderOrderFor(?string $gender): int
    {
        return match ((string) $gender) {
            '' => 0,
            'male' => 1,
            'female' => 2,
            default => 3,
        };
    }
}

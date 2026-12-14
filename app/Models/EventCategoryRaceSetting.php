<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventCategoryRaceSetting extends Model
{
    public const SCORING_SYSTEMS = [
        'qualification' => 'Kualifikasi (urutan finis)',
        'points' => 'Penilaian (akumulasi poin)',
    ];

    /**
     * Format tahap menentukan seberapa panjang tangga babak, dihitung dari
     * grup (babak heats) sampai babak yang menentukan juara.
     *
     * Tiap pilihan memilih salah satu titik berhenti:
     * - qualification_round: grup → penyisihan → semifinal → final
     * - semi_final:          grup → semifinal → final
     * - direct_final:        grup → final
     * - no_final:            grup saja, juara diumumkan per babak
     */
    public const STAGES = [
        'qualification_round' => 'Penyisihan',
        'perempatfinal' => 'Perempat final',
        'semi_final' => 'Semifinal',
        'direct_final' => 'Final',
        'no_final' => 'Juara',
    ];

    public const STAGE_HINTS = [
        'qualification_round' => 'Babak awal → penyisihan → semifinal → final.',
        'perempatfinal' => 'Babak awal → perempat final → semifinal → final.',
        'semi_final' => 'Babak awal → semifinal → final.',
        'direct_final' => 'Babak awal/penyisihan → final langsung.',
        'no_final' => 'Babak awal saja. Juara diumumkan.',
    ];

    public const STAGE_LADDERS = [
        'qualification_round' => ['heat', 'qualification', 'semi_final', 'final'],
        'perempatfinal' => ['heat', 'perempatfinal', 'semi_final', 'final'],
        'semi_final' => ['heat', 'semi_final', 'final'],
        'direct_final' => ['heat', 'final'],
        'no_final' => ['heat'],
    ];

    public const GROUPING_MODES = [
        'manual' => 'Manual',
        'auto' => 'Otomatis dari peserta',
    ];

    /** Pilihan perilaku satu tahap pada bagan turnamen. */
    public const BRACKET_MODES = [
        'normal' => 'Normal',
        'skip' => 'Dilewati',
        'podium' => 'Langsung podium',
    ];

    /**
     * Sistem nilai bagan. Nilai lama disimpan sebagai "qualification"
     * yang berarti sistem gugur.
     */
    public const BRACKET_SYSTEMS = [
        'qualification' => 'Sistem gugur',
        'points' => 'Sistem poin',
        'timer' => 'Sistem timer',
    ];

    public const OPPONENT_SCOPES = [
        'mixed' => 'Campuran (bebas bercampur)',
        'cross_club' => 'Wajib antar klub',
        'same_club' => 'Satu klub per babak',
    ];

    /**
     * Bawaan untuk kategori yang belum pernah disimpan. Tanpa ini, model
     * sementara dari Event::raceSettingFor() akan null sehingga form perlombaan
     * tampil dengan kolom kosong.
     */
    protected $attributes = [
        'runners_per_heat' => 6,
        'scoring_system' => 'qualification',
        'qualify_count' => 3,
        'stages' => 'direct_final',
        'semi_finalists' => 0,
        'finalists' => 8,
        'champion_count' => 3,
        'opponent_scope' => 'mixed',
        'grouping_mode' => 'manual',
        'athletes_per_group' => 15,
    ];

    protected $fillable = [
        'event_id',
        'category',
        'race',
        'runners_per_heat',
        'scoring_system',
        'qualify_count',
        'stages',
        'semi_finalists',
        'finalists',
        'champion_count',
        'opponent_scope',
        'grouping_mode',
        'athletes_per_group',
        'released_at',
        'bracket_released_at',
        'bracket_config',
    ];

    protected function casts(): array
    {
        return [
            'runners_per_heat' => 'integer',
            'qualify_count' => 'integer',
            'semi_finalists' => 'integer',
            'finalists' => 'integer',
            'champion_count' => 'integer',
            'athletes_per_group' => 'integer',
            'released_at' => 'datetime',
            'bracket_released_at' => 'datetime',
            'bracket_config' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function usesPoints(): bool
    {
        return $this->scoring_system === 'points';
    }

    /**
     * Babak yang dijalankan format ini, berurutan dari grup sampai final.
     *
     * Bila pengaturan per babak dari bagan tersedia, mode per babak
     * menentukan ladder secara arbitrer: setiap babak `normal` dimasukkan,
     * `skip` dilewati, dan `podium` menjadi tujuan terakhir. Tanpa
     * `bracket_config`, format lama memakai tangga yang sudah tersedia.
     *
     * @return array<int, string>
     */
    public function stageLadder(): array
    {
        $saved = is_array($this->bracket_config) ? $this->bracket_config : [];

        if ($saved === []) {
            return self::STAGE_LADDERS[$this->stages] ?? self::STAGE_LADDERS['direct_final'];
        }

        $original = self::STAGE_LADDERS[$this->stages] ?? self::STAGE_LADDERS['direct_final'];
        $ladder = ['heat'];

        if (($saved['penyisihan']['mode'] ?? 'normal') === 'podium') {
            return $ladder;
        }

        $stages = [
            'perempatfinal' => 'perempatfinal',
            'semifinal' => 'semi_final',
            'final' => 'final',
        ];

        foreach ($stages as $key => $eventStage) {
            $mode = (string) ($saved[$key]['mode'] ?? (in_array($eventStage, $original, true) ? 'normal' : 'skip'));

            if ($mode === 'skip') {
                continue;
            }

            $ladder[] = $eventStage;

            if ($mode === 'podium') {
                break;
            }
        }

        return $ladder;
    }

    /**
     * Babak yang menghasilkan peserta untuk babak ini, atau null bila babak
     * ini yang paling awal.
     */
    public function stageBefore(string $stage): ?string
    {
        $ladder = $this->stageLadder();
        $index = array_search($stage, $ladder, true);

        return $index === false || $index === 0 ? null : $ladder[$index - 1];
    }

    /**
     * Babak yang menerima peserta dari babak ini, atau null bila babak ini
     * yang paling akhir.
     */
    public function stageAfter(string $stage): ?string
    {
        $ladder = $this->stageLadder();
        $index = array_search($stage, $ladder, true);

        return $index === false || $index === count($ladder) - 1 ? null : $ladder[$index + 1];
    }

    public function hasQualificationRound(): bool
    {
        return in_array('qualification', $this->stageLadder(), true);
    }

    public function hasSemiFinal(): bool
    {
        return in_array('semi_final', $this->stageLadder(), true);
    }

    public function hasFinal(): bool
    {
        return in_array('final', $this->stageLadder(), true);
    }

    /**
     * Babak yang menentukan juara. Pada format biasa itu babak final, tetapi
     * pada "langsung menang tanpa final" juaranya diumumkan per babak, jadi
     * babak grup yang menentukan.
     */
    public function decidingStage(): string
    {
        if ($this->hasFinal()) {
            return 'final';
        }

        $ladder = $this->stageLadder();
        $lastStage = $ladder[array_key_last($ladder)] ?? 'heat';

        return $lastStage === '' ? 'heat' : $lastStage;
    }

    /**
     * Orang per babak pada mode otomatis.
     *
     * Untuk aturan "langsung menang tanpa final" ukuran babak dibuat sama
     * dengan jumlah juara supaya setiap anak yang masuk satu babak pasti
     * mendapat medali: 90 peserta dengan 3 juara menjadi 30 babak × 3 anak.
     */
    public function autoRunnersPerHeat(int $entrantCount): int
    {
        $entrants = max(1, $entrantCount);
        $wanted = $this->stages === 'no_final' ? (int) $this->champion_count : 6;

        return max(2, min($wanted, $entrants));
    }

    /**
     * Angka gruping yang dihitung dari jumlah peserta yang benar-benar masuk.
     * Dipakai untuk pratinjau di form dan, pada mode otomatis, saat babak
     * benar-benar disusun.
     *
     * Ukuran grup otomatis diambil dari lima babak supaya satu grup selalu
     * berupa satu blok jadwal yang wajar: 3 orang per babak menjadi 15 atlet
     * per grup, 6 orang per babak menjadi 30 atlet per grup.
     *
     * @return array{runners_per_heat: int, qualify_count: int, semi_finalists: int, finalists: int, athletes_per_group: int}
     */
    public function autoGrouping(int $entrantCount): array
    {
        $entrants = max(1, $entrantCount);
        $runners = $this->autoRunnersPerHeat($entrants);

        return [
            'runners_per_heat' => $runners,
            'qualify_count' => max(1, min($runners, (int) ceil($runners / 2))),
            'semi_finalists' => max(2, min($entrants, 4)),
            'finalists' => max(2, min($entrants, 8)),
            'athletes_per_group' => $runners * 5,
        ];
    }

    /**
     * Orang per babak yang benar-benar dipakai saat babak disusun: hasil
     * hitungan otomatis bila mode otomatis, atau angka yang diisi panitia.
     */
    public function effectiveRunnersPerHeat(int $entrantCount): int
    {
        return $this->grouping_mode === 'auto'
            ? $this->autoRunnersPerHeat($entrantCount)
            : (int) $this->runners_per_heat;
    }

    /**
     * Orang per grup yang dipakai saat urutan lomba disusun. Grup adalah
     * blok yang disiapkan panitia pada hari lomba, jadi ukurannya tidak
     * boleh lebih kecil daripada satu babak.
     */
    public function effectiveAthletesPerGroup(int $entrantCount): int
    {
        $perHeat = $this->effectiveRunnersPerHeat($entrantCount);
        $wanted = $this->grouping_mode === 'auto'
            ? $this->autoGrouping($entrantCount)['athletes_per_group']
            : (int) $this->athletes_per_group;

        return max($perHeat, min(max(1, $wanted), max($perHeat, $entrantCount)));
    }

    /** Susunan babak untuk kategori dan mata lomba ini sudah dirilis. */
    public function isReleased(): bool
    {
        return $this->released_at !== null;
    }

    /** Bagan turnamen untuk kategori dan mata lomba ini sudah dibagikan. */
    public function isBracketReleased(): bool
    {
        return $this->bracket_released_at !== null;
    }

    /** Sistem nilai yang dipakai bagan, atau null bila disetel menyusul. */
    public function bracketSystem(): ?string
    {
        $system = (string) ($this->bracketConfig()['system'] ?? $this->scoring_system);

        return array_key_exists($system, self::BRACKET_SYSTEMS) ? $system : null;
    }

    /** Label sistem nilai untuk tampilan; "qualification" adalah sistem gugur. */
    public function bracketSystemLabel(): string
    {
        return self::BRACKET_SYSTEMS[$this->bracketSystem() ?? ''] ?? 'Belum disetel';
    }

    /**
     * Pengaturan bagan per babak. Nilai tersimpan digabung dengan bawaan
     * dari setting perlombaan supaya baris lama tetap punya konfigurasi
     * lengkap.
     *
     * @return array<string, array{mode: string, per_heat: int, advance: int}>
     */
    public function bracketConfig(): array
    {
        $ladder = $this->stageLadder();
        $perHeat = max(1, (int) $this->runners_per_heat);
        $advance = max(1, min($perHeat, (int) $this->qualify_count));

        $config = [
            'penyisihan' => ['mode' => 'normal', 'per_heat' => $perHeat, 'advance' => $advance],
            'perempatfinal' => ['mode' => in_array('perempatfinal', $ladder, true) ? 'normal' : 'skip', 'per_heat' => $perHeat, 'advance' => $advance],
            'semifinal' => ['mode' => in_array('semi_final', $ladder, true) ? 'normal' : 'skip', 'per_heat' => $perHeat, 'advance' => $advance],
            'final' => ['mode' => in_array('final', $ladder, true) ? 'normal' : 'skip', 'per_heat' => $perHeat, 'advance' => $advance],
            'podium' => ['mode' => 'normal', 'per_heat' => 1, 'advance' => 1],
            'system' => array_key_exists((string) $this->scoring_system, self::BRACKET_SYSTEMS)
                ? (string) $this->scoring_system
                : 'qualification',
        ];

        $saved = is_array($this->bracket_config) ? $this->bracket_config : [];

        if (is_string($saved['system'] ?? null) && array_key_exists($saved['system'], self::BRACKET_SYSTEMS)) {
            $config['system'] = $saved['system'];
        }

        foreach ($config as $key => $default) {
            if ($key === 'system') {
                continue;
            }

            $stage = array_merge($default, array_intersect_key((array) ($saved[$key] ?? []), $default));
            $mode = array_key_exists((string) $stage['mode'], self::BRACKET_MODES) ? (string) $stage['mode'] : $default['mode'];
            $stagePerHeat = max(1, min(50, (int) $stage['per_heat']));

            $config[$key] = [
                'mode' => $mode,
                'per_heat' => $stagePerHeat,
                'advance' => max(1, min($stagePerHeat, (int) $stage['advance'])),
            ];
        }

        return $config;
    }

    /**
     * Orang per heat yang benar-benar disetel panitia di pengaturan bagan
     * untuk satu babak, atau null bila belum pernah disetel (hanya bawaan
     * turunan dari pengaturan perlombaan). Babak lanjutan yang belum
     * disetel memakai seluruh peserta lolos dalam satu heat secara default.
     */
    public function bracketStagePerHeat(string $stageKey): ?int
    {
        $saved = is_array($this->bracket_config) ? $this->bracket_config : [];
        $perHeat = $saved[$stageKey]['per_heat'] ?? null;

        return is_numeric($perHeat) ? max(1, min(50, (int) $perHeat)) : null;
    }

    public function scoringLabel(): string
    {
        return self::SCORING_SYSTEMS[$this->scoring_system] ?? self::SCORING_SYSTEMS['qualification'];
    }

    public function stageLabel(): string
    {
        return self::STAGES[$this->stages] ?? self::STAGES['direct_final'];
    }

    public function stageHint(): string
    {
        return self::STAGE_HINTS[$this->stages] ?? self::STAGE_HINTS['direct_final'];
    }

    public function opponentLabel(): string
    {
        return self::OPPONENT_SCOPES[$this->opponent_scope] ?? self::OPPONENT_SCOPES['mixed'];
    }
}

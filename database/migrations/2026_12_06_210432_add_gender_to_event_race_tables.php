<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Grup dan babak dulu hanya dibedakan oleh KU + mata lomba. Akibatnya
     * atlet putra dan putri bisa masuk satu babak meski KU-nya bukan KU
     * campuran. Kolom gender membuat keduanya bisa disusun terpisah tanpa
     * menghapus susunan lama; susunan lama yang sudah tercampur tetap
     * dipertahankan sampai panitia menekan "Susun ulang".
     */
    public function up(): void
    {
        Schema::table('event_race_groups', function (Blueprint $table): void {
            $table->string('gender', 10)->default('')->after('race');
        });

        Schema::table('event_race_heats', function (Blueprint $table): void {
            $table->string('gender', 10)->default('')->after('race');
        });

        Schema::table('event_race_entries', function (Blueprint $table): void {
            $table->string('gender', 10)->default('')->after('race');
        });

        $this->backfillGender();

        Schema::table('event_race_groups', function (Blueprint $table): void {
            $table->dropUnique('event_race_group_identity');
            $table->unique(
                ['event_id', 'category', 'race', 'gender', 'stage', 'number'],
                'event_race_group_identity'
            );
            $table->index(['event_id', 'category', 'race', 'gender'], 'event_race_groups_gender_lookup');
        });

        Schema::table('event_race_heats', function (Blueprint $table): void {
            $table->dropUnique('event_race_heat_identity');
            $table->unique(
                ['event_id', 'category', 'race', 'gender', 'stage', 'number'],
                'event_race_heat_identity'
            );
            $table->index(['event_id', 'category', 'race', 'gender'], 'event_race_heats_gender_lookup');
        });

        Schema::table('event_race_entries', function (Blueprint $table): void {
            $table->index(
                ['event_id', 'category', 'race', 'gender'],
                'event_race_entries_gender_lookup'
            );
        });
    }

    /**
     * Isi gender baris lama dari pendaftaran. Kalau satu babak/grup berisi
     * lebih dari satu gender, nilainya dibiarkan kosong karena memang belum
     * terpisah; penyusunan ulang akan memisahkannya.
     */
    private function backfillGender(): void
    {
        $genders = [];

        DB::table('event_registrations')
            ->select(['id', 'gender'])
            ->orderBy('id')
            ->chunkById(1000, function ($registrations) use (&$genders): void {
                foreach ($registrations as $registration) {
                    $genders[(int) $registration->id] = $this->normalizeGender($registration->gender);
                }
            });

        DB::table('event_race_entries')
            ->select(['id', 'event_registration_id'])
            ->orderBy('id')
            ->chunkById(1000, function ($entries) use ($genders): void {
                foreach ($entries as $entry) {
                    DB::table('event_race_entries')
                        ->where('id', $entry->id)
                        ->update(['gender' => $genders[(int) $entry->event_registration_id] ?? '']);
                }
            });

        $heatGenders = DB::table('event_race_entries')
            ->select(['event_race_heat_id', 'gender'])
            ->distinct()
            ->get()
            ->groupBy('event_race_heat_id');

        foreach ($heatGenders as $heatId => $rows) {
            DB::table('event_race_heats')
                ->where('id', $heatId)
                ->update(['gender' => $rows->count() === 1 ? (string) $rows->first()->gender : '']);
        }

        $groupGenders = DB::table('event_race_heats')
            ->select(['event_race_group_id', 'gender'])
            ->whereNotNull('event_race_group_id')
            ->distinct()
            ->get()
            ->groupBy('event_race_group_id');

        foreach ($groupGenders as $groupId => $rows) {
            DB::table('event_race_groups')
                ->where('id', $groupId)
                ->update(['gender' => $rows->count() === 1 ? (string) $rows->first()->gender : '']);
        }
    }

    private function normalizeGender(mixed $gender): string
    {
        return in_array($gender, ['male', 'female'], true) ? (string) $gender : '';
    }

    public function down(): void
    {
        Schema::table('event_race_groups', function (Blueprint $table): void {
            $table->dropIndex('event_race_groups_gender_lookup');
            $table->dropUnique('event_race_group_identity');
        });

        Schema::table('event_race_heats', function (Blueprint $table): void {
            $table->dropIndex('event_race_heats_gender_lookup');
            $table->dropUnique('event_race_heat_identity');
        });

        Schema::table('event_race_entries', function (Blueprint $table): void {
            $table->dropIndex('event_race_entries_gender_lookup');
        });

        // Nomor lama harus unik lagi tanpa gender. Urutkan ulang supaya
        // rollback tidak gagal ketika putra dan putri sama-sama punya Grup 1.
        $this->renumber('event_race_groups', ['event_id', 'category', 'race', 'stage']);
        $this->renumber('event_race_heats', ['event_id', 'category', 'race', 'stage']);

        Schema::table('event_race_groups', function (Blueprint $table): void {
            $table->unique(
                ['event_id', 'category', 'race', 'stage', 'number'],
                'event_race_group_identity'
            );
        });

        Schema::table('event_race_heats', function (Blueprint $table): void {
            $table->unique(
                ['event_id', 'category', 'race', 'stage', 'number'],
                'event_race_heat_identity'
            );
        });

        Schema::table('event_race_entries', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });

        Schema::table('event_race_heats', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });

        Schema::table('event_race_groups', function (Blueprint $table): void {
            $table->dropColumn('gender');
        });
    }

    /**
     * @param  array<int, string>  $keys
     */
    private function renumber(string $table, array $keys): void
    {
        $identities = DB::table($table)
            ->select($keys)
            ->distinct()
            ->get();

        foreach ($identities as $identity) {
            $query = DB::table($table);

            foreach ($keys as $key) {
                $query->where($key, $identity->{$key});
            }

            $rows = $query->orderBy('gender')->orderBy('number')->orderBy('id')->get(['id']);

            foreach ($rows as $index => $row) {
                DB::table($table)->where('id', $row->id)->update(['number' => $index + 1]);
            }
        }
    }
};

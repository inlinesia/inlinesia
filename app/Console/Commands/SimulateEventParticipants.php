<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\EventRegistrationFinancialEntry;
use App\Models\User;
use App\Services\AssignBibNumber;
use App\Services\CategoryFeeCalculator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Buat peserta SIMULASI untuk event yang sudah terdaftar (approved/terbuka).
 *
 * Tidak memakai Faker (paket dev-only) supaya bisa dijalankan di server
 * produksi. Nama, email, NIK, kategori, mata lomba, kelamin, dan tanggal lahir
 * dibuat acak; semua akun memakai kata sandi standar dan email terverifikasi
 * supaya langsung bisa dipakai login. Semua pendaftaran disetujui (approved)
 * dan terbayar lunas (paid) serta diberi BIB supaya siap hari lomba.
 *
 * Tidak mengubah data event itu sendiri, hanya menambah akun + pendaftaran.
 */
class SimulateEventParticipants extends Command
{
    /**
     * @var string
     */
    protected $signature = 'events:simulate-participants
        {event : ID atau nama event yang sudah terdaftar}
        {--count=300 : Jumlah peserta simulasi}
        {--password=12345678 : Kata sandi standar semua akun}
        {--email-domain=inlinesia.com : Domain email akun simulasi}';

    /**
     * @var string
     */
    protected $description = 'Buat peserta simulasi acak (nama/email unik, lunas, disetujui, siap hari lomba) untuk event yang sudah terdaftar';

    /** Kode wilayah untuk NIK 16 digit yang sah (Kabupaten Bogor). */
    private const NIK_REGION = '320101';

    /** @var list<string> */
    private const FIRST_NAMES = [
        'Aditya', 'Aisyah', 'Andi', 'Anisa', 'Arif', 'Ayu', 'Bagas', 'Bella', 'Bimo', 'Cantika',
        'Daffa', 'Dewi', 'Dian', 'Dimas', 'Eka', 'Elsa', 'Fajar', 'Farah', 'Galih', 'Gita',
        'Hendra', 'Ika', 'Ilham', 'Indah', 'Intan', 'Joko', 'Kania', 'Kevin', 'Lestari', 'Lukman',
        'Maya', 'Mega', 'Mira', 'Nanda', 'Nia', 'Nikita', 'Nova', 'Okta', 'Putri', 'Raka',
        'Rani', 'Reza', 'Rizki', 'Sari', 'Sinta', 'Tiara', 'Umar', 'Vina', 'Wahyu', 'Yuni',
    ];

    /** @var list<string> */
    private const LAST_NAMES = [
        'Anggara', 'Budiman', 'Cahyono', 'Darmawan', 'Effendi', 'Firdaus', 'Gunawan', 'Hakim', 'Halim', 'Irawan',
        'Jaya', 'Kurniawan', 'Laksana', 'Maulana', 'Nasution', 'Octaviani', 'Permana', 'Prasetyo', 'Putra', 'Ramadhan',
        'Saputra', 'Santoso', 'Setiawan', 'Siregar', 'Susanto', 'Tanaka', 'Utama', 'Wibowo', 'Yusuf', 'Zahra',
    ];

    public function handle(AssignBibNumber $assignBibNumber, CategoryFeeCalculator $feeCalculator): int
    {
        $event = $this->resolveEvent((string) $this->argument('event'));

        if ($event === null) {
            $this->error('Event tidak ditemukan: '.$this->argument('event'));

            return self::FAILURE;
        }

        $count = max(1, (int) $this->option('count'));
        $password = (string) $this->option('password');
        $domain = (string) $this->option('email-domain');

        $categories = array_values(array_filter(
            array_map(fn ($category): string => trim((string) $category), $event->categories ?? []),
            fn (string $category): bool => $category !== '',
        ));
        $races = array_values(array_filter(
            array_map(fn ($race): string => trim((string) $race), $event->races ?? []),
            fn (string $race): bool => $race !== '',
        ));

        /** @var array<string, array<string, mixed>> $rulesByCategory */
        $rulesByCategory = collect($event->category_rules ?? [])
            ->filter(fn ($rule): bool => is_array($rule) && isset($rule['name']))
            ->keyBy(fn ($rule): string => (string) $rule['name'])
            ->all();

        // Acak pada semua kategori: tiap kategori minimal sekali + sisanya acak, urutan diacak.
        $categoryAssignments = $this->buildCategoryAssignments($categories, $count);

        $usedEmails = [];
        $created = 0;

        $this->info("Membuat {$count} peserta simulasi untuk event \"{$event->name}\" (id {$event->id})...");

        $bar = $this->output->createProgressBar($count);
        $bar->start();

        for ($index = 0; $index < $count; $index++) {
            $name = $this->randomName();
            $gender = random_int(0, 1) === 0 ? 'male' : 'female';
            $birthDate = $this->randomBirthDate();
            $email = $this->uniqueEmail($name, $domain, $usedEmails);

            $category = $categories === [] ? null : $categoryAssignments[$index];
            $selectedRaces = $this->randomRaceSubset($races);
            $rule = $category !== null ? ($rulesByCategory[$category] ?? []) : [];

            $breakdown = $feeCalculator->breakdown($rule, $selectedRaces);
            $feeTotal = max(0, (int) ($breakdown['total'] ?? 0));

            DB::transaction(function () use (
                $event,
                $name,
                $gender,
                $birthDate,
                $email,
                $password,
                $category,
                $selectedRaces,
                $breakdown,
                $feeTotal,
                $index,
                $assignBibNumber,
                &$created
            ): void {
                $nik = $this->uniqueNik($gender, $birthDate);

                $user = new User;
                $user->forceFill([
                    'name' => $name,
                    'email' => $email,
                    'password' => Hash::make($password),
                    'email_verified_at' => now(),
                    'role' => 'individual',
                    'phone' => '08123456'.str_pad((string) (100 + ($index % 9000)), 4, '0', STR_PAD_LEFT),
                    'address' => 'Kediri, Jawa Timur',
                ])->save();

                $registration = EventRegistration::query()->create([
                    'event_id' => $event->id,
                    'user_id' => $user->id,
                    'participant_name' => $name,
                    'nickname' => null,
                    'nik' => $nik,
                    'nik_hash' => EventRegistration::identityHash($nik),
                    'nationality' => null,
                    'gender' => $gender,
                    'date_of_birth' => $birthDate,
                    'address' => 'Kediri, Jawa Timur',
                    'guardian_name' => 'Wali '.$name,
                    'whatsapp' => '08123456'.str_pad((string) (100 + ($index % 9000)), 4, '0', STR_PAD_LEFT),
                    'birth_year' => (int) substr($birthDate, 0, 4),
                    'club_name' => null,
                    'category' => $category,
                    'fee_total' => $feeTotal,
                    'fee_breakdown' => $breakdown,
                    'races' => $selectedRaces,
                    'status' => 'approved',
                    'payment_status' => 'paid',
                    'payment_channel' => 'simulation',
                    'confirmed_paid_at' => now(),
                ]);

                // Bukti pembayaran penuh supaya amountPaid() == fee_total (lunas).
                EventRegistrationFinancialEntry::query()->create([
                    'event_id' => $event->id,
                    'event_registration_id' => $registration->id,
                    'type' => 'payment',
                    'amount' => $feeTotal,
                    'description' => 'Simulasi pembayaran pendaftaran '.$name,
                    'occurred_at' => now(),
                    'recorded_by' => null,
                ]);

                // Siap hari lomba: beri BIB unik per event.
                $assignBibNumber->assign($registration->refresh());

                $created++;
            });

            $bar->advance();
        }

        $bar->finish();
        $this->newLine(2);
        $this->info("Selesai. {$created} peserta simulasi dibuat (approved + paid + BIB).");
        $this->line('Kata sandi semua akun: '.$password);
        $this->line('Contoh email: '.implode(', ', array_slice($usedEmails, 0, 3)).', ...');
        $this->line('Kategori: '.($categories === [] ? '(tidak ada kategori event)' : implode(', ', $categories)));

        return self::SUCCESS;
    }

    private function resolveEvent(string $event): ?Event
    {
        $query = Event::query();

        if (ctype_digit($event)) {
            return $query->find((int) $event);
        }

        return $query->where('name', $event)
            ->orWhere('name', 'like', '%'.$event.'%')
            ->first();
    }

    /**
     * Nama acak (nama depan + nama belakang) tanpa Faker.
     */
    private function randomName(): string
    {
        $first = self::FIRST_NAMES[array_rand(self::FIRST_NAMES)];
        $last = self::LAST_NAMES[array_rand(self::LAST_NAMES)];

        return $first.' '.$last;
    }

    /**
     * Tanggal lahir acak (Y-m-d), umur sekitar 5..45 tahun.
     */
    private function randomBirthDate(): string
    {
        $year = random_int(1980, 2018);
        $month = random_int(1, 12);
        $day = random_int(1, 28);

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }

    /**
     * @param  array<int, string>  $usedEmails
     */
    private function uniqueEmail(string $name, string $domain, array &$usedEmails): string
    {
        $base = Str::slug($name, '.');

        if ($base === '') {
            $base = 'peserta';
        }

        $candidate = $base.'@'.$domain;
        $suffix = 1;

        while (in_array($candidate, $usedEmails, true) || User::query()->where('email', $candidate)->exists()) {
            $suffix++;
            $candidate = $base.'.'.$suffix.'@'.$domain;
        }

        $usedEmails[] = $candidate;

        return $candidate;
    }

    /**
     * NIK 16 digit sah (kode wilayah + DD(+40 perempuan)+MM+YY+serial), unik.
     */
    private function uniqueNik(string $gender, string $birthDate): string
    {
        $day = (int) substr($birthDate, 8, 2);
        $month = substr($birthDate, 5, 2);
        $year = substr($birthDate, 2, 2);
        $day += $gender === 'female' ? 40 : 0;

        do {
            $nik = self::NIK_REGION
                .str_pad((string) $day, 2, '0', STR_PAD_LEFT)
                .$month
                .$year
                .str_pad((string) random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        } while (EventRegistration::query()->where('nik_hash', EventRegistration::identityHash($nik))->exists());

        return $nik;
    }

    /**
     * Bangun daftar kategori per peserta: acak, tiap kategori event minimal
     * sekali (kalau jumlah peserta mencukupi), sisanya acak, urutan diacak.
     *
     * @param  array<int, string>  $categories
     * @return array<int, ?string>
     */
    private function buildCategoryAssignments(array $categories, int $count): array
    {
        if ($categories === []) {
            return array_fill(0, $count, null);
        }

        $assignments = array_fill(0, $count, null);

        foreach ($categories as $position => $category) {
            if ($position < $count) {
                $assignments[$position] = $category;
            }
        }

        for ($position = count($categories); $position < $count; $position++) {
            $assignments[$position] = $categories[array_rand($categories)];
        }

        shuffle($assignments);

        return $assignments;
    }

    /**
     * @param  array<int, string>  $races
     * @return array<int, string>
     */
    private function randomRaceSubset(array $races): array
    {
        if ($races === []) {
            return [];
        }

        $shuffled = $races;
        shuffle($shuffled);
        $take = random_int(1, count($shuffled));

        return array_values(array_slice($shuffled, 0, $take));
    }
}

<?php

namespace App\Enums;

/**
 * Pilihan tema sertifikat/piagam yang tersedia untuk halaman cetak admin.
 *
 * Menambah tema baru cukup menambah kasus enum, label, dan CSS
 * `.certificate--<slug>` di resources/css/certificate.css.
 */
enum CertificateTheme: string
{
    case Classic = 'klasik';
    case Gold = 'emas';
    case Modern = 'modern';

    /**
     * Label singkat yang tampil pada pilihan tema di formulir cetak.
     */
    public function label(): string
    {
        return match ($this) {
            self::Classic => 'Klasik',
            self::Gold => 'Emas',
            self::Modern => 'Modern',
        };
    }

    /**
     * Deskripsi singkat untuk membantu admin memilih tema.
     */
    public function description(): string
    {
        return match ($this) {
            self::Classic => 'Bingkai ganda, nuansa krem dan biru tua.',
            self::Gold => 'Aksen emas, latar hangat untuk piagam penghargaan.',
            self::Modern => 'Garis tegas, aksen coral untuk kesan segar.',
        };
    }

    /**
     * Daftar tema yang tersedia untuk halaman cetak.
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return self::cases();
    }
}

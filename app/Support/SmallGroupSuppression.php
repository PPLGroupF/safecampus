<?php

namespace App\Support;

/**
 * Menyembunyikan kelompok data yang jumlahnya terlalu kecil (kurang dari batas, bawaan 5).
 *
 * Contoh: jika hanya 2 laporan berasal dari satu unit kecil, menampilkan angka "2" bisa membantu
 * orang menebak siapa pelapornya. Kelompok seperti itu ditampilkan sebagai "<5".
 *
 * Dipakai oleh dashboard agregat (SAF-461) dan ekspor rekap CSV (SAF-467).
 */
class SmallGroupSuppression
{
    public const DEFAULT_MIN = 5;

    /**
     * @param  array<int, array{label: string, jumlah: ?int, disembunyikan?: bool}>  $groups
     * @return array<int, array{label: string, jumlah: ?int, disembunyikan: bool}>
     */
    public static function apply(array $groups, int $min = self::DEFAULT_MIN): array
    {
        return array_map(function (array $group) use ($min) {
            $hidden = self::shouldHide($group['jumlah'], $min);

            return [
                'label' => $group['label'],
                // Angka asli tidak dikirim ke tampilan sama sekali jika disembunyikan.
                'jumlah' => $hidden ? null : $group['jumlah'],
                'disembunyikan' => $hidden,
            ];
        }, $groups);
    }

    /** Jumlah 1 sampai (batas - 1) disembunyikan. Nol tetap ditampilkan karena tidak mengungkap siapa pun. */
    public static function shouldHide(?int $count, int $min = self::DEFAULT_MIN): bool
    {
        return $count !== null && $count > 0 && $count < $min;
    }

    /** Teks untuk satu angka: angka asli, atau "<5" jika disembunyikan. */
    public static function format(int $count, int $min = self::DEFAULT_MIN): string
    {
        return self::shouldHide($count, $min) ? '<'.$min : (string) $count;
    }
}

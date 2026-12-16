<?php

namespace App\Support;

use InvalidArgumentException;

class JadwalSlotService
{
    public const MINUTES_PER_JP = 45;

    public const DAILY_TARGET_JP = 10;

    public const DAILY_TARGET_HARD_SKILL_JP = 8;

    public const DAILY_TARGET_SOFT_SKILL_JP = 2;

    public const ISOMA = [
        'mulai' => '11:45',
        'selesai' => '12:45',
        'after_jp' => 5,
    ];

    public const SLOTS = [
        1 => ['mulai' => '08:00', 'selesai' => '08:45'],
        2 => ['mulai' => '08:45', 'selesai' => '09:30'],
        3 => ['mulai' => '09:30', 'selesai' => '10:15'],
        4 => ['mulai' => '10:15', 'selesai' => '11:00'],
        5 => ['mulai' => '11:00', 'selesai' => '11:45'],
        6 => ['mulai' => '12:45', 'selesai' => '13:30'],
        7 => ['mulai' => '13:30', 'selesai' => '14:15'],
        8 => ['mulai' => '14:15', 'selesai' => '15:00'],
        9 => ['mulai' => '15:00', 'selesai' => '15:45'],
        10 => ['mulai' => '15:45', 'selesai' => '16:30'],
    ];

    public const METODE_OPTIONS = [
        'Hard Skill',
        'Soft Skill',
    ];

    public static function resolveRange(int $jpMulai, int $jpSelesai): array
    {
        if (! isset(self::SLOTS[$jpMulai], self::SLOTS[$jpSelesai]) || $jpMulai > $jpSelesai) {
            throw new InvalidArgumentException('Rentang slot JP tidak valid.');
        }

        $jumlahJp = ($jpSelesai - $jpMulai) + 1;

        return [
            'jp_mulai' => $jpMulai,
            'jp_selesai' => $jpSelesai,
            'jumlah_jp' => $jumlahJp,
            'durasi_menit' => $jumlahJp * self::MINUTES_PER_JP,
            'waktu_mulai' => self::SLOTS[$jpMulai]['mulai'].':00',
            'waktu_selesai' => self::SLOTS[$jpSelesai]['selesai'].':00',
            'includes_isoma' => $jpMulai <= self::ISOMA['after_jp'] && $jpSelesai > self::ISOMA['after_jp'],
        ];
    }

    public static function isSoftSkill(?string $metode): bool
    {
        return strcasecmp(trim((string) $metode), 'Soft Skill') === 0;
    }

    public static function frontendConfig(): array
    {
        return [
            'slots' => self::SLOTS,
            'isoma' => self::ISOMA,
            'minutes_per_jp' => self::MINUTES_PER_JP,
        ];
    }
}

<?php

namespace App\Services\Dashboard;

use Illuminate\Support\Carbon;

/**
 * Utilitas format tanggal, foto, dan kelas warna untuk AdminKaca.
 */
final class AdminKacaSupport
{
    private const PHOTO = [
        'plastik' => 'plastik.jpg',
        'pangan' => 'ampas-tahu.jpg',
        'tekstil' => 'kain.jpg',
        'kayu' => 'serbuk-kayu.jpg',
        'kertas' => 'kardus.jpg',
    ];

    private const DAYS = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    public function photo(?string $class): string
    {
        return asset('images/material/'.(self::PHOTO[$class ?? ''] ?? 'kardus.jpg'));
    }

    public function classOf(?string $kategori): ?string
    {
        return DashboardSupport::categoryColor($kategori);
    }

    public function dayName(Carbon $d): string
    {
        return self::DAYS[$d->dayOfWeek];
    }

    public function monthShort(Carbon $d): string
    {
        return self::MONTHS[$d->month - 1];
    }

    public function dayMonth(Carbon $d): string
    {
        return $d->format('j').' '.$this->monthShort($d);
    }

    public function humanHours(int $h): string
    {
        return $h >= 48 ? intdiv($h, 24).' hari' : $h.' jam';
    }
}

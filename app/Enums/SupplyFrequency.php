<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Frekuensi pengulangan jadwal pasokan berkala sesuai ENUM DDL `supply_schedules.frekuensi` (PBI-10 / SYM-14).
 */
enum SupplyFrequency: string
{
    case MINGGUAN = 'MINGGUAN';
    case BULANAN = 'BULANAN';

    public function label(): string
    {
        return StatusMap::label('supply_schedules.frekuensi', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('supply_schedules.frekuensi', $this->value);
    }
}

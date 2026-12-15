<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Status jadwal pasokan berkala sesuai ENUM DDL `supply_schedules.status` (PBI-10 / SYM-14).
 */
enum SupplyScheduleStatus: string
{
    case AKTIF = 'AKTIF';
    case DIHENTIKAN = 'DIHENTIKAN';

    public function label(): string
    {
        return StatusMap::label('supply_schedules.status', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('supply_schedules.status', $this->value);
    }
}

<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Jenis tiket sengketa, sesuai ENUM DDL `disputes.jenis` (PBI-12 / PBI-13).
 */
enum DisputeType: string
{
    case SELISIH_TONASE = 'SELISIH_TONASE';
    case KADAR_AIR = 'KADAR_AIR';
    case MUTU = 'MUTU';
    case LAINNYA = 'LAINNYA';

    public function label(): string
    {
        return StatusMap::label('disputes.jenis', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('disputes.jenis', $this->value);
    }
}

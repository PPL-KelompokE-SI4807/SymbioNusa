<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Hasil akhir verifikasi mutu, sesuai ENUM DDL `inspection_results.hasil` (PBI-19 / SYM-23).
 */
enum InspectionOutcome: string
{
    case LULUS = 'LULUS';
    case GAGAL = 'GAGAL';

    public function label(): string
    {
        return StatusMap::label('inspection_results.hasil', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('inspection_results.hasil', $this->value);
    }
}

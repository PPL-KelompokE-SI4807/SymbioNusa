<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Status laporan hasil verifikasi mutu, sesuai ENUM DDL `inspection_results.status` (PBI-19 / SYM-23).
 */
enum InspectionResultStatus: string
{
    case DRAF = 'DRAF';
    case FINAL = 'FINAL';

    public function label(): string
    {
        return StatusMap::label('inspection_results.status', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('inspection_results.status', $this->value);
    }
}

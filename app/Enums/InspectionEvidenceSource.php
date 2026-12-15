<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Sumber bukti verifikasi mutu, sesuai ENUM DDL `inspection_results.sumber_bukti` (PBI-19 / SYM-23).
 */
enum InspectionEvidenceSource: string
{
    case FOTO = 'FOTO';
    case LAB = 'LAB';
    case LAPANGAN = 'LAPANGAN';

    public function label(): string
    {
        return StatusMap::label('inspection_results.sumber_bukti', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('inspection_results.sumber_bukti', $this->value);
    }
}

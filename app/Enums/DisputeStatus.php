<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Status tiket sengketa, sesuai ENUM DDL `disputes.status` (PBI-12 / PBI-13).
 */
enum DisputeStatus: string
{
    case DIBUKA = 'DIBUKA';
    case DIPROSES = 'DIPROSES';
    case SELESAI = 'SELESAI';
    case DITARIK = 'DITARIK';

    public function label(): string
    {
        return StatusMap::label('disputes.status', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('disputes.status', $this->value);
    }
}

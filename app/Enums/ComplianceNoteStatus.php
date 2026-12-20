<?php

namespace App\Enums;

use App\Support\StatusMap;

enum ComplianceNoteStatus: string
{
    case TEMUAN = 'TEMUAN';
    case PERINGATAN = 'PERINGATAN';
    case DITINDAKLANJUTI = 'DITINDAKLANJUTI';
    case SELESAI = 'SELESAI';

    public function label(): string
    {
        return StatusMap::label('compliance_notes.status_tindak_lanjut', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('compliance_notes.status_tindak_lanjut', $this->value);
    }
}

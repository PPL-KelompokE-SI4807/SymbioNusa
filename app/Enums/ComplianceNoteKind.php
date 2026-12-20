<?php

namespace App\Enums;

use App\Support\StatusMap;

enum ComplianceNoteKind: string
{
    case TEMUAN = 'TEMUAN';
    case PERINGATAN = 'PERINGATAN';

    public function label(): string
    {
        return StatusMap::label('compliance_notes.jenis', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('compliance_notes.jenis', $this->value);
    }
}

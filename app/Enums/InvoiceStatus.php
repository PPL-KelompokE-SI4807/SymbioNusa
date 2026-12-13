<?php

namespace App\Enums;

use App\Support\StatusMap;

enum InvoiceStatus: string
{
    case TERBIT = 'TERBIT';
    case DIBAYAR = 'DIBAYAR';
    case VOID = 'VOID';

    public function label(): string
    {
        return StatusMap::label('invoices.status', $this);
    }

    public function badge(): string
    {
        return StatusMap::badge('invoices.status', $this);
    }
}

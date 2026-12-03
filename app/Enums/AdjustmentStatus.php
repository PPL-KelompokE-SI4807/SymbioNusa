<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Status nota penyesuaian penerimaan barang, sesuai ENUM DDL `goods_receipts.status_penyesuaian` (PBI-12 / SYM-16).
 */
enum AdjustmentStatus: string
{
    case TIDAK_ADA = 'TIDAK_ADA';
    case MENUNGGU = 'MENUNGGU';
    case SELESAI = 'SELESAI';

    public function label(): string
    {
        return StatusMap::label('goods_receipts.status_penyesuaian', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('goods_receipts.status_penyesuaian', $this->value);
    }
}

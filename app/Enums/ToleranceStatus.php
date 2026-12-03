<?php

namespace App\Enums;

use App\Support\StatusMap;

/**
 * Status evaluasi toleransi penerimaan barang, sesuai ENUM DDL `goods_receipts.status_toleransi` (PBI-12 / SYM-16).
 */
enum ToleranceStatus: string
{
    case DALAM = 'DALAM';
    case DI_LUAR = 'DI_LUAR';

    public function label(): string
    {
        return StatusMap::label('goods_receipts.status_toleransi', $this->value);
    }

    public function badge(): string
    {
        return StatusMap::badge('goods_receipts.status_toleransi', $this->value);
    }
}

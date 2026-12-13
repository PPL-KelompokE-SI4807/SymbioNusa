<?php

namespace App\Services\Invoice;

use App\Models\Invoice;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DomainException;

class InvoiceNumberGenerator
{
    /**
     * Mengusulkan nomor berikutnya. Indeks unik invoices menjaga nomor saat penyimpanan.
     */
    public function next(CarbonInterface $issuedAt): string
    {
        $year = CarbonImmutable::instance($issuedAt)->setTimezone('Asia/Jakarta')->year;
        $prefix = "INV-{$year}-";
        $lastNumber = Invoice::query()
            ->whereBetween('nomor', [$prefix.'0000', $prefix.'9999'])
            ->where('nomor', 'regexp', "^{$prefix}[0-9]{4}$")
            ->orderByDesc('nomor')
            ->toBase()
            ->value('nomor');

        $sequence = is_string($lastNumber) ? (int) substr($lastNumber, -4) + 1 : 1;

        if ($sequence > 9999) {
            throw new DomainException("Nomor invoice untuk tahun {$year} sudah habis.");
        }

        return sprintf('%s%04d', $prefix, $sequence);
    }
}

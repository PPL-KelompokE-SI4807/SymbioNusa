<?php

namespace App\Services\Impact;

use App\Models\ImpactFactor;
use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use DomainException;

class ImpactCalculator
{
    /**
     * @return array{
     *     tonase_ton: string,
     *     hemat_seller_rp: string,
     *     hemat_buyer_rp: string,
     *     co2e_dihindari_kg: string,
     *     co2e_angkutan_kg: string,
     *     co2e_net_kg: string
     * }
     */
    public function calculate(ImpactFactor $factor, string $weightKg, string $distanceKm, string $agreedPricePerKg): array
    {
        $weight = BigDecimal::of($weightKg);
        $distance = BigDecimal::of($distanceKm);
        $agreedPrice = BigDecimal::of($agreedPricePerKg);

        if ($weight->isNegative() || $distance->isNegative() || $agreedPrice->isNegative()) {
            throw new DomainException('Berat, jarak, dan harga kesepakatan tidak boleh negatif.');
        }

        $tonnage = $weight->dividedByExact(1000);
        $sellerSavings = $weight->multipliedBy($agreedPrice->plus($this->parameter($factor->biaya_buang_ref)));
        $buyerSavings = $weight->multipliedBy($this->parameter($factor->harga_virgin_ref)->minus($agreedPrice));

        $substitutedEmissions = $this->parameter($factor->substitution_rate)->multipliedBy($this->parameter($factor->ef_virgin));
        $avoidedEmissions = $weight->multipliedBy(
            $this->parameter($factor->ef_buang)->plus($substitutedEmissions)->minus($this->parameter($factor->ef_proses)),
        );
        $transportEmissions = $tonnage->multipliedBy($distance)->multipliedBy($this->parameter($factor->ef_trans));
        $netEmissions = $avoidedEmissions->minus($transportEmissions);

        // Bulatkan hasil akhir sesuai presisi DDL agar perhitungan bersih memakai angka sebelum pembulatan.
        return [
            'tonase_ton' => (string) $tonnage->toScale(3, RoundingMode::HalfUp),
            'hemat_seller_rp' => (string) $sellerSavings->toScale(2, RoundingMode::HalfUp),
            'hemat_buyer_rp' => (string) $buyerSavings->toScale(2, RoundingMode::HalfUp),
            'co2e_dihindari_kg' => (string) $avoidedEmissions->toScale(2, RoundingMode::HalfUp),
            'co2e_angkutan_kg' => (string) $transportEmissions->toScale(2, RoundingMode::HalfUp),
            'co2e_net_kg' => (string) $netEmissions->toScale(2, RoundingMode::HalfUp),
        ];
    }

    private function parameter(?string $value): BigDecimal
    {
        if ($value === null) {
            throw new DomainException('Parameter faktor dampak belum lengkap.');
        }

        return BigDecimal::of($value);
    }
}

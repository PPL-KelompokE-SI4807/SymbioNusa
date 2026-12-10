<?php

namespace Tests\Unit;

use App\Models\ImpactFactor;
use App\Services\Impact\ImpactCalculator;
use DomainException;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('SYM-7')]
class ImpactCalculatorTest extends TestCase
{
    public function test_impact_matches_the_proposal_and_preview_example(): void
    {
        $result = (new ImpactCalculator)->calculate($this->factor(), '5000', '120', '600');

        $this->assertSame([
            'tonase_ton' => '5.000',
            'hemat_seller_rp' => '3750000.00',
            'hemat_buyer_rp' => '4500000.00',
            'co2e_dihindari_kg' => '5350.00',
            'co2e_angkutan_kg' => '60.00',
            'co2e_net_kg' => '5290.00',
        ], $result);
    }

    public function test_transport_and_net_emissions_use_unrounded_intermediate_values(): void
    {
        $result = (new ImpactCalculator)->calculate($this->factor(['ef_trans' => '1.0000']), '1.49', '100', '600');

        $this->assertSame('0.001', $result['tonase_ton']);
        $this->assertSame('1.59', $result['co2e_dihindari_kg']);
        $this->assertSame('0.15', $result['co2e_angkutan_kg']);
        $this->assertSame('1.45', $result['co2e_net_kg']);
    }

    public function test_negative_savings_and_net_emissions_are_preserved(): void
    {
        $result = (new ImpactCalculator)->calculate($this->factor(['ef_proses' => '2.0000']), '1000', '100', '1600');

        $this->assertSame('-100000.00', $result['hemat_buyer_rp']);
        $this->assertSame('-780.00', $result['co2e_dihindari_kg']);
        $this->assertSame('-790.00', $result['co2e_net_kg']);
    }

    public function test_missing_legacy_parameter_cannot_produce_an_estimate(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Parameter faktor dampak belum lengkap.');

        (new ImpactCalculator)->calculate($this->factor(['ef_trans' => null]), '5000', '120', '600');
    }

    public function test_negative_distance_is_rejected(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Berat, jarak, dan harga kesepakatan tidak boleh negatif.');

        (new ImpactCalculator)->calculate($this->factor(), '5000', '-1', '600');
    }

    /** @param array<string, string|null> $overrides */
    private function factor(array $overrides = []): ImpactFactor
    {
        return new ImpactFactor(array_replace([
            'ef_buang' => '0.5000',
            'ef_virgin' => '1.2000',
            'ef_proses' => '0.1500',
            'ef_trans' => '0.1000',
            'substitution_rate' => '0.60',
            'harga_virgin_ref' => '1500.00',
            'biaya_buang_ref' => '150.00',
        ], $overrides));
    }
}

<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Services\Invoice\InvoiceNumberGenerator;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceNumberGeneratorTest extends TestCase
{
    use DatabaseTransactions;

    public function test_nomor_melanjutkan_urutan_tertinggi_termasuk_invoice_void(): void
    {
        Invoice::factory()->create(['nomor' => 'INV-2097-0012']);
        Invoice::factory()->void()->create(['nomor' => 'INV-2097-0042']);
        Invoice::factory()->create(['nomor' => 'INV-2097-099X']);

        $generator = app(InvoiceNumberGenerator::class);
        $issuedAt = CarbonImmutable::parse('2097-06-15 08:00:00', 'Asia/Jakarta');

        $this->assertSame('INV-2097-0043', $generator->next($issuedAt));
    }

    public function test_urutan_dimulai_lagi_saat_tahun_berganti_di_wib(): void
    {
        Invoice::factory()->create(['nomor' => 'INV-2097-0012']);

        $generator = app(InvoiceNumberGenerator::class);
        $before = CarbonImmutable::parse('2097-12-31 16:59:59', 'UTC');
        $after = $before->addSecond();

        $this->assertSame('INV-2097-0013', $generator->next($before));
        $this->assertSame('INV-2098-0001', $generator->next($after));
    }

    public function test_generator_menolak_ketika_nomor_empat_digit_habis(): void
    {
        Invoice::factory()->create(['nomor' => 'INV-2099-9999']);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Nomor invoice untuk tahun 2099 sudah habis.');

        app(InvoiceNumberGenerator::class)->next(CarbonImmutable::parse('2099-01-01', 'Asia/Jakarta'));
    }
}

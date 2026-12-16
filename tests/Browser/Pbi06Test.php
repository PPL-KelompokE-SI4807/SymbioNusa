<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Support\Format;
use Illuminate\Support\Facades\File;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-10')]
class Pbi06Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    private const INVOICE_SEQUENCE_DIGITS = 4;

    public function test_dsk_pbi06_001_seller_issues_invoice_and_buyer_sees_bill(): void
    {
        $this->issue(false);
    }

    public function test_dsk_pbi06_014_duplicate_submission_from_second_tab(): void
    {
        $this->issue(true);
    }

    private function issue(bool $duplicate): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $po = $this->makeOrderWithVerification($seller['user']->company, $buyer['user']->company, [
            'status' => OrderStatus::LOLOS_INSPEKSI, 'volume_kg' => 800, 'harga_per_kg' => 600,
        ]);
        $this->browse(function (Browser $b) use ($seller, $buyer, $po, $duplicate) {
            $this->signInActor($b, $seller);
            $form = '/seller/invoices/terbitkan';
            $submit = 'form[action$="/terbitkan"] button[type=submit]';
            $first = $b->driver->getWindowHandle();
            $today = now('Asia/Jakarta');
            $prefix = 'INV-'.$today->year.'-';
            $pattern = '^'.$prefix.'[0-9]{'.self::INVOICE_SEQUENCE_DIGITS.'}$';
            $last = Invoice::where('nomor', 'regexp', $pattern)->max('nomor');
            $sequence = $last === null ? 1 : (int) substr($last, strlen($prefix)) + 1;
            $expected = $prefix.str_pad((string) $sequence, self::INVOICE_SEQUENCE_DIGITS, '0', STR_PAD_LEFT);
            $openForm = function () use ($b, $form, $po, $today, $expected) {
                $b->visit($form)->select('#invoice-po', (string) $po->getKey())->waitForText('480.000')
                    ->assertSee('800')->assertSee('600')->assertSee($po->buyer->nama)
                    ->assertSee($expected)->assertSee(Format::date($today->copy()->addDays(3)));
            };
            $openForm();
            if ($duplicate) {
                $b->script("window.open('about:blank','_blank')");
                $second = array_values(array_diff($b->driver->getWindowHandles(), [$first]))[0];
                $b->driver->switchTo()->window($second);
                $openForm();
                $b->driver->switchTo()->window($first);
            }
            $b->click($submit)->waitForLocation('/seller/invoices/daftar')->assertSee($expected.' berhasil diterbitkan');
            if ($duplicate) {
                $b->driver->switchTo()->window($second);
                try {
                    $b->click($submit)->waitForText('Tidak ada PO yang siap ditagih')->assertSee('Periksa kembali isian berikut')->screenshot('DSK-PBI06-014');
                } finally {
                    $b->driver->close();
                    $b->driver->switchTo()->window($first);
                }
            }
            $invoice = $po->invoices()->sole();
            $this->assertSame($expected, $invoice->nomor);
            $this->assertSame('TERBIT', $invoice->status);
            $this->assertSame('480000.00', $invoice->total);
            $this->assertSame($today->copy()->addDays(3)->toDateString(), $invoice->jatuh_tempo->toDateString());
            $this->assertSame(OrderStatus::INVOICED, $po->refresh()->status);
            $this->assertSame(1, $po->statusHistory()->where('ke', 'INVOICED')->count());
            $path = '/invoices/'.$invoice->getKey();
            $link = 'a[href$="'.$path.'"]';
            $b->refresh()->assertSee($expected)->click($link)->waitForLocation($path)->refresh()->assertSee($expected)->assertSee('480.000');
            if (! $duplicate) {
                $directory = storage_path('framework/dusk-pilot/'.uniqid('pdf-'));
                File::ensureDirectoryExists($directory);
                $b->driver->executeCustomCommand('/session/:sessionId/goog/cdp/execute', 'POST', [
                    'cmd' => 'Browser.setDownloadBehavior', 'params' => ['behavior' => 'allow', 'downloadPath' => realpath($directory)],
                ]);
                $file = $directory.'/invoice-'.$expected.'.pdf';
                $b->click('a[href$="/pdf"]')->waitUsing(90, 250, fn () => is_file($file));
                $this->assertSame('%PDF-', file_get_contents($file, false, null, 0, 5));
                $this->signInActor($b, $buyer);
                $b->visit('/buyer/invoices/daftar')->assertSee($expected)->assertPresent('a[href$="'.$path.'/bayar"]')
                    ->click($link)->waitForLocation($path)->assertSee($expected)->assertSee('480.000')->screenshot('DSK-PBI06-001');
            }
        });
    }
}

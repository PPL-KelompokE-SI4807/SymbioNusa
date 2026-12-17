<?php

namespace Tests\Browser\Pages;

use App\Models\Inspection;
use Laravel\Dusk\Browser;
use Laravel\Dusk\Page;

class Pbi19Page extends Page
{
    public function url(): string
    {
        return '/inspector/laporan-mutu';
    }

    public function assert(Browser $browser): void
    {
        $browser->assertPathIs($this->url())
            ->assertSee('Laporan Verifikasi Mutu');
    }

    public function openReport(Browser $browser, Inspection $inspection): void
    {
        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $browser->click('a[href$="'.$detailPath.'"]')
            ->waitForLocation($detailPath)
            ->waitForText('Parameter pemeriksaan');
    }

    public function fillParameterValue(Browser $browser, string $key, string $value): void
    {
        $selector = 'input[name="nilai['.$key.']"]';
        $browser->clear($selector);

        if ($value !== '') {
            $browser->type($selector, $value);
        }
    }

    public function selectEvidenceSource(Browser $browser, string $source): void
    {
        $browser->select('#sumber_bukti', $source);
    }

    public function fillSummary(Browser $browser, string $summary): void
    {
        $browser->clear('#ringkasan')->type('#ringkasan', $summary);
    }

    public function saveDraft(Browser $browser): void
    {
        $browser->click('button[type="submit"][name="aksi"][value="draf"]');
    }

    public function finalizeReport(Browser $browser): void
    {
        $browser->click('button[type="submit"][name="aksi"][value="final"]');
    }
}

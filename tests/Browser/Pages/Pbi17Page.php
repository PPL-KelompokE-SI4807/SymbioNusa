<?php

namespace Tests\Browser\Pages;

use App\Models\DocumentVerification;
use Laravel\Dusk\Browser;
use Laravel\Dusk\Page;

class Pbi17Page extends Page
{
    public function url(): string
    {
        return '/inspector/verifikasi-dokumen';
    }

    public function assert(Browser $browser): void
    {
        $browser->assertPathIs($this->url())
            ->assertSee('Verifikasi Dokumen');
    }

    public function filterByStatus(Browser $browser, string $status): void
    {
        $browser->click('a[href$="status='.$status.'"]')
            ->waitForText('Verifikasi Dokumen');
    }

    public function openVerification(Browser $browser, DocumentVerification $verification): void
    {
        $detailPath = '/inspector/verifikasi-dokumen/'.$verification->id_document_verification;

        $browser->click('a[href$="'.$detailPath.'"]')
            ->waitForLocation($detailPath)
            ->waitForText('Checklist Verifikasi');
    }

    public function checkAllChecklistItems(Browser $browser): void
    {
        foreach (array_keys(DocumentVerification::CHECKLIST_ITEMS) as $key) {
            $browser->check('input[type="checkbox"][name="checklist['.$key.']"]');
        }
    }

    public function submitApproval(Browser $browser): void
    {
        $browser->click('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_SETUJU.'"]');
    }

    public function submitRejection(Browser $browser, ?string $reason = null): void
    {
        if ($reason !== null) {
            $browser->clear('#alasan')->type('#alasan', $reason);
        }

        $browser->click('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_DITOLAK.'"]');
    }
}

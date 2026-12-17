<?php

namespace Tests\Browser\Pages;

use App\Models\PurchaseOrder;
use Laravel\Dusk\Browser;
use Laravel\Dusk\Page;

class Pbi18Page extends Page
{
    public function url(): string
    {
        return '/admin/penugasan-inspeksi';
    }

    public function assert(Browser $browser): void
    {
        $browser->assertPathIs($this->url())
            ->assertSee('Penugasan Inspeksi');
    }

    public function openAssignForm(Browser $browser, PurchaseOrder $order): void
    {
        $assignPath = '/admin/penugasan-inspeksi/'.$order->id_purchase_order.'/tugaskan';

        $browser->click('a[href$="'.$assignPath.'"]')
            ->waitForLocation($assignPath)
            ->waitForText('Form Penugasan Inspeksi');
    }

    public function selectInspector(Browser $browser, int $inspectorUserId): void
    {
        $browser->click('input[type="radio"][name="users_id_user"][value="'.$inspectorUserId.'"]');
    }

    public function selectMode(Browser $browser, string $mode): void
    {
        $browser->script(sprintf(
            "const el = document.querySelector('input[type=\"radio\"][name=\"mode_verifikasi\"][value=\"%s\"]'); if (el) { el.click(); el.dispatchEvent(new Event('change', { bubbles: true })); }",
            $mode
        ));
    }

    public function setSchedule(Browser $browser, string $isoLocalDateTime): void
    {
        $browser->script(sprintf(
            "const el = document.querySelector('#jadwal'); if (el) { el.value = '%s'; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true })); }",
            $isoLocalDateTime
        ));
    }

    public function submitAssignment(Browser $browser): void
    {
        $browser->click('form[action$="/tugaskan"] button[type="submit"]');
    }
}

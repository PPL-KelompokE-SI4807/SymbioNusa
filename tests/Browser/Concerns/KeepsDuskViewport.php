<?php

namespace Tests\Browser\Concerns;

use Laravel\Dusk\Browser;

trait KeepsDuskViewport
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tangkapan kegagalan tidak boleh mengubah viewport untuk kasus berikutnya.
        $this->browse(fn (Browser $browser) => $browser->disableFitOnFailure());
    }
}

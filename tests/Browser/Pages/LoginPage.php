<?php

namespace Tests\Browser\Pages;

use Laravel\Dusk\Browser;
use Laravel\Dusk\Page;

class LoginPage extends Page
{
    public function url(): string
    {
        return '/login';
    }

    public function assert(Browser $browser): void
    {
        $browser->assertPathIs($this->url())->assertVisible('#email');
    }

    public function signIn(Browser $browser, string $email, string $password): void
    {
        $browser->type('#email', $email)
            ->type('#password', $password)
            ->click('form[action$="/login"] button[type="submit"]')
            ->waitForLocation('/dashboard');
    }
}

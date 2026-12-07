<?php

namespace Tests\Browser;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class ExampleTest extends DuskTestCase
{
    // Sesi memakai driver database, jadi tabel sessions harus dibuat dulu.
    use DatabaseMigrations;

    public function test_login_page_is_displayed(): void
    {
        $this->browse(function (Browser $browser) {
            $browser->visit('/login')
                ->assertSee('Masuk')
                ->assertPresent('@login-email');
        });
    }
}

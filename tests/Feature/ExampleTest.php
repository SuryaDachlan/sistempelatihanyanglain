<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Root mengarahkan tamu ke halaman login, dan halaman login dapat dibuka.
     */
    public function test_the_application_redirects_guest_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Masuk Sekarang');
    }
}

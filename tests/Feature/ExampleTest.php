<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_homepage_displays_the_orbit_portal_and_module_statuses(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertViewIs('welcome')
            ->assertSeeText('Un punto de entrada.')
            ->assertSeeText('Valorizaciones y cotizaciones')
            ->assertSeeText('Inventario tecnológico')
            ->assertSeeText('Por integrar')
            ->assertSee(route('filament.admin.auth.login'))
            ->assertSee(asset('images/juse-logo.png'));

        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk();
    }
}

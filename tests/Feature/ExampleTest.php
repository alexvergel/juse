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
            ->assertSeeText('ORBIT')
            ->assertSeeText('JUSE Consultoría Integral')
            ->assertSeeText('Cotización')
            ->assertSeeText('Próximamente')
            ->assertSee(route('filament.cotizacion.auth.login'))
            ->assertDontSeeText('Un punto de entrada.');

        $this->assertSame(7, substr_count($response->getContent(), 'Próximamente'));

        $this->get('/cotizacion')->assertRedirect('/cotizacion/login');
        $this->get('/cotizacion/login')
            ->assertOk()
            ->assertSeeText('ORBIT · Cotización');
    }
}

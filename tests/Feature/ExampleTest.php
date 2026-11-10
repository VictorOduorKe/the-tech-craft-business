<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_homepage_renders_the_business_hero_and_sections(): void
    {
        $response = $this->get('/');

        $response
            ->assertOk()
            ->assertSee('Technology Solutions for Modern Businesses')
            ->assertSee('We turn business challenges into')
            ->assertSee("Let's Build Something", false)
            ->assertSee('That Works.')
            ->assertSee('Start a Project')
            ->assertSee('Our Network')
            ->assertSee('Request a Consultation');
    }
}

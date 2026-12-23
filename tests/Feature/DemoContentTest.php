<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_contributors_can_preview_the_directory_and_meetup(): void
    {
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('users', 2);
        $this->assertDatabaseCount('events', 1);
        $this->get('/')->assertOk()->assertSee('Demo Meetup');
        $this->actingAs(User::firstOrFail());
        $this->get('/people')->assertOk()->assertSee('Software Engineer');
        $this->get('/companies')->assertOk()->assertSee('Demo Studio');
        $this->get('/companies/1')->assertOk();
        $this->get('/events/1')->assertOk()->assertSee('Demo Meetup');
        $this->get('/opportunities')->assertOk()->assertSee('Prototype feedback');
        $this->get('/opportunities/1')->assertOk();
        $this->get('/admin')->assertForbidden();
    }
}

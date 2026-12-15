<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Guests are redirected to the login page (on an installation that has already been set up).
     */
    public function testBasicTest(): void
    {
        User::forceCreate(['name' => 'Tester', 'email' => 'tester@example.org', 'password' => bcrypt('secret')]);

        $response = $this->get('/');

        $response->assertRedirect('/login');
    }
}

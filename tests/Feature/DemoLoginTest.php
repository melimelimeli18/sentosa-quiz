<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureDemoIsEnabled;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_login_works_when_the_roles_do_not_exist_yet(): void
    {
        $this->withoutMiddleware(EnsureDemoIsEnabled::class);

        foreach (['teacher' => '/admin', 'student' => '/student/dashboard'] as $role => $home) {
            $this->get(route("demo.$role"))->assertRedirect($home);
            $this->assertTrue(auth()->user()->hasRole($role));
            auth()->logout();
        }
    }
}

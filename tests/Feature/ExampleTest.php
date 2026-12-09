<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_root_redirects_guest_to_login(): void
    {
        $response = $this->get('/');

        $response->assertStatus(302);
        $response->assertRedirect(route('login'));
    }

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_protected_dashboards_redirect_unauthenticated_users(): void
    {
        $this->get('/superadmin/dashboard')->assertStatus(302);
        $this->get('/kasir/dashboard')->assertStatus(302);
        $this->get('/customer/dashboard')->assertStatus(302);
    }
}

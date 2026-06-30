<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase; 

    public function test_admin_redirects_to_admin_dashboard()
    {
      
        $user = User::factory()->create(['role' => 'admin']);

    
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

      
        $response->assertRedirect('/admin/dashboard');
    }

    public function test_candidate_redirects_to_candidate_dashboard()
    {
        
        $user = User::factory()->create(['role' => 'candidate']);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

      
        $response->assertRedirect('/dashboard');
    }
}

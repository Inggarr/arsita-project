<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_logout_via_post_and_redirected_to_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success', 'Anda telah berhasil logout.');
        $this->assertGuest();
    }

    public function test_user_can_logout_via_get_and_redirected_to_login(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::first();
        $this->assertNotNull($user);

        $response = $this->actingAs($user)->get('/logout');

        $response->assertRedirect(route('login'));
        $response->assertSessionHas('success', 'Anda telah berhasil logout.');
        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_login_and_receive_sanctum_token(): void
    {
        $user = User::factory()->customer()->create([
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson(route('api.login'), [
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'message',
                'token',
                'user' => ['id', 'name', 'email', 'role'],
            ]);

        $this->assertNotEmpty($response->json('token'));
    }

    public function test_login_fails_with_invalid_credentials(): void
    {
        $user = User::factory()->customer()->create([
            'email'    => 'test@example.com',
            'password' => 'password123',
        ]);

        $response = $this->postJson(route('api.login'), [
            'email'    => 'test@example.com',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'message' => 'Geçersiz e-posta adresi veya şifre.',
            ]);
    }

    public function test_api_login_rate_limiting_throttles_after_max_attempts(): void
    {
        User::factory()->customer()->create([
            'email'    => 'rate_limit@example.com',
            'password' => 'password123',
        ]);

        // İlk 5 istek başarıyla işlenir (örneğin hatalı deneme)
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('api.login'), [
                'email'    => 'rate_limit@example.com',
                'password' => 'wrongpassword',
            ]);
        }

        // 6. istek 429 Too Many Requests döndürmelidir
        $response = $this->postJson(route('api.login'), [
            'email'    => 'rate_limit@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(429);
    }

    public function test_unauthenticated_user_cannot_access_protected_api(): void
    {
        $response = $this->getJson(route('api.tickets.index'));

        $response->assertStatus(401);
    }

    public function test_user_can_logout_and_revoke_token(): void
    {
        $user       = User::factory()->customer()->create();
        $tokenModel = $user->createToken('test-token');

        // Logout isteği (with token)
        $response = $this->withHeader('Authorization', 'Bearer ' . $tokenModel->plainTextToken)
            ->postJson(route('api.logout'));

        $response->assertStatus(200)
            ->assertJson([
                'message' => 'Çıkış yapıldı. Token iptal edildi.',
            ]);

        // Token veritabanından silinmiş olmalı
        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $tokenModel->accessToken->id,
        ]);
    }
}

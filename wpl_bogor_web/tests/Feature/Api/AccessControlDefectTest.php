<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlDefectTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_pengguna_yang_dinonaktifkan_tidak_lagi_dapat_mengakses_api(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('mobile');

        $user->forceFill(['aktif' => false])->save();

        $this->withToken($token->plainTextToken)
            ->getJson('/api/v1/profil')
            ->assertUnauthorized();
    }
}

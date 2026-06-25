<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tymon\JWTAuth\Facades\JWTAuth;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function actingAsUser(?User $user = null): array
    {
        $user ??= User::factory()->create();
        $token = JWTAuth::fromUser($user);

        return [
            'user' => $user,
            'headers' => ['Authorization' => "Bearer {$token}"],
        ];
    }
}
